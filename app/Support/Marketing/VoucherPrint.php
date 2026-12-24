<?php

namespace App\Support\Marketing;

use App\Models\Marketing\Promo;
use App\Models\Marketing\PromoVoucher;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Storage;

/**
 * The e-voucher of a promo code: the uploaded picture on the left, code + QR + validity on the right.
 * One picture per code to send, or an A4 PDF to print and cut.
 */
class VoucherPrint
{
    public const DISK = 'public';

    /** Picture area in px; also the size asked for in the form. */
    public const ART_W = 1250;
    public const ART_H = 600;
    private const STUB_W = 550;

    private const PER_HALAMAN = 4;

    public static function png(PromoVoucher $v): string
    {
        $promo = $v->promo;
        $im = imagecreatetruecolor(self::ART_W + self::STUB_W, self::ART_H);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        $art = self::art($promo);
        imagecopy($im, $art, 0, 0, 0, 0, self::ART_W, self::ART_H);

        $ink = imagecolorallocate($im, 33, 37, 41);
        $grey = imagecolorallocate($im, 90, 98, 104);
        $qr = self::qrImage($v->kode, 330);
        $cx = self::ART_W + intdiv(self::STUB_W, 2);
        imagecopy($im, $qr, $cx - intdiv(imagesx($qr), 2), 20, 0, 0, imagesx($qr), imagesy($qr));
        for ($y = 0; $y < self::ART_H; $y += 24) {
            imagefilledrectangle($im, self::ART_W, $y, self::ART_W + 1, $y + 12, $grey);
        }
        $y = 360;
        $y = self::text($im, [$v->kode], 34, true, $cx, $y, $ink, self::STUB_W - 60) + 16;
        $y = self::text($im, [self::masaBerlaku($promo)], 17, false, $cx, $y, $ink, self::STUB_W - 50) + 10;
        self::text($im, self::wrap(self::ketentuan($promo, $v), 15, self::STUB_W - 60, 4), 15, false, $cx, $y, $grey, self::STUB_W - 50);

        return self::bytes($im);
    }

