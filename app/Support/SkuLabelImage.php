<?php

namespace App\Support;

use Imagick;
use ImagickException;
use Picqer\Barcode\BarcodeGeneratorPNG;

class SkuLabelImage
{
    public const WIDTH = 425;

    public const HEIGHT = 283;

    public static function generate(
        string $sku,
        string $arabicName,
        string $englishName,
        float $price,
        string $currency,
    ): string {
        $barcode = (new BarcodeGeneratorPNG)->getBarcode(
            $sku,
            BarcodeGeneratorPNG::TYPE_CODE_128,
            3,
            90,
        );

        if (class_exists(Imagick::class) && in_array('SVG', (new Imagick)->queryFormats('SVG'), true)) {
            try {
                return self::generateWithImagick($barcode, $sku, $arabicName, $englishName, $price, $currency);
            } catch (ImagickException) {
                // Fall through to GD when SVG rendering is unavailable on the server.
            }
        }

        return self::generateWithGd($barcode, $sku, $arabicName, $englishName, $price, $currency);
    }

    /**
     * @throws ImagickException
     */
    private static function generateWithImagick(
        string $barcode,
        string $sku,
        string $arabicName,
        string $englishName,
        float $price,
        string $currency,
    ): string {
        $barcodeData = base64_encode($barcode);
        $escapedSku = self::escapeSvgText($sku);
        $arabicName = self::truncate($arabicName);
        $englishName = self::truncate($englishName);
        $escapedArabicName = self::escapeSvgText(self::shapeArabicForLeftToRightRenderer($arabicName));
        $escapedEnglishName = self::escapeSvgText($englishName);
        $escapedPrice = self::escapeSvgText(number_format($price, 2).' '.$currency);
        $arabicFontSize = self::fittedFontSize($arabicName);
        $englishFontSize = self::fittedFontSize($englishName);
        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="425" height="283" viewBox="0 0 425 283">
            <rect width="425" height="283" fill="white"/>
            <image x="30" y="10" width="365" height="90" preserveAspectRatio="xMidYMid meet" href="data:image/png;base64,{$barcodeData}"/>
            <text x="212.5" y="124" text-anchor="middle" font-family="Arial, DejaVu Sans, sans-serif" font-size="20" font-weight="700">{$escapedSku}</text>
            <text x="212.5" y="172" text-anchor="middle" direction="ltr" font-family="Cairo, Noto Sans Arabic, DejaVu Sans, Arial, sans-serif" font-size="{$arabicFontSize}" font-weight="700">{$escapedArabicName}</text>
            <text x="212.5" y="216" text-anchor="middle" font-family="Arial, DejaVu Sans, sans-serif" font-size="{$englishFontSize}" font-weight="700">{$escapedEnglishName}</text>
            <text x="212.5" y="260" text-anchor="middle" font-family="Arial, DejaVu Sans, sans-serif" font-size="22" font-weight="700">{$escapedPrice}</text>
        </svg>
        SVG;

        $image = new Imagick;
        $image->setBackgroundColor('white');
        $image->readImageBlob($svg);
        $image->setImageFormat('png');
        $image->resizeImage(self::WIDTH, self::HEIGHT, Imagick::FILTER_LANCZOS, 1, true);
        $image->setImagePage(0, 0, 0, 0);

        return $image->getImagesBlob();
    }

    private static function generateWithGd(
        string $barcode,
        string $sku,
        string $arabicName,
        string $englishName,
        float $price,
        string $currency,
    ): string {
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        imagefill($canvas, 0, 0, $white);

        $barcodeImage = imagecreatefromstring($barcode);
        $barcodeWidth = imagesx($barcodeImage);
        $barcodeHeight = imagesy($barcodeImage);
        $scale = min(365 / $barcodeWidth, 90 / $barcodeHeight);
        $targetWidth = (int) round($barcodeWidth * $scale);
        $targetHeight = (int) round($barcodeHeight * $scale);
        imagecopyresampled($canvas, $barcodeImage, (int) ((self::WIDTH - $targetWidth) / 2), 10, 0, 0, $targetWidth, $targetHeight, $barcodeWidth, $barcodeHeight);
        imagedestroy($barcodeImage);

        $font = self::fontPath();
        self::drawCenteredText($canvas, $sku, 16, 124, $black, $font);
        self::drawCenteredText($canvas, self::shapeArabicForLeftToRightRenderer(self::truncate($arabicName)), self::fittedFontSize($arabicName), 172, $black, $font);
        self::drawCenteredText($canvas, self::truncate($englishName), self::fittedFontSize($englishName), 216, $black, $font);
        self::drawCenteredText($canvas, number_format($price, 2).' '.$currency, 17, 260, $black, $font);

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();
        imagedestroy($canvas);

        return $png;
    }

    private static function drawCenteredText(mixed $image, string $text, int $size, int $baseline, int $color, ?string $font): void
    {
        if ($text === '') {
            return;
        }

        if ($font) {
            $bounds = imagettfbbox($size, 0, $font, $text);

            while ($size > 10 && abs($bounds[2] - $bounds[0]) > 365) {
                $size--;
                $bounds = imagettfbbox($size, 0, $font, $text);
            }

            $width = abs($bounds[2] - $bounds[0]);
            imagettftext($image, $size, 0, (int) ((self::WIDTH - $width) / 2), $baseline, $color, $font, $text);

            return;
        }

        $text = mb_strimwidth($text, 0, 45, '…');
        imagestring($image, 5, (int) ((self::WIDTH - imagefontwidth(5) * strlen($text)) / 2), $baseline - imagefontheight(5), $text, $color);
    }

