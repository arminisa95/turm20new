<?php
/**
 * Turm20 Admin API for World4You Hosting
 * Handles file uploads, content management via MySQL
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Admin-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load credentials from gitignored api/config.php (see api/config.example.php)
$secretConfigPath = __DIR__ . '/config.php';
if (!file_exists($secretConfigPath)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server configuration missing (api/config.php)']);
    exit;
}
$secrets = require $secretConfigPath;

$config = [
    'upload_secret' => $secrets['upload_secret'] ?? '',
    'upload_dir' => 'uploads/videos/',  // Relative to webroot
    'image_upload_dir' => 'uploads/images/',  // Relative to webroot
    'max_upload_size' => 500 * 1024 * 1024,  // 500MB
    'max_image_size' => 15 * 1024 * 1024,  // 15MB
    'allowed_extensions' => ['mp4', 'webm', 'ogg', 'mov'],
    'allowed_image_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
    'db_host' => $secrets['db_host'] ?? '',
    'db_name' => $secrets['db_name'] ?? '',
    'db_user' => $secrets['db_user'] ?? '',
    'db_pass' => $secrets['db_pass'] ?? ''
];

// Create upload directory if not exists
if (!file_exists($config['upload_dir'])) {
    mkdir($config['upload_dir'], 0755, true);
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'check_auth':
            handleCheckAuth($config);
            break;
        case 'upload':
            handleUpload($config);
            break;
        case 'upload_image':
            handleUploadImage($config);
            break;
        case 'get_content':
            handleGetContent($config);
            break;
        case 'save_content':
            handleSaveContent($config);
            break;
        case 'delete_video':
            handleDeleteVideo($config);
            break;
        default:
            jsonResponse(['success' => false, 'error' => 'Unknown action']);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Verify admin secret without leaking it to frontend
 */
function handleCheckAuth($config) {
    $auth = getBearerToken();
    if (!isAuthorized($config)) {
        http_response_code(401);
        jsonResponse(['success' => false, 'error' => 'Unauthorized']);
    }
    jsonResponse(['success' => true]);
}

/**
 * Handle image upload to server
 */
function handleUploadImage($config) {
    $auth = getBearerToken();
    if (!isAuthorized($config)) {
        http_response_code(401);
        jsonResponse(['success' => false, 'error' => 'Unauthorized']);
    }

    if (!isset($_FILES['file'])) {
        jsonResponse(['success' => false, 'error' => 'No file provided']);
    }

    $file = $_FILES['file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'error' => 'Upload error: ' . $file['error']]);
    }
    if ($file['size'] > $config['max_image_size']) {
        jsonResponse(['success' => false, 'error' => 'Bild zu groß (max 15MB)']);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $config['allowed_image_extensions'])) {
        jsonResponse(['success' => false, 'error' => 'Ungültiges Bildformat. Erlaubt: ' . implode(', ', $config['allowed_image_extensions'])]);
    }

    if (!file_exists($config['image_upload_dir'])) {
        mkdir($config['image_upload_dir'], 0755, true);
    }

    $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $file['name']);
    $destPath = $config['image_upload_dir'] . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        jsonResponse(['success' => false, 'error' => 'Failed to save image']);
    }

    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $url = $protocol . '://' . $host . '/api/' . $destPath;

    jsonResponse([
        'success' => true,
        'url' => $url,
        'filename' => $safeName,
        'size' => $file['size']
    ]);
}

/**
 * Handle file upload to server
 */
function handleUpload($config) {
    // Check auth
    $auth = getBearerToken();
    if (!isAuthorized($config)) {
        http_response_code(401);
        jsonResponse(['success' => false, 'error' => 'Unauthorized']);
    }

    if (!isset($_FILES['file'])) {
        jsonResponse(['success' => false, 'error' => 'No file provided']);
    }

    $file = $_FILES['file'];
    
    // Check errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'error' => 'Upload error: ' . $file['error']]);
    }

    // Check size
    if ($file['size'] > $config['max_upload_size']) {
        jsonResponse(['success' => false, 'error' => 'File too large (max 500MB)']);
    }

    // Check extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $config['allowed_extensions'])) {
        jsonResponse(['success' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $config['allowed_extensions'])]);
    }

    // Generate safe filename
    $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $file['name']);
    $destPath = $config['upload_dir'] . $safeName;

    // Move file
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        jsonResponse(['success' => false, 'error' => 'Failed to save file']);
    }

    // Build public URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $url = $protocol . '://' . $host . '/' . $destPath;

    jsonResponse([
        'success' => true,
        'url' => $url,
        'filename' => $safeName,
        'size' => $file['size']
    ]);
}

