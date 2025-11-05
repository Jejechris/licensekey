<?php
/**
 * SansConomy Pro License Key Generator & Manager
 * 
 * Simple web interface untuk generate dan manage license keys
 * 
 * Setup:
 * 1. Upload semua file ke web server Anda
 * 2. Update SECRET_KEY di verify.php dan index.php (harus sama!)
 * 3. Akses melalui browser: https://yoursite.com/license-server/
 */

// Configuration
$SECRET_KEY = "SansConomyPro2024Secret!@#"; // Must match LicenseManager.java SECRET_KEY!
$LICENSE_FILE = "licenses.txt"; // File untuk menyimpan license keys

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'generate') {
        // Generate license key from fingerprint
        $fingerprint = isset($_POST['fingerprint']) ? trim($_POST['fingerprint']) : '';
        
        if (!empty($fingerprint)) {
            // Generate license key (same algorithm as plugin)
            $combined = strtoupper($fingerprint) . $SECRET_KEY;
            $hash = hash('sha256', $combined);
            
            // Format as: XXXX-XXXX-XXXX-XXXX
            $licenseKey = strtoupper(substr($hash, 0, 4) . '-' . substr($hash, 4, 4) . '-' . 
                                    substr($hash, 8, 4) . '-' . substr($hash, 12, 4));
            
            // Save to file
            $line = $licenseKey . '|' . strtoupper($fingerprint) . "\n";
            file_put_contents($LICENSE_FILE, $line, FILE_APPEND);
            
            $success = "License key generated: <strong>" . htmlspecialchars($licenseKey) . "</strong>";
        } else {
            $error = "Please provide a fingerprint!";
        }
    } elseif ($action === 'add') {
        // Add existing license key
        $licenseKey = isset($_POST['license_key']) ? trim($_POST['license_key']) : '';
        $fingerprint = isset($_POST['fingerprint']) ? trim($_POST['fingerprint']) : '';
        
        if (!empty($licenseKey)) {
            $line = strtoupper($licenseKey) . '|' . strtoupper($fingerprint) . "\n";
            file_put_contents($LICENSE_FILE, $line, FILE_APPEND);
            $success = "License key added: <strong>" . htmlspecialchars($licenseKey) . "</strong>";
        } else {
            $error = "Please provide a license key!";
        }
    } elseif ($action === 'delete') {
        // Delete license key
        $licenseKey = isset($_POST['license_key']) ? trim($_POST['license_key']) : '';
        
        if (!empty($licenseKey)) {
            $lines = file($LICENSE_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $newLines = array();
            
            foreach ($lines as $line) {
                $parts = explode('|', $line);
                if (isset($parts[0]) && strtoupper(trim($parts[0])) !== strtoupper($licenseKey)) {
                    $newLines[] = $line;
                }
            }
            
            file_put_contents($LICENSE_FILE, implode("\n", $newLines) . "\n");
            $success = "License key deleted: <strong>" . htmlspecialchars($licenseKey) . "</strong>";
        }
    }
}

