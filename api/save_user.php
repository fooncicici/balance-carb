<?php
include 'connect.php'; // เชื่อมต่อฐานข้อมูล

if ($_SERVER['REMOTE_ADDR'] === '127.0.0.1') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// รับข้อมูล JSON
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["userId"])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing userId"]);
    exit;
}

$userId = $data["userId"];
$displayName = $data["displayName"] ?? null;
$language = $data["language"] ?? null;
$pictureUrl = $data["pictureUrl"] ?? null;
$cid = $data["cid"] ?? null;

// ❌ ห้ามบันทึกซ้ำ: INSERT IGNORE จะข้ามการ insert ถ้า userId ซ้ำ
$stmt = $conn->prepare("
    INSERT IGNORE INTO line_user_profile (userId, displayName, language, pictureUrl,cid_reg)
    VALUES (?, ?, ?, ?,?)
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $conn->error]);
    exit;
}

$stmt->bind_param(
    "sssss",
    $userId,
    $displayName,
    $language,
    $pictureUrl,
    $cid
);

if ($stmt->execute()) {
    // ตรวจสอบว่ามีการ insert จริงไหม
    if ($stmt->affected_rows > 0) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "duplicate", "message" => "ผู้ใช้นี้เคยบันทึกแล้ว"]);
    }
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}

$stmt->close();
$conn->close();
