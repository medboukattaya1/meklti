<?php
/**
 * QREncoder — self-contained QR Code encoder (ISO/IEC 18004).
 * No external dependencies, no Composer.
 *
 * Algorithm and spec constants follow the MIT-licensed reference
 * implementation by Project Nayuki (QR-Code-generator).
 *
 * Supports: byte mode, versions 1..40, ECC levels L/M/Q/H,
 * automatic version selection, Reed–Solomon ECC, all 8 masks with
 * penalty scoring, PNG/SVG rendering.
 */
class QREncoder
{
    // ECC codewords per block, indexed [level][version]
    private const ECC_CODEWORDS_PER_BLOCK = [
        'L' => [-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
        'M' => [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28],
        'Q' => [-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
        'H' => [-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
    ];

    // Number of error correction blocks, indexed [level][version]
    private const NUM_ERROR_CORRECTION_BLOCKS = [
        'L' => [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25],
        'M' => [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49],
        'Q' => [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68],
        'H' => [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81],
    ];

    private const FORMAT_BITS = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];

    private array $matrix = [];
    private array $isFunction = [];
    private int $size = 0;
    private int $version = 0;
    private string $level = 'M';

    public function __construct(string $level = 'M')
    {
        if (!in_array($level, ['L', 'M', 'Q', 'H'], true)) $level = 'M';
        $this->level = $level;
    }

    // ─── public API ────────────────────────────────────────────────────────

    public function encode(string $text): array
    {
        $codewords = $this->encodeText($text);
        $this->drawCodewords($this->codewordsToBits($codewords));
        $mask = $this->pickBestMask();
        $this->applyMask($mask);
        $this->drawFormatBits($mask);
        return $this->matrix;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function toPng(string $text, int $scale = 8, int $margin = 4): string
    {
        $matrix = $this->encode($text);
        $dim = ($this->size + $margin * 2) * $scale;
        $img = imagecreatetruecolor($dim, $dim);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, $dim, $dim, $white);
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $v) {
                if ($v) {
                    imagefilledrectangle($img, ($x + $margin) * $scale, ($y + $margin) * $scale,
                        ($x + $margin) * $scale + $scale - 1, ($y + $margin) * $scale + $scale - 1, $black);
                }
            }
        }
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);
        return $png;
    }

    public function toSvg(string $text, int $margin = 4): string
    {
        $matrix = $this->encode($text);
        $dim = $this->size + $margin * 2;
        $paths = '';
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $v) {
                if ($v) {
                    $px = $x + $margin;
                    $py = $y + $margin;
                    $paths .= "M{$px},{$py}h1v1h-1z";
                }
            }
        }
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim
            . '" shape-rendering="crispEdges" width="' . ($dim * 10) . '" height="' . ($dim * 10) . '">'
            . '<rect width="' . $dim . '" height="' . $dim . '" fill="#ffffff"/>'
            . '<path d="' . $paths . '" fill="#000000"/></svg>';
    }

    // ─── spec formulas ─────────────────────────────────────────────────────

    /** Total number of data modules available in the symbol (minus function patterns). */
    private function numRawDataModules(int $ver): int
    {
        $size = $ver * 4 + 17;
        $result = $size * $size;      // all modules
        $result -= 8 * 8 * 3;         // three finders with separators
        $result -= 15 * 2 + 1;        // format information + dark module
        $result -= ($size - 16) * 2;  // timing patterns (excluding finders)
        if ($ver >= 2) {
            $numAlign = intdiv($ver, 7) + 2;
            $result -= ($numAlign - 1) * ($numAlign - 1) * 25; // alignment not overlapping timing
            $result -= ($numAlign - 2) * 2 * 20;              // alignment overlapping timing
            if ($ver >= 7) {
                $result -= 6 * 3 * 2;  // version information
            }
        }
        return $result;
    }

    private function numDataCodewords(int $ver, string $level): int
    {
        return intdiv($this->numRawDataModules($ver), 8)
            - self::ECC_CODEWORDS_PER_BLOCK[$level][$ver]
            * self::NUM_ERROR_CORRECTION_BLOCKS[$level][$ver];
    }

    // ─── data encoding ─────────────────────────────────────────────────────

    private function encodeText(string $text): array
    {
        $len = strlen($text);
        $version = 0;
        for ($v = 1; $v <= 40; $v++) {
            $cap = $this->numDataCodewords($v, $this->level) * 8;
            $needed = 4 + ($v <= 9 ? 8 : 16) + $len * 8;
            if ($needed <= $cap) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            throw new RuntimeException('QR data too long');
        }
        $this->version = $version;
        $this->initMatrix($version);

        $bits = '0100'; // byte mode
        $bits .= str_pad(decbin($len), $version <= 9 ? 8 : 16, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }

        $capBits = $this->numDataCodewords($version, $this->level) * 8;
        // terminator: up to 4 zeros
        $bits .= str_repeat('0', min(4, $capBits - strlen($bits)));
        // pad to byte boundary
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        // pad codewords
        $pad = [0xEC, 0x11];
        $i = 0;
        while (strlen($bits) < $capBits) {
            $bits .= str_pad(decbin($pad[$i++ % 2]), 8, '0', STR_PAD_LEFT);
        }

        // split into codewords
        $data = [];
        foreach (str_split($bits, 8) as $b) $data[] = bindec($b);
        return $this->addEccAndInterleave($data, $version, $this->level);
    }

    /** Reed–Solomon generator divisor of degree $degree. */
    private function rsComputeDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        // Coefficients are stored highest-to-lowest, excluding the leading
        // x^degree coefficient (which is always 1).
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = $this->gfMul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = $this->gfMul($root, 0x02);
        }
        return $result;
    }

    private function addEccAndInterleave(array $data, int $ver, string $level): array
    {
        $numBlocks = self::NUM_ERROR_CORRECTION_BLOCKS[$level][$ver];
        $blockEccLen = self::ECC_CODEWORDS_PER_BLOCK[$level][$ver];
        $rawCodewords = intdiv($this->numRawDataModules($ver), 8);
        $numShortBlocks = $numBlocks - ($rawCodewords % $numBlocks);
        $shortBlockLen = intdiv($rawCodewords, $numBlocks);

        $blocks = [];
        $divisor = $this->rsComputeDivisor($blockEccLen);
        for ($i = 0, $k = 0; $i < $numBlocks; $i++) {
            $dat = array_slice($data, $k, $shortBlockLen - $blockEccLen + ($i < $numShortBlocks ? 0 : 1));
            $k += count($dat);
            $ecc = $this->rsGetRemainder($dat, $divisor);
            if ($i < $numShortBlocks) $dat[] = 0; // placeholder for position alignment
            $blocks[] = array_merge($dat, $ecc);
        }

        // interleave codewords
        $result = [];
        for ($i = 0; $i < count($blocks[0]); $i++) {
            foreach ($blocks as $j => $block) {
                if ($i !== $shortBlockLen - $blockEccLen || $j >= $numShortBlocks) {
                    $result[] = $block[$i];
                }
            }
        }
        return $result;
    }

    private function rsGetRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            array_push($result, 0);
            foreach ($divisor as $i => $coef) {
                if ($coef !== 0) $result[$i] ^= $this->gfMul($coef, $factor);
            }
        }
        return $result;
    }

    // ─── Galois field GF(2^8), poly 0x11D ──────────────────────────────────

    private static ?array $gfExp = null;
    private static ?array $gfLog = null;

    private static function gfInit(): void
    {
        if (self::$gfExp !== null) return;
        self::$gfExp = [];
        self::$gfLog = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$gfExp[$i] = $x;
            self::$gfLog[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) $x ^= 0x11D;
        }
    }

    private function gfMul(int $a, int $b): int
    {
        self::gfInit();
        if ($a === 0 || $b === 0) return 0;
        return self::$gfExp[(self::$gfLog[$a] + self::$gfLog[$b]) % 255];
    }

    // ─── matrix construction ───────────────────────────────────────────────

    private function initMatrix(int $ver): void
    {
        $size = $ver * 4 + 17;
        $this->size = $size;
        $this->matrix = array_fill(0, $size, array_fill(0, $size, 0));
        $this->isFunction = array_fill(0, $size, array_fill(0, $size, false));

        // timing patterns
        for ($i = 0; $i < $size; $i++) {
            $this->setFunctionModule(6, $i, $i % 2 === 0);
            $this->setFunctionModule($i, 6, $i % 2 === 0);
        }
        // finder patterns + separators
        $this->drawFinderPattern(3, 3);
        $this->drawFinderPattern($size - 4, 3);
        $this->drawFinderPattern(3, $size - 4);
        // alignment patterns
        $this->drawAlignPatterns($ver);
        // reserve format areas + dark module
        $this->drawFormatBits(0); // dummy to reserve
        $this->setFunctionModule(8, $size - 8, true); // dark module
        if ($ver >= 7) {
            $this->drawVersionInfo($ver);
        }
    }

    private function drawFinderPattern(int $x, int $y): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $xx = $x + $dx;
                $yy = $y + $dy;
                if ($xx < 0 || $xx >= $this->size || $yy < 0 || $yy >= $this->size) continue;
                $dist = max(abs($dx), abs($dy));
                $this->setFunctionModule($xx, $yy, $dist !== 2 && $dist !== 4);
            }
        }
    }

    private function drawAlignPatterns(int $ver): void
    {
        if ($ver < 2) return;
        $numAlign = intdiv($ver, 7) + 2;
        $size = $this->size;
        $step = ($ver === 32) ? 26 : intdiv(($ver * 4 + $numAlign * 2 + 1), ($numAlign * 2 - 2)) * 2;
        $pos = [];
        for ($i = 0, $posVal = $size - 7; $i < $numAlign - 1; $i++, $posVal -= $step) {
            array_splice($pos, 0, 0, $posVal);
        }
        $pos[] = 6;
        foreach ($pos as $cy) {
            foreach ($pos as $cx) {
                if (($cx <= 8 && $cy <= 8) || ($cx >= $size - 9 && $cy <= 8) || ($cx <= 8 && $cy >= $size - 9)) continue;
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->setFunctionModule($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = self::FORMAT_BITS[$this->level] << 3 | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = ($data << 10 | $rem) ^ 0x5412;

        // first copy
        for ($i = 0; $i <= 5; $i++) $this->setFunctionModule(8, $i, ($bits >> $i & 1) !== 0);
        $this->setFunctionModule(8, 7, ($bits >> 6 & 1) !== 0);
        $this->setFunctionModule(8, 8, ($bits >> 7 & 1) !== 0);
        $this->setFunctionModule(7, 8, ($bits >> 8 & 1) !== 0);
        for ($i = 9; $i < 15; $i++) $this->setFunctionModule(14 - $i, 8, ($bits >> $i & 1) !== 0);

        // second copy
        $size = $this->size;
        for ($i = 0; $i < 8; $i++) $this->setFunctionModule($size - 1 - $i, 8, ($bits >> $i & 1) !== 0);
        for ($i = 8; $i < 15; $i++) $this->setFunctionModule(8, $size - 15 + $i, ($bits >> $i & 1) !== 0);
        $this->setFunctionModule($size - 8, 8, true); // dark module stays
    }

    private function drawVersionInfo(int $ver): void
    {
        $rem = $ver;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = $ver << 12 | $rem;
        $size = $this->size;
        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i & 1) !== 0;
            $a = intdiv($i, 3);
            $b = $i % 3 + $size - 11;
            $this->setFunctionModule($b, $a, $bit);
            $this->setFunctionModule($a, $b, $bit);
        }
    }

    private function setFunctionModule(int $x, int $y, bool $isDark): void
    {
        $this->matrix[$y][$x] = $isDark ? 1 : 0;
        $this->isFunction[$y][$x] = true;
    }

    private function codewordsToBits(array $codewords): string
    {
        $s = '';
        foreach ($codewords as $cw) {
            $s .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }
        return $s;
    }

    private function drawCodewords(string $bitStr): void
    {
        $size = $this->size;
        $i = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) $right = 5;
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vert : $vert;
                    if ($this->isFunction[$y][$x]) continue;
                    $this->matrix[$y][$x] = ($bitStr[$i] ?? '0') === '1' ? 1 : 0;
                    $i++;
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        $size = $this->size;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($this->isFunction[$y][$x]) continue;
                switch ($mask) {
                    case 0: $cond = ($x + $y) % 2 === 0; break;
                    case 1: $cond = $y % 2 === 0; break;
                    case 2: $cond = $x % 3 === 0; break;
                    case 3: $cond = ($x + $y) % 3 === 0; break;
                    case 4: $cond = (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0; break;
                    case 5: $cond = ($x * $y) % 2 + ($x * $y) % 3 === 0; break;
                    case 6: $cond = (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0; break;
                    default: $cond = (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0;
                }
                $this->matrix[$y][$x] ^= $cond ? 1 : 0;
            }
        }
    }

    private function pickBestMask(): int
    {
        $best = 0;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $score = $this->penaltyScore();
            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $mask;
            }
            $this->applyMask($mask); // undo
        }
        return $best;
    }

    private function penaltyScore(): int
    {
        $m = $this->matrix;
        $n = $this->size;
        $score = 0;

        // Rule 1: runs of length >= 5
        for ($y = 0; $y < $n; $y++) {
            $runColor = $m[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $n; $x++) {
                if ($m[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) $score += 3;
                    elseif ($runLen > 5) $score++;
                } else {
                    $runColor = $m[$y][$x];
                    $runLen = 1;
                }
            }
        }
        for ($x = 0; $x < $n; $x++) {
            $runColor = $m[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $n; $y++) {
                if ($m[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) $score += 3;
                    elseif ($runLen > 5) $score++;
                } else {
                    $runColor = $m[$y][$x];
                    $runLen = 1;
                }
            }
        }

        // Rule 2: 2x2 blocks
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }

        // Rule 3: finder-like patterns
        $pat = [1, 1, 1, 1, 1, 0, 1, 0, 1, 0, 1];
        $patR = [1, 0, 1, 0, 1, 1, 1, 1, 1, 1, 1];
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x <= $n - 11; $x++) {
                $ok1 = true; $ok2 = true;
                for ($k = 0; $k < 11; $k++) {
                    if ($m[$y][$x + $k] !== $pat[$k]) $ok1 = false;
                    if ($m[$y][$x + $k] !== $patR[$k]) $ok2 = false;
                }
                if ($ok1 || $ok2) $score += 40;
            }
        }
        for ($x = 0; $x < $n; $x++) {
            for ($y = 0; $y <= $n - 11; $y++) {
                $ok1 = true; $ok2 = true;
                for ($k = 0; $k < 11; $k++) {
                    if ($m[$y + $k][$x] !== $pat[$k]) $ok1 = false;
                    if ($m[$y + $k][$x] !== $patR[$k]) $ok2 = false;
                }
                if ($ok1 || $ok2) $score += 40;
            }
        }

        // Rule 4: dark/light balance
        $dark = 0;
        foreach ($m as $row) foreach ($row as $v) $dark += $v;
        $total = $n * $n;
        $k = (int)ceil(abs($dark * 20 - $total * 10) / $total) - 1;
        $score += max($k, 0) * 10;

        return $score;
    }
}
