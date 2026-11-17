<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Minimal QR Code (ISO/IEC 18004) encoder — byte mode, error-correction level M, versions 1–10 (up to 213 bytes,
 * far more than an otpauth:// URI needs). Written in-house because the project takes no third-party dependencies and
 * a 2FA secret must never be handed to an online QR service. Output is a boolean module matrix; toSvgPath() turns it
 * into a single SVG path so the browser can render it without innerHTML.
 */
final class QrCode
{
    /** [total data codewords, EC codewords per block, [[block count, data codewords per block], ...]] for level M. */
    private const VERSIONS = [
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

    private const ALIGNMENT = [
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

    /** @var array<int,int> GF(256) exp table, polynomial 0x11D (doubled so no modulo is needed on multiply). */
    private static array $exp = [];

    /** @var array<int,int> */
    private static array $log = [];

    /**
     * @return list<list<bool>> matrix[row][col], true = dark module
     *
     * @throws \InvalidArgumentException when the payload does not fit in version 10
     */
    public static function encode(string $data): array
    {
        $length = strlen($data);
        $version = 0;
        foreach (self::VERSIONS as $v => [$dataCodewords]) {
            $countBits = $v < 10 ? 8 : 16;
            if (4 + $countBits + 8 * $length <= 8 * $dataCodewords) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            throw new \InvalidArgumentException('Data too long for the QR encoder.');
        }

        $codewords = self::buildCodewords($data, $version);
        $size = 17 + 4 * $version;

        [$modules, $reserved] = self::functionPatterns($version, $size);
        self::placeData($modules, $reserved, $codewords, $size, $version);

        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;
        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($modules, $reserved, $mask, $size);
            self::placeFormat($candidate, $mask, $size);
            $penalty = self::penalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix;
    }

    /**
     * @param list<list<bool>> $matrix
     *
     * @return array{size:int, path:string} viewBox is "0 0 size size" (quiet zone included)
     */
    public static function toSvgPath(array $matrix, int $quietZone = 4): array
    {
        $n = count($matrix);
        $path = '';
        for ($y = 0; $y < $n; $y++) {
            $x = 0;
            while ($x < $n) {
                if (!$matrix[$y][$x]) {
                    $x++;

                    continue;
                }
                $start = $x;
                while ($x < $n && $matrix[$y][$x]) {
                    $x++;
                }
                $path .= 'M' . ($start + $quietZone) . ' ' . ($y + $quietZone) . 'h' . ($x - $start) . 'v1h-' . ($x - $start) . 'z';
            }
        }

        return ['size' => $n + 2 * $quietZone, 'path' => $path];
    }

    /**
     * @return array{size:int, path:string}
     */
    public static function svg(string $data): array
    {
        return self::toSvgPath(self::encode($data));
    }

    /**
     * @return list<int>
     */
    private static function buildCodewords(string $data, int $version): array
    {
        [$totalData, $ecPerBlock, $groups] = self::VERSIONS[$version];

        $bits = '0100' . str_pad(decbin(strlen($data)), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $capacityBits = $totalData * 8;
        $bits .= str_repeat('0', min(4, $capacityBits - strlen($bits)));
        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - strlen($bits) % 8);
        }

        $bytes = [];
        foreach (str_split($bits, 8) as $byte) {
            $bytes[] = (int) bindec($byte);
        }
        for ($pad = 0; count($bytes) < $totalData; $pad++) {
            $bytes[] = $pad % 2 === 0 ? 0xEC : 0x11;
        }

        $dataBlocks = [];
        $offset = 0;
        foreach ($groups as [$count, $perBlock]) {
            for ($i = 0; $i < $count; $i++) {
                $dataBlocks[] = array_slice($bytes, $offset, $perBlock);
                $offset += $perBlock;
            }
        }

        $ecBlocks = [];
        foreach ($dataBlocks as $block) {
            $ecBlocks[] = self::reedSolomon($block, $ecPerBlock);
        }

        $result = [];
        $maxData = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    private static function initGalois(): void
    {
        if (self::$exp !== []) {
            return;
        }
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$exp[$i] = $x;
            self::$log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$exp[$i] = self::$exp[$i - 255];
        }
    }

    /**
     * @param list<int> $data
     *
     * @return list<int>
     */
    private static function reedSolomon(array $data, int $ecCount): array
    {
        self::initGalois();

        $generator = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= $coef === 0 ? 0 : self::$exp[self::$log[$coef] + $i];
            }
            $generator = $next;
        }

        $remainder = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLength = count($data);
        for ($i = 0; $i < $dataLength; $i++) {
            $factor = $remainder[$i];
            if ($factor === 0) {
                continue;
            }
            foreach ($generator as $j => $coef) {
                if ($coef !== 0) {
                    $remainder[$i + $j] ^= self::$exp[self::$log[$coef] + self::$log[$factor]];
                }
            }
        }

        return array_slice($remainder, $dataLength);
    }

    /**
     * @return array{0:list<list<bool>>, 1:list<list<bool>>} [modules, reserved]
     */
    private static function functionPatterns(int $version, int $size): array
    {
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $set = static function (int $r, int $c, bool $dark) use (&$modules, &$reserved, $size): void {
            if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
                $modules[$r][$c] = $dark;
                $reserved[$r][$c] = true;
            }
        };

        // Finder patterns + separators.
        foreach ([[0, 0], [0, $size - 7], [$size - 7, 0]] as [$top, $left]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $inside = $dy >= 0 && $dy <= 6 && $dx >= 0 && $dx <= 6;
                    $dark = $inside && ($dy === 0 || $dy === 6 || $dx === 0 || $dx === 6
                        || ($dy >= 2 && $dy <= 4 && $dx >= 2 && $dx <= 4));
                    $set($top + $dy, $left + $dx, $dark);
                }
            }
        }

        // Reserve the format-information areas first (real bits are written per mask); the timing patterns below
        // then overwrite the two modules (6,8) and (8,6) that belong to timing, not to the format information.
        for ($i = 0; $i < 9; $i++) {
            $set(8, $i, false);
            $set($i, 8, false);
        }
        for ($i = 0; $i < 8; $i++) {
            $set(8, $size - 1 - $i, false);
            $set($size - 1 - $i, 8, false);
        }

        // Timing patterns.
        for ($i = 8; $i < $size - 8; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }

        // Dark module (always set, sits next to the bottom-left finder pattern).
        $set($size - 8, 8, true);

        // Alignment patterns (skipped where they would overlap a finder pattern).
        $positions = self::ALIGNMENT[$version];
        $last = count($positions) - 1;
        foreach ($positions as $i => $cy) {
            foreach ($positions as $j => $cx) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $set($cy + $dy, $cx + $dx, max(abs($dy), abs($dx)) !== 1);
                    }
                }
            }
        }

        // Version information (versions 7+).
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $info = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($info >> $i) & 1) === 1;
                $a = $size - 11 + $i % 3;
                $b = intdiv($i, 3);
                $set($b, $a, $bit);
                $set($a, $b, $bit);
            }
        }

        return [$modules, $reserved];
    }

    /**
     * @param list<list<bool>> $modules
     * @param list<list<bool>> $reserved
     * @param list<int>        $codewords
     */
    private static function placeData(array &$modules, array $reserved, array $codewords, int $size, int $version): void
    {
        $bits = [];
        foreach ($codewords as $cw) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = (($cw >> $i) & 1) === 1;
            }
        }
        $remainder = $version === 1 ? 0 : ($version <= 6 ? 7 : 0);
        for ($i = 0; $i < $remainder; $i++) {
            $bits[] = false;
        }

        $index = 0;
        $total = count($bits);
        $upward = true;
        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? $size - 1 - $step : $step;
                for ($k = 0; $k < 2; $k++) {
                    $c = $col - $k;
                    if (!$reserved[$row][$c] && $index < $total) {
                        $modules[$row][$c] = $bits[$index++];
                    }
                }
            }
            $upward = !$upward;
        }
    }

    /**
     * @param list<list<bool>> $modules
     * @param list<list<bool>> $reserved
     *
     * @return list<list<bool>>
     */
    private static function applyMask(array $modules, array $reserved, int $mask, int $size): array
    {
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($reserved[$r][$c]) {
                    continue;
                }
                $flip = match ($mask) {
                    0 => ($r + $c) % 2 === 0,
                    1 => $r % 2 === 0,
                    2 => $c % 3 === 0,
                    3 => ($r + $c) % 3 === 0,
                    4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
                    5 => ($r * $c) % 2 + ($r * $c) % 3 === 0,
                    6 => (($r * $c) % 2 + ($r * $c) % 3) % 2 === 0,
                    default => (($r + $c) % 2 + ($r * $c) % 3) % 2 === 0,
                };
                if ($flip) {
                    $modules[$r][$c] = !$modules[$r][$c];
                }
            }
        }

        return $modules;
    }

    /**
     * @param list<list<bool>> $modules
     */
    private static function placeFormat(array &$modules, int $mask, int $size): void
    {
        // Error-correction level M = 0b00.
        $data = (0 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = $bit($i);
        }
        $modules[7][8] = $bit(6);
        $modules[8][8] = $bit(7);
        $modules[8][7] = $bit(8);
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = $bit($i);
        }
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = $bit($i);
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = $bit($i);
        }
        $modules[$size - 8][8] = true;
    }

    /**
     * @param list<list<bool>> $m
     */
    private static function penalty(array $m, int $size): int
    {
        $score = 0;

        // N1: runs of 5+ same-colour modules, rows then columns.
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $size; $a++) {
                $run = 1;
                for ($b = 1; $b < $size; $b++) {
                    $cur = $pass === 0 ? $m[$a][$b] : $m[$b][$a];
                    $prev = $pass === 0 ? $m[$a][$b - 1] : $m[$b - 1][$a];
                    if ($cur === $prev) {
                        $run++;
                        if ($run === 5) {
                            $score += 3;
                        } elseif ($run > 5) {
                            $score++;
                        }
                    } else {
                        $run = 1;
                    }
                }
            }
        }

        // N2: 2x2 blocks of one colour.
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                if ($m[$r][$c] === $m[$r][$c + 1] && $m[$r][$c] === $m[$r + 1][$c] && $m[$r][$c] === $m[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }

        // N3: finder-like 1:1:3:1:1 patterns with a 4-module light border.
        $patternA = [true, false, true, true, true, false, true, false, false, false, false];
        $patternB = [false, false, false, false, true, false, true, true, true, false, true];
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $size; $a++) {
                for ($b = 0; $b <= $size - 11; $b++) {
                    $matchA = true;
                    $matchB = true;
                    for ($k = 0; $k < 11; $k++) {
                        $v = $pass === 0 ? $m[$a][$b + $k] : $m[$b + $k][$a];
                        if ($v !== $patternA[$k]) {
                            $matchA = false;
                        }
                        if ($v !== $patternB[$k]) {
                            $matchB = false;
                        }
                    }
                    if ($matchA) {
                        $score += 40;
                    }
                    if ($matchB) {
                        $score += 40;
                    }
                }
            }
        }

        // N4: dark/light balance.
        $dark = 0;
        foreach ($m as $row) {
            foreach ($row as $cell) {
                if ($cell) {
                    $dark++;
                }
            }
        }
        $percent = ($dark * 100) / ($size * $size);
        $score += (int) floor(abs($percent - 50) / 5) * 10;

        return $score;
    }
}
