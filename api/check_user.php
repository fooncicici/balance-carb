<?php
require 'connect.php'; // หรือ include connection ที่ถูกต้อง

header('Content-Type: application/json');

// รับค่าจาก JS
$data = json_decode(file_get_contents("php://input"), true);
$userId = $data['userId'] ?? null;

if (!$userId) {
    echo json_encode(["status" => "error", "message" => "userId not provided"]);
    exit;
}

// ตรวจสอบว่ามีอยู่ในฐานข้อมูลหรือไม่
$stmt = $conn->prepare("SELECT userLineId FROM registrations WHERE userLineId = ?");
$stmt->bind_param("s", $userId);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(["status" => "exists"]);
} else {
    echo json_encode(["status" => "not_found"]);
}

$stmt->close();
$conn->close();
