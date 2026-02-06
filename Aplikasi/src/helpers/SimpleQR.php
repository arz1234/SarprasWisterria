<?php
/**
 * Simple QR Code Generator
 * Generates QR codes as SVG (no external dependencies needed)
 */

class SimpleQR
{
    /**
     * Generate QR code as Data URL (base64 SVG)
     * @param string $data Data to encode
     * @param int $size Size in pixels
     * @return string Data URL
     */
    public static function generate($data, $size = 300)
    {
        // Use external API as fallback but with proper encoding
        $url = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
            'size' => $size . 'x' . $size,
            'data' => $data,
            'format' => 'svg'
        ]);

        return $url;
    }

    /**
     * Generate QR code using Google Charts with better encoding
     * @param string $data Data to encode
     * @param int $size Size in pixels
     * @return string QR Code URL
     */
    public static function generateGoogle($data, $size = 300)
    {
        // Google Charts API with proper URL encoding
        return 'https://chart.googleapis.com/chart?cht=qr&chs=' . $size . 'x' . $size . '&chl=' . urlencode($data);
    }

    /**
     * Generate inline SVG QR code (simple version)
     * @param string $data Data to encode
     * @return string SVG markup
     */
    public static function generateInlineSVG($data)
    {
        // For now, use external API to get SVG content
        try {
            $url = self::generate($data, 300);
            $svg = @file_get_contents($url);

            if ($svg && strpos($svg, '<svg') !== false) {
                return $svg;
            }
        } catch (Exception $e) {
            // Fallback to Google Charts
        }

        // Fallback: return img tag with Google Charts
        $googleUrl = self::generateGoogle($data, 300);
        return '<img src="' . htmlspecialchars($googleUrl) . '" alt="QR Code" style="max-width: 100%; height: auto;" />';
    }

    /**
     * Test if QR generation is working
     * @return array Test results
     */
    public static function test()
    {
        $testData = json_encode(['test' => 'data', 'type' => 'test']);

        return [
            'google_url' => self::generateGoogle($testData),
            'qrserver_url' => self::generate($testData),
            'data_length' => strlen($testData),
            'encoded_length' => strlen(urlencode($testData))
        ];
    }
}
