<?php
/**
 * تصدير التقرير إلى PDF (HTML-based) - Export to PDF
 * يتم عرض صفحة HTML مهيأة للطباعة كـ PDF عبر المتصفح
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$department = $_GET['department'] ?? '';
$reportType = $_GET['report_type'] ?? 'attendance';

// جلب البيانات
if ($reportType === 'absent' && $dateFrom === $dateTo) {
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
    $records = $stmt->fetchAll();
} else {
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
    $records = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير - <?= htmlspecialchars($institution['name'] ?? '') ?></title>
    <style>
        * { font-family: 'Tajawal', 'Arial', sans-serif; }
        body { padding: 30px; direction: rtl; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #4A90D9; padding-bottom: 20px; }
        .header h1 { color: #2C6FAC; margin: 0; font-size: 24px; }
        .header p { color: #666; margin: 5px 0; }
        .info { margin-bottom: 20px; background: #f8f9fa; padding: 15px; border-radius: 8px; }
        .info span { margin-left: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #4A90D9; color: white; padding: 10px; text-align: right; }
        td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        tr:nth-child(even) { background: #f5f8fc; }
        .badge { padding: 3px 10px; border-radius: 12px; font-size: 12px; }
        .badge-face { background: #D4EDDA; color: #155724; }
        .badge-qr { background: #FFF3CD; color: #856404; }
        .footer { text-align: center; margin-top: 30px; color: #999; font-size: 12px; border-top: 1px solid #ddd; padding-top: 10px; }
        @media print { body { padding: 15px; } .no-print { display: none; } }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="header">
        <h1><?= htmlspecialchars($institution['name'] ?? 'نظام الحضور') ?></h1>
        <p><?= $reportType === 'absent' ? 'تقرير الغياب' : 'تقرير الحضور' ?></p>
    </div>

    <div class="info">
        <?php if ($reportType === 'absent' && $dateFrom === $dateTo): ?>
            <span><strong>التاريخ:</strong> <?= $dateFrom ?></span>
        <?php else: ?>
            <span><strong>من:</strong> <?= $dateFrom ?></span>
            <span><strong>إلى:</strong> <?= $dateTo ?></span>
        <?php endif; ?>
        <?php if ($department): ?>
            <span><strong>القسم:</strong> <?= htmlspecialchars($department) ?></span>
        <?php endif; ?>
        <span><strong>عدد السجلات:</strong> <?= count($records) ?></span>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>الاسم</th>
                <th>رقم الموظف</th>
                <th>القسم</th>
                <?php if ($reportType !== 'absent'): ?>
                    <th>التاريخ</th>
                    <th>الوقت</th>
                    <th>النوع</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($records)): ?>
                <tr><td colspan="7" style="text-align:center; padding:30px;">لا توجد سجلات</td></tr>
            <?php else: ?>
                <?php foreach ($records as $i => $record): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($record['name']) ?></td>
                        <td><?= htmlspecialchars($record['employee_code']) ?></td>
                        <td><?= htmlspecialchars($record['department'] ?? '-') ?></td>
                        <?php if ($reportType !== 'absent'): ?>
                            <td><?= $record['date'] ?></td>
                            <td><?= $record['check_in_time'] ?></td>
                            <td>
                                <span class="badge <?= $record['type'] === 'face' ? 'badge-face' : 'badge-qr' ?>">
                                    <?= $record['type'] === 'face' ? 'وجه' : 'QR' ?>
                                </span>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        تم إنشاء التقرير بتاريخ <?= date('Y-m-d H:i:s') ?> - <?= htmlspecialchars($institution['name'] ?? '') ?>
    </div>

    <div class="no-print" style="text-align:center; margin-top:20px;">
        <button onclick="window.print()" style="padding:10px 30px; background:#4A90D9; color:white; border:none; border-radius:8px; cursor:pointer; font-size:16px;">
            طباعة / حفظ كـ PDF
        </button>
        <button onclick="window.close()" style="padding:10px 30px; background:#6c757d; color:white; border:none; border-radius:8px; cursor:pointer; font-size:16px; margin-right:10px;">
            إغلاق
        </button>
    </div>

    <script>
        // فتح نافذة الطباعة تلقائياً
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 500);
        });
    </script>
</body>
</html>
