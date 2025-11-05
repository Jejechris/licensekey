<?php
/**
 * SansConomy Pro License Server Example
 * 
 * Simple PHP script for license verification
 * 
 * Setup:
 * 1. Upload this file to your web server (e.g., https://yoursite.com/verify.php)
 * 2. Update the SECRET_KEY below to match your plugin's SECRET_KEY
 * 3. Create a database or file to store valid license keys
 * 4. Update LICENSE_SERVER URL in LicenseManager.java to point to this file
 * 
 * How it works:
 * - Plugin sends: ?key=XXX&fingerprint=YYY
 * - Server checks if key is valid
 * - Returns: "valid" or "invalid"
 */

// Configuration
$SECRET_KEY = "SansConomyPro2024Secret!@#"; // Must match LicenseManager.java SECRET_KEY!

// Database configuration (you can use MySQL, SQLite, or simple file)
// Option 1: Simple file-based storage (for testing)
$LICENSE_FILE = "licenses.txt"; // File containing valid license keys (one per line)

// Option 2: MySQL database (uncomment to use)
/*
$DB_HOST = "localhost";
$DB_NAME = "licenses";
$DB_USER = "root";
$DB_PASS = "";
$DB_TABLE = "valid_licenses"; // Table: id, license_key, fingerprint, created_at, expires_at
*/

// Get parameters
$licenseKey = isset($_GET['key']) ? trim($_GET['key']) : '';
$fingerprint = isset($_GET['fingerprint']) ? trim($_GET['fingerprint']) : '';

// Validate inputs
if (empty($licenseKey) || empty($fingerprint)) {
    echo "invalid";
    exit;
}

// Method 1: Simple file-based verification
function verifyLicenseFile($licenseKey, $fingerprint, $licenseFile) {
    if (!file_exists($licenseFile)) {
        return false;
    }
    
    $validKeys = file($licenseFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($validKeys as $validKey) {
        $parts = explode('|', trim($validKey));
        $key = isset($parts[0]) ? trim($parts[0]) : '';
        $fp = isset($parts[1]) ? trim($parts[1]) : '';
        
        // Check if license key matches
        if (strtoupper($key) === strtoupper($licenseKey)) {
            // If fingerprint specified, check it matches
            if (empty($fp) || strtoupper($fp) === strtoupper($fingerprint)) {
                return true;
            }
        }
    }
    
    return false;
}

// Method 2: MySQL database verification (uncomment to use)
/*
function verifyLicenseDB($licenseKey, $fingerprint, $dbHost, $dbName, $dbUser, $dbPass, $dbTable) {
    try {
        $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName", $dbUser, $dbPass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("SELECT * FROM $dbTable WHERE license_key = ? AND (fingerprint = ? OR fingerprint IS NULL OR fingerprint = '')");
        $stmt->execute([strtoupper($licenseKey), strtoupper($fingerprint)]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Check if license expired
            if (isset($result['expires_at']) && $result['expires_at'] !== null) {
                $expiresAt = strtotime($result['expires_at']);
                if ($expiresAt < time()) {
                    return false; // License expired
                }
            }
            
            // Update fingerprint if not set (first activation)
            if (empty($result['fingerprint'])) {
                $updateStmt = $pdo->prepare("UPDATE $dbTable SET fingerprint = ? WHERE license_key = ?");
                $updateStmt->execute([strtoupper($fingerprint), strtoupper($licenseKey)]);
            }
            
            return true;
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("License verification error: " . $e->getMessage());
        return false;
    }
}
*/

// Verify license
$isValid = false;

// Use file-based verification
$isValid = verifyLicenseFile($licenseKey, $fingerprint, $LICENSE_FILE);

// OR use MySQL verification (uncomment if using MySQL)
// $isValid = verifyLicenseDB($licenseKey, $fingerprint, $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS, $DB_TABLE);

// Return result
header('Content-Type: text/plain');
if ($isValid) {
    echo "valid";
} else {
    echo "invalid";
}

// Optional: Log verification attempts
file_put_contents("verification_log.txt", date('Y-m-d H:i:s') . " | Key: $licenseKey | Fingerprint: $fingerprint | Result: " . ($isValid ? "VALID" : "INVALID") . "\n", FILE_APPEND);

?>
