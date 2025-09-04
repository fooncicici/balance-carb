<?php
require_once 'connect.php';  // เรียกไฟล์เชื่อมต่อฐานข้อมูล
setAPIHeaders();             // ตั้งค่า header สำหรับ API

try {
    $pdo = getDBConnection();

    // รับ userId จาก GET หรือ POST
    $userId = $_GET['userId'] ?? $_POST['userId'] ?? null;
    $date = $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d');

    if (!$userId) {
        sendError('ไม่พบ userId', 400);
    }

    // ตรวจสอบผู้ใช้
    $stmt = $pdo->prepare("SELECT id_reg, carbPerDay FROM registrations WHERE userLineId = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        sendError('ไม่พบผู้ใช้', 404);
    }

    $userDbId = $user['id_reg'];
    $carbGoal = $user['carbPerDay'] ?: 200;

    // ดึงข้อมูลมื้ออาหารของวันนั้น
    $stmt = $pdo->prepare("
        SELECT 
            um.id,
            um.meal_date,
            um.meal_time,
            um.total_carb,
            mt.code as meal_type,
            mt.name_th as meal_type_name,
            um.created_at
        FROM user_meals um
        JOIN meal_types mt ON um.meal_type_id = mt.id
        WHERE um.user_id = ? AND um.meal_date = ?
        ORDER BY um.meal_time DESC
    ");
    $stmt->execute([$userDbId, $date]);
    $meals = $stmt->fetchAll();

    $mealHistory = [];
    foreach ($meals as $meal) {
        $stmt = $pdo->prepare("
            SELECT 
                umi.portion,
                umi.carb_amount,
                f.name as food_name,
                f.unit,
                f.emoji
            FROM user_meal_items umi
            JOIN foods f ON umi.food_id = f.id
            WHERE umi.user_meal_id = ?
            ORDER BY umi.id
        ");
        $stmt->execute([$meal['id']]);
        $foods = $stmt->fetchAll();

        $mealHistory[] = [
            'id' => (int)$meal['id'],
            'time' => date('H:i', strtotime($meal['meal_time'])),
            'date' => $meal['meal_date'],
            'mealType' => $meal['meal_type_name'],
            'totalCarb' => (float)$meal['total_carb'],
            'foods' => $foods,
            'created_at' => $meal['created_at']
        ];
    }

    // สรุปคาร์บรวมของวัน
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_carb), 0) as daily_total
        FROM user_meals 
        WHERE user_id = ? AND meal_date = ?
    ");
    $stmt->execute([$userDbId, $date]);
    $dailyTotal = (float)$stmt->fetchColumn();

    // สถิติย้อนหลัง 7 วัน (สำหรับกราฟ)
    $stmt = $pdo->prepare("
        SELECT 
            meal_date,
            SUM(total_carb) as daily_total
        FROM user_meals 
        WHERE user_id = ? AND meal_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY meal_date
        ORDER BY meal_date ASC
    ");
    $stmt->execute([$userDbId]);
    $weeklyStats = $stmt->fetchAll();

    $weeklyAverage = 0;
    if (!empty($weeklyStats)) {
        $totalWeeklyCarb = array_sum(array_column($weeklyStats, 'daily_total'));
        $weeklyAverage = $totalWeeklyCarb / count($weeklyStats);
    }

    // ส่งข้อมูลกลับ
    sendSuccess([
        'meals' => $mealHistory,
        'daily_summary' => [
            'date' => $date,
            'total_carb' => $dailyTotal,
            'carb_goal' => (int)$carbGoal,
            'remaining' => max(0, $carbGoal - $dailyTotal),
            'percentage' => $carbGoal > 0 ? round(($dailyTotal / $carbGoal) * 100, 1) : 0
        ],
        'weekly_stats' => [
            'average_daily_carb' => round($weeklyAverage, 1),
            'days_data' => $weeklyStats
        ]
    ]);
} catch (Exception $e) {
    sendError('เกิดข้อผิดพลาดในการดึงข้อมูล', 500, $e->getMessage());
}
