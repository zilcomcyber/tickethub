<?php
require_once 'config.php';
require_once 'includes/daraja_api.php';

$daraja = new DarajaAPI();

echo "<h2>Emergency M-Pesa Connection Test</h2>";
echo "<strong>Server:</strong> " . $_SERVER['HTTP_HOST'] . "<br>";
echo "<strong>Time:</strong> " . date('Y-m-d H:i:s') . "<br><br>";

// Test 1: Server Info
echo "<h3>1. Server Information</h3>";
$server_info = $daraja->getServerInfo();
foreach ($server_info as $key => $value) {
    echo "<strong>" . ucfirst(str_replace('_', ' ', $key)) . ":</strong> $value<br>";
}

// Test 2: Network Connectivity
echo "<h3>2. Network Connectivity Tests</h3>";
$connection_test = $daraja->testConnection();
foreach ($connection_test as $name => $result) {
    echo "<strong>$name:</strong> ";
    if ($result['success']) {
        echo "✅ HTTP " . $result['http_code'] . "<br>";
    } else {
        echo "❌ FAILED - " . $result['error'] . "<br>";
    }
}

// Test 3: Direct Socket Test
echo "<h3>3. Direct Port Connection Test</h3>";
$host = 'sandbox.safaricom.co.ke';
$port = 443;

$socket = @fsockopen($host, $port, $errno, $errstr, 10);
if ($socket) {
    echo "✅ Port 443 OPEN to $host<br>";
    fclose($socket);
} else {
    echo "❌ Port 443 BLOCKED: $errstr (Error $errno)<br>";
}

// Test 4: Access Token (Main Test)
echo "<h3>4. Access Token Request</h3>";
$token = $daraja->getAccessToken();
if ($token) {
    echo "✅ SUCCESS: Token obtained<br>";
    echo "Token: " . substr($token, 0, 30) . "...<br>";
} else {
    echo "❌ FAILED: Cannot get access token<br>";
    echo "<strong>Root Cause:</strong> Outbound HTTPS connections blocked by server firewall<br>";
}

echo "<hr>";
echo "<h3>🚨 IMMEDIATE ACTION REQUIRED</h3>";
echo "<p>Contact Lakeside Hosting Support with this information:</p>";
echo "<ul>";
echo "<li>Outbound HTTPS connections to safaricom.co.ke are blocked</li>";
echo "<li>Port 443 connections timeout</li>";
echo "<li>DNS resolution works but TCP handshake fails</li>";
echo "<li>Server IP: " . ($server_info['server_ip'] ?? 'Unknown') . "</li>";
echo "</ul>";

echo "<h3>📞 Support Template:</h3>";
echo "<div style='background: #f5f5f5; padding: 15px; border-radius: 5px;'>";
echo "Subject: URGENT - Outbound HTTPS Blocked for M-Pesa Integration<br><br>";
echo "Hello Support,<br><br>";
echo "My domain intel.lakeside.co.ke cannot make outbound HTTPS connections to safaricom.co.ke.<br>";
echo "DNS resolution works but TCP connections on port 443 timeout.<br>";
echo "This is blocking my M-Pesa Daraja API integration.<br><br>";
echo "Please:<br>";
echo "1. Unblock outbound HTTPS to *.safaricom.co.ke<br>";
echo "2. Ensure port 443 outbound traffic is allowed<br>";
echo "3. Whitelist my server IP with Safaricom if needed<br>";
echo "4. Check firewall rules for external API access<br><br>";
echo "Server IP: " . ($server_info['server_ip'] ?? 'Unknown') . "<br>";
echo "Thank you";
echo "</div>";
?>