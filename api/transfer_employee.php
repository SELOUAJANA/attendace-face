<?php
/**
 * نقل موظف - Transfer Employee
 */
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../employees.php');
    exit;
}

$employeeId = intval($_POST['employee_id'] ?? 0);
$notes = trim($_POST['notes'] ?? '');

if (!$employeeId) {
    header('Location: ../employees.php');
    exit;
}

// تغيير حالة الموظف إلى "منقول"
$stmt = $pdo->prepare("UPDATE employees SET status = 'transferred' WHERE id = ? AND institution_id = ?");
$stmt->execute([$employeeId, $institutionId]);

// تسجيل عملية النقل
$stmt = $pdo->prepare("INSERT INTO transfers (employee_id, from_institution, transfer_date, notes) VALUES (?, ?, CURDATE(), ?)");
$stmt->execute([$employeeId, $institutionId, $notes ?: null]);

header('Location: ../employees.php?msg=transferred');
exit;
