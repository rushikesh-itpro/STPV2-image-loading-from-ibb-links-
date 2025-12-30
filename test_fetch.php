<?php
// Diagnostic tool to test Google Sheets fetching
header('Content-Type: text/html; charset=utf-8');

$sheetId = $_GET['id'] ?? '';

if (empty($sheetId)) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Google Sheets Fetch Tester</title>
        <style>
            body { font-family: Arial; padding: 20px; background: #f5f5f5; }
            .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }
            input { width: 100%; padding: 10px; margin: 10px 0; font-size: 14px; }
            button { padding: 12px 30px; background: #4CAF50; color: white; border: none; cursor: pointer; font-size: 16px; }
            button:hover { background: #45a049; }
            .result { margin-top: 20px; padding: 15px; background: #f9f9f9; border-left: 4px solid #4CAF50; }
            .error { border-left-color: #f44336; background: #ffebee; }
            pre { overflow-x: auto; background: #263238; color: #aed581; padding: 15px; border-radius: 4px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🔍 Google Sheets Fetch Tester</h1>
            <p>Test if your Google Sheet can be fetched</p>
            
            <form method="GET">
                <label>Enter Sheet ID (the long part from URL):</label>
                <input type="text" name="id" placeholder="e.g., 2PACX-1vQUPZAXb9BcQytuj4NW5Sa5D1BBA4fVmAqpxqxWRTwbjfIMRP9788dmX1fwUJZuwgPRWuphkQypGiNK" required>
                <button type="submit">Test Fetch</button>
            </form>
            
            <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 4px;">
                <strong>How to get Sheet ID:</strong>
                <ul>
                    <li>From URL like <code>/d/SHEET_ID/edit</code> → Use <code>SHEET_ID</code></li>
                    <li>From URL like <code>/d/e/2PACX-.../pubhtml</code> → Use the <code>2PACX-...</code> part</li>
                </ul>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

echo '<div class="container">';
echo '<h1>Testing Sheet ID: ' . htmlspecialchars($sheetId) . '</h1>';

// Detect if it's a PACX (published) or regular sheet
$isPACX = strpos($sheetId, '2PACX-') !== false;

echo '<h2>Sheet Type: ' . ($isPACX ? 'Published Sheet' : 'Regular Shared Sheet') . '</h2>';

// Build URLs to try
if ($isPACX) {
    $urls = [
        "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?output=csv",
        "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?gid=0&single=true&output=csv"
    ];
} else {
    $urls = [
        "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv",
        "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv&gid=0"
    ];
}

echo '<h2>Trying URLs:</h2>';
$success = false;

foreach ($urls as $index => $url) {
    echo '<div class="result">';
    echo '<h3>URL #' . ($index + 1) . ':</h3>';
    echo '<code>' . htmlspecialchars($url) . '</code><br><br>';
    
    $startTime = microtime(true);
    
    // Use cURL instead of file_get_contents
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    $endTime = microtime(true);
    $fetchTime = round(($endTime - $startTime) * 1000, 2);
    
    if ($result === false || $httpCode != 200) {
        echo '<div class="error"><strong>❌ Failed to fetch</strong><br>';
        echo 'HTTP Code: ' . $httpCode . '<br>';
        if ($curlError) echo 'Error: ' . htmlspecialchars($curlError);
        echo '</div>';
    } else {
        $length = strlen($result);
        echo '<strong>✅ Successfully fetched!</strong><br>';
        echo 'Size: ' . number_format($length) . ' bytes<br>';
        echo 'Time: ' . $fetchTime . ' ms<br><br>';
        
        // Check content type
        $first500 = substr($result, 0, 500);
        if (strpos($first500, '<!DOCTYPE') !== false || strpos($first500, '<html') !== false) {
            echo '<div class="error">⚠️ Warning: Response looks like HTML, not CSV</div>';
            echo '<strong>First 500 characters:</strong>';
            echo '<pre>' . htmlspecialchars($first500) . '</pre>';
        } else {
            echo '<div style="background: #c8e6c9; padding: 10px; border-radius: 4px;"><strong>✅ Valid CSV detected!</strong></div>';
            
            // Parse CSV
            $lines = str_getcsv($result, "\n");
            $rowCount = 0;
            $preview = [];
            
            foreach ($lines as $line) {
                if (trim($line) === '') continue;
                $row = str_getcsv($line);
                if ($rowCount < 5) {
                    $preview[] = $row;
                }
                $rowCount++;
            }
            
            echo '<br><strong>Total Rows:</strong> ' . $rowCount;
            echo '<br><strong>First 5 rows:</strong>';
            echo '<pre>';
            foreach ($preview as $i => $row) {
                echo 'Row ' . ($i + 1) . ': ' . json_encode($row, JSON_PRETTY_PRINT) . "\n";
            }
            echo '</pre>';
            
            $success = true;
            break; // Found working URL
        }
    }
    echo '</div>';
}

if (!$success) {
    echo '<div class="result error">';
    echo '<h2>❌ No working URL found</h2>';
    echo '<strong>Troubleshooting steps:</strong>';
    echo '<ol>';
    echo '<li>Go to your Google Sheet</li>';
    echo '<li>Click <strong>File → Share → Publish to web</strong></li>';
    echo '<li>In the dropdown, select <strong>Comma-separated values (.csv)</strong></li>';
    echo '<li>Click <strong>Publish</strong></li>';
    echo '<li>Copy the published link and extract the ID</li>';
    echo '<li>Try again with the new ID</li>';
    echo '</ol>';
    echo '</div>';
} else {
    echo '<div class="result" style="background: #c8e6c9;">';
    echo '<h2>✅ Success! Your sheet is accessible</h2>';
    echo '<p>You can now use this sheet with the import tool.</p>';
    echo '</div>';
}

echo '</div>';
?>