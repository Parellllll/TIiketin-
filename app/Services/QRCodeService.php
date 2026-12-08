<?php

namespace App\Services;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QRCodeService
{
    /**
     * Menghasilkan QR Code base64 PNG data URI (kompatibel di browser maupun Dompdf).
     */
    public function generatePngDataUri(string $payload, int $scale = 6): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64'    => true,
            'scale'           => $scale,
            'quietzoneSize'   => 2,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * Menghasilkan QR Code base64 SVG data URI (tajam untuk tampilan layar).
     */
    public function generateSvgDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64'    => true,
            'quietzoneSize'   => 2,
        ]);

        return (new QRCode($options))->render($payload);
    }
}
