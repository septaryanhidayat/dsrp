<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Pure-PHP ISO/IEC 18004 QR Code Generator (Byte Mode, ECC Level M, Versions 1-10).
 * Generates offline PNG (via ext-gd) and SVG data URIs for DomPDF & Web views.
 */
class QrCodeGenerator
{
    /**
     * ISO/IEC 18004 Table 9 parameters for ECC Level M (Versions 1..10).
     * [totalCodewords, ecCodewordsPerBlock, numBlocksGroup1, dataCodewordsGroup1, numBlocksGroup2, dataCodewordsGroup2, alignmentCenters]
     *
     * @var array<int, array{0:int, 1:int, 2:int, 3:int, 4:int, 5:int, 6:array<int,int>}>
     */
    private const VERSION_TABLE_M = [
        1 => [26, 10, 1, 16, 0, 0, []],
        2 => [44, 16, 1, 28, 0, 0, [6, 18]],
        3 => [70, 26, 1, 44, 0, 0, [6, 22]],
        4 => [100, 18, 2, 32, 0, 0, [6, 26]],
        5 => [134, 24, 2, 43, 0, 0, [6, 30]],
        6 => [172, 16, 4, 27, 0, 0, [6, 34]],
        7 => [196, 18, 4, 31, 0, 0, [6, 22, 38]],
        8 => [242, 22, 2, 38, 2, 39, [6, 24, 42]],
        9 => [292, 22, 3, 36, 2, 37, [6, 26, 46]],
        10 => [346, 26, 4, 43, 1, 44, [6, 28, 50]],
    ];

    /**
     * Encode text into a boolean QR matrix (true = dark module, false = light module).
     *
     * @return array<int, array<int, bool>>
     */
    public static function encodeMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $byteLen = count($bytes);

        $version = self::selectVersion($byteLen);
        [$totalCodewords, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $alignCoords] = self::VERSION_TABLE_M[$version];
        $dataCapacityBytes = ($g1Blocks * $g1Data) + ($g2Blocks * $g2Data);

        // 1. Build Byte-mode bit stream (Mode 0100 + char count + bytes + terminator + pad bytes 0xEC/0x11)
        $bits = [];
        self::appendBits($bits, 0b0100, 4);
        self::appendBits($bits, $byteLen, $version >= 10 ? 16 : 8);
        foreach ($bytes as $b) {
            self::appendBits($bits, $b, 8);
        }

        $capacityBits = $dataCapacityBytes * 8;
        $terminatorLen = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        $mod8 = count($bits) % 8;
        if ($mod8 !== 0) {
            self::appendBits($bits, 0, 8 - $mod8);
        }

        $padToggle = 0;
        while (count($bits) < $capacityBits) {
            self::appendBits($bits, $padToggle % 2 === 0 ? 0xEC : 0x11, 8);
            $padToggle++;
        }

        $dataCodewords = [];
        for ($i = 0; $i < $capacityBits; $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $val;
        }

