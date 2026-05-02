<?php
/**
 * API - الحصول على قائمة الموظفين النشطين
 */
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$stmt = $pdo->prepare("SELECT id, name, employee_code, department, photo_path FROM employees WHERE institution_id = ? AND status = 'active' ORDER BY name");
$stmt->execute([$institutionId]);
$employees = $stmt->fetchAll();

echo json_encode(['employees' => $employees], JSON_UNESCAPED_UNICODE);
