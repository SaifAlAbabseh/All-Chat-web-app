<?php

require_once("./common.php");

session_start();

if (!isset($_SESSION) || !isset($_SESSION["code"])) {
    header("Location:./index.php");
    exit;
}

$text = $_SESSION["code"];
$fontFile = "Extra/styles/images/captcha/arial.ttf";
$fontPath = realpath($fontFile);

$width = 260;
$height = 90;
$image = imagecreatetruecolor($width, $height);
imagealphablending($image, true);
imagesavealpha($image, false);

// Helper: allocate color with optional alpha (0 opaque - 127 transparent)
function captchaColor($image, array $rgb, int $alpha = 0): int {
    return $alpha > 0
        ? imagecolorallocatealpha($image, $rgb[0], $rgb[1], $rgb[2], $alpha)
        : imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
}

// Helper: smooth diagonal gradient background
function drawGradientBg($image, int $w, int $h, array $startRgb, array $endRgb): void {
    $steps = $w + $h;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $t = ($x + $y) / $steps;
            $r = (int) round($startRgb[0] + ($endRgb[0] - $startRgb[0]) * $t);
            $g = (int) round($startRgb[1] + ($endRgb[1] - $startRgb[1]) * $t);
            $b = (int) round($startRgb[2] + ($endRgb[2] - $startRgb[2]) * $t);
            $color = imagecolorallocate($image, $r, $g, $b);
            imagesetpixel($image, $x, $y, $color);
        }
    }
}

// Helper: draw a sine wave ribbon
function drawSineWave($image, int $w, int $h, int $color, float $amplitude, float $freq, float $phase, int $yCenter, int $thickness = 2): void {
    imagesetthickness($image, $thickness);
    $prevX = 0;
    $prevY = (int) ($yCenter + sin($phase) * $amplitude);
    for ($x = 4; $x <= $w; $x += 4) {
        $y = (int) ($yCenter + sin(($x * $freq) + $phase) * $amplitude);
        imageline($image, $prevX, $prevY, $x, $y, $color);
        $prevX = $x;
        $prevY = $y;
    }
    imagesetthickness($image, 1);
}

// Helper: draw characters centered with subtle per-char angle, size, and wave
function drawCaptchaText($image, string $text, string $fontPath, int $w, int $h, array $palette, ?array $shadowRgb = null, ?array $outlineRgb = null): void {
    $len = strlen($text);
    if ($len === 0) return;

    $charSpecs = [];
    $totalWidth = 0;
    $baseSize = $len >= 6 ? 29 : 33;

    for ($i = 0; $i < $len; $i++) {
        $char = $text[$i];
        $size = $baseSize + random_int(-2, 3);
        $angle = random_int(-16, 16);
        $bbox = imagettfbbox($size, $angle, $fontPath, $char);
        $charW = max(abs($bbox[2] - $bbox[0]), abs($bbox[4] - $bbox[6]));
        $charH = max(abs($bbox[7] - $bbox[1]), abs($bbox[5] - $bbox[3]));
        $charSpecs[] = [
            'char' => $char,
            'size' => $size,
            'angle' => $angle,
            'w' => $charW,
            'h' => $charH,
            'color' => $palette[$i % count($palette)],
        ];
        $totalWidth += $charW;
    }

    $maxSpan = $w - 44;
    $spacing = $len > 1 ? min(14, max(4, (int) floor(($maxSpan - $totalWidth) / ($len - 1)))) : 0;
    $contentWidth = $totalWidth + ($spacing * max(0, $len - 1));
    $cursorX = (int) floor(($w - $contentWidth) / 2);

    foreach ($charSpecs as $spec) {
        $char = $spec['char'];
        $size = $spec['size'];
        $angle = $spec['angle'];
        $x = $cursorX;
        $y = (int) floor(($h + $spec['h'] * 0.72) / 2) + random_int(-6, 6);
        $y = max(34, min($h - 14, $y));

        if ($outlineRgb !== null) {
            $outlineColor = captchaColor($image, $outlineRgb, 20);
            foreach ([[-2, 0], [2, 0], [0, -2], [0, 2], [-1, -1], [1, 1], [-1, 1], [1, -1]] as $off) {
                imagettftext($image, $size, $angle, $x + $off[0], $y + $off[1], $outlineColor, $fontPath, $char);
            }
        }

        if ($shadowRgb !== null) {
            $shadowColor = captchaColor($image, $shadowRgb, 65);
            imagettftext($image, $size, $angle, $x + 2, $y + 3, $shadowColor, $fontPath, $char);
        }

        $textColor = captchaColor($image, $spec['color']);
        imagettftext($image, $size, $angle, $x, $y, $textColor, $fontPath, $char);

        $cursorX += $spec['w'] + $spacing;
    }
}

