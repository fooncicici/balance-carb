<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$host = "localhost";
$username = "carb";
$password = "www.carb##";
$dbname = "carbapp";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// การตั้งค่าฐานข้อมูล
define('DB_HOST', $host);
define('DB_NAME', $dbname);
define('DB_USER', $username);
define('DB_PASS', $password);
define('DB_CHARSET', 'utf8mb4');

function getDBConnection()
{
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        throw new Exception("เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล");
    }
}

// ฟังก์ชันสำหรับตั้งค่า headers
function setAPIHeaders()
{
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    // จัดการ preflight request
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// ฟังก์ชันสำหรับส่ง response
function sendResponse($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// ฟังก์ชันสำหรับส่ง error response
function sendError($message, $status = 400, $debug = null)
{
    $response = [
        'status' => 'error',
        'message' => $message
    ];

    if ($debug && defined('DEBUG') && DEBUG) {
        $response['debug'] = $debug;
    }

    sendResponse($response, $status);
}

// ฟังก์ชันสำหรับส่ง success response

function sendSuccess($data = null, $message = 'สำเร็จ')
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(200);
    $response = [
        'status' => 'success',
        'message' => $message,
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}
// function sendSuccess($data = null, $message = 'สำเร็จ')
// {
//     $response = [
//         'status' => 'success',
//         'message' => $message
//     ];

//     if ($data !== null) {
//         $response['data'] = $data;
//     }

//     sendResponse($response);
// }

// ตั้งค่าโซนเวลา
date_default_timezone_set('Asia/Bangkok');

// ตั้งค่า debug mode (ปิดใน production)
define('DEBUG', true);
