<?php
require_once 'connect.php';
setAPIHeaders();

try {
    $pdo = getDBConnection();

    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data || !isset($data['userId'], $data['mealType'], $data['foods'], $data['totalCarb'])) {
        sendError('ข้อมูลไม่ครบ', 400);
    }

    $userLineId = $data['userId'];
    $mealTypeCode = $data['mealType'];
    $foods = $data['foods'];
    $totalCarb = (float)$data['totalCarb'];
    $mealDate = date('Y-m-d');
    $mealTime = date('H:i:s');

    $stmt = $pdo->prepare("SELECT id_reg FROM registrations WHERE userLineId = ?");
    $stmt->execute([$userLineId]);
    $user = $stmt->fetch();

    if (!$user) {
        sendError('ไม่พบผู้ใช้', 404);
    }

    $userId = $user['id_reg'];

    $stmt = $pdo->prepare("SELECT id FROM meal_types WHERE code = ?");
    $stmt->execute([$mealTypeCode]);
    $mealType = $stmt->fetch();

    if (!$mealType) {
        sendError('ไม่พบประเภทมื้ออาหาร', 404);
    }

    $mealTypeId = $mealType['id'];

    $stmt = $pdo->prepare("INSERT INTO user_meals (user_id, meal_type_id, meal_date, meal_time, total_carb, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$userId, $mealTypeId, $mealDate, $mealTime, $totalCarb]);
    $mealId = $pdo->lastInsertId();

    foreach ($foods as $food) {
        $foodId = isset($food['id']) ? (int)$food['id'] : null;
        $portion = isset($food['portion']) ? (float)$food['portion'] : 1.0;
        $carbAmount = isset($food['totalCarb']) ? (float)$food['totalCarb'] : 0.0;

        if (!$foodId) continue;

        $stmt = $pdo->prepare("
        INSERT INTO user_meal_items 
        (user_meal_id, food_id, `portion`, carb_amount, created_at) 
        VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$mealId, $foodId, $portion, $carbAmount]);
    }

    sendSuccess(['meal_id' => $mealId]);
} catch (Exception $e) {
    sendError('เกิดข้อผิดพลาดในการบันทึกมื้ออาหาร', 500, $e->getMessage());
}