    private static function fontPath(): ?string
    {
        $paths = [
            resource_path('fonts/Cairo-Regular.ttf'),
            '/usr/share/fonts/truetype/noto/NotoSansArabic-Regular.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/TTF/DejaVuSans.ttf',
            '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans.ttf',
            '/System/Library/Fonts/Supplemental/Arial.ttf',
            '/Users/flyfox/Library/Fonts/Cairo-Regular.ttf',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private static function truncate(string $value): string
    {
        $value = trim($value);

        return mb_strlen($value) > 55
            ? mb_substr($value, 0, 54).'…'
            : $value;
    }

    private static function escapeSvgText(string $value): string
    {
        return collect(mb_str_split($value))
            ->map(static function (string $character): string {
                $codePoint = mb_ord($character);

                return $codePoint > 127
                    ? '&#'.$codePoint.';'
                    : htmlspecialchars($character, ENT_QUOTES | ENT_XML1, 'UTF-8');
            })
            ->implode('');
    }

    private static function fittedFontSize(string $value): int
    {
        $length = max(1, mb_strlen(trim($value)));

        return max(10, min(25, (int) floor(520 / $length)));
    }

    private static function shapeArabicForLeftToRightRenderer(string $value): string
    {
        $forms = [
            'ء' => ['ﺀ'], 'آ' => ['ﺁ', 'ﺂ'], 'أ' => ['ﺃ', 'ﺄ'], 'ؤ' => ['ﺅ', 'ﺆ'],
            'إ' => ['ﺇ', 'ﺈ'], 'ئ' => ['ﺉ', 'ﺊ', 'ﺋ', 'ﺌ'], 'ا' => ['ﺍ', 'ﺎ'],
            'ب' => ['ﺏ', 'ﺐ', 'ﺑ', 'ﺒ'], 'ة' => ['ﺓ', 'ﺔ'], 'ت' => ['ﺕ', 'ﺖ', 'ﺗ', 'ﺘ'],
            'ث' => ['ﺙ', 'ﺚ', 'ﺛ', 'ﺜ'], 'ج' => ['ﺝ', 'ﺞ', 'ﺟ', 'ﺠ'], 'ح' => ['ﺡ', 'ﺢ', 'ﺣ', 'ﺤ'],
            'خ' => ['ﺥ', 'ﺦ', 'ﺧ', 'ﺨ'], 'د' => ['ﺩ', 'ﺪ'], 'ذ' => ['ﺫ', 'ﺬ'],
            'ر' => ['ﺭ', 'ﺮ'], 'ز' => ['ﺯ', 'ﺰ'], 'س' => ['ﺱ', 'ﺲ', 'ﺳ', 'ﺴ'],
            'ش' => ['ﺵ', 'ﺶ', 'ﺷ', 'ﺸ'], 'ص' => ['ﺹ', 'ﺺ', 'ﺻ', 'ﺼ'], 'ض' => ['ﺽ', 'ﺾ', 'ﺿ', 'ﻀ'],
            'ط' => ['ﻁ', 'ﻂ', 'ﻃ', 'ﻄ'], 'ظ' => ['ﻅ', 'ﻆ', 'ﻇ', 'ﻈ'], 'ع' => ['ﻉ', 'ﻊ', 'ﻋ', 'ﻌ'],
            'غ' => ['ﻍ', 'ﻎ', 'ﻏ', 'ﻐ'], 'ف' => ['ﻑ', 'ﻒ', 'ﻓ', 'ﻔ'], 'ق' => ['ﻕ', 'ﻖ', 'ﻗ', 'ﻘ'],
            'ك' => ['ﻙ', 'ﻚ', 'ﻛ', 'ﻜ'], 'ل' => ['ﻝ', 'ﻞ', 'ﻟ', 'ﻠ'], 'م' => ['ﻡ', 'ﻢ', 'ﻣ', 'ﻤ'],
            'ن' => ['ﻥ', 'ﻦ', 'ﻧ', 'ﻨ'], 'ه' => ['ﻩ', 'ﻪ', 'ﻫ', 'ﻬ'], 'و' => ['ﻭ', 'ﻮ'],
            'ى' => ['ﻯ', 'ﻰ'], 'ي' => ['ﻱ', 'ﻲ', 'ﻳ', 'ﻴ'], 'ی' => ['ﯼ', 'ﯽ', 'ﯾ', 'ﯿ'],
            'پ' => ['ﭖ', 'ﭗ', 'ﭘ', 'ﭙ'], 'چ' => ['ﭺ', 'ﭻ', 'ﭼ', 'ﭽ'], 'گ' => ['ﮒ', 'ﮓ', 'ﮔ', 'ﮕ'],
        ];
        $characters = mb_str_split($value);
        $shaped = [];

        foreach ($characters as $index => $character) {
            if (! isset($forms[$character])) {
                $shaped[] = $character;

                continue;
            }

            $previous = $characters[$index - 1] ?? null;
            $next = $characters[$index + 1] ?? null;
            $connectsToPrevious = isset($forms[$previous]) && count($forms[$previous]) === 4 && count($forms[$character]) >= 2;
            $connectsToNext = isset($forms[$next]) && count($forms[$character]) === 4 && count($forms[$next]) >= 2;

            $formIndex = match (true) {
                $connectsToPrevious && $connectsToNext => 3,
                $connectsToPrevious => 1,
                $connectsToNext => 2,
                default => 0,
            };
            $shaped[] = $forms[$character][$formIndex] ?? $forms[$character][0];
        }

        return implode('', array_reverse($shaped));
    }
}
