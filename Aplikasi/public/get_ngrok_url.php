<?php
/**
 * Get Ngrok Public URL
 * Fetches the public URL from ngrok's local API
 */

echo "<h1 style='font-family: Arial; color: #ff7300;'>🌐 Ngrok URL Checker</h1>";
echo "<div style='font-family: Arial; padding: 20px; background: #f5f5f5; border-radius: 8px;'>";

// Check if ngrok is running by accessing its local API
$apiUrl = 'http://127.0.0.1:4040/api/tunnels';

echo "<p><strong>Checking ngrok API:</strong> $apiUrl</p>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($httpCode === 200 && $response) {
    $data = json_decode($response, true);

    if (isset($data['tunnels']) && count($data['tunnels']) > 0) {
        echo "<h2 style='color: green;'>✅ Ngrok is Running!</h2>";

        foreach ($data['tunnels'] as $tunnel) {
            $publicUrl = $tunnel['public_url'];
            $protocol = $tunnel['proto'];

            echo "<div style='background: white; padding: 15px; margin: 10px 0; border-left: 4px solid #ff7300; border-radius: 4px;'>";
            echo "<h3 style='margin: 0 0 10px 0;'>$protocol Tunnel</h3>";
            echo "<p style='margin: 5px 0;'><strong>Public URL:</strong></p>";
            echo "<a href='$publicUrl/SarprasONE/Aplikasi/public/' target='_blank' style='font-size: 18px; color: #ff7300; text-decoration: none; font-weight: bold;'>";
            echo "$publicUrl/SarprasONE/Aplikasi/public/";
            echo "</a>";
            echo "<p style='margin: 10px 0 5px 0; color: #666;'><small>Click link above to open website</small></p>";
            echo "</div>";
        }

        echo "<hr style='margin: 20px 0;'>";
        echo "<p><strong>Full Path to Landing Page:</strong></p>";
        $httpsUrl = str_replace('http://', 'https://', $data['tunnels'][0]['public_url']);
        echo "<code style='background: #333; color: #0f0; padding: 10px; display: block; border-radius: 4px;'>";
        echo $httpsUrl . "/SarprasONE/Aplikasi/public/";
        echo "</code>";

        echo "<p style='margin-top: 20px;'><strong>Login Page:</strong></p>";
        echo "<code style='background: #333; color: #0f0; padding: 10px; display: block; border-radius: 4px;'>";
        echo $httpsUrl . "/SarprasONE/Aplikasi/public/login.php";
        echo "</code>";

    } else {
        echo "<p style='color: orange;'>⚠️ Ngrok is running but no tunnels found.</p>";
        echo "<pre>" . htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT)) . "</pre>";
    }
} else {
    echo "<h2 style='color: red;'>❌ Cannot Connect to Ngrok</h2>";
    echo "<p>Error: " . ($error ?: "HTTP $httpCode") . "</p>";
    echo "<h3>Please make sure:</h3>";
    echo "<ol>";
    echo "<li>Ngrok is running</li>";
    echo "<li>Run this command in terminal: <code>ngrok http 80 --host-header=localhost</code></li>";
    echo "<li>Or check ngrok dashboard at: <a href='http://127.0.0.1:4040' target='_blank'>http://127.0.0.1:4040</a></li>";
    echo "</ol>";
}

echo "</div>";
?>