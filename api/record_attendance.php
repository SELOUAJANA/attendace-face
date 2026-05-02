<?php
/**
 * تسجيل الحضور API - Record Attendance
 */
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'طريقة الطلب غير مسموحة';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$employeeCode = trim($input['employee_code'] ?? '');
$type = $input['type'] ?? 'qr';
$today = date('Y-m-d');
$currentTime = date('H:i:s');

if (empty($employeeCode)) {
    $response['message'] = 'رقم الموظف مطلوب';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// البحث عن الموظف
$stmt = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ? AND institution_id = ? AND status = 'active'");
$stmt->execute([$employeeCode, $institutionId]);
$employee = $stmt->fetch();

if (!$employee) {
    $response['message'] = 'الموظف غير موجود أو غير نشط';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// التحقق من عدم تسجيل الحضور مسبقاً
$check = $pdo->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
$check->execute([$employee['id'], $today]);

if ($check->fetch()) {
    $response['message'] = 'تم تسجيل حضور هذا الموظف مسبقاً اليوم';
    $response['already_recorded'] = true;
    $response['employee_name'] = $employee['name'];
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// تسجيل الحضور
$stmt = $pdo->prepare("INSERT INTO attendance (employee_id, date, check_in_time, type, institution_id) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$employee['id'], $today, $currentTime, $type, $institutionId]);

$response['success'] = true;
$response['message'] = 'تم تسجيل الحضور بنجاح';
$response['employee_name'] = $employee['name'];
$response['employee_code'] = $employee['employee_code'];
$response['department'] = $employee['department'];
$response['check_in_time'] = $currentTime;
$response['type'] = $type;
$response['photo_path'] = $employee['photo_path'];

echo json_encode($response, JSON_UNESCAPED_UNICODE);
