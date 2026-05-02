<?php
/**
 * تغيير حالة الموظف - Change Employee Status
 */
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$employeeId = intval($_GET['id'] ?? 0);
$newStatus = $_GET['status'] ?? '';

if (!$employeeId || !in_array($newStatus, ['active', 'inactive'])) {
    header('Location: ../employees.php');
    exit;
}

$stmt = $pdo->prepare("UPDATE employees SET status = ? WHERE id = ? AND institution_id = ?");
$stmt->execute([$newStatus, $employeeId, $institutionId]);

$msg = $newStatus === 'active' ? 'activated' : 'deactivated';
header("Location: ../employees.php?msg={$msg}");
exit;
