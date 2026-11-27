<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeImage
{
    /**
     * SVG data URI, used for the preview in the dashboard.
     */
    public function svgDataUri(string $url): string
    {
        return $this->render($url, [
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'drawLightModules' => false,
        ]);
    }

    /**
     * Raw PNG bytes, large enough to be printed.
     */
    public function png(string $url): string
    {
        return $this->render($url, [
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
            'scale' => 20,
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function render(string $url, array $options): string
    {
        // Medium error correction survives a slightly damaged printed code.
        $options = new QROptions([...$options, 'eccLevel' => EccLevel::M]);

        return (new QRCode($options))->render($url);
    }
}
