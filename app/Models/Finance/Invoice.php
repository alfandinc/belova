<?php

namespace App\Models\Finance;

use App\Models\ERM\Visitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Finance\Piutang;

class Invoice extends Model
{
    use HasFactory;

    protected $table = 'finance_invoices';

    /** Payment methods the kasir can choose, with their printed label. */
    public const PAYMENT_METHODS = [
        'cash' => 'Tunai',
        'piutang' => 'Piutang',
        'edc_bca' => 'EDC BCA',
        'edc_bni' => 'EDC BNI',
        'edc_bri' => 'EDC BRI',
        'edc_mandiri' => 'EDC Mandiri',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
        'shopee' => 'Shopee',
        'tiktokshop' => 'Tiktokshop',
        'tokopedia' => 'Tokopedia',
        'asuransi_inhealth' => 'Asuransi InHealth',
        'asuransi_brilife' => 'Asuransi Brilife',
        'asuransi_admedika' => 'Asuransi Admedika',
        'asuransi_bcalife' => 'Asuransi BCA Life',
    ];

    protected $fillable = [
        'visitation_id',
        'invoice_number',
        'subtotal',
        'discount',
        'tax',
        'total_amount',
        'amount_paid',
        'change_amount',
        'shortage_amount',
        'retur_amount',
        'payment_method',
        'status',
        'transaction_type',
        'payment_date',
        'transaction_date',
        'notes',
        'user_id',
        'discount_type',
        'discount_value',
        'tax_percentage'
    ];

    protected $casts = [
        'payment_date' => 'datetime',
        'transaction_date' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'shortage_amount' => 'decimal:2',
        'retur_amount' => 'decimal:2',
        'transaction_type' => 'string',
    ];

    protected static function booted(): void
    {
        // One invoice per visit. Older visits may still hold two; those stay, and the newest one is the one used.
        static::creating(function (Invoice $invoice) {
            if (self::where('visitation_id', $invoice->visitation_id)->exists()) {
                throw new \RuntimeException('Kunjungan ini sudah memiliki invoice.');
            }
        });

        // Transaction date = first time the payment is processed (paid / piutang / asuransi; stock cut).
        // Set once and never moved: omset is dated by it.
        static::saving(function (Invoice $invoice) {
            if (!empty($invoice->payment_method) && empty($invoice->transaction_date) && self::hasTransactionDateColumn()) {
                $invoice->transaction_date = now();
            }
        });
    }

    private static ?bool $hasTransactionDate = null;

    /** Guard for servers that haven't run the transaction_date migration yet. */
    public static function hasTransactionDateColumn(): bool
    {
        return self::$hasTransactionDate ??= \Illuminate\Support\Facades\Schema::hasColumn('finance_invoices', 'transaction_date');
    }

    /** Payment processed for this visit (paid or piutang): what it is billed for can't change any more. */
    public static function isLockedForVisitation($visitationId): bool
    {
        $invoice = self::where('visitation_id', $visitationId)->orderByDesc('id')->first(['id', 'payment_method', 'amount_paid']);
        if (!$invoice) {
            return false;
        }

        return !empty($invoice->payment_method)
            || (float) $invoice->amount_paid > 0
            || self::hasNetStockCut($invoice->id);
    }

    /**
     * Stock still cut for this invoice: kartu stok "invoice_penjualan" out minus "invoice_return" in.
     * Zero after an Admin voided a paid invoice (everything went back), so the visit can be billed again.
     */
    public static function hasNetStockCut($invoiceId): bool
    {
        $net = \App\Models\ERM\KartuStok::where('ref_id', $invoiceId)
            ->where(fn ($q) => $q->where(fn ($k) => $k->where('ref_type', 'invoice_penjualan')->where('tipe', 'keluar'))
                ->orWhere(fn ($m) => $m->where('ref_type', 'invoice_return')->where('tipe', 'masuk')))
            ->selectRaw("COALESCE(SUM(CASE WHEN ref_type = 'invoice_penjualan' THEN qty ELSE -qty END), 0) as net")
            ->value('net');

        return (float) $net > 0.0001;
    }

