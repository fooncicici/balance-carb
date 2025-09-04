<?php
include 'connect.php'; // อย่าลืม include การเชื่อมต่อ DB

// ตั้งให้แสดง error ช่วย debug (ถ้าเป็น dev)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// รับข้อมูล JSON
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
    exit;
}

// แปลงชนิดข้อมูลให้ถูกต้อง (cast หรือ sanitize ถ้าต้องการ)
$date       = $data["date"] ?? null;
$cid        = $data["cid"] ?? null;
$firstName  = $data["firstName"] ?? null;
$lastName   = $data["lastName"] ?? null;
$age        = isset($data["age"]) ? (int)$data["age"] : null;
$gender     = $data["gender"] ?? null;
$phone      = $data["phone"] ?? null;
$email      = $data["email"] ?? null;
$weight     = isset($data["weight"]) ? (float)$data["weight"] : null;
$height     = isset($data["height"]) ? (float)$data["height"] : null;
$exercise   = $data["exercise"] ?? null;
$disease    = $data["disease"] ?? null;
$target     = $data["target"] ?? null;
$line_id    = $data["line_id"] ?? null;
$emergency  = $data["emergency"] ?? null;
$bmi        = isset($data["bmi"]) ? (float)$data["bmi"] : null;
$bmr        = isset($data["bmr"]) ? (float)$data["bmr"] : null;
$tdee       = isset($data["tdee"]) ? (float)$data["tdee"] : null;
$carbPerDay = isset($data["carbPerDay"]) ? (float)$data["carbPerDay"] : null;
$userLineId = $data["userLineId"] ?? null;

$stmt = $conn->prepare("INSERT INTO registrations 
    (date, cid, firstName, lastName, age, gender, phone, email, weight, height, exercise, disease, target, line_id, emergency, bmi, bmr, tdee, carbPerDay,userLineId) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?)");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $conn->error]);
    exit;
}

$stmt->bind_param(
    "ssssissssddssssdddds",
    $date,
    $cid,
    $firstName,
    $lastName,
    $age,
    $gender,
    $phone,
    $email,
    $weight,
    $height,
    $exercise,
    $disease,
    $target,
    $line_id,
    $emergency,
    $bmi,
    $bmr,
    $tdee,
    $carbPerDay,
    $userLineId
);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "id_reg" => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}

$stmt->close();
$conn->close();
