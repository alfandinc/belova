<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\ReturPembelian;
use App\Models\Finance\ReturPembelianItem;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceItem;
use App\Models\ERM\Obat;
use App\Models\ERM\ResepFarmasi;
use App\Models\ERM\KartuStok;
use App\Models\ERM\GudangMapping;
use App\Services\Akuntansi\Otomatis\Pemicu;
use App\Services\Finance\TransactionRecorderService;
use App\Services\ERM\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;

class ReturPembelianController extends Controller
{
    protected $stokService;

    public function __construct(StokService $stokService)
    {
        $this->stokService = $stokService;
    }

    /**
     * AJAX: DataTable for the Retur Pembelian modal on the Billing page.
     * Non-AJAX: the old standalone page now lives in Billing, so redirect there and open the modal.
     */
    public function index(Request $request)
    {
        if (!$request->ajax()) {
            return redirect()->route('finance.billing.index', ['open' => 'retur']);
        }

        $returns = ReturPembelian::with(['invoice.visitation.pasien', 'user', 'items'])
            ->select('finance_retur_pembelian.*')
            // Batal Retur only works on the newest approved retur of a still-paid invoice (assertCancelable):
            // flag that row in the same query, so the list doesn't offer a button the server will refuse
            ->selectRaw("(finance_retur_pembelian.status = ? AND NOT EXISTS (
                    SELECT 1 FROM finance_retur_pembelian r2
                    WHERE r2.invoice_id = finance_retur_pembelian.invoice_id AND r2.status = ? AND r2.deleted_at IS NULL
                      AND ((r2.approved_at IS NOT NULL AND (finance_retur_pembelian.approved_at IS NULL OR r2.approved_at > finance_retur_pembelian.approved_at))
                           OR (r2.approved_at <=> finance_retur_pembelian.approved_at AND r2.id > finance_retur_pembelian.id))
                ) AND EXISTS (
                    SELECT 1 FROM finance_invoices fi WHERE fi.id = finance_retur_pembelian.invoice_id AND fi.payment_method IS NOT NULL AND fi.payment_method <> ''
                )) AS can_cancel_row", [ReturPembelian::STATUS_APPROVED, ReturPembelian::STATUS_APPROVED])
            ->when(in_array($request->input('status'), [ReturPembelian::STATUS_PENDING, ReturPembelian::STATUS_APPROVED, ReturPembelian::STATUS_REJECTED, ReturPembelian::STATUS_CANCELED], true), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->orderBy('created_at', 'desc');

        return DataTables::of($returns)
            ->addColumn('invoice_number', function ($row) {
                return optional($row->invoice)->invoice_number ?? '-';
            })
            ->addColumn('patient', function ($row) {
                return optional(optional(optional($row->invoice)->visitation)->pasien)->nama ?? '-';
            })
            ->addColumn('user_name', function ($row) {
                return optional($row->user)->name ?? '-';
            })
            ->addColumn('items_count', function ($row) {
                return $row->items->count() . ' item';
            })
            ->addColumn('tanggal', function ($row) {
                return optional($row->created_at)->format('d/m/Y H:i') ?? '-';
            })
            ->editColumn('total_amount', function ($row) {
                return 'Rp ' . number_format($row->total_amount, 0, ',', '.');
            })
            // The modal only reads the computed columns above; don't ship the full related models.
            ->removeColumn('invoice', 'items', 'user', 'reason', 'notes', 'rejected_reason')
            ->make(true);
    }

    /**
     * Pending counts for the Billing header button badge.
     */
    public function pendingCount()
    {
        return response()->json([
            'pending' => ReturPembelian::where('status', ReturPembelian::STATUS_PENDING)->count(),
        ]);
    }

