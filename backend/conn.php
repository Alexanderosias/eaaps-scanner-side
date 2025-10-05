<?php
/**
 * Database Connections for EAAPS Project: MySQL (local) + Firebase Realtime Database (cloud)
 * Returns an array: ['mysqli' => mysqli instance, 'firebase' => Database instance or null]
 */

// MySQL Configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'eaaps_scanner_db');

// Firebase Configuration
define('FIREBASE_CREDENTIALS_PATH', __DIR__ . '/../config/firebase-credentials.json');
define('FIREBASE_DATABASE_URI', 'https://eaaps-45d6a-default-rtdb.asia-southeast1.firebasedatabase.app');
define('FIREBASE_PROJECT_ID', 'eaaps-45d6a');

// Composer Autoload
$autoload_path = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
} else {
    error_log('EAAPS: Composer autoload not found at ' . $autoload_path . '. Run "composer require kreait/firebase-php" in project root.');
}

/**
 * Generates a Firebase-safe key (no ., #, $, /, [, ]).
 * @return string e.g., "log_1730000000_abc123def"
 */
function generateSafeLogId() {
    $timestamp = time();
    $random = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
    return 'log_' . $timestamp . '_' . $random;
}

/**
 * Establishes connections (MySQL + Firebase with retry).
 * @return array ['mysqli' => mysqli, 'firebase' => Database or null]
 * @throws Exception If MySQL fails.
 */
function conn() {
    static $mysqli = null;
    static $firebase = null;

    // MySQL (static reuse)
    if ($mysqli === null) {
        $mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
        if ($mysqli->connect_error) {
            error_log('EAAPS MySQL Connection Error: ' . $mysqli->connect_error);
            throw new Exception('Failed to connect to the database: ' . $mysqli->connect_error);
        }
        $mysqli->set_charset('utf8mb4');
    }

    // Firebase (static with retry)
    if ($firebase === null) {
        $firebase = null;
        $max_retries = 3;
        $retry_count = 0;
        do {
            try {
                if (!class_exists('\Kreait\Firebase\Factory')) {
                    throw new Exception("Firebase SDK not installed. Run 'composer require kreait/firebase-php'.");
                }
                if (!file_exists(FIREBASE_CREDENTIALS_PATH)) {
                    throw new Exception("Firebase credentials missing: " . FIREBASE_CREDENTIALS_PATH);
                }

                $factory = (new \Kreait\Firebase\Factory())
                    ->withServiceAccount(FIREBASE_CREDENTIALS_PATH)
                    ->withDatabaseUri(FIREBASE_DATABASE_URI)
                    ->withProjectId(FIREBASE_PROJECT_ID);
                $firebase = $factory->createDatabase();

                // Test ping
                $firebase->getReference('/')->getValue();
                error_log("EAAPS Firebase initialized: " . FIREBASE_PROJECT_ID);
                break;
            } catch (Exception $fb_error) {
                $retry_count++;
                error_log("Firebase Init Attempt $retry_count/$max_retries: " . $fb_error->getMessage());
                if ($retry_count >= $max_retries) {
                    $firebase = null;
                }
                sleep(1);
            }
        } while ($firebase === null && $retry_count < $max_retries);
    }

    return ['mysqli' => $mysqli, 'firebase' => $firebase];
}

// Helper: Check Firebase availability
function hasFirebase($db) {
    return $db['firebase'] !== null;
}

// In conn.php (after Firebase init)
function syncToFirebase($logData) {
    try {
        if (!class_exists('\Kreait\Firebase\Factory')) {
            throw new Exception("Firebase SDK not installed. Run 'composer require kreait/firebase-php'.");
        }
        if (!file_exists(FIREBASE_CREDENTIALS_PATH)) {
            throw new Exception("Firebase credentials missing: " . FIREBASE_CREDENTIALS_PATH);
        }

        $factory = (new \Kreait\Firebase\Factory())
            ->withServiceAccount(FIREBASE_CREDENTIALS_PATH)
            ->withDatabaseUri(FIREBASE_DATABASE_URI)
            ->withProjectId(FIREBASE_PROJECT_ID);
        $database = $factory->createDatabase();  // Realtime Database (matches your setup)

        $ref = $database->getReference('attendance_logs/' . $logData['id']);
        $ref->set($logData);  // Upload full record
    } catch (Exception $e) {
        error_log("syncToFirebase Error: " . $e->getMessage());
        throw $e;  // Re-throw for caller to handle
    }
}

function isOnline() {
    return !empty($_SERVER['HTTP_CONNECTION']);  // Basic; or use ping to Firebase
}

// Test endpoint (?test or ?test_sync)
if (isset($_GET['test'])) {
    try {
        $db = conn();
        $mysql_status = $db['mysqli']->ping() ? 'success' : 'error';
        $firebase_status = hasFirebase($db) ? 'success' : 'error';
        $safe_id = generateSafeLogId();
        $is_safe = !preg_match('/[.#$\/\[\]]/', $safe_id);
        
        echo json_encode([
            'status' => 'success',
            'mysql' => ['connected' => $mysql_status === 'success'],
            'firebase' => ['connected' => $firebase_status === 'success', 'project_id' => FIREBASE_PROJECT_ID],
            'safe_id_test' => ['id' => $safe_id, 'is_valid' => $is_safe],
            'message' => 'Connections tested.'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if (isset($_GET['test_sync'])) {
    try {
        $db = conn();
        if (!hasFirebase($db)) throw new Exception('Firebase unavailable');
        $firebase = $db['firebase'];
        $test_key = generateSafeLogId();
        $firebase->getReference("test/$test_key")->set(['test' => 'value']);
        echo json_encode(['success' => true, 'message' => "Test sync to '$test_key' succeeded"]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}
?>
