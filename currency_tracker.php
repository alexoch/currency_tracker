<?php
/**
 * Currency Tracker - Fetches currency data, stores it, compares with previous day, and sends Telegram notifications
 * Designed to run via cron at 9 AM GMT+0
 */

// Load environment variables from .env file
$envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';
if (!file_exists($envFile)) {
    die("Error: .env file not found. Please create .env file in the script directory.\n");
}

$envVars = parseEnvFile($envFile);

// Configuration
define('HISTORY_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'currency_history');
define('API_URL', $envVars['API_URL'] ?? 'https://api.exchangerate-api.com/v4/latest/USD');
define('TELEGRAM_BOT_TOKEN', $envVars['TELEGRAM_BOT_TOKEN'] ?? '');
define('TELEGRAM_CHAT_ID', $envVars['TELEGRAM_CHAT_ID'] ?? '');
define('TRACKED_CURRENCIES', $envVars['TRACKED_CURRENCIES'] ?? 'EUR');
define('CHANGE_THRESHOLD', floatval($envVars['CHANGE_THRESHOLD'] ?? '0.01'));

// Initialize
initializeHistoryDirectory();

// Main execution
try {
    // Fetch current currency data
    $currentData = fetchCurrencyData();

    if (!$currentData) {
        throw new Exception('Failed to fetch currency data from API');
    }

    // Save current data
    saveCurrencyData($currentData);

    // Get previous day's data
    $previousData = getPreviousDayData();

    // Compare and generate messages
    if ($previousData) {
        $messages = compareCurrencyData($currentData, $previousData);

        // Send messages to Telegram
        if (!empty($messages)) {
            foreach ($messages as $message) {
                sendTelegramMessage($message);
            }
        }
    } else {
        // First run - send info message
        $message = "🔄 Currency Tracker started. First data collection completed.\n";
        $message .= "Rates will be compared from tomorrow onwards.";
        sendTelegramMessage($message);
    }

    logMessage('Execution completed successfully');

} catch (Exception $e) {
    $errorMsg = "❌ Currency Tracker Error: " . $e->getMessage();
    logMessage($errorMsg);
    sendTelegramMessage($errorMsg);
}

// Functions
function initializeHistoryDirectory() {
    if (!is_dir(HISTORY_DIR)) {
        mkdir(HISTORY_DIR, 0755, true);
    }
}

function fetchCurrencyData() {
    $options = [
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'user_agent' => 'Currency Tracker PHP/1.0'
        ]
    ];

    $context = stream_context_create($options);
    $response = @file_get_contents(API_URL, false, $context);

    if ($response === false) {
        return null;
    }

    return json_decode($response, true);
}

function saveCurrencyData($data) {
    if (!is_array($data)) {
        throw new Exception('Invalid API response structure');
    }

    // Filter for currency pair with currencyCodeA=978 and currencyCodeB=980
    $filteredData = null;
    foreach ($data as $item) {
        if (isset($item['currencyCodeA'], $item['currencyCodeB']) &&
            $item['currencyCodeA'] == 978 &&
            $item['currencyCodeB'] == 980) {
            $filteredData = $item;
            break;
        }
    }

    if (!$filteredData) {
        throw new Exception('Currency pair 978-980 not found in API response');
    }

    $filename = HISTORY_DIR . DIRECTORY_SEPARATOR . date('Y-m-d') . '.json';

    // Don't overwrite if file already exists today
    if (file_exists($filename)) {
        return true;
    }

    $saveData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'date' => date('Y-m-d'),
        'data' => $filteredData
    ];

    if (file_put_contents($filename, json_encode($saveData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
        throw new Exception('Failed to save currency data to file');
    }

    return true;
}

function getPreviousDayData() {
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $filename = HISTORY_DIR . DIRECTORY_SEPARATOR . $yesterday . '.json';

    if (!file_exists($filename)) {
        return null;
    }

    $content = file_get_contents($filename);
    return json_decode($content, true);
}

function compareCurrencyData($current, $previous) {
    $messages = [];

    if (!isset($current['data']) || !isset($previous['data'])) {
        return $messages;
    }

    $currentData = $current['data'];
    $previousData = $previous['data'];

    // Extract rate from current and previous data (use rateBuy or rateCross)
    $currentRate = $currentData['rateSell'] ?? $currentData['rateCross'] ?? null;
    $previousRate = $previousData['rateSell'] ?? $previousData['rateCross'] ?? null;

    if (!$currentRate || !$previousRate) {
        return $messages;
    }

    $threshold = CHANGE_THRESHOLD;
    $change = $currentRate - $previousRate;
    $percentChange = ($change / $previousRate) * 100;

    if ($percentChange > $threshold) {
        $messages[] = sprintf(
            "📈 EUR/UAH is raising\n" .
            "Today rate: %.4f UAH\n" .
            "Yesterday rate: %.4f UAH\n" .
            "Change: +%.4f (%.2f%%)",
            $currentRate,
            $previousRate,
            $change,
            $percentChange
        );
    } elseif ($percentChange < -$threshold) {
        $messages[] = sprintf(
            "📉 EUR/UAH is falling\n" .
            "Today rate: %.4f UAH\n" .
            "Yesterday rate: %.4f UAH\n" .
            "Change: %.4f (%.2f%%)",
            $currentRate,
            $previousRate,
            $change,
            $percentChange
        );
    }

    return $messages;
}

function sendTelegramMessage($message) {
    if (empty(TELEGRAM_BOT_TOKEN) || empty(TELEGRAM_CHAT_ID) ||
        TELEGRAM_BOT_TOKEN === 'YOUR_BOT_TOKEN_HERE' ||
        TELEGRAM_CHAT_ID === 'YOUR_CHAT_ID_HERE') {
        logMessage('Telegram credentials not configured. Skipping: ' . substr($message, 0, 50));
        return false;
    }

    $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/sendMessage";

    $postData = [
        'chat_id' => TELEGRAM_CHAT_ID,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];

    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($postData),
            'timeout' => 10
        ]
    ];

    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);

    return $response !== false;
}

function logMessage($message) {
    $logFile = __DIR__ . DIRECTORY_SEPARATOR . 'currency_tracker.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

function parseEnvFile($filePath) {
    $envVars = [];

    if (!file_exists($filePath)) {
        return $envVars;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remove quotes if present
            if ((strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1) ||
                (strpos($value, "'") === 0 && strrpos($value, "'") === strlen($value) - 1)) {
                $value = substr($value, 1, -1);
            }

            $envVars[$key] = $value;
        }
    }

    return $envVars;
}

?>
