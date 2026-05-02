<?php
/**
 * تصدير التقرير إلى Excel (CSV) - Export to Excel
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$department = $_GET['department'] ?? '';
$reportType = $_GET['report_type'] ?? 'attendance';

// إعداد اسم الملف
$filename = 'attendance_report_' . $dateFrom . '_' . $dateTo . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

// BOM for UTF-8 Excel compatibility
$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

if ($reportType === 'absent' && $dateFrom === $dateTo) {
    // تقرير الغياب
    fputcsv($output, ['تقرير الغياب - ' . ($institution['name'] ?? '')]);
    fputcsv($output, ['التاريخ: ' . $dateFrom]);
    fputcsv($output, []);
    fputcsv($output, ['#', 'الاسم', 'رقم الموظف', 'القسم']);

    $query = "
        SELECT e.name, e.employee_code, e.department
        FROM employees e
        WHERE e.institution_id = ? AND e.status = 'active'
        AND e.id NOT IN (SELECT a.employee_id FROM attendance a WHERE a.date = ?)
    ";
    $params = [$institutionId, $dateFrom];
    if ($department) {
        $query .= " AND e.department = ?";
        $params[] = $department;
    }
    $query .= " ORDER BY e.name";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $i = 1;
    while ($row = $stmt->fetch()) {
        fputcsv($output, [$i++, $row['name'], $row['employee_code'], $row['department'] ?? '-']);
    }
} else {
    // تقرير الحضور
    fputcsv($output, ['تقرير الحضور - ' . ($institution['name'] ?? '')]);
    fputcsv($output, ['من: ' . $dateFrom . ' إلى: ' . $dateTo]);
    fputcsv($output, []);
    fputcsv($output, ['#', 'الاسم', 'رقم الموظف', 'القسم', 'التاريخ', 'وقت الحضور', 'نوع التسجيل']);

    $query = "
        SELECT a.date, a.check_in_time, a.type, e.name, e.employee_code, e.department
        FROM attendance a
        JOIN employees e ON a.employee_id = e.id
        WHERE a.institution_id = ? AND a.date BETWEEN ? AND ?
    ";
    $params = [$institutionId, $dateFrom, $dateTo];
    if ($department) {
        $query .= " AND e.department = ?";
        $params[] = $department;
    }
    $query .= " ORDER BY a.date DESC, a.check_in_time DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $i = 1;
    while ($row = $stmt->fetch()) {
        $typeText = $row['type'] === 'face' ? 'تعرف على الوجه' : 'QR Code';
        fputcsv($output, [
            $i++,
            $row['name'],
            $row['employee_code'],
            $row['department'] ?? '-',
            $row['date'],
            $row['check_in_time'],
            $typeText
        ]);
    }
}

fclose($output);
exit;