/**
 * Get all content (termine, programs, videos) from database
 */
function handleGetContent($config) {
    $pdo = getDB($config);
    
    $content = [
        'termine' => [],
        'programs' => [],
        'videos' => ['hero' => null, 'grid' => []]
    ];

    // Get termine
    $stmt = $pdo->query("SELECT * FROM termine ORDER BY date ASC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $content['termine'][] = [
            'id' => $row['id'],
            'day' => $row['day_name'],
            'date' => $row['date_str'],
            'rawDate' => $row['date'] ?? '', // Fuer Google Event Structured Data
            'time' => $row['time_str'] ?? '',
            'title' => $row['title'],
            'ticketUrl' => $row['ticket_url'],
            'soldOut' => (bool)$row['sold_out']
        ];
    }

    // Get programs
    $stmt = $pdo->query("SELECT * FROM programs ORDER BY sort_order ASC, id ASC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $content['programs'][] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'subtitle' => $row['subtitle'],
            'url' => $row['url'],
            'imageUrl' => $row['image_url'] ?? '',
            'season' => $row['season'] ?? '',
            'sortOrder' => isset($row['sort_order']) ? (int)$row['sort_order'] : 0
        ];
    }

    // Get hero video
    $stmt = $pdo->query("SELECT * FROM videos WHERE is_hero = 1 LIMIT 1");
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $content['videos']['hero'] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'subtitle' => $row['subtitle'],
            'url' => $row['url']
        ];
    }

    // Get grid videos
    $stmt = $pdo->query("SELECT * FROM videos WHERE is_hero = 0 ORDER BY sort_order ASC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $content['videos']['grid'][] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'url' => $row['url']
        ];
    }

    jsonResponse(['success' => true, 'content' => $content]);
}

/**
 * Save content to database
 */
