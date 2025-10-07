<?php
/**
 * Test script for PHP MCP Stock Server
 */

echo "Testing PHP MCP Stock Server...\n";

// Test 1: Check PHP version
echo "PHP Version: " . phpversion() . "\n";

// Test 2: Check required extensions
$requiredExtensions = ['json', 'curl'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✓ Extension $ext is loaded\n";
    } else {
        echo "✗ Extension $ext is NOT loaded\n";
    }
}

// Test 3: Test JSON-RPC request format
$testRequest = [
    'jsonrpc' => '2.0',
    'method' => 'initialize',
    'id' => 1,
    'params' => [
        'protocolVersion' => '2024-11-05',
        'capabilities' => []
    ]
];

echo "\nTest JSON-RPC Request:\n";
echo json_encode($testRequest, JSON_PRETTY_PRINT) . "\n";

// Test 4: Check if server file is executable
$serverFile = __DIR__ . '/server.php';
if (is_readable($serverFile)) {
    echo "✓ Server file is readable: $serverFile\n";
} else {
    echo "✗ Server file is NOT readable: $serverFile\n";
}

// Test 5: Check environment configuration
echo "\nTesting environment configuration...\n";

// Load .env file if it exists
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    echo "✓ .env file found\n";
    
    // Simple .env parser
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            putenv(trim($name) . '=' . trim($value));
        }
    }
} else {
    echo "⚠ .env file not found (will use fallback configuration)\n";
}

$apiKey = getenv('ALPHA_VANTAGE_API_KEY') ?: 'demo';
if ($apiKey !== 'demo' && $apiKey !== 'your_api_key_here') {
    echo "✓ Custom API key configured\n";
} else {
    echo "⚠ Using demo/fallback API key\n";
}

// Test 6: Test Alpha Vantage API connectivity
echo "\nTesting Alpha Vantage API connectivity...\n";
$testUrl = "https://www.alphavantage.co/query?function=GLOBAL_QUOTE&symbol=IBM&apikey=$apiKey";

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $testUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response !== false && $httpCode === 200) {
    echo "✓ Alpha Vantage API is accessible (HTTP $httpCode)\n";
    $data = json_decode($response, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "✓ API returned valid JSON\n";
    } else {
        echo "✗ API returned invalid JSON\n";
    }
} else {
    echo "✗ Alpha Vantage API is NOT accessible (HTTP $httpCode)\n";
}

echo "\nTest completed!\n";
echo "\nTo start the MCP server, run:\n";
echo "php server.php\n";
echo "\nTo add to VS Code, use Ctrl+Shift+P and search for 'MCP' then add the server configuration.\n";
?>
