<?php
// ─── CORS ──────────────────────────────────────────────────────────────────
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ─── DB Config ─────────────────────────────────────────────────────────────
$host   = 'localhost';
$dbname = 'satudata_tracking';
$user   = 'root';
$pass   = '';
$charset = 'utf8mb4';

try {
    $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
    exit();
}

// ─── Routing ───────────────────────────────────────────────────────────────
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// POST /track/view
if ($method === 'POST' && preg_match('#/track/view#', $path)) {
    $dataset_id    = trim($body['dataset_id'] ?? '');
    $dataset_title = trim($body['dataset_title'] ?? '');
    if (!$dataset_id) {
        echo json_encode(['success' => false, 'message' => 'dataset_id required']);
        exit();
    }

    // Upsert: if exists increment, else insert
    $stmt = $pdo->prepare("
        INSERT INTO dataset_stats (dataset_id, dataset_title, views, downloads)
        VALUES (:id, :title, 1, 0)
        ON DUPLICATE KEY UPDATE
            dataset_title = VALUES(dataset_title),
            views = views + 1
    ");
    $stmt->execute([':id' => $dataset_id, ':title' => $dataset_title]);
    $views = $pdo->query("SELECT views FROM dataset_stats WHERE dataset_id = " . $pdo->quote($dataset_id))->fetchColumn();
    echo json_encode(['success' => true, 'views' => (int)$views]);
    exit();
}

// POST /track/download
if ($method === 'POST' && preg_match('#/track/download#', $path)) {
    $dataset_id    = trim($body['dataset_id'] ?? '');
    $dataset_title = trim($body['dataset_title'] ?? '');
    if (!$dataset_id) {
        echo json_encode(['success' => false, 'message' => 'dataset_id required']);
        exit();
    }

    $stmt = $pdo->prepare("
        INSERT INTO dataset_stats (dataset_id, dataset_title, views, downloads)
        VALUES (:id, :title, 0, 1)
        ON DUPLICATE KEY UPDATE
            dataset_title = VALUES(dataset_title),
            downloads = downloads + 1
    ");
    $stmt->execute([':id' => $dataset_id, ':title' => $dataset_title]);
    $dl = $pdo->query("SELECT downloads FROM dataset_stats WHERE dataset_id = " . $pdo->quote($dataset_id))->fetchColumn();
    echo json_encode(['success' => true, 'downloads' => (int)$dl]);
    exit();
}

// GET /stats?dataset_id=xxx
if ($method === 'GET' && preg_match('#/stats#', $path)) {
    $dataset_id = trim($_GET['dataset_id'] ?? '');
    if (!$dataset_id) {
        $rows = $pdo->query("SELECT * FROM dataset_stats ORDER BY views DESC")->fetchAll();
        echo json_encode(['success' => true, 'data' => $rows]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM dataset_stats WHERE dataset_id = :id");
        $stmt->execute([':id' => $dataset_id]);
        $row = $stmt->fetch() ?: ['dataset_id' => $dataset_id, 'views' => 0, 'downloads' => 0];
        echo json_encode(['success' => true, 'data' => $row]);
    }
    exit();
}

// POST /stats/batch  — body: { "ids": ["id1","id2",...] }
if ($method === 'POST' && preg_match('#/stats/batch#', $path)) {
    $ids = $body['ids'] ?? [];
    if (!is_array($ids) || count($ids) === 0) {
        echo json_encode(['success' => true, 'data' => []]);
        exit();
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT dataset_id, views, downloads FROM dataset_stats WHERE dataset_id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();

    // Index by dataset_id for easy lookup
    $indexed = [];
    foreach ($rows as $r) {
        $indexed[$r['dataset_id']] = [
            'views'     => (int)$r['views'],
            'downloads' => (int)$r['downloads'],
        ];
    }
    // Fill missing ids with zeros
    foreach ($ids as $did) {
        if (!isset($indexed[$did])) {
            $indexed[$did] = ['views' => 0, 'downloads' => 0];
        }
    }
    echo json_encode(['success' => true, 'data' => $indexed]);
    exit();
}

// 404
http_response_code(404);
echo json_encode(['success' => false, 'message' => 'Not found']);
