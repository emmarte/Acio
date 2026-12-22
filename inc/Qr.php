<?php
declare(strict_types=1);

namespace Acio;

/**
 * Small QR code generator, so that the two-factor secret never leaves the server.
 * Versions 1 to 6, error correction level L, up to 134 bytes.
 */
final class Qr
{
    // Per version: data codewords, error correction codewords per block, blocks.
    private const array VERSIONS = [1 => [19, 7, 1], [34, 10, 1], [55, 15, 1], [80, 20, 1], [108, 26, 1], [136, 18, 2]];
    private const string FORMAT = '111011111000100'; // level L, mask 0

    private array $grid = [];
    private int $size;

    private function __construct(string $text)
    {
        $version = array_find_key(self::VERSIONS, fn(array $v) => strlen($text) + 2 <= $v[0])
            ?? throw new \LengthException('Text too long for this QR code.');
        $this->size = 17 + 4 * $version;
        $this->drawPatterns($version);
        $this->drawData($this->codewords($text, ...self::VERSIONS[$version]));
        $this->drawFormat();
    }

    public static function svg(string $text): string
    {
        $qr = new self($text);
        $path = '';
        foreach ($qr->grid as $row => $cells) {
            foreach ($cells as $column => $dark) {
                if ($dark) {
                    $path .= 'M' . $column + 4 . ' ' . $row + 4 . 'h1v1h-1z';
                }
            }
        }
        $side = $qr->size + 8;
        return "<svg class=\"qr\" viewBox=\"0 0 $side $side\" role=\"img\" aria-label=\"QR code\" shape-rendering=\"crispEdges\">"
            . "<path fill=\"#fff\" d=\"M0 0h{$side}v{$side}H0z\"/><path fill=\"#000\" d=\"$path\"/></svg>";
    }

    /** Data and error correction, already interleaved, as a string of bits. */
    private function codewords(string $text, int $capacity, int $correction, int $blocks): string
    {
        $bits = '0100' . sprintf('%08b', strlen($text));
        foreach (str_split($text) as $char) {
            $bits .= sprintf('%08b', ord($char));
        }
        $data = array_map(bindec(...), str_split($bits . '0000', 8));
        for ($pad = 0xEC; count($data) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }
        $data = array_chunk($data, intdiv($capacity, $blocks));
        $check = array_map(fn(array $block) => self::correction($block, $correction), $data);
        $out = '';
        foreach ([$data, $check] as $group) {
            for ($i = 0; $i < count($group[0]); $i++) {
                foreach ($group as $block) {
                    $out .= sprintf('%08b', $block[$i]);
                }
            }
        }
        return $out;
    }

    /** Reed-Solomon error correction codewords. */
    private static function correction(array $data, int $length): array
    {
        $generator = [1];
        for ($i = 0, $root = 1; $i < $length; $i++, $root = self::multiply($root, 2)) {
            $next = [...$generator, 0];
            foreach ($generator as $j => $factor) {
                $next[$j + 1] ^= self::multiply($factor, $root);
            }
            $generator = $next;
        }
        $rest = array_fill(0, $length, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rest);
            $rest[] = 0;
            foreach ($rest as $j => $_) {
                $rest[$j] ^= self::multiply($generator[$j + 1], $factor);
            }
        }
        return $rest;
    }

    private static function multiply(int $a, int $b): int
    {
        for ($product = 0; $b > 0; $b >>= 1) {
            if ($b & 1) {
                $product ^= $a;
            }
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11D;
            }
        }
        return $product;
    }

    private function drawPatterns(int $version): void
    {
        $this->grid = array_fill(0, $this->size, array_fill(0, $this->size, null));
        for ($i = 0; $i < $this->size; $i++) { // timing
            $this->grid[6][$i] = $this->grid[$i][6] = $i % 2 === 0;
        }
        foreach ([[3, 3], [3, $this->size - 4], [$this->size - 4, 3]] as [$row, $column]) { // finders
            $this->drawSquare($row, $column, 4, [0, 1, 3]);
        }
        if ($version > 1) { // alignment
            $this->drawSquare($this->size - 7, $this->size - 7, 2, [0, 2]);
        }
        $this->drawFormat();
    }

    /** Concentric squares; $dark lists the distances from the centre that are filled in. */
    private function drawSquare(int $row, int $column, int $radius, array $dark): void
    {
        for ($y = -$radius; $y <= $radius; $y++) {
            for ($x = -$radius; $x <= $radius; $x++) {
                if (isset($this->grid[$row + $y]) && array_key_exists($column + $x, $this->grid[$row + $y])) {
                    $this->grid[$row + $y][$column + $x] = in_array(max(abs($x), abs($y)), $dark, true);
                }
            }
        }
    }

    private function drawFormat(): void
    {
        $last = $this->size - 1;
        foreach (str_split(self::FORMAT) as $i => $bit) {
            $dark = $bit === '1';
            [$row, $column] = match (true) {
                $i < 6 => [8, $i],
                $i === 6 => [8, 7],
                $i === 7 => [8, 8],
                $i === 8 => [7, 8],
                default => [14 - $i, 8],
            };
            $this->grid[$row][$column] = $dark;
            [$row, $column] = $i < 7 ? [$last - $i, 8] : [8, $last - 14 + $i];
            $this->grid[$row][$column] = $dark;
        }
        $this->grid[$last - 7][8] = true;
    }

    /** Fills the free cells in zigzag, from the bottom right, with mask 0. */
    private function drawData(string $bits): void
    {
        $next = 0;
        $up = true;
        for ($right = $this->size - 1; $right > 0; $right -= 2, $up = !$up) {
            if ($right === 6) {
                $right--;
            }
            for ($i = 0; $i < $this->size; $i++) {
                $row = $up ? $this->size - 1 - $i : $i;
                foreach ([$right, $right - 1] as $column) {
                    if ($this->grid[$row][$column] === null) {
                        $this->grid[$row][$column] = (($bits[$next++] ?? '0') === '1') !== (($row + $column) % 2 === 0);
                    }
                }
            }
        }
    }
}
