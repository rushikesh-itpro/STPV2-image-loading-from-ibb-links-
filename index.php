<?php
// Database configuration
$host = 'localhost';
$dbname = 'STPV2(latest)';
$username = 'root';
$password = '';

// Connect to database
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle search query
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$projects = [];

if (!empty($searchQuery)) {
    // Search across all columns including keywords
    $sql = "SELECT * FROM projects 
            WHERE client_name LIKE :search 
            OR project_name LIKE :search 
            OR description LIKE :search 
            OR keywords LIKE :search 
            OR project_type LIKE :search 
            OR location LIKE :search 
            ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['search' => "%$searchQuery%"]);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Get random 9 projects if no search
    $sql = "SELECT * FROM projects ORDER BY RAND() LIMIT 9";
    $stmt = $pdo->query($sql);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle AJAX sync request
if (isset($_POST['ajax_sync']) && $_POST['ajax_sync'] === 'true') {
    header('Content-Type: application/json');
    
    $sheetId = '2PACX-1vSpLN_RwZfwkyBXaITsqcJ4WgiPao9Wt-sc2zaRCN0-VEh-CHW7CLo2hE7Y1lZEEgP1fp1BWGZaKf62';
    $sheetName = 'Sheet1';
    
    // Function to fetch data from Google Sheets
    function fetchGoogleSheetData($sheetId, $sheetName) {
        $urls = [
            "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?output=csv",
            "https://docs.google.com/spreadsheets/d/e/{$sheetId}/pub?gid=0&single=true&output=csv"
        ];
        
        $csv = false;
        foreach ($urls as $url) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($result !== false && $httpCode == 200 && strlen($result) > 50) {
                $firstChars = substr($result, 0, 200);
                if (strpos($firstChars, '<!DOCTYPE') === false && 
                    strpos($firstChars, '<html') === false) {
                    $csv = $result;
                    break;
                }
            }
        }
        
        if ($csv === false) return false;
        
        $data = [];
        $rows = explode("\n", $csv);
        
        foreach ($rows as $row) {
            $row = trim($row);
            if ($row === '') continue;
            
            $parsed = str_getcsv($row);
            $hasData = false;
            foreach ($parsed as $cell) {
                if (trim($cell) !== '') {
                    $hasData = true;
                    break;
                }
            }
            if ($hasData) $data[] = $parsed;
        }
        
        return $data;
    }
    
    try {
        // Clear existing data
        $pdo->exec("TRUNCATE TABLE projects");
        
        // Fetch new data
        $sheetData = fetchGoogleSheetData($sheetId, $sheetName);
        
        if (!$sheetData || count($sheetData) < 2) {
            echo json_encode(['success' => false, 'message' => 'Unable to fetch data from Google Sheets']);
            exit;
        }
        
        // Remove headers
        array_shift($sheetData);
        
        $stats = ['total' => 0, 'inserted' => 0, 'errors' => 0];
        
        $sql = "INSERT INTO projects (client_name, project_name, description, keywords, project_type, location, project_link, image_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        foreach ($sheetData as $row) {
            while (count($row) < 8) $row[] = '';
            
            $data = [
                trim($row[0] ?? ''),
                trim($row[1] ?? ''),
                trim($row[2] ?? ''),
                trim($row[3] ?? ''), // keywords
                trim($row[4] ?? ''),
                trim($row[5] ?? ''),
                trim($row[6] ?? ''),
                trim($row[7] ?? '')
            ];
            
            if (empty($data[0]) || empty($data[1])) continue;
            
            $stats['total']++;
            if ($stmt->execute($data)) {
                $stats['inserted']++;
            } else {
                $stats['errors']++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Synced successfully! {$stats['inserted']} records imported.",
            'stats' => $stats
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The VR Company - Explore Our World of Projects</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
        }

        .hero-section {
            position: relative;
            min-height: auto;
            margin-bottom: 60px;
            background: #ffffff;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 69px;
            left: 116px;
            right: 0;
            bottom: 0;
            background-image: url('./images/Rectangle 1.jpg');
            width: 1208px;
            height: 418px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            border-radius: 24px;
            opacity: 1;
            z-index: 1;
        }

        .content-wrapper {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .logo {
            padding: 40px 60px;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 73px;
            height: 81px;
            top: 101px;
            left: 113px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(20, 20, 40, 0.6);
            position: relative;
        }

        .logo-circle-left,
        .logo-circle-right {
            position: absolute;
            width: 6px;
            height: 6px;
            border: 2px solid #5dd5f5;
            border-radius: 50%;
        }

        .logo-circle-left {
            left: 4px;
            top: 50%;
            transform: translateY(-50%);
        }

        .logo-circle-right {
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .logo-title {
            font-size: 24px;
            font-weight: 600;
            color: #ffffff;
            letter-spacing: 0.5px;
        }

        .logo-subtitle {
            font-size: 16px;
            font-weight: 400;
            color: #5dd5f5;
            letter-spacing: 1px;
        }

        .hero-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 40px 120px;
            text-align: center;
        }

        .hero-title {
            font-size: 46px;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 24px;
            letter-spacing: -1px;
            line-height: 1.1;
        }

        .hero-subtitle {
            font-size: 18px;
            font-weight: 400;
            color: #ffffff;
            max-width: 700px;
            line-height: 1.6;
            margin-bottom: 80px;
        }

        .search-container {
            background-color: #ffffff;
            position: absolute;
            top: 419px;
            left: 166px;
            border-radius: 24px;
            width: 1108px;
            height: 135px;
            max-width: 1200px;
            display: flex;
            gap: 20px;
            align-items: center;
            padding: 0 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .search-box {
            width: 788px;
            height: 62px;
            flex: 1;
            background: #ffffff;
            border: 2px solid rgba(0, 0, 0, 0.2);
            border-radius: 12px;
            padding: 28px 32px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .search-box ::placeholder {
            font-size: 18px;
        }

        .search-icon {
            width: 24px;
            height: 24px;
            color: rgba(0, 0, 0, 0.4);
        }

        .search-input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 18px;
            color: rgba(0, 0, 0, 0.8);
            background: transparent;
        }

        .search-input::placeholder {
            color: #b0b0c0;
        }

        .refresh-icon {
            width: 20px;
            height: 26.25px;
            color: rgba(0, 0, 0, 0.6);
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .refresh-icon:hover {
            transform: rotate(180deg);
        }

        .clear-icon {
            width: 20px;
            height: 20px;
            color: rgba(0, 0, 0, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
            margin-left: 8px;
        }

        .clear-icon:hover {
            color: rgba(0, 0, 0, 0.8);
            transform: scale(1.1);
        }

        .search-button {
            width: 203px;
            height: 62px;
            background: linear-gradient(135deg, #9b6bd6 20%, #4f86c6 80%);
            color: #ffffff;
            font-size: 22px;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
        }

        .search-button:hover {
            background: linear-gradient(135deg, #7a63d4 20%, #4f86c6 80%);
        }

        .sync-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 160px;
            height: 55px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
            z-index: 1000;
            display: none;
        }

        .sync-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .sync-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            z-index: 10000;
            display: none;
            animation: slideIn 0.3s ease-out;
        }

        .toast.success {
            background: linear-gradient(135deg, #34a853 0%, #2d8f47 100%);
        }

        .toast.error {
            background: linear-gradient(135deg, #ea4335 0%, #c5221f 100%);
        }

        .toast.info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Custom Confirmation Modal */
        .confirm-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 10000;
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .confirm-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.9);
            background: white;
            border-radius: 24px;
            padding: 40px;
            max-width: 480px;
            width: 90%;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
            z-index: 10001;
            animation: popIn 0.3s ease-out forwards;
        }

        @keyframes popIn {
            to {
                transform: translate(-50%, -50%) scale(1);
            }
        }

        .confirm-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: bounce 0.6s ease-out;
        }

        @keyframes bounce {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }

        .confirm-icon svg {
            width: 40px;
            height: 40px;
            color: white;
        }

        .confirm-title {
            text-align: center;
            font-size: 26px;
            font-weight: 600;
            color: #333;
            margin-bottom: 16px;
        }

        .confirm-message {
            text-align: center;
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .confirm-buttons {
            display: flex;
            gap: 16px;
        }

        .confirm-btn {
            flex: 1;
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .confirm-btn-cancel {
            background: #f1f3f5;
            color: #666;
        }

        .confirm-btn-cancel:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }

        .confirm-btn-confirm {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .confirm-btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .confirm-btn-confirm:active {
            transform: translateY(0);
        }

        .projects-section {
            background: #ffffff;
            padding: 0;
            top: 614px;
        }

        .projects-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 55px;
            max-width: 1208px;
            margin: 0 auto;
            margin-bottom: 100px;
        }

       .project-card {
    background: #ffffff;
    border-radius: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: pointer;
    width: 361px;
    height: 535px;
}

.project-card::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    top: 200px; /* Same as virtual-tour-badge position */
    bottom: 0;
   background: linear-gradient(179.67deg, rgba(0, 0, 0, 0) 50.09%, rgba(0, 0, 0, 0.8) 99.72%),
linear-gradient(179.67deg, rgba(0, 0, 0, 0) 50.09%, rgba(0, 0, 0, 0.8) 99.72%),
linear-gradient(179.67deg, rgba(0, 0, 0, 0) 50.09%, rgba(0, 0, 0, 0.6) 99.72%);

    z-index: 1;
    pointer-events: none;
}

.project-card:hover {
    transform: translateY(-8px);
}

.card-image {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    z-index: 0;
}

.virtual-tour-badge {
    position: absolute;
    max-width: 200px;
    height: auto;
    min-height: 26px;
    top: 20px;
    left: 20px;
    background: rgba(255, 255, 255, 1);
    color: black;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 10px;
    line-height: 1.0;
    font-weight: 400;
    /* border: 1px solid black; */
    z-index: 2;
}

.card-content {
    position: relative;
    padding: 377px 28px 28px;
    color: #ffffff;
    z-index: 3;
    display: flex;
    flex-direction: column;
    height: 100%;
}

/* Rest of your CSS remains the same */
        .card-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 0px;
            color: #ffffff;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            z-index: 3;
        }

        .card-location {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 17px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 16px;
            font-weight: 400;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.3;
             z-index: 4;
        }

        .card-location span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
             z-index: 4;
        }

        .location-icon {
            width: 20px;
            height: 28px;
            fill: #c084fc;
            flex-shrink: 0;
            z-index: 4;
        }

        .card-description {
            width: 300px;
            height: 50px;
            font-size: 14px;
            font-weight: 400;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.8);
            word-wrap: break-word;
            overflow-wrap: break-word;
            overflow: hidden;
            text-overflow: ellipsis;
            /* white-space: nowrap; */
            padding-right: 50px;
            margin-bottom: 0;
            z-index: 4;
        }

        .card-arrow {
            position: absolute;
            top: 462px;
            left: 305px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 4;
        }

        .card-arrow svg {
            width: 20px;
            height: 20px;
            fill: #000000;
            transition: transform 0.3s ease;
            z-index: 4;
        }

        .project-card .card-arrow:hover {
            background: #c084fc;
        }

        .project-card:hover .card-arrow svg {
            fill: #ffffff;
            transform: translateX(4px);
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            font-size: 18px;
        }

      /* ================================
   TABLET RESPONSIVE (≤ 768px)
================================ */
@media (max-width: 768px) {

    .hero-section::before {
        left: 20px;
        right: 20px;
        width: auto;
        height: 320px;
        border-radius: 20px;
    }

    .logo {
        padding: 20px;
    }

    .hero-title {
        font-size: 32px;
        text-align: center;
    }

    .hero-subtitle {
        font-size: 16px;
        text-align: center;
        padding: 0 20px;
    }

    .search-container {
        position: relative;
        top: auto;
        left: auto;
        width: 90%;
        height: auto;
        margin: 30px auto 0;
        padding: 20px;
        flex-direction: column;
        gap: 16px;
    }

    .search-box {
        width: 100%;
        height: 56px;
        padding: 16px 20px;
    }

    .search-button {
        width: 100%;
        height: 56px;
        font-size: 18px;
    }

    .projects-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
        padding: 0 20px;
    }

    .project-card {
        width: 100%;
        height: 500px;
    }

    .card-content {
        padding: 340px 22px 24px;
    }

    .card-arrow {
        top: 440px;
        left: auto;
        right: 20px;
    }

    .virtual-tour-badge {
        top: 320px;
    }
}


