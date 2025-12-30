<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Database configuration
$host = 'localhost';
$dbname = 'sheet_importer';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$sheetId = $input['sheetId'] ?? '';
$sheetName = $input['sheetName'] ?? 'Sheet1';

if (!$sheetId) {
    echo json_encode([
        'success' => false,
        'message' => 'Sheet ID is required'
    ]);
    exit;
}

// Function to fetch data from Google Sheets 
function fetchGoogleSheetData($sheetId, $sheetName)
{
    $isPACX = strpos($sheetId, '2PACX-') !== false;

    if ($isPACX) {
        $urls = [
            "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?output=csv",
            "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?gid=0&single=true&output=csv"
        ];
    } else {
        $urls = [
            "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv&sheet=" . urlencode($sheetName),
            "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv&gid=0",
            "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv"
        ];
    }

    $csv = false;

    foreach ($urls as $url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/csv,text/plain,application/csv,*/*'
        ]);

        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($result !== false && $httpCode == 200 && strlen($result) > 50) {
            $firstChars = substr($result, 0, 200);
            if (
                strpos($firstChars, '<!DOCTYPE') === false &&
                strpos($firstChars, '<html') === false &&
                strpos($firstChars, '<?xml') === false
            ) {
                $csv = $result;
                break;
            }
        }
    }

    if ($csv === false || strlen($csv) == 0) {
        return false;
    }

    $data = [];
    $rows = explode("\n", $csv);

    foreach ($rows as $row) {
        $row = trim($row);
        if ($row === '') {
            continue;
        }

        $parsed = str_getcsv($row);

        $hasData = false;
        foreach ($parsed as $cell) {
            if (trim($cell) !== '') {
                $hasData = true;
                break;
            }
        }

        if ($hasData) {
            $data[] = $parsed;
        }
    }

    return $data;
}

// Function to create table if not exists
function createTableIfNotExists($pdo)
{
    $sql = "CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_name VARCHAR(255) NOT NULL,
        project_name VARCHAR(255) NOT NULL,
        description TEXT,
        project_type VARCHAR(100),
        location VARCHAR(255),
        project_link VARCHAR(500),
        image_url VARCHAR(500),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_project (client_name, project_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
}

// Function to clear all data from table
function clearAllData($pdo)
{
    try {
        $pdo->exec("TRUNCATE TABLE projects");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Function to insert record
function insertRecord($pdo, $data)
{
    try {
        $sql = "INSERT INTO projects (client_name, project_name, description, project_type, location, project_link, image_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            $data['client_name'],
            $data['project_name'],
            $data['description'],
            $data['project_type'],
            $data['location'],
            $data['project_link'],
            $data['image_url']
        ]);
    } catch (PDOException $e) {
        return false;
    }
}

// Main processing
try {
    createTableIfNotExists($pdo);

    if ($action === 'sync') {
        if (!clearAllData($pdo)) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to clear existing data from database'
            ]);
            exit;
        }

        $sheetData = fetchGoogleSheetData($sheetId, $sheetName);

        if (!$sheetData || count($sheetData) < 1) {
            echo json_encode([
                'success' => false,
                'message' => 'Unable to fetch data from Google Sheets. Please ensure: 1) Sheet is published to web as CSV, 2) The published link is accessible, 3) Sheet contains data with headers'
            ]);
            exit;
        }

        if (count($sheetData) < 2) {
            echo json_encode([
                'success' => false,
                'message' => 'Sheet contains only headers or is empty. Please add data rows below the header row.'
            ]);
            exit;
        }

        // Remove header row
        $headers = array_shift($sheetData);

        $stats = [
            'total' => 0,
            'inserted' => 0,
            'errors' => 0
        ];

        foreach ($sheetData as $row) {
            // Skip completely empty rows
            $hasData = false;
            foreach ($row as $cell) {
                if (trim($cell) !== '') {
                    $hasData = true;
                    break;
                }
            }

            if (!$hasData) {
                continue;
            }

            // Ensure we have at least 7 columns (added image_url)
            while (count($row) < 7) {
                $row[] = '';
            }

            $stats['total']++;

            $data = [
                'client_name' => trim($row[0] ?? ''),
                'project_name' => trim($row[1] ?? ''),
                'description' => trim($row[2] ?? ''),
                'project_type' => trim($row[3] ?? ''),
                'location' => trim($row[4] ?? ''),
                'project_link' => trim($row[5] ?? ''),
                'image_url' => trim($row[6] ?? '') // New column for image URL
            ];

            // Skip if client name or project name is empty
            if (empty($data['client_name']) || empty($data['project_name'])) {
                $stats['total']--;
                $stats['errors']++;
                continue;
            }

            if (insertRecord($pdo, $data)) {
                $stats['inserted']++;
            } else {
                $stats['errors']++;
            }
        }

        $message = "Sync completed! Database cleared and {$stats['inserted']} records imported from Google Sheets.";

        if ($stats['errors'] > 0) {
            $message .= " ({$stats['errors']} rows had errors or missing required fields)";
        }

        echo json_encode([
            'success' => true,
            'message' => $message,
            'stats' => $stats
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action. Use "sync" to synchronize data.'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}