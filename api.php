<?php
// api.php - 支持数据存储 + 图片上传
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// 处理预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$dataFile = 'data.json';

// --- 图片上传处理逻辑 ---
if (isset($_POST['action']) && $_POST['action'] === 'upload_logo') {
    if (!isset($_FILES['logo_file'])) {
        http_response_code(400); echo json_encode(["error" => "No file uploaded"]); exit;
    }

    $file = $_FILES['logo_file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
    
    if (!in_array($ext, $allowed)) {
        http_response_code(400); echo json_encode(["error" => "Invalid file format"]); exit;
    }

    // 统一保存为 logo_upload.扩展名，覆盖旧图，节省空间
    $targetName = "logo_upload." . $ext;
    
    if (move_uploaded_file($file['tmp_name'], $targetName)) {
        // 返回带时间戳的 URL，防止浏览器缓存旧图
        $url = $targetName . "?v=" . time();
        echo json_encode(["success" => true, "url" => $url]);
    } else {
        http_response_code(500); echo json_encode(["error" => "Upload failed"]);
    }
    exit;
}

// --- 原有的数据读写逻辑 ---

// GET: 读取数据
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (file_exists($dataFile)) {
        $content = file_get_contents($dataFile);
        echo empty(trim($content)) ? '[]' : $content;
    } else {
        echo '[]';
    }
    exit;
}

// POST: 保存数据 (JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    // 简单的验证
    $decoded = json_decode($input);
    if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
        // 如果不是 JSON，可能是上传文件请求漏了 action，忽略或报错
        // 这里不做处理，防止报错干扰
        exit;
    }
    
    if (file_put_contents($dataFile, $input)) {
        echo json_encode(["success" => true]);
    } else {
        http_response_code(500); echo json_encode(["error" => "Write failed"]);
    }
    exit;
}
?>