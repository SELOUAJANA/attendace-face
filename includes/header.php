<?php
require_once __DIR__ . '/../config/database.php';
$institution = getCurrentInstitution();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($institution['name'] ?? 'نظام الحضور') ?> - نظام الحضور اليومي</title>
    <!-- Bootstrap RTL -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts - Tajawal -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- الشريط العلوي -->
    <nav class="navbar navbar-expand-lg navbar-custom shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <?php if (!empty($institution['logo_path']) && file_exists($institution['logo_path'])): ?>
                    <img src="<?= htmlspecialchars($institution['logo_path']) ?>" alt="شعار المؤسسة" class="institution-logo me-2">
                <?php else: ?>
                    <i class="bi bi-building me-2 fs-4"></i>
                <?php endif; ?>
                <span class="fw-bold"><?= htmlspecialchars($institution['name'] ?? 'نظام الحضور') ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>" href="index.php">
                            <i class="bi bi-speedometer2"></i> لوحة التحكم
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'employees' ? 'active' : '' ?>" href="employees.php">
                            <i class="bi bi-people"></i> إدارة الموظفين
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'attendance' ? 'active' : '' ?>" href="attendance.php">
                            <i class="bi bi-camera"></i> تسجيل الحضور
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>" href="reports.php">
                            <i class="bi bi-graph-up"></i> التقارير
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'setup' ? 'active' : '' ?>" href="setup.php">
                            <i class="bi bi-gear"></i> إعدادات المؤسسة
                        </a>
                    </li>
                </ul>
                <span class="navbar-text">
                    <i class="bi bi-calendar3"></i>
                    <?= date('Y/m/d - H:i') ?>
                </span>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="container-fluid py-4">