    /** @throws \App\Exceptions\InvoiceLockedException */
    public static function assertNotLocked($visitationId, ?string $message = null): void
    {
        if (self::isLockedForVisitation($visitationId)) {
            throw $message ? new \App\Exceptions\InvoiceLockedException($message) : new \App\Exceptions\InvoiceLockedException();
        }
    }

    public function paymentMethodLabel(): string
    {
        if (empty($this->payment_method)) {
            return 'BELUM DIBAYAR';
        }
        if ($this->payment_method === 'non_cash') {
            return 'Non Tunai'; // older invoices
        }

        return self::PAYMENT_METHODS[$this->payment_method] ?? 'Campuran';
    }

    /**
     * Fully settled: paid up to the total, or a zero total (100% discount, free voucher) that was processed.
     * Piutang / asuransi settled through a piutang record are checked by the callers.
     */
    public function isLunas(): bool
    {
        if ($this->status === 'canceled') {
            return false;
        }

        return (float) ($this->total_amount ?? 0) > 0
            ? (float) ($this->amount_paid ?? 0) + 0.005 >= $this->billAfterRetur()
            : $this->status === 'paid';
    }

    /** What the patient has to pay in the end: approved returs leave the invoice total as sold. */
    public function billAfterRetur(): float
    {
        return max(0.0, (float) ($this->total_amount ?? 0) - (float) ($this->retur_amount ?? 0));
    }

    /**
     * Overpayment left by lowering a paid invoice and not handed back yet. Every log that touches the payment stores it
     * as "kelebihan"; older logs only had change_amount, where change given at the kasir has to be left out.
     */
    public function kelebihanBelumKembali(): float
    {
        $logs = InvoiceEditLog::where('invoice_id', $this->id)->orderBy('id')->get(['id', 'old_values', 'new_values']);
        $last = $logs->last(fn ($log) => isset($log->new_values['kelebihan']));
        if ($last) {
            $refunded = $logs->where('id', '>', $last->id)->sum(fn ($log) => (float) ($log->new_values['refund_amount'] ?? 0));

            return max(0.0, round((float) $last->new_values['kelebihan'] - $refunded, 2));
        }

        $changes = $logs->filter(fn ($log) => isset($log->old_values['change_amount'], $log->new_values['change_amount']));
        if ($changes->isEmpty()) {
            return 0.0;
        }
        $fromEdits = (float) $changes->last()->new_values['change_amount'] - (float) $changes->first()->old_values['change_amount'];

        return max(0.0, round($fromEdits - $logs->sum(fn ($log) => (float) ($log->new_values['refund_amount'] ?? 0)), 2));
    }

    /** Money of the patient that is still here: change given at the kasir is gone, an overpayment not handed back yet is not. */
    public function uangDipegang(): float
    {
        return round((float) $this->amount_paid - (float) $this->change_amount + $this->kelebihanBelumKembali(), 2);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function visitation()
    {
        return $this->belongsTo(Visitation::class);
    }

    /**
     * User (kasir) who last saved / processed the invoice payment.
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function piutangs()
    {
        return $this->hasMany(Piutang::class, 'invoice_id');
    }

    /**
     * Approved returs only (pending/rejected returs have no effect on the invoice yet).
     */
    public function returPembelians()
    {
        return $this->hasMany(ReturPembelian::class, 'invoice_id')
            ->where('finance_retur_pembelian.status', ReturPembelian::STATUS_APPROVED);
    }

    public function returPembelianItems()
    {
        return $this->hasManyThrough(
            ReturPembelianItem::class,
            ReturPembelian::class,
            'invoice_id',
            'retur_pembelian_id',
            'id',
            'id'
        )->where('finance_retur_pembelian.status', ReturPembelian::STATUS_APPROVED);
    }

    // Generate a unique invoice number
    public static function generateInvoiceNumber()
    {
        // Add hour, minute, second to prefix for uniqueness
        $prefix = 'INV-' . date('Ymd-His');
        // Check if invoice with this prefix already exists
        $exists = self::where('invoice_number', $prefix)->exists();
        if (!$exists) {
            return $prefix;
        }
        // If exists, append a random 3-digit number
        return $prefix . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    }
}
