<?php
require_once 'connect.php';

setAPIHeaders();

try {
    $pdo = getDBConnection();

    $sql = "SELECT 
                f.id,
                f.name,
                f.carb_per_unit AS carb,
                f.unit,
                f.emoji,
                mt.code AS meal_type,
                mt.name_th AS meal_type_name
            FROM foods f
            JOIN meal_types mt ON f.meal_type_id = mt.id
            WHERE f.is_active = 1
            ORDER BY mt.sort_order, f.name";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $foods = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $foodDatabase = [];
    foreach ($foods as $food) {
        $mealType = $food['meal_type'];

        $foodItem = [
            'id' => (int)$food['id'],
            'name' => $food['name'],
            'carb' => (float)$food['carb'],
            'emoji' => $food['emoji'],
            'unit' => $food['unit']
        ];

        if (!isset($foodDatabase[$mealType])) {
            $foodDatabase[$mealType] = [];
        }

        $foodDatabase[$mealType][] = $foodItem;
    }

    sendSuccess($foodDatabase);
} catch (Exception $e) {
    sendError('เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล', 500, $e->getMessage());
}