        // 2. Split into blocks, compute Reed-Solomon EC codewords, and interleave
        $rsDivisor = self::reedSolomonComputeDivisor($ecPerBlock);
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::reedSolomonComputeRemainder($block, $rsDivisor);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::reedSolomonComputeRemainder($block, $rsDivisor);
        }

        $interleaved = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$i])) {
                    $interleaved[] = $blk[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $blk) {
                $interleaved[] = $blk[$i];
            }
        }

        // Fallback sanity check
        if (count($interleaved) !== $totalCodewords) {
            throw new InvalidArgumentException('QR codeword count mismatch.');
        }

        // 3. Initialize matrix & function module mask
        $size = ($version * 4) + 17;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFunctionPatterns($version, $size, $alignCoords, $modules, $isFunction);
        self::drawCodewords($size, $interleaved, $modules, $isFunction);

        // 4. Evaluate all 8 masks & pick lowest ISO penalty score
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $modules;
            self::applyMask($size, $mask, $candidate, $isFunction);
            self::drawFormatBits($size, $mask, $candidate);
            $penalty = self::computePenaltyScore($size, $candidate);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        self::drawFormatBits($size, $bestMask, $bestMatrix);

        return $bestMatrix;
    }

    /**
     * Render QR code as a crisp PNG data URI (with SVG fallback if ext-gd is unavailable).
     */
    public static function toDataUri(
        string $text,
        int $modulePx = 4,
        int $quietZone = 3,
        array $darkRgb = [20, 77, 23]
    ): string {
        if (function_exists('imagecreate')) {
            return self::toPngDataUri($text, $modulePx, $quietZone, $darkRgb);
        }

        $hex = sprintf('#%02x%02x%02x', $darkRgb[0], $darkRgb[1], $darkRgb[2]);

        return self::toSvgDataUri($text, $modulePx, $quietZone, $hex);
    }

    /**
     * @param array{0:int, 1:int, 2:int} $darkRgb
     */
    public static function toPngDataUri(
        string $text,
        int $modulePx = 4,
        int $quietZone = 3,
        array $darkRgb = [20, 77, 23]
    ): string {
        $matrix = self::encodeMatrix($text);
        $size = count($matrix);
        $scale = max(2, $modulePx);
        $margin = max(1, $quietZone);
        $imgPx = ($size + ($margin * 2)) * $scale;

        $im = imagecreate($imgPx, $imgPx);
        imagecolorallocate($im, 255, 255, 255); // Background (palette index 0)
        $dark = imagecolorallocate($im, $darkRgb[0], $darkRgb[1], $darkRgb[2]);

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x1 = ($c + $margin) * $scale;
                    $y1 = ($r + $margin) * $scale;
                    imagefilledrectangle($im, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $dark);
                }
            }
        }

        ob_start();
        imagepng($im);
        $pngBytes = (string) ob_get_clean();
        imagedestroy($im);

        return 'data:image/png;base64,' . base64_encode($pngBytes);
    }

    public static function toSvgDataUri(
        string $text,
        int $modulePx = 4,
        int $quietZone = 3,
        string $darkHex = '#144d17'
    ): string {
        return 'data:image/svg+xml;base64,' . base64_encode(self::toSvg($text, $modulePx, $quietZone, $darkHex));
    }

    public static function toSvg(
        string $text,
        int $modulePx = 4,
        int $quietZone = 3,
        string $darkHex = '#144d17'
    ): string {
        $matrix = self::encodeMatrix($text);
        $size = count($matrix);
        $margin = max(1, $quietZone);
        $totalUnits = $size + ($margin * 2);
        $px = $totalUnits * max(2, $modulePx);

        $pathParts = [];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $margin;
                    $y = $r + $margin;
                    $pathParts[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $d = implode('', $pathParts);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $px . '" height="' . $px . '" viewBox="0 0 ' . $totalUnits . ' ' . $totalUnits . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#ffffff"/>'
            . '<path d="' . $d . '" fill="' . htmlspecialchars($darkHex, ENT_QUOTES, 'UTF-8') . '"/>'
            . '</svg>';
    }

    private static function selectVersion(int $byteLen): int
    {
        foreach (self::VERSION_TABLE_M as $ver => [, , $g1Blocks, $g1Data, $g2Blocks, $g2Data]) {
            $dataCodewords = ($g1Blocks * $g1Data) + ($g2Blocks * $g2Data);
            $headerBytes = $ver >= 10 ? 3 : 2; // 4-bit mode + 8/16-bit len
            $maxBytes = $dataCodewords - $headerBytes;
            if ($byteLen <= $maxBytes) {
                return $ver;
            }
        }

        throw new InvalidArgumentException("QR payload too long ({$byteLen} bytes; max 213 bytes).");
    }

    /**
     * @param array<int, int> $bits
     */
    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /**
     * @param array<int, int> $alignCoords
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawFunctionPatterns(
        int $version,
        int $size,
        array $alignCoords,
        array &$modules,
        array &$isFunction
    ): void {
        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            self::setFunctionModule($size, 6, $i, ($i % 2) === 0, $modules, $isFunction);
            self::setFunctionModule($size, $i, 6, ($i % 2) === 0, $modules, $isFunction);
        }

        // 3 Finder patterns + white separators
        self::drawFinderPattern($size, 3, 3, $modules, $isFunction);
        self::drawFinderPattern($size, 3, $size - 4, $modules, $isFunction);
        self::drawFinderPattern($size, $size - 4, 3, $modules, $isFunction);

        // Alignment patterns
        $numAlign = count($alignCoords);
        for ($i = 0; $i < $numAlign; $i++) {
            for ($j = 0; $j < $numAlign; $j++) {
                if (
                    ($i === 0 && $j === 0) ||
                    ($i === 0 && $j === $numAlign - 1) ||
                    ($i === $numAlign - 1 && $j === 0)
                ) {
                    continue;
                }
                self::drawAlignmentPattern($size, $alignCoords[$i], $alignCoords[$j], $modules, $isFunction);
            }
        }

        // Reserve format info & dark module
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                self::setFunctionModule($size, $i, 8, false, $modules, $isFunction);
                self::setFunctionModule($size, 8, $i, false, $modules, $isFunction);
            }
        }
        for ($i = 0; $i < 8; $i++) {
            self::setFunctionModule($size, 8, $size - 1 - $i, false, $modules, $isFunction);
            if ($i < 7) {
                self::setFunctionModule($size, $size - 1 - $i, 8, false, $modules, $isFunction);
            }
        }
        self::setFunctionModule($size, $size - 8, 8, true, $modules, $isFunction);

        // Version info blocks (Versions >= 7)
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
            }
            $verBits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $dark = (($verBits >> $i) & 1) !== 0;
                $a = $size - 11 + ($i % 3);
                $b = intdiv($i, 3);
                self::setFunctionModule($size, $a, $b, $dark, $modules, $isFunction);
                self::setFunctionModule($size, $b, $a, $dark, $modules, $isFunction);
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawFinderPattern(
        int $size,
        int $centerRow,
        int $centerCol,
        array &$modules,
        array &$isFunction
    ): void {
        for ($dr = -4; $dr <= 4; $dr++) {
            for ($dc = -4; $dc <= 4; $dc++) {
                $r = $centerRow + $dr;
                $c = $centerCol + $dc;
                if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
                    $dist = max(abs($dr), abs($dc));
                    $dark = $dist !== 2 && $dist !== 4;
                    self::setFunctionModule($size, $r, $c, $dark, $modules, $isFunction);
                }
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawAlignmentPattern(
        int $size,
        int $centerRow,
        int $centerCol,
        array &$modules,
        array &$isFunction
    ): void {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $dist = max(abs($dr), abs($dc));
                self::setFunctionModule($size, $centerRow + $dr, $centerCol + $dc, $dist !== 1, $modules, $isFunction);
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function setFunctionModule(
        int $size,
        int $r,
        int $c,
        bool $dark,
        array &$modules,
        array &$isFunction
    ): void {
        if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
            $modules[$r][$c] = $dark;
            $isFunction[$r][$c] = true;
        }
    }

    /**
     * @param array<int, int> $codewords
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawCodewords(
        int $size,
        array $codewords,
        array &$modules,
        array &$isFunction
    ): void {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $upward ? ($size - 1 - $step) : $step;
                for ($j = 0; $j < 2; $j++) {
                    $c = $right - $j;
                    if (! $isFunction[$r][$c]) {
                        $dark = false;
                        if ($bitIdx < $totalBits) {
                            $cw = $codewords[intdiv($bitIdx, 8)];
                            $dark = (($cw >> (7 - ($bitIdx % 8))) & 1) !== 0;
                            $bitIdx++;
                        }
                        $modules[$r][$c] = $dark;
                    }
                }
            }
            $upward = ! $upward;
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function applyMask(
        int $size,
        int $mask,
        array &$modules,
        array $isFunction
    ): void {
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($isFunction[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                };
                if ($invert) {
                    $modules[$r][$c] = ! $modules[$r][$c];
                }
            }
        }
    }

    /**
     * Draw 15-bit BCH Format Info for ECC Level M (format ECL = 00).
     *
     * @param array<int, array<int, bool>> $modules
     */
    private static function drawFormatBits(int $size, int $mask, array &$modules): void
    {
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // First copy around top-left finder
        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[7][8] = (($bits >> 6) & 1) !== 0;
        $modules[8][8] = (($bits >> 7) & 1) !== 0;
        $modules[8][7] = (($bits >> 8) & 1) !== 0;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = (($bits >> $i) & 1) !== 0;
        }

        // Second copy split across top-right and bottom-left
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = (($bits >> $i) & 1) !== 0;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[$size - 8][8] = true;
    }

    /**
     * @param array<int, array<int, bool>> $m
     */
    private static function computePenaltyScore(int $size, array $m): int
    {
        $score = 0;

        // Rule 1: runs of >= 5 same-colored modules in rows & cols
        for ($r = 0; $r < $size; $r++) {
            $runColor = $m[$r][0];
            $runLen = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($m[$r][$c] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $score += 3;
                    } elseif ($runLen > 5) {
                        $score++;
                    }
                } else {
                    $runColor = $m[$r][$c];
                    $runLen = 1;
                }
            }
        }
        for ($c = 0; $c < $size; $c++) {
            $runColor = $m[0][$c];
            $runLen = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($m[$r][$c] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $score += 3;
                    } elseif ($runLen > 5) {
                        $score++;
                    }
                } else {
                    $runColor = $m[$r][$c];
                    $runLen = 1;
                }
            }
        }

        // Rule 2: 2x2 same-color blocks
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $m[$r][$c];
                if ($v === $m[$r][$c + 1] && $v === $m[$r + 1][$c] && $v === $m[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }

        // Rule 3 & Rule 4: dark balance
        $darkCount = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($m[$r][$c]) {
                    $darkCount++;
                }
            }
        }
        $total = $size * $size;
        $k = (int) ceil(abs(($darkCount * 20) - ($total * 10)) / $total) - 1;
        if ($k > 0) {
            $score += $k * 10;
        }

        return $score;
    }

    /**
     * @return array<int, int>
     */
    private static function reedSolomonComputeDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;

        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMultiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMultiply($root, 0x02);
        }

        return $result;
    }

    /**
     * @param array<int, int> $data
     * @param array<int, int> $divisor
     * @return array<int, int>
     */
    private static function reedSolomonComputeRemainder(array $data, array $divisor): array
    {
        $degree = count($divisor);
        $result = array_fill(0, $degree, 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $result[$i] ^= self::gfMultiply($divisor[$i], $factor);
            }
        }

        return $result;
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ ((($z >> 7) & 1) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }
}
