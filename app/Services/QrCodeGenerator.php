<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG generator (Byte mode, ECC Level M, Versions 1-10).
 */
class QrCodeGenerator
{
    /**
     * Version capacity & RS block definitions for ECC Level M (Versions 1-10).
     * Format: [totalDataBytes, eccPerBlock, [[blockCount, dataBytesPerBlock], ...]]
     */
    private const VERSION_SPECS = [
        1 => [16, 10, [[1, 16]]],
        2 => [28, 16, [[1, 28]]],
        3 => [44, 26, [[1, 44]]],
        4 => [64, 18, [[2, 32]]],
        5 => [86, 24, [[2, 43]]],
        6 => [108, 16, [[4, 27]]],
        7 => [124, 18, [[4, 31]]],
        8 => [154, 22, [[2, 38], [2, 39]]],
        9 => [182, 22, [[3, 36], [2, 37]]],
        10 => [216, 26, [[4, 43], [1, 44]]],
    ];

    private const ALIGNMENT_POSITIONS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Generate an inline SVG string for the given payload.
     */
    public static function toSvg(string $data, string $class = 'w-20 h-20'): string
    {
        $matrix = self::encode($data);
        $size = count($matrix);
        $quiet = 2;
        $viewSize = $size + ($quiet * 2);

        $paths = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $px = $x + $quiet;
                    $py = $y + $quiet;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);
        $escapedClass = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$viewSize} {$viewSize}\" class=\"{$escapedClass}\" shape-rendering=\"crispEdges\" role=\"img\" aria-label=\"QR Code\"><rect width=\"{$viewSize}\" height=\"{$viewSize}\" fill=\"#ffffff\"/><path d=\"{$d}\" fill=\"#0f172a\"/></svg>";
    }

    /**
     * Encode UTF-8 string into a 2D QR matrix (1 = dark, 0 = light).
     *
     * @return array<int, array<int, int>>
     */
    public static function encode(string $data): array
    {
        $bytes = array_values(unpack('C*', $data) ?: []);
        $byteLen = count($bytes);

        $version = self::selectVersion($byteLen);
        [$totalDataBytes, $eccPerBlock, $blockGroups] = self::VERSION_SPECS[$version];

        $dataCodewords = self::buildDataCodewords($bytes, $version, $totalDataBytes);
        $finalCodewords = self::interleaveWithEcc($dataCodewords, $eccPerBlock, $blockGroups);

        $size = ($version * 4) + 17;
        $matrix = array_fill(0, $size, array_fill(0, $size, -1));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFunctionPatterns($matrix, $isFunction, $version, $size);
        self::placeDataBits($matrix, $isFunction, $finalCodewords, $size);

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestMatrix = $matrix;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($matrix, $isFunction, $mask, $size);
            self::placeFormatInfo($candidate, $mask, $size);
            $score = self::calculatePenalty($candidate, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        // Ensure format info matches best mask
        self::placeFormatInfo($bestMatrix, $bestMask, $size);

        return $bestMatrix;
    }

    private static function selectVersion(int $byteLen): int
    {
        foreach (self::VERSION_SPECS as $ver => [$totalDataBytes]) {
            $headerBits = $ver <= 9 ? 12 : 20; // 4-bit mode + 8/16-bit length
            $maxBytes = intdiv(($totalDataBytes * 8) - $headerBits, 8);
            if ($byteLen <= $maxBytes) {
                return $ver;
            }
        }

        throw new InvalidArgumentException('Data terlalu panjang untuk QR Code (maksimal 213 byte).');
    }

    /**
     * @param  array<int, int>  $bytes
     * @return array<int, int>
     */
    private static function buildDataCodewords(array $bytes, int $version, int $totalDataBytes): array
    {
        $bits = [];

        // Mode indicator: Byte (0100)
        self::appendBits($bits, 0b0100, 4);

        // Character count indicator
        $countBits = $version <= 9 ? 8 : 16;
        self::appendBits($bits, count($bytes), $countBits);

        // Data bytes
        foreach ($bytes as $b) {
            self::appendBits($bits, $b, 8);
        }

        $totalBits = $totalDataBytes * 8;
        $terminatorLen = min(4, $totalBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $codewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $totalDataBytes) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    /**
     * @param  array<int, int>  $bits
     */
    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /**
     * @param  array<int, int>  $dataCodewords
     * @param  array<int, array{0: int, 1: int}>  $blockGroups
     * @return array<int, int>
     */
    private static function interleaveWithEcc(array $dataCodewords, int $eccPerBlock, array $blockGroups): array
    {
        $dataBlocks = [];
        $eccBlocks = [];
        $offset = 0;

        foreach ($blockGroups as [$count, $dataLen]) {
            for ($i = 0; $i < $count; $i++) {
                $block = array_slice($dataCodewords, $offset, $dataLen);
                $offset += $dataLen;
                $dataBlocks[] = $block;
                $eccBlocks[] = self::computeReedSolomonEcc($block, $eccPerBlock);
            }
        }

        $result = [];
        $maxDataLen = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $eccPerBlock; $i++) {
            foreach ($eccBlocks as $ecc) {
                $result[] = $ecc[$i];
            }
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function computeReedSolomonEcc(array $data, int $eccLen): array
    {
        [$exp, $log] = self::gfTables();

        // Build generator polynomial
        $gen = [1];
        for ($i = 0; $i < $eccLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                if ($coef !== 0) {
                    $next[$j + 1] ^= $exp[$log[$coef] + $log[$factor]];
                }
            }
            $gen = $next;
        }

        $rem = array_merge($data, array_fill(0, $eccLen, 0));
        $dataLen = count($data);

        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $rem[$i];
            if ($coef !== 0) {
                $logCoef = $log[$coef];
                for ($j = 0; $j < count($gen); $j++) {
                    if ($gen[$j] !== 0) {
                        $rem[$i + $j] ^= $exp[$logCoef + $log[$gen[$j]]];
                    }
                }
            }
        }

        return array_slice($rem, $dataLen);
    }

    /**
     * @return array{0: array<int, int>, 1: array<int, int>}
     */
    private static function gfTables(): array
    {
        static $tables = null;
        if ($tables !== null) {
            return $tables;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        $tables = [$exp, $log];

        return $tables;
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunction
     */
    private static function placeFunctionPatterns(array &$matrix, array &$isFunction, int $version, int $size): void
    {
        // Three 7x7 finder patterns + 1-module separators
        self::placeFinderPattern($matrix, $isFunction, 0, 0, $size);
        self::placeFinderPattern($matrix, $isFunction, $size - 7, 0, $size);
        self::placeFinderPattern($matrix, $isFunction, 0, $size - 7, $size);

        // Alignment patterns
        $positions = self::ALIGNMENT_POSITIONS[$version];
        foreach ($positions as $cy) {
            foreach ($positions as $cx) {
                if (($cx <= 8 && $cy <= 8) || ($cx >= $size - 9 && $cy <= 8) || ($cx <= 8 && $cy >= $size - 9)) {
                    continue;
                }
                self::placeAlignmentPattern($matrix, $isFunction, $cx, $cy);
            }
        }

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            if (! $isFunction[6][$i]) {
                $matrix[6][$i] = $bit;
                $isFunction[6][$i] = true;
            }
            if (! $isFunction[$i][6]) {
                $matrix[$i][6] = $bit;
                $isFunction[$i][6] = true;
            }
        }

        // Dark module
        $matrix[$size - 8][8] = 1;
        $isFunction[$size - 8][8] = true;

        // Reserve format information areas
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $isFunction[8][$i] = true;
                $isFunction[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }

        // Version information (Version >= 7)
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
            }
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = ($bits >> $i) & 1;
                $a = $size - 11 + ($i % 3);
                $b = intdiv($i, 3);
                $matrix[$a][$b] = $bit;
                $isFunction[$a][$b] = true;
                $matrix[$b][$a] = $bit;
                $isFunction[$b][$a] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunction
     */
    private static function placeFinderPattern(array &$matrix, array &$isFunction, int $startX, int $startY, int $size): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $startX + $dx;
                $y = $startY + $dy;
                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }
                $isDark = ($dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6)
                    && ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                $matrix[$y][$x] = $isDark ? 1 : 0;
                $isFunction[$y][$x] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunction
     */
    private static function placeAlignmentPattern(array &$matrix, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $matrix[$cy + $dy][$cx + $dx] = ($dist === 2 || $dist === 0) ? 1 : 0;
                $isFunction[$cy + $dy][$cx + $dx] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunction
     * @param  array<int, int>  $codewords
     */
    private static function placeDataBits(array &$matrix, array &$isFunction, array $codewords, int $size): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($vert = 0; $vert < $size; $vert++) {
                $y = $upward ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if (! $isFunction[$y][$x]) {
                        $bit = 0;
                        if ($bitIdx < $totalBits) {
                            $bit = ($codewords[intdiv($bitIdx, 8)] >> (7 - ($bitIdx % 8))) & 1;
                            $bitIdx++;
                        }
                        $matrix[$y][$x] = $bit;
                    }
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunction
     * @return array<int, array<int, int>>
     */
    private static function applyMask(array $matrix, array $isFunction, int $mask, int $size): array
    {
        $out = $matrix;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (! $isFunction[$y][$x]) {
                    $invert = match ($mask) {
                        0 => (($y + $x) % 2) === 0,
                        1 => ($y % 2) === 0,
                        2 => ($x % 3) === 0,
                        3 => (($y + $x) % 3) === 0,
                        4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                        5 => (($y * $x) % 2 + ($y * $x) % 3) === 0,
                        6 => ((($y * $x) % 2 + ($y * $x) % 3) % 2) === 0,
                        7 => ((($y + $x) % 2 + ($y * $x) % 3) % 2) === 0,
                        default => false,
                    };
                    if ($invert) {
                        $out[$y][$x] ^= 1;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     */
    private static function placeFormatInfo(array &$matrix, int $mask, int $size): void
    {
        // ECC M = 00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $matrix[8][$i] = ($bits >> $i) & 1;
        }
        $matrix[8][7] = ($bits >> 6) & 1;
        $matrix[8][8] = ($bits >> 7) & 1;
        $matrix[7][8] = ($bits >> 8) & 1;
        for ($i = 9; $i < 15; $i++) {
            $matrix[14 - $i][8] = ($bits >> $i) & 1;
        }

        for ($i = 0; $i < 8; $i++) {
            $matrix[$size - 1 - $i][8] = ($bits >> $i) & 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $matrix[8][$size - 15 + $i] = ($bits >> $i) & 1;
        }
    }

    /**
     * @param  array<int, array<int, int>>  $matrix
     */
    private static function calculatePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // N1: 5+ consecutive same-color modules in row/col
        for ($y = 0; $y < $size; $y++) {
            $runColor = $matrix[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($matrix[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $matrix[$y][$x];
                    $runLen = 1;
                }
            }
        }
        for ($x = 0; $x < $size; $x++) {
            $runColor = $matrix[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($matrix[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $matrix[$y][$x];
                    $runLen = 1;
                }
            }
        }

        // N2: 2x2 same-color blocks
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $matrix[$y][$x];
                if ($c === $matrix[$y][$x + 1] && $c === $matrix[$y + 1][$x] && $c === $matrix[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // N4: Dark module ratio
        $darkCount = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $darkCount++;
                }
            }
        }
        $total = $size * $size;
        $k = intdiv(abs(($darkCount * 20) - ($total * 10)), $total);
        $penalty += $k * 10;

        return $penalty;
    }
}