function handleSaveContent($config) {
    // Check auth
    $auth = getBearerToken();
    if (!isAuthorized($config)) {
        http_response_code(401);
        jsonResponse([
            'success' => false,
            'error' => 'Unauthorized'
        ]);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        jsonResponse(['success' => false, 'error' => 'Invalid JSON']);
    }

    $pdo = getDB($config);
    $pdo->beginTransaction();

    try {
        // Save termine
        if (isset($input['termine'])) {
            $pdo->exec("DELETE FROM termine");
            $stmt = $pdo->prepare("INSERT INTO termine (id, day_name, date_str, time_str, title, ticket_url, sold_out) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($input['termine'] as $t) {
                $stmt->execute([
                    $t['id'], $t['day'], $t['date'], $t['time'] ?? '', $t['title'], $t['ticketUrl'], $t['soldOut'] ? 1 : 0
                ]);
            }
        }

        // Save programs
        if (isset($input['programs'])) {
            $pdo->exec("DELETE FROM programs");
            $stmt = $pdo->prepare("INSERT INTO programs (id, title, subtitle, url, image_url, season, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($input['programs'] as $i => $p) {
                $stmt->execute([
                    $p['id'],
                    $p['title'],
                    $p['subtitle'] ?? '',
                    $p['url'] ?? '',
                    $p['imageUrl'] ?? '',
                    $p['season'] ?? '2027',
                    isset($p['sortOrder']) ? (int)$p['sortOrder'] : $i
                ]);
            }
        }

        // Save videos
        if (isset($input['videos'])) {
            $pdo->exec("DELETE FROM videos");
            
            // Hero video
            if (!empty($input['videos']['hero'])) {
                $h = $input['videos']['hero'];
                $stmt = $pdo->prepare("INSERT INTO videos (id, title, subtitle, url, is_hero, sort_order) VALUES (?, ?, ?, ?, 1, 0)");
                $stmt->execute([$h['id'], $h['title'], $h['subtitle'], $h['url']]);
            }

            // Grid videos
            $stmt = $pdo->prepare("INSERT INTO videos (id, title, url, is_hero, sort_order) VALUES (?, ?, ?, 0, ?)");
            foreach ($input['videos']['grid'] as $i => $v) {
                $stmt->execute([$v['id'], $v['title'], $v['url'], $i]);
            }
        }

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Content saved']);
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Delete video file and database entry
 */
function handleDeleteVideo($config) {
    $auth = getBearerToken();
    if (!isAuthorized($config)) {
        http_response_code(401);
        jsonResponse(['success' => false, 'error' => 'Unauthorized']);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? '';
    
    if (!$id) {
        jsonResponse(['success' => false, 'error' => 'No video ID provided']);
    }

    $pdo = getDB($config);
    
    // Get file URL
    $stmt = $pdo->prepare("SELECT url FROM videos WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row) {
        // Delete file if local
        $filename = basename($row['url']);
        $filepath = $config['upload_dir'] . $filename;
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        
        // Delete from DB
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
        $stmt->execute([$id]);
    }

    jsonResponse(['success' => true]);
}

/**
 * Get database connection
 */
function getDB($config) {
    static $pdo;
    if (!$pdo) {
        $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $config['db_user'], $config['db_pass']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Automatisches DB-Upgrade: Spalte time_str hinzufügen falls sie noch nicht existiert
        try {
            $pdo->query("SELECT time_str FROM termine LIMIT 1");
        } catch (PDOException $e) {
            try {
                $pdo->exec("ALTER TABLE termine ADD COLUMN time_str VARCHAR(50) DEFAULT '' AFTER date_str");
            } catch (PDOException $ex) {
                // Ignore failure if already exists or fails
            }
        }

        // Automatisches DB-Upgrade: Spalten image_url, season, sort_order für programs
        foreach ([
            "image_url VARCHAR(500) DEFAULT ''",
            "season VARCHAR(20) DEFAULT ''",
            "sort_order INT DEFAULT 0"
        ] as $colDef) {
            $colName = explode(' ', $colDef)[0];
            try {
                $pdo->query("SELECT {$colName} FROM programs LIMIT 1");
            } catch (PDOException $e) {
                try {
                    $pdo->exec("ALTER TABLE programs ADD COLUMN {$colDef}");
                } catch (PDOException $ex) {
                    // Ignore failure if already exists or fails
                }
            }
        }
    }
    return $pdo;
}

/**
 * Verify admin token in constant time and refuse empty secrets
 */
function isAuthorized($config) {
    $secret = (string)($config['upload_secret'] ?? '');
    if ($secret === '') {
        return false;
    }
    $token = (string)getBearerToken();
    return $token !== '' && hash_equals($secret, $token);
}

/**
 * Get admin token from X-Admin-Token header, Authorization Bearer header, or POST body
 */
function getBearerToken() {
    $headers = function_exists('getallheaders') ? getallheaders() : [];

    // 1. Dedicated X-Admin-Token header (survives Apache CGI stripping)
    if (!empty($_SERVER['HTTP_X_ADMIN_TOKEN'])) {
        return $_SERVER['HTTP_X_ADMIN_TOKEN'];
    }
    foreach ($headers as $k => $v) {
        if (strtolower($k) === 'x-admin-token' && !empty($v)) {
            return $v;
        }
    }

    // 2. Standard Authorization: Bearer header
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (empty($auth) && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth = $_SERVER['HTTP_AUTHORIZATION'];
    }
    if (empty($auth) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    if (!empty($auth) && preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
        return $matches[1];
    }

    // 3. POST form field (for multipart uploads)
    if (isset($_POST['token']) && !empty($_POST['token'])) {
        return $_POST['token'];
    }

    return '';
}

/**
 * Send JSON response
 */
function jsonResponse($data) {
    echo json_encode($data);
    exit;
}
