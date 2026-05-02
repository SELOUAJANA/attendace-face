<?php
/**
 * التقارير - Reports
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

// الفلاتر
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$reportType = $_GET['report_type'] ?? 'attendance';
$department = $_GET['department'] ?? '';

// جلب الأقسام المتاحة
$deptStmt = $pdo->prepare("SELECT DISTINCT department FROM employees WHERE institution_id = ? AND department IS NOT NULL AND department != '' ORDER BY department");
$deptStmt->execute([$institutionId]);
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

// إحصائيات عامة للفترة
$totalEmployees = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE institution_id = ? AND status = 'active'");
$totalEmployees->execute([$institutionId]);
$totalEmpCount = $totalEmployees->fetchColumn();

// تقرير الحضور
$attendanceQuery = "
    SELECT a.date, a.check_in_time, a.type, e.name, e.employee_code, e.department, e.photo_path
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.institution_id = ? AND a.date BETWEEN ? AND ?
";
$params = [$institutionId, $dateFrom, $dateTo];

if ($department) {
    $attendanceQuery .= " AND e.department = ?";
    $params[] = $department;
}
$attendanceQuery .= " ORDER BY a.date DESC, a.check_in_time DESC";

$stmt = $pdo->prepare($attendanceQuery);
$stmt->execute($params);
$attendanceRecords = $stmt->fetchAll();

// تقرير الغياب لتاريخ محدد
$absentEmployees = [];
if ($reportType === 'absent' && $dateFrom === $dateTo) {
    $absentQuery = "
        SELECT e.name, e.employee_code, e.department, e.photo_path
        FROM employees e
        WHERE e.institution_id = ? AND e.status = 'active'
        AND e.id NOT IN (
            SELECT a.employee_id FROM attendance a WHERE a.date = ?
        )
    ";
    $absentParams = [$institutionId, $dateFrom];
    if ($department) {
        $absentQuery .= " AND e.department = ?";
        $absentParams[] = $department;
    }
    $absentQuery .= " ORDER BY e.name";
    $absStmt = $pdo->prepare($absentQuery);
    $absStmt->execute($absentParams);
    $absentEmployees = $absStmt->fetchAll();
}

// بيانات الرسم البياني الشهري
$chartQuery = "
    SELECT a.date, COUNT(*) as present_count
    FROM attendance a
    WHERE a.institution_id = ? AND a.date BETWEEN ? AND ?
    GROUP BY a.date
    ORDER BY a.date
";
$chartStmt = $pdo->prepare($chartQuery);
$chartStmt->execute([$institutionId, $dateFrom, $dateTo]);
$chartData = $chartStmt->fetchAll();

// حساب إجمالي أيام العمل
$workDays = 0;
$start = new DateTime($dateFrom);
$end = new DateTime($dateTo);
$end->modify('+1 day');
$interval = new DateInterval('P1D');
$period = new DatePeriod($start, $interval, $end);
foreach ($period as $day) {
    $dayOfWeek = $day->format('N');
    if ($dayOfWeek < 6) $workDays++; // استثناء الجمعة والسبت
}

include 'includes/header.php';
?>

<div class="row fade-in">
    <div class="col-12 mb-4">
        <h4 class="fw-bold"><i class="bi bi-graph-up text-primary"></i> التقارير</h4>
        <p class="text-muted">عرض تقارير الحضور والغياب</p>
    </div>
</div>

<!-- فلاتر التقرير -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label">نوع التقرير</label>
                <select class="form-select" name="report_type" id="reportType">
                    <option value="attendance" <?= $reportType === 'attendance' ? 'selected' : '' ?>>الحضور</option>
                    <option value="absent" <?= $reportType === 'absent' ? 'selected' : '' ?>>الغياب</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">من تاريخ</label>
                <input type="date" class="form-control" name="date_from" value="<?= $dateFrom ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">إلى تاريخ</label>
                <input type="date" class="form-control" name="date_to" value="<?= $dateTo ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">القسم</label>
                <select class="form-select" name="department">
                    <option value="">الكل</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= htmlspecialchars($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dept) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> عرض التقرير
                </button>
            </div>
            <div class="col-md-2">
                <div class="dropdown w-100">
                    <button class="btn btn-outline-success w-100 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-download"></i> تصدير
                    </button>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="export_excel.php?date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&department=<?= urlencode($department) ?>&report_type=<?= $reportType ?>">
                                <i class="bi bi-file-earmark-excel text-success"></i> تصدير Excel
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="export_pdf.php?date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&department=<?= urlencode($department) ?>&report_type=<?= $reportType ?>">
                                <i class="bi bi-file-earmark-pdf text-danger"></i> تصدير PDF
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- إحصائيات الفترة -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="stat-card blue">
            <div class="stat-number"><?= $totalEmpCount ?></div>
            <div class="stat-label">إجمالي الموظفين</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card green">
            <div class="stat-number"><?= count($attendanceRecords) ?></div>
            <div class="stat-label">سجلات الحضور</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card yellow">
            <div class="stat-number"><?= $workDays ?></div>
            <div class="stat-label">أيام العمل</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="stat-card red">
            <?php
            $totalPossible = $totalEmpCount * $workDays;
            $absenceRate = $totalPossible > 0 ? round((($totalPossible - count($attendanceRecords)) / $totalPossible) * 100) : 0;
            ?>
            <div class="stat-number"><?= max(0, $absenceRate) ?>%</div>
            <div class="stat-label">نسبة الغياب</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- الرسم البياني -->
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pie-chart"></i> نسبة الحضور مقابل الغياب
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 300px;">
                    <canvas id="reportPieChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <i class="bi bi-bar-chart"></i> الحضور اليومي
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="reportBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول التقرير -->
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-table"></i>
                    <?= $reportType === 'absent' ? 'تقرير الغياب' : 'تقرير الحضور' ?>
                </span>
                <button onclick="window.print()" class="btn btn-sm btn-outline-primary no-print">
                    <i class="bi bi-printer"></i> طباعة
                </button>
            </div>
            <div class="card-body p-0">
                <?php if ($reportType === 'absent' && $dateFrom === $dateTo): ?>
                    <!-- تقرير الغياب -->
                    <?php if (empty($absentEmployees)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-check-circle fs-1 text-success"></i>
                            <p class="mt-2">جميع الموظفين حاضرون في هذا التاريخ</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>الصورة</th>
                                        <th>الاسم</th>
                                        <th>رقم الموظف</th>
                                        <th>القسم</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($absentEmployees as $i => $emp): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <?php if (!empty($emp['photo_path']) && file_exists($emp['photo_path'])): ?>
                                                    <img src="<?= htmlspecialchars($emp['photo_path']) ?>" class="employee-photo" alt="">
                                                <?php else: ?>
                                                    <div class="employee-photo d-flex align-items-center justify-content-center bg-light">
                                                        <i class="bi bi-person text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold"><?= htmlspecialchars($emp['name']) ?></td>
                                            <td><code><?= htmlspecialchars($emp['employee_code']) ?></code></td>
                                            <td><?= htmlspecialchars($emp['department'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                <?php elseif ($reportType === 'absent'): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-info-circle fs-3"></i>
                        <p class="mt-2">لعرض تقرير الغياب، يرجى اختيار تاريخ واحد (من = إلى)</p>
                    </div>

                <?php else: ?>
                    <!-- تقرير الحضور -->
                    <?php if (empty($attendanceRecords)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2">لا توجد سجلات حضور في الفترة المحددة</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>الاسم</th>
                                        <th>رقم الموظف</th>
                                        <th>القسم</th>
                                        <th>التاريخ</th>
                                        <th>الوقت</th>
                                        <th>النوع</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendanceRecords as $i => $record): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($record['name']) ?></td>
                                            <td><code><?= htmlspecialchars($record['employee_code']) ?></code></td>
                                            <td><?= htmlspecialchars($record['department'] ?? '-') ?></td>
                                            <td><?= $record['date'] ?></td>
                                            <td><?= $record['check_in_time'] ?></td>
                                            <td>
                                                <span class="badge <?= $record['type'] === 'face' ? 'bg-info' : 'bg-warning text-dark' ?>">
                                                    <?= $record['type'] === 'face' ? 'وجه' : 'QR' ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartData = <?= json_encode($chartData) ?>;
    const totalEmp = <?= $totalEmpCount ?>;
    const totalAttendance = <?= count($attendanceRecords) ?>;
    const totalPossible = <?= $totalPossible ?? 0 ?>;

    // رسم بياني دائري
    if (document.getElementById('reportPieChart')) {
        new Chart(document.getElementById('reportPieChart'), {
            type: 'doughnut',
            data: {
                labels: ['حضور', 'غياب'],
                datasets: [{
                    data: [totalAttendance, Math.max(0, totalPossible - totalAttendance)],
                    backgroundColor: ['rgba(40, 167, 69, 0.8)', 'rgba(220, 53, 69, 0.6)'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // رسم بياني شريطي
    if (document.getElementById('reportBarChart') && chartData.length > 0) {
        const labels = chartData.map(d => d.date);
        const presentData = chartData.map(d => d.present_count);
        const absentData = chartData.map(d => Math.max(0, totalEmp - d.present_count));

        new Chart(document.getElementById('reportBarChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'حاضرون',
                        data: presentData,
                        backgroundColor: 'rgba(40, 167, 69, 0.7)',
                        borderRadius: 4
                    },
                    {
                        label: 'غائبون',
                        data: absentData,
                        backgroundColor: 'rgba(220, 53, 69, 0.4)',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } },
                    x: { ticks: { maxRotation: 45 } }
                }
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