// Pick a style different from the previous one
$styles = [
    'gradient_wave',
    'paper_grid',
    'neon_dark',
    'sunset_mesh',
    'diagonal_stripes',
    'geo_confetti',
];
$lastStyle = $_SESSION['last_captcha_style'] ?? null;
$candidates = array_values(array_filter($styles, fn($s) => $s !== $lastStyle));
$style = $candidates[random_int(0, count($candidates) - 1)];
$_SESSION['last_captcha_style'] = $style;

switch ($style) {
    case 'gradient_wave':
        $palettes = [
            [[1, 98, 175], [14, 165, 233]],
            [[3, 71, 128], [20, 184, 166]],
            [[29, 78, 216], [124, 58, 237]],
            [[15, 76, 129], [56, 189, 248]],
        ];
        [$c1, $c2] = $palettes[random_int(0, count($palettes) - 1)];
        drawGradientBg($image, $width, $height, $c1, $c2);

        // Soft translucent bokeh circles
        for ($i = 0; $i < 6; $i++) {
            $col = captchaColor($image, [255, 255, 255], random_int(98, 114));
            $d = random_int(26, 70);
            imagefilledellipse($image, random_int(0, $width), random_int(0, $height), $d, $d, $col);
        }

        // Flowing wave ribbons
        drawSineWave($image, $width, $height, captchaColor($image, [255, 255, 255], 88), random_int(8, 14), 0.032, random_int(0, 628) / 100, random_int(22, 42), 2);
        drawSineWave($image, $width, $height, captchaColor($image, [255, 255, 255], 95), random_int(7, 13), 0.04, random_int(0, 628) / 100, random_int(48, 70), 2);

        drawCaptchaText($image, $text, $fontPath, $width, $height, [[255, 255, 255], [224, 242, 254], [254, 249, 195]], [10, 25, 47]);
        break;

    case 'paper_grid':
        $bgs = [
            [248, 250, 252],
            [240, 249, 255],
            [245, 243, 255],
            [255, 247, 237],
        ];
        $bg = $bgs[random_int(0, count($bgs) - 1)];
        imagefill($image, 0, 0, captchaColor($image, $bg));

        // Graph paper grid lines
        $gridSize = random_int(14, 18);
        $gridCol = captchaColor($image, [100, 116, 139], 102);
        for ($x = 0; $x < $width; $x += $gridSize) {
            imageline($image, $x, 0, $x, $height, $gridCol);
        }
        for ($y = 0; $y < $height; $y += $gridSize) {
            imageline($image, 0, $y, $width, $y, $gridCol);
        }

        // Subtle sweeping ink lines
        for ($i = 0; $i < 2; $i++) {
            $inkCurve = captchaColor($image, [1, 98, 175], 88);
            drawSineWave($image, $width, $height, $inkCurve, random_int(10, 18), 0.028, random_int(0, 628) / 100, random_int(25, 65), 2);
        }

        // Tiny subtle speckles
        for ($i = 0; $i < 45; $i++) {
            $dotCol = captchaColor($image, [71, 85, 105], random_int(80, 105));
            imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $dotCol);
        }

        $inks = [[3, 71, 128], [220, 38, 38], [13, 148, 136], [79, 70, 229]];
        shuffle($inks);
        drawCaptchaText($image, $text, $fontPath, $width, $height, $inks, [148, 163, 184]);
        break;

    case 'neon_dark':
        $darkBgs = [
            [17, 24, 39],
            [15, 23, 42],
            [24, 24, 37],
        ];
        $bg = $darkBgs[random_int(0, count($darkBgs) - 1)];
        imagefill($image, 0, 0, captchaColor($image, $bg));

        // Subtle dot matrix grid
        $dotCol = captchaColor($image, [148, 163, 184], 96);
        for ($x = 10; $x < $width; $x += 18) {
            for ($y = 10; $y < $height; $y += 18) {
                imagefilledellipse($image, $x, $y, 2, 2, $dotCol);
            }
        }

        // Glowing subtle arcs
        $glowA = captchaColor($image, [34, 211, 238], 82);
        $glowB = captchaColor($image, [247, 109, 87], 82);
        drawSineWave($image, $width, $height, $glowA, random_int(12, 20), 0.03, random_int(0, 628) / 100, random_int(25, 45), 2);
        drawSineWave($image, $width, $height, $glowB, random_int(12, 20), 0.035, random_int(0, 628) / 100, random_int(48, 70), 2);

        $neons = [[34, 211, 238], [247, 109, 87], [110, 231, 183], [251, 191, 36], [192, 132, 252]];
        shuffle($neons);
        drawCaptchaText($image, $text, $fontPath, $width, $height, $neons, [0, 0, 0], [30, 41, 59]);
        break;

    case 'sunset_mesh':
        $palettes = [
            [[247, 109, 87], [236, 72, 153]],
            [[234, 88, 12], [147, 51, 234]],
            [[225, 29, 72], [245, 158, 11]],
            [[190, 24, 93], [79, 70, 229]],
        ];
        [$c1, $c2] = $palettes[random_int(0, count($palettes) - 1)];
        drawGradientBg($image, $width, $height, $c1, $c2);

        // Large soft overlapping shapes
        for ($i = 0; $i < 5; $i++) {
            $col = captchaColor($image, [255, 255, 255], random_int(98, 112));
            $d = random_int(45, 110);
            imagefilledellipse($image, random_int(-10, $width + 10), random_int(-10, $height + 10), $d, $d, $col);
        }

        // Crisp translucent diagonal highlight line
        imagesetthickness($image, 3);
        imageline($image, random_int(0, 60), $height, random_int(140, $width), 0, captchaColor($image, [255, 255, 255], 95));
        imagesetthickness($image, 1);

        drawCaptchaText($image, $text, $fontPath, $width, $height, [[255, 255, 255], [255, 247, 237]], [67, 20, 7]);
        break;

    case 'diagonal_stripes':
        $themes = [
            ['bg' => [241, 245, 249], 'stripe' => [203, 213, 225], 'text' => [[1, 98, 175], [220, 38, 38], [15, 23, 42]], 'outline' => [255, 255, 255]],
            ['bg' => [30, 41, 59], 'stripe' => [51, 65, 85], 'text' => [[56, 189, 248], [247, 109, 87], [255, 255, 255]], 'outline' => [15, 23, 42]],
            ['bg' => [236, 254, 255], 'stripe' => [165, 243, 252], 'text' => [[3, 71, 128], [14, 116, 144], [190, 24, 93]], 'outline' => [255, 255, 255]],
        ];
        $theme = $themes[random_int(0, count($themes) - 1)];
        imagefill($image, 0, 0, captchaColor($image, $theme['bg']));

        $stripeColor = captchaColor($image, $theme['stripe']);
        $step = random_int(16, 24);
        $stripeW = (int) floor($step / 2);
        for ($x = -$height; $x < $width + $height; $x += $step) {
            imagefilledpolygon($image, [
                $x, $height,
                $x + $stripeW, $height,
                $x + $stripeW + $height, 0,
                $x + $height, 0,
            ], $stripeColor);
        }

        shuffle($theme['text']);
        drawCaptchaText($image, $text, $fontPath, $width, $height, $theme['text'], null, $theme['outline']);
        break;

    case 'geo_confetti':
    default:
        $bgs = [
            [249, 250, 251],
            [239, 246, 255],
            [254, 242, 242],
            [240, 253, 244],
        ];
        imagefill($image, 0, 0, captchaColor($image, $bgs[random_int(0, count($bgs) - 1)]));

        $confettiPalette = [
            [1, 98, 175],
            [247, 109, 87],
            [34, 211, 238],
            [168, 85, 247],
            [245, 158, 11],
        ];

        // Translucent triangles & hollow rings
        for ($i = 0; $i < 8; $i++) {
            $rgb = $confettiPalette[random_int(0, count($confettiPalette) - 1)];
            $col = captchaColor($image, $rgb, random_int(86, 104));
            $cx = random_int(10, $width - 10);
            $cy = random_int(10, $height - 10);

            if ($i % 2 === 0) {
                $r = random_int(10, 22);
                imagefilledpolygon($image, [
                    $cx, $cy - $r,
                    $cx - $r, $cy + $r,
                    $cx + $r, $cy + $r,
                ], $col);
            } else {
                $d = random_int(16, 36);
                imagesetthickness($image, 3);
                imageellipse($image, $cx, $cy, $d, $d, $col);
                imagesetthickness($image, 1);
            }
        }

        $inks = [[15, 23, 42], [3, 71, 128], [185, 28, 28], [17, 94, 89]];
        shuffle($inks);
        drawCaptchaText($image, $text, $fontPath, $width, $height, $inks, [203, 213, 225]);
        break;
}

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

imagepng($image);
imagedestroy($image);
