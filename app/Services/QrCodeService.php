<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

/** Local QR generation — no external service, works offline. */
class QrCodeService
{
    public static function svgDataUri(string $data, int $size = 160): string
    {
        try {
            $result = Builder::create()
                ->writer(new SvgWriter())
                ->data($data)
                ->size($size)
                ->margin(8)
                ->build();

            return $result->getDataUri();
        } catch (\Throwable $e) {
            return '';
        }
    }
}
