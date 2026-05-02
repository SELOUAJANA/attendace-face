<?php
/**
 * حذف شعار المؤسسة - Remove Institution Logo
 */
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();

if ($institution && !empty($institution['logo_path'])) {
    if (file_exists($institution['logo_path'])) {
        unlink($institution['logo_path']);
    }
    $stmt = $pdo->prepare("UPDATE institution SET logo_path = NULL WHERE id = ?");
    $stmt->execute([$institution['id']]);
}

header('Location: ../setup.php');
exit;
