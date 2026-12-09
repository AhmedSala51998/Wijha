<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

/** A dependency-free QR Code Model 2 encoder for byte-mode URLs (error correction L). */
#[Scoped]
final class InvoiceQrSvgService
{
    private const BLOCKS = [
        1 => [19, 7],
        2 => [34, 10],
        3 => [55, 15],
        4 => [80, 20],
        5 => [108, 26],
    ];

    public function svg(string $value): string
    {
        $bytes = array_values(unpack('C*', $value) ?: []);
        $version = 0;
        foreach (self::BLOCKS as $candidate => [$dataBytes]) {
            if (strlen($value) <= $dataBytes - 2) {
                $version = $candidate;
                break;
            }
        }
        if ($version === 0) {
            throw new \LengthException('Invoice verification URL is too long for the QR encoder.');
        }

        [$dataCount, $eccCount] = self::BLOCKS[$version];
        $bits = [0, 1, 0, 0];
        self::appendBits($bits, count($bytes), 8);
        foreach ($bytes as $byte) {
            self::appendBits($bits, $byte, 8);
        }
        $capacity = $dataCount * 8;
        for ($i = 0, $limit = min(4, $capacity - count($bits)); $i < $limit; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $data = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $data[] = $byte;
        }
        for ($pad = 0xEC; count($data) < $dataCount; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }
        $codewords = array_merge($data, self::errorCorrection($data, $eccCount));
        $matrix = self::matrix($version, $codewords);

        $size = count($matrix);
        $path = '';
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M'.($x + 4).' '.($y + 4).'h1v1h-1z';
                }
            }
        }
        $dimension = $size + 8;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$dimension.' '.$dimension.'" '
            .'role="img" aria-label="QR code"><path fill="#fff" d="M0 0h'.$dimension.'v'.$dimension.'H0z"/>'
            .'<path fill="#092f45" shape-rendering="crispEdges" d="'.$path.'"/></svg>';
    }

    /** Render the same QR matrix as PNG for email clients that block SVG images. */
    public function png(string $value, int $scale = 8): string
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagepng')) {
            throw new \RuntimeException('The GD extension is required to render the invoice QR image.');
        }
        $svg = $this->svg($value);
        if (! preg_match('/viewBox="0 0 (\d+) (\d+)"/', $svg, $viewBox)
            || ! preg_match('/<path fill="#092f45"[^>]* d="([^"]+)"/', $svg, $pathMatch)) {
            throw new \RuntimeException('Could not read the generated invoice QR image.');
        }
        $width = (int) $viewBox[1];
        $height = (int) $viewBox[2];
        $image = imagecreatetruecolor($width * $scale, $height * $scale);
        if ($image === false) {
            throw new \RuntimeException('Could not allocate the invoice QR image.');
        }
        $white = imagecolorallocate($image, 255, 255, 255);
        $dark = imagecolorallocate($image, 9, 47, 69);
        imagefill($image, 0, 0, $white);
        preg_match_all('/M(\d+) (\d+)h1v1h-1z/', $pathMatch[1], $modules, PREG_SET_ORDER);
        foreach ($modules as $module) {
            $x = (int) $module[1] * $scale;
            $y = (int) $module[2] * $scale;
            imagefilledrectangle($image, $x, $y, $x + $scale - 1, $y + $scale - 1, $dark);
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        if (! is_string($png) || $png === '') {
            throw new \RuntimeException('Could not encode the invoice QR image.');
        }

        return $png;
    }

    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    private static function multiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private static function errorCorrection(array $data, int $degree): array
    {
        $generator = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $generator[] = 0;
            for ($j = count($generator) - 1; $j > 0; $j--) {
                $generator[$j] ^= self::multiply($generator[$j - 1], $root);
            }
            $root = self::multiply($root, 2);
        }
        $remainder = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $remainder[$i] ^= self::multiply($generator[$i + 1], $factor);
            }
        }

        return $remainder;
    }

    private static function matrix(int $version, array $codewords): array
    {
        $size = 17 + 4 * $version;
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        self::finder($matrix, 0, 0);
        self::finder($matrix, $size - 7, 0);
        self::finder($matrix, 0, $size - 7);
        if ($version >= 2) {
            $alignment = $size - 7;
            self::alignment($matrix, $alignment, $alignment);
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $matrix[6][$i] = $i % 2 === 0;
            $matrix[$i][6] = $i % 2 === 0;
        }
        self::format($matrix, 0);

        $dataBits = [];
        foreach ($codewords as $codeword) {
            self::appendBits($dataBits, $codeword, 8);
        }
        $bit = 0;
        $upward = true;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right--;
            }
            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? $size - 1 - $step : $step;
                for ($offset = 0; $offset < 2; $offset++) {
                    $x = $right - $offset;
                    if ($matrix[$y][$x] !== null) {
                        continue;
                    }
                    $dark = ($dataBits[$bit] ?? 0) === 1;
                    if (($x + $y) % 2 === 0) {
                        $dark = ! $dark;
                    }
                    $matrix[$y][$x] = $dark;
                    $bit++;
                }
            }
            $upward = ! $upward;
        }
        self::format($matrix, 0);

        return $matrix;
    }

    private static function finder(array &$matrix, int $left, int $top): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $left + $dx;
                $y = $top + $dy;
                if ($y < 0 || $y >= count($matrix) || $x < 0 || $x >= count($matrix)) {
                    continue;
                }
                $distance = max(abs($dx - 3), abs($dy - 3));
                $matrix[$y][$x] = $distance !== 2 && $distance !== 4;
            }
        }
    }

    private static function alignment(array &$matrix, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $matrix[$cy + $dy][$cx + $dx] = max(abs($dx), abs($dy)) !== 1;
            }
        }
    }

    private static function format(array &$matrix, int $mask): void
    {
        $size = count($matrix);
        $data = (1 << 3) | $mask;
        $remainder = $data << 10;
        for ($bit = 14; $bit >= 10; $bit--) {
            if ((($remainder >> $bit) & 1) !== 0) {
                $remainder ^= 0x537 << ($bit - 10);
            }
        }
        $format = (($data << 10) | $remainder) ^ 0x5412;
        for ($i = 0; $i <= 5; $i++) {
            $matrix[$i][8] = (($format >> $i) & 1) !== 0;
        }
        $matrix[7][8] = (($format >> 6) & 1) !== 0;
        $matrix[8][8] = (($format >> 7) & 1) !== 0;
        $matrix[8][7] = (($format >> 8) & 1) !== 0;
        for ($i = 9; $i < 15; $i++) {
            $matrix[8][14 - $i] = (($format >> $i) & 1) !== 0;
        }
        for ($i = 0; $i < 8; $i++) {
            $matrix[8][$size - 1 - $i] = (($format >> $i) & 1) !== 0;
        }
        for ($i = 8; $i < 15; $i++) {
            $matrix[$size - 15 + $i][8] = (($format >> $i) & 1) !== 0;
        }
        $matrix[$size - 8][8] = true;
    }
}