    /** @param iterable<PromoVoucher> $vouchers */
    public static function pdf(Promo $promo, iterable $vouchers): string
    {
        // mPDF embeds one copy of the picture, however many vouchers use it
        $art = tempnam(sys_get_temp_dir(), 'voucher') . '.jpg';
        imagejpeg(self::art($promo), $art, 88);
        try {
            $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'margin_left' => 13, 'margin_right' => 13, 'margin_top' => 12, 'margin_bottom' => 8]);
            $mpdf->SetTitle('Voucher ' . $promo->name);
            $mpdf->WriteHTML('<style>
                table.v { width: 184mm; border-collapse: collapse; margin-bottom: 4mm; }
                td { padding: 0; border: 0.2mm dashed #999; }
                td.s { width: 56mm; padding: 0 2mm; text-align: center; vertical-align: middle; font-family: dejavusans; color: #212529; }
                .k { font-size: 12pt; font-weight: bold; } .b { font-size: 6.5pt; } .t { font-size: 6pt; color: #5a6268; }
            </style>', \Mpdf\HTMLParserMode::HEADER_CSS);

            $berlaku = e(self::masaBerlaku($promo));
            foreach (collect($vouchers)->values()->chunk(self::PER_HALAMAN) as $i => $page) {
                if ($i > 0) {
                    $mpdf->AddPage();
                }
                $html = '';
                foreach ($page as $v) {
                    $qr = base64_encode(self::bytes(self::qrImage($v->kode, 200)));
                    $kode = e($v->kode);
                    $ketentuan = e(self::ketentuan($promo, $v));
                    $html .= '<table class="v" autosize="1"><tr><td style="width:128mm"><img src="' . $art . '" style="width:128mm;height:61.4mm"></td>'
                        . '<td class="s"><img src="data:image/png;base64,' . $qr . '" style="width:28mm;height:28mm"><br>'
                        . '<span class="k" style="font-size:' . (strlen($kode) > 13 ? 10 : 12) . 'pt">' . $kode . '</span><br><span class="b">' . $berlaku . '</span><br><span class="t">' . $ketentuan . '</span></td></tr></table>';
                }
                $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);
            }

            return $mpdf->Output('', 'S');
        } finally {
            @unlink($art);
            @unlink(substr($art, 0, -4));
        }
    }

    private static function masaBerlaku(Promo $promo): string
    {
        $akhir = $promo->end_date?->translatedFormat('j F Y');
        if ($promo->start_date && $promo->end_date && !$promo->start_date->isSameDay($promo->end_date)) {
            return 'Berlaku ' . $promo->start_date->translatedFormat($promo->start_date->isSameYear($promo->end_date) ? 'j F' : 'j F Y') . ' - ' . $akhir;
        }

        return 'Berlaku ' . ($promo->start_date ? '' : 'sampai ') . $akhir;
    }

    private static function ketentuan(Promo $promo, PromoVoucher $v): string
    {
        return $promo->potonganLabel() . ($v->isBersama() ? '. 1 kali per pasien, selama kuota masih ada.' : '. Untuk 1 kali pakai.');
    }

    /** The uploaded picture, whole, on a background of its own corner color; without one a plain card with the promo name. */
    private static function art(Promo $promo): \GdImage
    {
        $im = imagecreatetruecolor(self::ART_W, self::ART_H);
        $src = null;
        if ($promo->voucher_image && Storage::disk(self::DISK)->exists($promo->voucher_image)) {
            $src = @imagecreatefromstring(Storage::disk(self::DISK)->get($promo->voucher_image)) ?: null;
        }
        if ($src) {
            $c = imagecolorsforindex($src, imagecolorat($src, 0, 0));
            $clear = $c['alpha'] > 60;
            imagefill($im, 0, 0, imagecolorallocate($im, $clear ? 255 : $c['red'], $clear ? 255 : $c['green'], $clear ? 255 : $c['blue']));
            $scale = min(self::ART_W / imagesx($src), self::ART_H / imagesy($src));
            $w = max(1, (int) round(imagesx($src) * $scale));
            $h = max(1, (int) round(imagesy($src) * $scale));
            imagecopyresampled($im, $src, intdiv(self::ART_W - $w, 2), intdiv(self::ART_H - $h, 2), 0, 0, $w, $h, imagesx($src), imagesy($src));

            return $im;
        }

        imagefill($im, 0, 0, imagecolorallocate($im, 238, 243, 249));
        $ink = imagecolorallocate($im, 23, 52, 84);
        $lines = self::wrap($promo->name, 50, self::ART_W - 160, 3);
        $y = intdiv(self::ART_H - count($lines) * 80 - 60, 2);
        $y = self::text($im, $lines, 50, true, intdiv(self::ART_W, 2), $y, $ink, self::ART_W - 120) + 24;
        self::text($im, self::wrap($promo->potonganLabel(), 26, self::ART_W - 160, 2), 26, false, intdiv(self::ART_W, 2), $y, $ink, self::ART_W - 120);

        return $im;
    }

    private static function qrImage(string $text, int $size): \GdImage
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $n = $matrix->getWidth();
        $cell = max(1, intdiv($size, $n + 4));   // 2 modules of white around it
        $side = $cell * ($n + 4);
        $im = imagecreate($side, $side);
        imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    imagefilledrectangle($im, ($x + 2) * $cell, ($y + 2) * $cell, ($x + 3) * $cell - 1, ($y + 3) * $cell - 1, $black);
                }
            }
        }

        return $im;
    }

    private static function font(bool $bold): string
    {
        return base_path('vendor/mpdf/mpdf/ttfonts/DejaVuSans' . ($bold ? '-Bold' : '') . '.ttf');
    }

    private static function width(string $text, float $size, bool $bold): int
    {
        $b = imagettfbbox($size, 0, self::font($bold), $text);

        return $b[2] - $b[0];
    }

    /** @return string[] at most $max lines, the last one cut with … */
    private static function wrap(string $text, float $size, int $width, int $max): array
    {
        $lines = [''];
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $try = trim(end($lines) . ' ' . $word);
            if (end($lines) !== '' && self::width($try, $size, true) > $width) {
                $lines[] = $word;
            } else {
                $lines[count($lines) - 1] = $try;
            }
        }
        if (count($lines) > $max) {
            $lines = array_slice($lines, 0, $max);
            $lines[$max - 1] .= '…';
        }

        return $lines;
    }

    /** Centered lines from top $y, each made smaller until it fits. @return int the y below them */
    private static function text(\GdImage $im, array $lines, float $size, bool $bold, int $cx, int $y, int $color, int $width): int
    {
        foreach ($lines as $line) {
            $s = $size;
            while ($s > 8 && self::width($line, $s, $bold) > $width) {
                $s -= 1;
            }
            $y += (int) round($size * 1.33);
            imagettftext($im, $s, 0, $cx - intdiv(self::width($line, $s, $bold), 2), $y, $color, self::font($bold), $line);
            $y += (int) round($size * 0.35);
        }

        return $y;
    }

    private static function bytes(\GdImage $im): string
    {
        ob_start();
        imagepng($im);

        return ob_get_clean();
    }
}
