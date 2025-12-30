<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Sheets to MySQL Importer</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 800px;
            width: 100%;
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }

        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .input-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .button-group {
            margin-top: 30px;
        }

        button {
            width: 100%;
            padding: 18px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            display: none;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .loading {
            display: none;
            text-align: center;
            margin-top: 20px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .stats {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .stat-item:last-child {
            border-bottom: none;
        }

        .stat-label {
            color: #666;
            font-weight: 600;
        }

        .stat-value {
            color: #333;
            font-weight: bold;
        }

        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
            font-size: 14px;
            color: #0d47a1;
        }

        .info-box strong {
            display: block;
            margin-bottom: 5px;
        }

        /* Custom Alert Modal */
        .custom-alert-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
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

        .custom-alert-box {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.9);
            background: white;
            border-radius: 16px;
            padding: 30px;
            max-width: 450px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            z-index: 1001;
            animation: popIn 0.3s ease-out forwards;
        }

        @keyframes popIn {
            to {
                transform: translate(-50%, -50%) scale(1);
            }
        }

        .alert-icon {
            text-align: center;
            font-size: 48px;
            margin-bottom: 20px;
        }

        .alert-title {
            text-align: center;
            font-size: 22px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }

        .alert-message {
            text-align: center;
            color: #666;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .alert-buttons {
            display: flex;
            gap: 12px;
        }

        .alert-btn {
            flex: 1;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .alert-btn-cancel {
            background: #f1f1f1;
            color: #666;
        }

        .alert-btn-cancel:hover {
            background: #e0e0e0;
        }

        .alert-btn-confirm {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .alert-btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Google Sheets to MySQL</h1>
        <p class="subtitle">Sync your data seamlessly</p>

        <div class="info-box">
            <strong>⚠️ Important:</strong>
            The "Sync Now" button will delete all existing data in the database and replace it with fresh data from Google Sheets.
        </div>

        <div class="input-group">
            <label for="sheetUrl">Google Sheet URL or ID</label>
            <input type="text" id="sheetUrl" placeholder="Paste full URL or just the Sheet ID (e.g., 2PACX-1vQ...)">
        </div>

        <div class="input-group">
            <label for="sheetName">Sheet Name (Tab Name)</label>
            <input type="text" id="sheetName" placeholder="Sheet1" value="Sheet1">
        </div>

        <div class="button-group">
            <button  onclick="syncData()">Sync Now</button>
        </div>

        <div class="loading" id="loading">
            <div class="spinner"></div>
            <p style="margin-top: 10px; color: #666;">Syncing data...</p>
        </div>

        <div class="message" id="message"></div>

        <div class="stats" id="stats"></div>
    </div>

    <!-- Custom Alert Modal -->
    <div class="custom-alert-overlay" id="customAlert">
        <div class="custom-alert-box">
            <div class="alert-icon">⚠️</div>
            <div class="alert-title">Confirm Sync</div>
            <div class="alert-message">
                This will delete all existing data in the database and replace it with fresh data from Google Sheets. This action cannot be undone.
            </div>
            <div class="alert-buttons">
                <button class="alert-btn alert-btn-cancel" onclick="closeCustomAlert()">Cancel</button>
                <button class="alert-btn alert-btn-confirm" onclick="confirmSync()">Yes, Sync Now</button>
            </div>
        </div>
    </div>

    <script>
        function extractSheetId(url) {
            url = url.trim();
            
            // If it's already just the ID (starts with 2PACX or looks like an ID)
            if (url.match(/^[a-zA-Z0-9-_]+$/) && (url.startsWith('2PACX-') || url.length > 20)) {
                return url;
            }
            
            // Handle published sheet URL with /e/2PACX-
            let match = url.match(/\/e\/(2PACX-[a-zA-Z0-9-_]+)/);
            if (match) {
                return match[1];
            }
            
            // Handle regular sheet URL: /d/SHEET_ID/
            match = url.match(/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/);
            if (match) {
                return match[1];
            }
            
            // Handle /d/e/ format
            match = url.match(/\/spreadsheets\/d\/e\/([a-zA-Z0-9-_]+)/);
            if (match) {
                return match[1];
            }
            
            return null;
        }

        function showMessage(text, type) {
            const msgEl = document.getElementById('message');
            msgEl.textContent = text;
            msgEl.className = `message ${type}`;
            msgEl.style.display = 'block';
        }

        function showLoading(show) {
            document.getElementById('loading').style.display = show ? 'block' : 'none';
            document.querySelectorAll('button').forEach(btn => btn.disabled = show);
        }

        function showStats(data) {
            const statsEl = document.getElementById('stats');
            if (data) {
                statsEl.innerHTML = `
                    <div class="stat-item">
                        <span class="stat-label">Total Records Processed:</span>
                        <span class="stat-value">${data.total || 0}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Records Imported:</span>
                        <span class="stat-value">${data.inserted || 0}</span>
                    </div>
                    ${data.errors > 0 ? `
                    <div class="stat-item">
                        <span class="stat-label">Errors:</span>
                        <span class="stat-value" style="color: #d32f2f;">${data.errors}</span>
                    </div>
                    ` : ''}
                `;
                statsEl.style.display = 'block';
            } else {
                statsEl.style.display = 'none';
            }
        }

        async function syncData() {
            const url = document.getElementById('sheetUrl').value.trim();
            const sheetName = document.getElementById('sheetName').value.trim();

            if (!url) {
                showMessage('Please enter a Google Sheet URL', 'error');
                return;
            }

            const sheetId = extractSheetId(url);
            if (!sheetId) {
                showMessage('Invalid Google Sheet URL', 'error');
                return;
            }

            // Show custom alert instead of browser confirm
            document.getElementById('customAlert').style.display = 'block';
        }

        function closeCustomAlert() {
            document.getElementById('customAlert').style.display = 'none';
        }

        async function confirmSync() {
            // Close the alert
            closeCustomAlert();

            const url = document.getElementById('sheetUrl').value.trim();
            const sheetName = document.getElementById('sheetName').value.trim();
            const sheetId = extractSheetId(url);

            showLoading(true);
            showStats(null);

            try {
                const response = await fetch('import.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'sync',
                        sheetId: sheetId,
                        sheetName: sheetName
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showMessage(result.message, 'success');
                    showStats(result.stats);
                } else {
                    showMessage(result.message || 'Sync failed', 'error');
                }
            } catch (error) {
                showMessage('Error: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }
    </script>
</body>
</html>