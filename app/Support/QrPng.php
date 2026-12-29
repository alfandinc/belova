<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * QR codes drawn with GD on this server: no Imagick and no internet needed.
 */
class QrPng
{
    /** PNG as a data URI for <img src>; empty string when there is nothing to encode. */
    public static function dataUri(string $text, int $size = 280): string
    {
        if ($text === '') {
            return '';
        }
        ob_start();
        imagepng(self::image($text, $size));

        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    public static function image(string $text, int $size): \GdImage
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
}