/* ================================
   MOBILE RESPONSIVE (≤ 360px)
================================ */
@media (max-width: 360px) {

    body {
        overflow-x: hidden;
    }

    .hero-section::before {
        height: 260px;
        border-radius: 16px;
        left: 12px;
        right: 12px;
    }

    .logo {
        padding: 16px;
    }

    .logo-icon {
        width: 55px;
        height: 60px;
    }

    .hero-title {
        font-size: 24px;
        line-height: 1.3;
    }

    .hero-subtitle {
        font-size: 14px;
        line-height: 1.5;
        padding: 0 10px;
    }

    .search-container {
        width: 92%;
        padding: 16px;
        gap: 14px;
        border-radius: 18px;
    }

    .search-box {
        height: 52px;
        padding: 14px 16px;
    }

    .search-input {
        font-size: 15px;
    }

    .search-button {
        height: 50px;
        font-size: 16px;
    }

    .projects-grid {
        grid-template-columns: 1fr;
        gap: 20px;
        padding: 0 16px;
    }

    .project-card {
        height: 470px;
        border-radius: 20px;
    }

    .virtual-tour-badge {
        top: 300px;
        font-size: 11px;
        padding: 6px 12px;
    }

    .card-content {
        padding: 320px 18px 20px;
    }

    .card-title {
        font-size: 18px;
    }

    .card-location {
        font-size: 14px;
    }

    .card-description {
        font-size: 13px;
        width: 100%;
        padding-right: 0;
    }

    .card-arrow {
        top: auto;
        bottom: 18px;
        right: 18px;
        left: auto;
    }

    .sync-button {
        width: 140px;
        height: 48px;
        font-size: 14px;
        bottom: 20px;
        right: 20px;
    }
}

    </style>