    public function getInvoices(Request $request)
    {
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $q = trim((string) $request->input('q', ''));

        $invoices = Invoice::with(['visitation:id,pasien_id', 'visitation.pasien:id,nama'])
            ->select('id', 'invoice_number', 'visitation_id', 'total_amount', 'created_at')
            ->when($startDate, function ($query) use ($startDate) {
                return $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate) {
                return $query->whereDate('created_at', '<=', $endDate);
            })
            // Quick search (retur modal): invoice number, patient name or RM.
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('invoice_number', 'like', '%' . $q . '%')
                        ->orWhereHas('visitation.pasien', function ($p) use ($q) {
                            $p->where('nama', 'like', '%' . $q . '%')->orWhere('id', 'like', '%' . $q . '%');
                        });
                });
            })
            ->whereNotNull('payment_method')
            ->where('payment_method', '!=', '')
            ->orderBy('created_at', 'desc')
            ->limit($q !== '' || $startDate || $endDate ? 50 : 20)
            ->get();

        return response()->json($invoices);
    }

    public function getInvoiceItems($invoiceId)
    {
        $invoice = Invoice::with(['items', 'visitation:id,pasien_id', 'visitation.pasien:id,nama'])->findOrFail($invoiceId);

        // Quantity already held by pending or approved returs, for all items in one query.
        $heldByItem = ReturPembelianItem::query()
            ->whereIn('invoice_item_id', $invoice->items->pluck('id'))
            ->whereHas('returPembelian', fn ($q) => $q->notRejected())
            ->groupBy('invoice_item_id')
            ->selectRaw('invoice_item_id, SUM(quantity_returned) AS held')
            ->pluck('held', 'invoice_item_id');

        $items = $invoice->items->map(function ($item) use ($invoice, $heldByItem) {
            // Reuse the loaded invoice + its lines in paidUnitPrice (no extra queries per item).
            $item->setRelation('invoice', $invoice);
            $totalReturned = (float) ($heldByItem[$item->id] ?? 0);

            $remainingQty = $item->quantity - $totalReturned;

            return [
                'id' => $item->id,
                'name' => $item->name,
                'original_quantity' => $item->quantity,
                'returned_quantity' => $totalReturned,
                'remaining_quantity' => $remainingQty,
                'unit_price' => self::paidUnitPrice($item),
                'billable_type' => $item->billable_type,
                'billable_id' => $item->billable_id,
                'can_return' => $remainingQty > 0
            ];
        });

        return response()->json([
            // Only what the retur modal shows (avoids serializing items <-> invoice back-references).
            'invoice' => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'created_at' => $invoice->created_at,
                'total_amount' => $invoice->total_amount,
                'visitation' => $invoice->visitation ? [
                    'pasien' => $invoice->visitation->pasien
                        ? ['id' => $invoice->visitation->pasien->id, 'nama' => $invoice->visitation->pasien->nama]
                        : null,
                ] : null,
            ],
            'items' => $items
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'invoice_id' => 'required|exists:finance_invoices,id',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
            'percentage_cut' => 'required|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.invoice_item_id' => 'required|exists:finance_invoice_items,id',
            'items.*.quantity_returned' => 'required|numeric|min:0.01',
        ]);

        try {
            DB::beginTransaction();

            // Locked: two returs of the same invoice at once would both see the full quantity
            if (empty(Invoice::whereKey($request->invoice_id)->lockForUpdate()->value('payment_method'))) {
                throw new \Exception('Invoice belum diproses pembayaran, tidak ada yang bisa diretur.');
            }

            // Create the retur as PENDING: stock and cash are only touched on approve().
            $retur = ReturPembelian::create([
                'invoice_id' => $request->invoice_id,
                'retur_number' => ReturPembelian::generateReturNumber(),
                'reason' => $request->reason,
                'notes' => $request->notes,
                'user_id' => Auth::id(),
                'processed_date' => null,
                'status' => ReturPembelian::STATUS_PENDING,
                'total_amount' => 0 // Will be calculated below
            ]);

            $totalAmount = 0;

            foreach ($request->items as $itemData) {
                $invoiceItem = InvoiceItem::findOrFail($itemData['invoice_item_id']);
                $quantityReturned = (float) $itemData['quantity_returned'];

                if ((string) $invoiceItem->invoice_id !== (string) $request->invoice_id) {
                    throw new \Exception("Item {$invoiceItem->name} bukan bagian dari invoice ini.");
                }

                // Pending + approved returs both hold quantity, so the same item can't be requested twice.
                $maxReturnable = $invoiceItem->quantity - $this->heldQuantity($invoiceItem->id);

                if ($quantityReturned > $maxReturnable) {
                    throw new \Exception("Jumlah retur melebihi sisa yang bisa diretur untuk item: {$invoiceItem->name}");
                }

                // Calculate price with percentage cut
                $originalPrice = self::paidUnitPrice($invoiceItem); // final price paid (item + invoice discount/tax)
                $percentageCut = $request->percentage_cut;
                $reducedPrice = $originalPrice * (1 - ($percentageCut / 100));
                
                $itemTotal = $quantityReturned * $reducedPrice;
                $totalAmount += $itemTotal;

                // Create retur item record
                ReturPembelianItem::create([
                    'retur_pembelian_id' => $retur->id,
                    'invoice_item_id' => $invoiceItem->id,
                    'name' => $invoiceItem->name,
                    'quantity_returned' => $quantityReturned,
                    'original_unit_price' => $originalPrice,
                    'percentage_cut' => $percentageCut,
                    'unit_price' => $reducedPrice,
                    'total_amount' => $itemTotal,
                    'billable_type' => $invoiceItem->billable_type,
                    'billable_id' => $invoiceItem->billable_id
                ]);
            }

            // Update total amount
            $retur->update(['total_amount' => $totalAmount]);

            // Admin / Finance can save and approve in one step.
            $approvedNow = $request->boolean('approve_now') && $this->canApprove();
            if ($approvedNow) {
                $this->applyApproval($retur);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'approved' => $approvedNow,
                'message' => $approvedNow
                    ? 'Retur disimpan dan di-approve. Stok dan kas sudah disesuaikan.'
                    : 'Retur pembelian diajukan dan menunggu approval.',
                'retur_number' => $retur->retur_number
            ]);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Approve a pending retur: return stock, adjust resep farmasi, record the refund (cash out).
     */
    public function approve($id)
    {
        if (!$this->canApprove()) {
            return response()->json(['success' => false, 'message' => 'Hanya Admin / Finance yang dapat meng-approve retur.'], 403);
        }

        $invoiceId = ReturPembelian::whereKey($id)->value('invoice_id');

        try {
            DB::beginTransaction();

            // The invoice first: another retur of it being approved now finishes first
            Invoice::whereKey($invoiceId)->lockForUpdate()->first(['id']);
            $retur = ReturPembelian::with('items')->lockForUpdate()->findOrFail($id);

            if (!$retur->isPending()) {
                throw new \Exception('Retur ini sudah diproses (' . $retur->status . ').');
            }

            $this->applyApproval($retur);

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Retur ' . $retur->retur_number . ' di-approve. Stok dan kas sudah disesuaikan.']);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Approval side effects (call inside a DB transaction): mark approved, return stock,
     * adjust resep farmasi and record the refund as a cash-out transaction.
     */
    private function applyApproval(ReturPembelian $retur): void
    {
        $retur->loadMissing('items');

        if (empty(Invoice::whereKey($retur->invoice_id)->value('payment_method'))) {
            throw new \Exception('Invoice belum diproses pembayaran, retur tidak dapat di-approve.');
        }

        $retur->forceFill([
            'status' => ReturPembelian::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'processed_date' => now(),
        ])->save();

        foreach ($retur->items as $returItem) {
            $invoiceItem = InvoiceItem::find($returItem->invoice_item_id);
            if (!$invoiceItem) {
                continue;
            }

            $quantityReturned = (float) $returItem->quantity_returned;

            // Re-check against what other approved returs already took back.
            $approvedElsewhere = ReturPembelianItem::where('invoice_item_id', $invoiceItem->id)
                ->where('retur_pembelian_id', '!=', $retur->id)
                ->whereHas('returPembelian', fn ($q) => $q->approved())
                ->sum('quantity_returned');

            if ($quantityReturned > ($invoiceItem->quantity - $approvedElsewhere)) {
                throw new \Exception("Jumlah retur melebihi sisa yang bisa diretur untuk item: {$invoiceItem->name}");
            }

            if ($quantityReturned + $approvedElsewhere >= (float) $invoiceItem->quantity) {
                $this->closeMultiVisitPackage($invoiceItem);
            }

            // Handle stock return if it's an Obat (medicine) or ResepFarmasi
            if ($invoiceItem->billable_type === 'App\Models\ERM\Obat' && $invoiceItem->billable_id) {
                $this->handleStockReturn($invoiceItem->billable_id, $quantityReturned, $retur);
            } elseif ($invoiceItem->billable_type === 'App\Models\ERM\ResepFarmasi'
                && (!$invoiceItem->billable_id || (int) optional(ResepFarmasi::withTrashed()->find($invoiceItem->billable_id))->racikan_ke > 0)) {
                // Racikan: one invoice line (billable_id null) per racikan, stok was cut per component
                $this->handleRacikanStockReturn($invoiceItem, $quantityReturned, $retur);
            } elseif ($invoiceItem->billable_type === 'App\Models\ERM\ResepFarmasi' && $invoiceItem->billable_id) {
                // For ResepFarmasi, get the obat_id from the ResepFarmasi record (older returs may have soft-deleted it)
                $resepFarmasi = ResepFarmasi::withTrashed()->find($invoiceItem->billable_id);
                if ($resepFarmasi && $resepFarmasi->obat_id) {
                    $this->handleStockReturn($resepFarmasi->obat_id, $quantityReturned, $retur);
                }

                // Reduce / delete the resep only. The invoice item stays as sold (shown with a
                // "diretur" marker in Rincian Billing) and the retur is listed in Item Diretur.
                if ($resepFarmasi && !$resepFarmasi->trashed()) {
                    $this->reduceResepWithoutTouchingInvoice($resepFarmasi, $quantityReturned);
                }
            }
        }

        $invoice = Invoice::find($retur->invoice_id);
        $totalAmount = (float) $retur->total_amount;

        // A retur first cancels what the patient still owes; only money actually received above the
        // new bill goes back as cash.
        $refundAmount = $invoice ? $this->refundFor($invoice, $totalAmount) : 0.0;
        $piutangReduction = $totalAmount - $refundAmount;

        // Keep the invoice's retur total in sync. Plain query: no model events and no updated_at
        // bump (reports use invoices.updated_at as the invoice date), items/totals untouched.
        if ($invoice && $totalAmount > 0) {
            DB::table('finance_invoices')->where('id', $invoice->id)->increment('retur_amount', $totalAmount);
        }

        if ($invoice && $piutangReduction > 0) {
            $this->reducePiutang($invoice, $piutangReduction);
        }

        if ($invoice && $refundAmount > 0) {
            $returnedItemDescriptions = $retur->items
                ->map(function ($item) {
                    $qty = rtrim(rtrim(number_format((float) ($item->quantity_returned ?? 0), 2, '.', ''), '0'), '.');
                    return trim(($item->name ?? 'Item') . ' x' . $qty);
                })
                ->filter()
                ->implode(', ');

            $description = 'No retur: ' . $retur->retur_number;
            if ($returnedItemDescriptions !== '') {
                $description .= ' | Item diretur: ' . $returnedItemDescriptions;
            }

            app(TransactionRecorderService::class)->recordInvoicePayment(
                $invoice,
                $refundAmount,
                app(TransactionRecorderService::class)->refundMethodFor($invoice),
                $description,
                $retur->processed_date,
                'out'
            );
        }

        if ($invoice) {
            $membership = app(\App\Services\Finance\PasienMembershipStatusService::class);
            $membership->reviewAfterRetur($invoice);
            // A retur can settle the invoice (what remained was cancelled), which is when other member items count
            $membership->syncFromInvoice($invoice->id);
        }
        Pemicu::invoice($retur->invoice_id); // runs once the caller's transaction is committed
    }

    /**
     * The line that bought a multi-visit package was fully returned: its remaining sessions end here, the ones
     * already used stay on record. A free session's own line (2/3, 3/3) doesn't end the package.
     */
    private function closeMultiVisitPackage(InvoiceItem $invoiceItem): void
    {
        if ($invoiceItem->billable_type !== \App\Models\ERM\RiwayatTindakan::class || !$invoiceItem->billable_id) {
            return;
        }

        $riwayat = \App\Models\ERM\RiwayatTindakan::find($invoiceItem->billable_id);
        if (!$riwayat || !$riwayat->multi_visit_usage_id) {
            return;
        }

        $usage = \App\Models\ERM\MultiVisitUsage::find($riwayat->multi_visit_usage_id);
        if ($usage && (string) $usage->first_visitation_id === (string) $riwayat->visitation_id && $usage->used < $usage->total) {
            $usage->total = $usage->used;
            $usage->save();
        }
    }

    /**
     * Cash to give back for a retur of $returAmount, given what was received so far and the bill after the retur.
     */
    private function refundFor(Invoice $invoice, float $returAmount): float
    {
        $earlierRefunds = (float) \App\Models\Finance\FinanceTransaction::where('invoice_id', $invoice->id)
            ->where('jenis_transaksi', 'out')
            ->where('deskripsi', 'like', 'No retur:%')
            ->sum('jumlah');

        $received = (float) $invoice->amount_paid - (float) $invoice->change_amount - $earlierRefunds;
        $billAfter = (float) $invoice->total_amount - (float) $invoice->retur_amount - $returAmount;

        return min($returAmount, max(0, $received - max(0, $billAfter)));
    }

    /** The part of a retur that cancels debt: the piutang and the invoice's kekurangan go down by it. */
    private function reducePiutang(Invoice $invoice, float $amount): void
    {
        $piutang = \App\Models\Finance\Piutang::where('invoice_id', $invoice->id)->orderByDesc('id')->lockForUpdate()->first();
        if ($piutang) {
            $paid = (float) ($piutang->paid_amount ?? 0);
            $piutang->amount = max($paid, (float) $piutang->amount - $amount);
            if ($paid >= (float) $piutang->amount) {
                $piutang->payment_status = 'paid';
                $piutang->payment_date = $piutang->payment_date ?: now();
            }
            $piutang->save();
        }

        // Plain query, as with retur_amount above: no updated_at bump. retur_amount already includes this retur.
        $invoice->refresh();
        $settled = $invoice->isLunas();
        DB::table('finance_invoices')->where('id', $invoice->id)->update(array_filter([
            'shortage_amount' => max(0, (float) $invoice->shortage_amount - $amount),
            'status' => $settled ? 'paid' : null,
            'payment_date' => $settled && !$invoice->payment_date ? now() : null,
        ], fn ($value) => $value !== null));
    }

    /**
     * Reject a pending retur. No stock / cash effect; its quantity becomes returnable again.
     */
    public function reject(Request $request, $id)
    {
        if (!$this->canApprove()) {
            return response()->json(['success' => false, 'message' => 'Hanya Admin / Finance yang dapat menolak retur.'], 403);
        }

        $request->validate(['rejected_reason' => 'required|string|max:500']);

        $retur = ReturPembelian::findOrFail($id);
        if (!$retur->isPending()) {
            return response()->json(['success' => false, 'message' => 'Retur ini sudah diproses (' . $retur->status . ').'], 422);
        }

        $retur->forceFill([
            'status' => ReturPembelian::STATUS_REJECTED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejected_reason' => trim($request->rejected_reason),
        ])->save();

        return response()->json(['success' => true, 'message' => 'Retur ' . $retur->retur_number . ' ditolak.']);
    }

    /**
     * Cancel an approved retur that was entered by mistake (nothing physically came back, no money left):
     * every effect of applyApproval is undone. Only the newest approved retur of an invoice, because the
     * refund of a retur depends on the ones before it.
     */
    public function cancel(Request $request, $id)
    {
        if (!$this->canApprove()) {
            return response()->json(['success' => false, 'message' => 'Hanya Admin / Finance yang dapat membatalkan retur.'], 403);
        }

        $data = $request->validate(['reason' => 'required|string|min:5|max:500'], [
            'reason.required' => 'Alasan wajib diisi.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        try {
            DB::beginTransaction();

            $retur = ReturPembelian::with('items')->lockForUpdate()->findOrFail($id);
            $this->assertCancelable($retur);

            $invoice = Invoice::whereKey($retur->invoice_id)->lockForUpdate()->first();
            $oldInvoice = $invoice->only(['status', 'amount_paid', 'shortage_amount', 'retur_amount']);

            // 1) Stock back out of the batches the retur put it in
            $this->retakeReturStock($retur);

            // 2) Resep farmasi quantities the retur reduced / deleted
            foreach ($retur->items as $returItem) {
                $invoiceItem = InvoiceItem::find($returItem->invoice_item_id);
                if ($invoiceItem && $invoiceItem->billable_type === 'App\Models\ERM\ResepFarmasi' && $invoiceItem->billable_id) {
                    $resep = ResepFarmasi::withTrashed()->find($invoiceItem->billable_id);
                    if ($resep && (int) $resep->racikan_ke === 0) {
                        $this->restoreResepWithoutTouchingInvoice($resep, (float) $returItem->quantity_returned);
                    }
                }
            }

            // 3) The refund never happened: its kas-out row goes. What was not refunded had cancelled debt.
            $refundRows = \App\Models\Finance\FinanceTransaction::where('invoice_id', $invoice->id)
                ->where('jenis_transaksi', 'out')
                ->where(fn ($q) => $q->where('deskripsi', 'No retur: ' . $retur->retur_number)
                    ->orWhere('deskripsi', 'like', 'No retur: ' . $retur->retur_number . ' |%'))
                ->get();
            $refunded = (float) $refundRows->sum('jumlah');
            $refundRows->each->delete();
            $debtCancelled = max(0, (float) $retur->total_amount - $refunded);

            // 4) Invoice retur total, piutang and status back
            DB::table('finance_invoices')->where('id', $invoice->id)->update([
                'retur_amount' => max(0, (float) $invoice->retur_amount - (float) $retur->total_amount),
            ]);
            if ($debtCancelled > 0.005) {
                $this->restorePiutang($invoice, $debtCancelled);
            }
            $invoice->refresh();
            DB::table('finance_invoices')->where('id', $invoice->id)->update([
                'status' => $invoice->isLunas() ? 'paid' : ((float) $invoice->amount_paid > 0 ? 'partial' : 'issued'),
            ]);

            $retur->forceFill([
                'status' => ReturPembelian::STATUS_CANCELED,
                'rejected_reason' => 'Dibatalkan oleh ' . (optional(Auth::user())->name ?? '-') . ' (' . now()->format('d/m/Y H:i') . '): ' . trim($data['reason']),
            ])->save();

            $invoice->refresh();
            \App\Models\Finance\InvoiceEditLog::create([
                'invoice_id' => $invoice->id,
                'user_id' => Auth::id(),
                'reason' => 'Batal retur ' . $retur->retur_number . ': ' . trim($data['reason']),
                'old_values' => $oldInvoice + ['total_amount' => (float) $invoice->total_amount, 'kas_retur_dihapus' => $refunded],
                'new_values' => $invoice->only(['status', 'amount_paid', 'shortage_amount', 'retur_amount', 'total_amount']),
            ]);

            app(\App\Services\Finance\PasienMembershipStatusService::class)->syncFromInvoice($invoice->id);

            DB::commit();
            Pemicu::invoice($invoice->id);

            return response()->json([
                'success' => true,
                'message' => 'Retur ' . $retur->retur_number . ' dibatalkan. Stok diambil kembali'
                    . ($refunded > 0 ? ', kas pengembalian Rp ' . number_format($refunded, 0, ',', '.') . ' dihapus' : '')
                    . ($debtCancelled > 0.005 ? ', piutang Rp ' . number_format($debtCancelled, 0, ',', '.') . ' dikembalikan' : '')
                    . '.',
            ]);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** Why an approved retur can't be canceled, as an exception; nothing when it can. */
    private function assertCancelable(ReturPembelian $retur): void
    {
        if ($retur->status !== ReturPembelian::STATUS_APPROVED) {
            throw new \Exception('Hanya retur yang sudah disetujui yang dapat dibatalkan (status: ' . $retur->status . ').');
        }

        $newest = ReturPembelian::where('invoice_id', $retur->invoice_id)
            ->where('status', ReturPembelian::STATUS_APPROVED)
            ->orderByDesc('approved_at')->orderByDesc('id')
            ->value('id');
        if ((int) $newest !== (int) $retur->id) {
            throw new \Exception('Invoice ini punya retur yang lebih baru. Batalkan retur terbaru dulu.');
        }

        if (empty(Invoice::whereKey($retur->invoice_id)->value('payment_method'))) {
            throw new \Exception('Pembayaran invoice ini sudah dibatalkan, retur tidak dapat dibatalkan.');
        }

        // A fully returned multi-visit paket had its remaining sessions ended; the old total is not kept
        foreach ($retur->items as $returItem) {
            $invoiceItem = InvoiceItem::find($returItem->invoice_item_id);
            if ($invoiceItem && $invoiceItem->billable_type === \App\Models\ERM\RiwayatTindakan::class && $invoiceItem->billable_id
                && \App\Models\ERM\RiwayatTindakan::whereKey($invoiceItem->billable_id)->whereNotNull('multi_visit_usage_id')->exists()) {
                throw new \Exception("Retur ini berisi paket multi-kunjungan ({$invoiceItem->name}), tidak dapat dibatalkan otomatis.");
            }
        }
    }

    /** Take out again, batch by batch, the stock the retur put back (kartu stok rows of this retur). */
    private function retakeReturStock(ReturPembelian $retur): void
    {
        $rows = KartuStok::where('ref_type', 'retur_pembelian')
            ->where('ref_id', $retur->id)
            ->where('tipe', 'masuk')
            ->select('obat_id', 'gudang_id', 'batch', DB::raw('SUM(qty) as qty'))
            ->groupBy('obat_id', 'gudang_id', 'batch')
            ->get();

        foreach ($rows as $row) {
            $qty = round((float) $row->qty, 4);
            if ($qty <= 0) {
                continue;
            }
            try {
                $this->stokService->kurangiStok(
                    $row->obat_id,
                    $row->gudang_id,
                    $qty,
                    $row->batch,
                    ReturPembelian::KARTU_STOK_BATAL,
                    $retur->id,
                    "Batal Retur Penjualan - {$retur->retur_number}"
                );
            } catch (\Exception $e) {
                $nama = optional(Obat::withInactive()->find($row->obat_id))->nama ?? "Obat #{$row->obat_id}";
                $gudang = optional(\App\Models\ERM\Gudang::find($row->gudang_id))->nama ?? "gudang #{$row->gudang_id}";
                throw new \Exception("Stok {$nama} (batch " . ($row->batch ?: '-') . ") di {$gudang} tidak cukup untuk diambil kembali ({$qty}). "
                    . 'Kemungkinan sudah terpakai / terjual lagi, jadi retur tidak dapat dibatalkan.');
            }
        }
    }

    /** Reverse of reduceResepWithoutTouchingInvoice (also without the model events). */
    private function restoreResepWithoutTouchingInvoice(ResepFarmasi $resep, float $quantityReturned): void
    {
        ResepFarmasi::withoutEvents(function () use ($resep, $quantityReturned) {
            if ($resep->trashed()) {
                // deleted when nothing was left: its quantity field still holds what it was before this retur
                $resep->restore();
                return;
            }

            $resep->jumlah = (float) ($resep->jumlah ?? 0) + $quantityReturned;
            $resep->total = max(0, ((float) ($resep->harga ?? 0) * (float) $resep->jumlah) - (float) ($resep->diskon ?? 0));
            $resep->save();
        });
    }

    /** Reverse of reducePiutang: the debt the retur had cancelled is owed again. */
    private function restorePiutang(Invoice $invoice, float $amount): void
    {
        $piutang = \App\Models\Finance\Piutang::where('invoice_id', $invoice->id)->orderByDesc('id')->lockForUpdate()->first();
        if ($piutang) {
            $paid = (float) ($piutang->paid_amount ?? 0);
            $piutang->amount = (float) $piutang->amount + $amount;
            if ($paid + 0.005 < (float) $piutang->amount) {
                $piutang->payment_status = $paid > 0 ? 'partial' : 'unpaid';
                $piutang->payment_date = null;
            }
            $piutang->save();
        }

        DB::table('finance_invoices')->where('id', $invoice->id)->update([
            'shortage_amount' => (float) $invoice->shortage_amount + $amount,
        ]);
    }

    /**
     * Unit price the patient actually paid for an invoice item: the item's final amount (after
     * the item discount), adjusted by the invoice-level discount and tax in the same proportion.
     */
    public static function paidUnitPrice(InvoiceItem $item): float
    {
        $quantity = (float) $item->quantity;
        $unit = ($quantity > 0 && $item->final_amount !== null)
            ? (float) $item->final_amount / $quantity
            : (float) $item->unit_price;

        // Fee lines (Biaya Administrasi / Biaya Ongkir) are added after the invoice discount and tax,
        // so they are refunded as-is.
        if (self::isFeeItem($item)) {
            return round($unit, 2);
        }

        // Invoice-level discount / tax apply to the non-fee items only (billing totals:
        // total = (subtotal - discount + tax) + fees). Scale by (subtotal - discount + tax) / subtotal,
        // with the subtotal taken from the non-fee item lines themselves.
        $invoice = $item->relationLoaded('invoice') ? $item->invoice : Invoice::find($item->invoice_id);
        if ($invoice) {
            $lines = $invoice->relationLoaded('items') ? $invoice->items : InvoiceItem::where('invoice_id', $invoice->id)->get();
            $itemsSubtotal = (float) $lines
                ->reject(fn ($line) => self::isFeeItem($line))
                ->sum('final_amount');
            $discount = (float) ($invoice->discount ?? 0);
            $tax = (float) ($invoice->tax ?? 0);
            if ($itemsSubtotal > 0 && ($discount != 0.0 || $tax != 0.0)) {
                $factor = ($itemsSubtotal - $discount + $tax) / $itemsSubtotal;
                $unit *= max(0, $factor);   // 0 when a 100% discount made it free: nothing to refund
            }
        }

        return round($unit, 2);
    }

    /**
     * Fee lines appended by billing after discount/tax (same rule as BillingController).
     */
    private static function isFeeItem(InvoiceItem $item): bool
    {
        $name = strtolower(trim((string) $item->name));

        return str_contains($name, 'biaya administrasi') || str_contains($name, 'biaya ongkir');
    }

    /**
     * Reduce the resep quantity, or soft-delete it when nothing is left, WITHOUT firing the
     * ResepFarmasi model events: those events rewrite / delete the matching invoice items and
     * recalculate the invoice total, but a retur must leave the sold invoice intact.
     */
    private function reduceResepWithoutTouchingInvoice(ResepFarmasi $resep, float $quantityReturned): void
    {
        $quantityField = $resep->racikan_ke ? 'bungkus' : 'jumlah';
        $remaining = max(0, (float) ($resep->{$quantityField} ?? 0) - $quantityReturned);

        if ($remaining <= 0) {
            $resep->deleteQuietly();
            return;
        }

        $resep->{$quantityField} = $remaining;
        $resep->total = max(0, ((float) ($resep->harga ?? 0) * $remaining) - (float) ($resep->diskon ?? 0));
        $resep->saveQuietly();
    }

    private function canApprove(): bool
    {
        $user = Auth::user();

        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Admin', 'Finance']);
    }

    /**
     * Quantity of an invoice item held by pending or approved returs.
     */
    private function heldQuantity($invoiceItemId): float
    {
        return (float) ReturPembelianItem::where('invoice_item_id', $invoiceItemId)
            ->whereHas('returPembelian', fn ($q) => $q->notRejected())
            ->sum('quantity_returned');
    }

    private function handleStockReturn($obatId, $quantity, $retur)
    {
        // For return, we need to add stock back
        // Resolve target gudang via GudangMapping for 'retur_pembelian'
        // Fallback to gudang_id = 1 when no mapping configured
        $gudangId = GudangMapping::getDefaultGudangId('retur_pembelian') ?? 1;

        // Back to the gudang + batch the invoice took the stok from (billing records ref_type
        // 'invoice_penjualan'); the retur gudang mapping is only the fallback without sale history
        $this->stokService->kembalikanStokInvoice(
            $obatId,
            $quantity,
            $retur->invoice_id,
            $gudangId,
            'retur_pembelian',
            $retur->id,
            "Retur Pembelian - {$retur->retur_number}"
        );
    }

    /**
     * Return the components of a racikan line. Billing cut each component's jumlah_racikan (total
     * for all bungkus), so a partial retur gives back the same share: jumlah_racikan * returned / sold.
     */
    private function handleRacikanStockReturn(InvoiceItem $invoiceItem, float $quantityReturned, $retur): void
    {
        $soldQty = (float) $invoiceItem->quantity;
        if ($soldQty <= 0) {
            return;
        }

        $components = $this->racikanComponents($invoiceItem);
        if ($components->isEmpty()) {
            throw new \Exception("Komponen racikan untuk item {$invoiceItem->name} tidak ditemukan, stok tidak bisa dikembalikan.");
        }

        foreach ($components as $resep) {
            if (!$resep->obat_id) {
                continue;
            }
            $componentSold = (float) $resep->jumlah_racikan > 0 ? (float) $resep->jumlah_racikan : $soldQty;
            $qty = round($componentSold * $quantityReturned / $soldQty, 4);
            if ($qty > 0) {
                $this->handleStockReturn($resep->obat_id, $qty, $retur);
            }
        }
    }

    /**
     * The resep rows of the racikan behind an invoice line. Billing creates one line per racikan_ke
     * of the visitation in order, so the n-th racikan line is the n-th racikan; bungkus and component
     * count must match, otherwise the single racikan that matches both is used.
     */
    private function racikanComponents(InvoiceItem $invoiceItem)
    {
        if ($invoiceItem->billable_id) {
            $resep = ResepFarmasi::withTrashed()->find($invoiceItem->billable_id);
            return $resep
                ? ResepFarmasi::withTrashed()->where('visitation_id', $resep->visitation_id)->where('racikan_ke', $resep->racikan_ke)->orderBy('id')->get()
                : collect();
        }

        $invoice = Invoice::find($invoiceItem->invoice_id);
        if (!$invoice || !$invoice->visitation_id) {
            return collect();
        }

        $groups = ResepFarmasi::where('visitation_id', $invoice->visitation_id)
            ->where('racikan_ke', '>', 0)
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($r) => (int) $r->racikan_ke)
            ->sortKeys()
            ->values();

        $lines = InvoiceItem::where('invoice_id', $invoiceItem->invoice_id)
            ->where('billable_type', 'App\Models\ERM\ResepFarmasi')
            ->whereNull('billable_id')
            ->orderBy('id')
            ->pluck('id')
            ->values();

        $componentCount = count(array_filter(preg_split('/\R/', (string) $invoiceItem->description), fn ($l) => trim($l) !== ''));
        $matches = function ($group) use ($invoiceItem, $componentCount) {
            return (float) $group->first()->bungkus === (float) $invoiceItem->quantity
                && ($componentCount === 0 || $group->count() === $componentCount);
        };

        $position = $lines->search($invoiceItem->id);
        if ($position !== false && $groups->count() === $lines->count() && $matches($groups[$position])) {
            return $groups[$position];
        }

        $candidates = $groups->filter($matches);
        return $candidates->count() === 1 ? $candidates->first() : collect();
    }

    public function show($id)
    {
        $retur = ReturPembelian::with(['invoice.visitation.pasien', 'items.invoiceItem', 'user', 'approver'])
            ->findOrFail($id);

        return response()->json($retur->toArray() + [
            'patient_name' => optional(optional(optional($retur->invoice)->visitation)->pasien)->nama,
            'can_approve' => $retur->isPending() && $this->canApprove(),
            'can_cancel' => $retur->status === ReturPembelian::STATUS_APPROVED && $this->canApprove(),
        ]);
    }

    /**
     * Print (PDF) view for retur pembelian
     */
    public function print($id)
    {
        $retur = ReturPembelian::with(['invoice.visitation.pasien', 'items', 'user'])->findOrFail($id);

        $pdf = Pdf::loadView('finance.retur-pembelian.pdf', compact('retur'))
            // Use thermal receipt-like paper settings similar to printNota
            ->setPaper([0, 0, 120, 1000]) // ~57mm width with dynamic height
            ->setOptions([
                'defaultFont' => 'helvetica',
                'fontHeightRatio' => 0.8,
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isFontSubsettingEnabled' => true,
                'dpi' => 203,
                'defaultMediaType' => 'print',
                'enable_javascript' => false,
                'no_background' => false,
                'margin_top' => 5,
                'margin_right' => 5,
                'margin_bottom' => 5,
                'margin_left' => 5,
            ]);

        return $pdf->stream('Retur-' . ($retur->retur_number ?? $retur->id) . '.pdf');
    }
}