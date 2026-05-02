<?php
/**
 * إدارة الموظفين - Employee Management
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

// البحث
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'active';

$query = "SELECT * FROM employees WHERE institution_id = ?";
$params = [$institutionId];

if ($statusFilter && $statusFilter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $statusFilter;
}

if ($search) {
    $query .= " AND (name LIKE ? OR employee_code LIKE ? OR department LIKE ? OR email LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$employees = $stmt->fetchAll();

// رسالة النجاح
$successMsg = $_GET['msg'] ?? '';

include 'includes/header.php';
?>

<div class="row fade-in">
    <div class="col-12 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-people text-primary"></i> إدارة الموظفين</h4>
                <p class="text-muted mb-0">عرض وإدارة بيانات الموظفين</p>
            </div>
            <a href="add_employee.php" class="btn btn-primary">
                <i class="bi bi-person-plus"></i> إضافة موظف جديد
            </a>
        </div>
    </div>
</div>

<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i>
        <?php
        switch ($successMsg) {
            case 'added': echo 'تمت إضافة الموظف بنجاح'; break;
            case 'updated': echo 'تم تحديث بيانات الموظف بنجاح'; break;
            case 'deactivated': echo 'تم تعطيل الموظف بنجاح'; break;
            case 'activated': echo 'تم تفعيل الموظف بنجاح'; break;
            case 'transferred': echo 'تم نقل الموظف بنجاح'; break;
        }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- شريط البحث والفلترة -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">البحث</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="search"
                           value="<?= htmlspecialchars($search) ?>"
                           placeholder="ابحث بالاسم، الرقم، القسم، أو البريد...">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">حالة الموظف</label>
                <select class="form-select" name="status">
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>نشط</option>
                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>غير نشط</option>
                    <option value="transferred" <?= $statusFilter === 'transferred' ? 'selected' : '' ?>>منقول</option>
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>الكل</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel"></i> تصفية
                </button>
            </div>
            <div class="col-md-2">
                <a href="employees.php" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-arrow-counterclockwise"></i> إعادة تعيين
                </a>
            </div>
        </form>
    </div>
</div>

<!-- جدول الموظفين -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table"></i> قائمة الموظفين (<?= count($employees) ?>)</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-people fs-1"></i>
                <p class="mt-2">لا يوجد موظفون حالياً</p>
                <a href="add_employee.php" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i> إضافة أول موظف
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>الصورة</th>
                            <th>الاسم</th>
                            <th>رقم الموظف</th>
                            <th>القسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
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
                                <td><?= htmlspecialchars($emp['email'] ?? '-') ?></td>
                                <td>
                                    <?php
                                    switch ($emp['status']) {
                                        case 'active':
                                            echo '<span class="badge-active">نشط</span>';
                                            break;
                                        case 'inactive':
                                            echo '<span class="badge-inactive">غير نشط</span>';
                                            break;
                                        case 'transferred':
                                            echo '<span class="badge-transferred">منقول</span>';
                                            break;
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit_employee.php?id=<?= $emp['id'] ?>" class="btn btn-outline-primary" title="تعديل">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($emp['status'] === 'active'): ?>
                                            <button class="btn btn-outline-warning" title="تعطيل"
                                                    onclick="changeStatus(<?= $emp['id'] ?>, 'inactive')">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                            <button class="btn btn-outline-info" title="نقل"
                                                    onclick="transferEmployee(<?= $emp['id'] ?>, '<?= htmlspecialchars($emp['name'], ENT_QUOTES) ?>')">
                                                <i class="bi bi-arrow-left-right"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-outline-success" title="تفعيل"
                                                    onclick="changeStatus(<?= $emp['id'] ?>, 'active')">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                        <a href="view_qr.php?id=<?= $emp['id'] ?>" class="btn btn-outline-dark" title="QR Code">
                                            <i class="bi bi-qr-code"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- مودال نقل الموظف -->
<div class="modal fade" id="transferModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-left-right"></i> نقل موظف</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="api/transfer_employee.php">
                <div class="modal-body">
                    <input type="hidden" name="employee_id" id="transferEmployeeId">
                    <p>نقل الموظف: <strong id="transferEmployeeName"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">ملاحظات النقل</label>
                        <textarea class="form-control" name="notes" rows="3"
                                  placeholder="سبب النقل أو ملاحظات إضافية..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-arrow-left-right"></i> تأكيد النقل
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function changeStatus(employeeId, newStatus) {
    const statusText = newStatus === 'active' ? 'تفعيل' : 'تعطيل';
    if (confirm(`هل تريد ${statusText} هذا الموظف؟`)) {
        window.location.href = `api/change_status.php?id=${employeeId}&status=${newStatus}`;
    }
}

function transferEmployee(employeeId, employeeName) {
    document.getElementById('transferEmployeeId').value = employeeId;
    document.getElementById('transferEmployeeName').textContent = employeeName;
    new bootstrap.Modal(document.getElementById('transferModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