</head>
<body>
    <div id="toast" class="toast"></div>
    
    <!-- Custom Confirmation Modal -->
    <div class="confirm-modal-overlay" id="confirmModal">
        <div class="confirm-modal">
            <div class="confirm-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
            </div>
            <div class="confirm-title">Sync Data from Google Sheets?</div>
            <div class="confirm-message">
                This will fetch fresh data from your Google Sheet and update the database. Any current data will be refreshed.
            </div>
            <div class="confirm-buttons">
                <button class="confirm-btn confirm-btn-cancel" onclick="closeConfirmModal()">Cancel</button>
                <button class="confirm-btn confirm-btn-confirm" onclick="confirmSync()">Yes, Sync Now</button>
            </div>
        </div>
    </div>
    
    <button class="sync-button" onclick="syncData()" id="syncBtn">
        <span id="syncBtnText">🔄 Sync Now</span>
    </button>

    <div class="hero-section">
        <div class="content-wrapper">
            <div class="logo">
                <div class="logo-container">
                    <img class="logo-icon" src="./images/VR LOGO 1 (3) 1.png" alt="">
                </div>
            </div>

            <div class="hero-content">
                <h1 class="hero-title">Explore Our World of Projects</h1>
                <p class="hero-subtitle">Step inside the future of real estate discovery through our <br>high-fidelity 3D tours.</p>
            </div>

            <div class="search-container">
                <form method="GET" style="display: flex; gap: 20px; width: 100%; align-items: center;">
                    <div class="search-box">
                        <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" name="search" class="search-input" placeholder="Search by services, project name, keywords" value="<?php echo htmlspecialchars($searchQuery); ?>">
                        <?php if (!empty($searchQuery)): ?>
                            <svg class="clear-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" onclick="clearSearch()">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        <?php endif; ?>
                        <svg class="refresh-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" onclick="syncData()" title="Sync from Google Sheets">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                    </div>
                    <button type="submit" class="search-button">Search</button>
                </form>
            </div>
        </div>
    </div>

    <section class="projects-section">
        <div class="projects-grid">
            <?php if (count($projects) > 0): ?>
                <?php foreach ($projects as $project): ?>
                    <div class="project-card" onclick="openProject('<?php echo htmlspecialchars($project['project_link']); ?>')">
                        <div class="card-image" style="background-image: url('<?php 
                            echo !empty($project['image_url']) 
                                ? htmlspecialchars($project['image_url']) 
                                : './images/building.png'; 
                        ?>');">
                            <div class="virtual-tour-badge"><?php echo htmlspecialchars($project['project_type']); ?></div>
                        </div>
                        <div class="card-content">
                            <h3 class="card-title"><?php echo htmlspecialchars($project['project_name']); ?></h3>
                            <div class="card-location">
                                <img class="location-icon" src="./images/gps.png" alt="">
                                <span><?php echo htmlspecialchars($project['location']); ?></span>
                            </div>
                            <p class="card-description"><?php echo htmlspecialchars($project['description']); ?></p>
                            <div class="card-arrow">
                                <img src="./images/next.svg" alt="">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results" style="grid-column: 1 / -1;">
                    <h3>No projects found</h3>
                    <p>Try a different search term or click "Sync Now" to load data from Google Sheets.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        async function clearSearch(event) {
            if (event) event.preventDefault();
            
            const searchInput = document.querySelector('.search-input');
            searchInput.value = '';
            
            // Fetch projects without search query using AJAX
            try {
                const response = await fetch(window.location.pathname, {
                    method: 'GET'
                });
                
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                // Update the projects grid
                const newGrid = doc.querySelector('.projects-grid');
                const currentGrid = document.querySelector('.projects-grid');
                if (newGrid && currentGrid) {
                    currentGrid.innerHTML = newGrid.innerHTML;
                }
                
                // Update URL without page reload
                window.history.pushState({}, '', window.location.pathname);
            } catch (error) {
                console.error('Error clearing search:', error);
            }
        }

        async function performSearch(event) {
            event.preventDefault();
            
            const searchInput = document.querySelector('.search-input');
            const searchQuery = searchInput.value.trim();
            
            try {
                const url = searchQuery 
                    ? `${window.location.pathname}?search=${encodeURIComponent(searchQuery)}`
                    : window.location.pathname;
                
                const response = await fetch(url, {
                    method: 'GET'
                });
                
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                // Update the projects grid
                const newGrid = doc.querySelector('.projects-grid');
                const currentGrid = document.querySelector('.projects-grid');
                if (newGrid && currentGrid) {
                    currentGrid.innerHTML = newGrid.innerHTML;
                }
                
                // Update URL without page reload
                window.history.pushState({}, '', url);
                
                // Update clear button visibility
                updateClearButton();
            } catch (error) {
                console.error('Error performing search:', error);
            }
        }

        function updateClearButton() {
            const searchInput = document.querySelector('.search-input');
            const searchBox = document.querySelector('.search-box');
            const existingClearBtn = searchBox.querySelector('.clear-icon');
            
            if (searchInput.value.trim() !== '') {
                if (!existingClearBtn) {
                    const clearBtn = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    clearBtn.setAttribute('class', 'clear-icon');
                    clearBtn.setAttribute('fill', 'none');
                    clearBtn.setAttribute('stroke', 'currentColor');
                    clearBtn.setAttribute('viewBox', '0 0 24 24');
                    clearBtn.onclick = clearSearch;
                    clearBtn.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>';
                    
                    const refreshIcon = searchBox.querySelector('.refresh-icon');
                    searchBox.insertBefore(clearBtn, refreshIcon);
                }
            } else {
                if (existingClearBtn) {
                    existingClearBtn.remove();
                }
            }
        }

        function openProject(link) {
            if (link && link.trim() !== '') {
                window.open(link, '_blank');
            }
        }

        function showToast(message, type) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type}`;
            toast.style.display = 'block';
            
            setTimeout(() => {
                toast.style.display = 'none';
            }, 4000);
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
        }

        function syncData() {
            document.getElementById('confirmModal').style.display = 'block';
        }

        async function confirmSync() {
            closeConfirmModal();
            
            const btnText = document.getElementById('syncBtnText');
            const refreshIcon = document.querySelector('.refresh-icon');
            
            if (refreshIcon) {
                refreshIcon.style.pointerEvents = 'none';
                refreshIcon.style.opacity = '0.5';
            }
            
            showToast('⏳ Syncing data from Google Sheets...', 'info');
            
            try {
                const formData = new FormData();
                formData.append('ajax_sync', 'true');
                
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('✅ ' + result.message, 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showToast('❌ ' + result.message, 'error');
                    if (refreshIcon) {
                        refreshIcon.style.pointerEvents = 'auto';
                        refreshIcon.style.opacity = '1';
                    }
                }
            } catch (error) {
                showToast('❌ Sync failed: ' + error.message, 'error');
                if (refreshIcon) {
                    refreshIcon.style.pointerEvents = 'auto';
                    refreshIcon.style.opacity = '1';
                }
            }
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('confirmModal');
            if (event.target === modal) {
                closeConfirmModal();
            }
        });

        // Update clear button on input change
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('.search-input');
            searchInput.addEventListener('input', updateClearButton);
            
            const searchForm = document.querySelector('.search-container form');
            searchForm.addEventListener('submit', performSearch);
        });
    </script>
</body>
</html>