// Load existing licenses
$licenses = array();
if (file_exists($LICENSE_FILE)) {
    $lines = file($LICENSE_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $parts = explode('|', trim($line));
        if (isset($parts[0])) {
            $licenses[] = array(
                'key' => trim($parts[0]),
                'fingerprint' => isset($parts[1]) ? trim($parts[1]) : ''
            );
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SansConomy Pro - License Manager</title>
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
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        .content {
            padding: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.5em;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .table th {
            background: #667eea;
            color: white;
            font-weight: 600;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .code {
            background: #f4f4f4;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }
        
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .info-box strong {
            color: #1976D2;
        }
        
        .copy-btn {
            padding: 5px 10px;
            font-size: 0.85em;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .copy-btn:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 SansConomy Pro License Manager</h1>
            <p>Generate and manage license keys for your premium plugin</p>
        </div>
        
        <div class="content">
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                <strong>ℹ️ Info:</strong> Pastikan SECRET_KEY di file ini sama dengan di LicenseManager.java!
            </div>
            
            <!-- Generate License Key -->
            <div class="section">
                <h2>📝 Generate License Key</h2>
                <p style="margin-bottom: 20px; color: #666;">
                    Customer akan mengirim server fingerprint mereka. Masukkan fingerprint di bawah untuk generate license key.
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="generate">
                    <div class="form-group">
                        <label for="fingerprint">Server Fingerprint:</label>
                        <input type="text" id="fingerprint" name="fingerprint" 
                               placeholder="ABCD1234EFGH5678" required 
                               pattern="[A-Z0-9]{16}" 
                               title="16 character alphanumeric (uppercase)">
                    </div>
                    <button type="submit" class="btn btn-primary">Generate License Key</button>
                </form>
            </div>
            
            <!-- Add License Key -->
            <div class="section">
                <h2>➕ Add License Key</h2>
                <p style="margin-bottom: 20px; color: #666;">
                    Tambahkan license key yang sudah ada (jika generate manual).
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label for="license_key">License Key:</label>
                        <input type="text" id="license_key" name="license_key" 
                               placeholder="XXXX-XXXX-XXXX-XXXX" required
                               pattern="[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}"
                               title="Format: XXXX-XXXX-XXXX-XXXX">
                    </div>
                    <div class="form-group">
                        <label for="fingerprint_add">Fingerprint (Optional):</label>
                        <input type="text" id="fingerprint_add" name="fingerprint" 
                               placeholder="ABCD1234EFGH5678 (optional)">
                    </div>
                    <button type="submit" class="btn btn-primary">Add License Key</button>
                </form>
            </div>
            
            <!-- List Licenses -->
            <div class="section">
                <h2>📋 License Keys List</h2>
                <?php if (empty($licenses)): ?>
                    <p style="color: #666; font-style: italic;">No license keys found. Generate or add one above.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>License Key</th>
                                <th>Fingerprint</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($licenses as $license): ?>
                                <tr>
                                    <td>
                                        <span class="code"><?php echo htmlspecialchars($license['key']); ?></span>
                                        <button class="copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($license['key']); ?>')">Copy</button>
                                    </td>
                                    <td>
                                        <?php if (!empty($license['fingerprint'])): ?>
                                            <span class="code"><?php echo htmlspecialchars($license['fingerprint']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this license key?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="license_key" value="<?php echo htmlspecialchars($license['key']); ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 8px 15px; font-size: 0.9em;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Instructions -->
            <div class="section">
                <h2>📖 Instructions</h2>
                <ol style="line-height: 2; color: #555;">
                    <li><strong>Generate License Key:</strong> Customer kirim fingerprint → Anda generate di sini → Kirim license key ke customer</li>
                    <li><strong>Customer Setup:</strong> Customer jalankan <code>/sansconomy license &lt;key&gt;</code> di server mereka</li>
                    <li><strong>Auto-Verification:</strong> Plugin akan otomatis verifikasi ke <code>verify.php</code> setiap 6 jam</li>
                    <li><strong>Grace Period:</strong> Plugin tetap berjalan 7 hari jika server offline</li>
                </ol>
            </div>
        </div>
    </div>
    
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('License key copied to clipboard: ' + text);
            }, function(err) {
                // Fallback for older browsers
                var textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.style.position = 'fixed';
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                    alert('License key copied to clipboard: ' + text);
                } catch (err) {
                    alert('Failed to copy. Please copy manually.');
                }
                document.body.removeChild(textarea);
            });
        }
        
        // Auto-format license key input
        document.getElementById('license_key')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^A-Z0-9]/g, '').toUpperCase();
            if (value.length > 16) value = value.substring(0, 16);
            if (value.length > 4) value = value.substring(0, 4) + '-' + value.substring(4);
            if (value.length > 9) value = value.substring(0, 9) + '-' + value.substring(9);
            if (value.length > 14) value = value.substring(0, 14) + '-' + value.substring(14);
            e.target.value = value;
        });
        
        // Auto-uppercase fingerprint
        document.getElementById('fingerprint')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });
        
        document.getElementById('fingerprint_add')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });
    </script>
</body>
</html>
