<?php
/**
 * لوحة التحكم الرئيسية - Dashboard
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;
$today = date('Y-m-d');

// إحصائيات عامة
$totalEmployees = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE institution_id = ? AND status = 'active'");
$totalEmployees->execute([$institutionId]);
$totalEmployeesCount = $totalEmployees->fetchColumn();

$todayAttendance = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE institution_id = ? AND date = ?");
$todayAttendance->execute([$institutionId, $today]);
$todayAttendanceCount = $todayAttendance->fetchColumn();

$todayAbsent = $totalEmployeesCount - $todayAttendanceCount;
$attendanceRate = $totalEmployeesCount > 0 ? round(($todayAttendanceCount / $totalEmployeesCount) * 100) : 0;

// آخر سجلات الحضور اليوم
$recentAttendance = $pdo->prepare("
    SELECT a.*, e.name as employee_name, e.employee_code, e.department, e.photo_path
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.institution_id = ? AND a.date = ?
    ORDER BY a.check_in_time DESC
    LIMIT 10
");
$recentAttendance->execute([$institutionId, $today]);
$recentRecords = $recentAttendance->fetchAll();

// إحصائيات الشهر الحالي
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$monthlyStats = $pdo->prepare("
    SELECT date, COUNT(*) as count
    FROM attendance
    WHERE institution_id = ? AND date BETWEEN ? AND ?
    GROUP BY date
    ORDER BY date
");
$monthlyStats->execute([$institutionId, $monthStart, $monthEnd]);
$monthlyData = $monthlyStats->fetchAll();

include 'includes/header.php';
?>

<div class="row fade-in">
    <!-- عنوان الصفحة -->
    <div class="col-12 mb-4">
        <h4 class="fw-bold"><i class="bi bi-speedometer2 text-primary"></i> لوحة التحكم</h4>
        <p class="text-muted">مرحباً بك في نظام الحضور اليومي - <?= htmlspecialchars($institution['name'] ?? '') ?></p>
    </div>

    <!-- بطاقات الإحصائيات -->
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-number"><?= $totalEmployeesCount ?></div>
            <div class="stat-label">إجمالي الموظفين</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card green">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-number"><?= $todayAttendanceCount ?></div>
            <div class="stat-label">حاضرون اليوم</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card red">
            <div class="stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-number"><?= $todayAbsent ?></div>
            <div class="stat-label">غائبون اليوم</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card yellow">
            <div class="stat-icon"><i class="bi bi-pie-chart-fill"></i></div>
            <div class="stat-number"><?= $attendanceRate ?>%</div>
            <div class="stat-label">نسبة الحضور</div>
        </div>
    </div>
</div>

<div class="row mt-3">
    <!-- الرسم البياني -->
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-bar-chart-line"></i> إحصائيات الحضور - <?= date('F Y') ?>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- آخر سجلات الحضور -->
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history"></i> آخر سجلات الحضور اليوم</span>
                <a href="attendance.php" class="btn btn-sm btn-outline-primary">تسجيل حضور</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentRecords)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-1"></i>
                        <p class="mt-2">لا توجد سجلات حضور اليوم</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentRecords as $record): ?>
                            <div class="list-group-item d-flex align-items-center">
                                <?php if (!empty($record['photo_path']) && file_exists($record['photo_path'])): ?>
                                    <img src="<?= htmlspecialchars($record['photo_path']) ?>" class="employee-photo me-3" alt="">
                                <?php else: ?>
                                    <div class="employee-photo me-3 d-flex align-items-center justify-content-center bg-light">
                                        <i class="bi bi-person fs-4 text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <strong><?= htmlspecialchars($record['employee_name']) ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($record['department'] ?? '') ?> -
                                        <?= $record['check_in_time'] ?>
                                    </small>
                                </div>
                                <span class="badge <?= $record['type'] === 'face' ? 'bg-info' : 'bg-warning text-dark' ?>">
                                    <?= $record['type'] === 'face' ? 'وجه' : 'QR' ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // بيانات الرسم البياني الشهري
    const monthlyData = <?= json_encode($monthlyData) ?>;
    const totalEmp = <?= $totalEmployeesCount ?>;

    const labels = [];
    const attendanceCounts = [];
    const absentCounts = [];

    // إنشاء جميع أيام الشهر
    const daysInMonth = new Date(<?= date('Y') ?>, <?= date('m') ?>, 0).getDate();
    const dataMap = {};
    monthlyData.forEach(d => { dataMap[d.date] = d.count; });

    for (let i = 1; i <= daysInMonth; i++) {
        const day = i.toString().padStart(2, '0');
        const dateStr = '<?= date("Y-m-") ?>' + day;
        labels.push(i);
        const att = dataMap[dateStr] || 0;
        attendanceCounts.push(att);
        absentCounts.push(Math.max(0, totalEmp - att));
    }

    if (document.getElementById('monthlyChart')) {
        new Chart(document.getElementById('monthlyChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'حاضرون',
                        data: attendanceCounts,
                        backgroundColor: 'rgba(40, 167, 69, 0.7)',
                        borderRadius: 4,
                    },
                    {
                        label: 'غائبون',
                        data: absentCounts,
                        backgroundColor: 'rgba(220, 53, 69, 0.4)',
                        borderRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
