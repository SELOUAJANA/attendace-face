<?php
/**
 * صفحة إعدادات المؤسسة - Institution Setup
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$message = '';
$messageType = '';

// معالجة حفظ البيانات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['institution_name'] ?? '');

    if (empty($name)) {
        $message = 'يرجى إدخال اسم المؤسسة';
        $messageType = 'danger';
    } else {
        $logoPath = $institution['logo_path'] ?? null;

        // معالجة رفع الشعار
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = mime_content_type($_FILES['logo']['tmp_name']);

            if (in_array($fileType, $allowedTypes)) {
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                $filename = 'logo_' . time() . '.' . $ext;
                $destination = UPLOAD_LOGOS . $filename;

                if (!is_dir(UPLOAD_LOGOS)) {
                    mkdir(UPLOAD_LOGOS, 0755, true);
                }

                if (move_uploaded_file($_FILES['logo']['tmp_name'], $destination)) {
                    // حذف الشعار القديم
                    if (!empty($institution['logo_path']) && file_exists($institution['logo_path'])) {
                        unlink($institution['logo_path']);
                    }
                    $logoPath = 'uploads/logos/' . $filename;
                }
            } else {
                $message = 'نوع الملف غير مدعوم. يرجى رفع صورة (JPG, PNG, GIF, WEBP)';
                $messageType = 'danger';
            }
        }

        if (empty($message)) {
            if ($institution) {
                $stmt = $pdo->prepare("UPDATE institution SET name = ?, logo_path = ? WHERE id = ?");
                $stmt->execute([$name, $logoPath, $institution['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO institution (name, logo_path) VALUES (?, ?)");
                $stmt->execute([$name, $logoPath]);
            }

            $message = 'تم حفظ بيانات المؤسسة بنجاح';
            $messageType = 'success';
            $institution = getCurrentInstitution();
        }
    }
}

include 'includes/header.php';
?>

<div class="row fade-in">
    <div class="col-12 mb-4">
        <h4 class="fw-bold"><i class="bi bi-gear text-primary"></i> إعدادات المؤسسة</h4>
        <p class="text-muted">قم بتعيين اسم المؤسسة وشعارها</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- نموذج الإعدادات -->
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-building"></i> بيانات المؤسسة
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label for="institution_name" class="form-label">اسم المؤسسة <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg" id="institution_name"
                               name="institution_name"
                               value="<?= htmlspecialchars($institution['name'] ?? '') ?>"
                               placeholder="أدخل اسم المؤسسة" required>
                    </div>

                    <div class="mb-4">
                        <label for="logo" class="form-label">شعار المؤسسة</label>
                        <input type="file" class="form-control" id="logo" name="logo"
                               accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">الأنواع المدعومة: JPG, PNG, GIF, WEBP (الحجم الأقصى: 2MB)</small>
                    </div>

                    <!-- معاينة الشعار الجديد -->
                    <div class="mb-4" id="logoPreviewContainer" style="display: none;">
                        <label class="form-label">معاينة الشعار الجديد:</label>
                        <div class="text-center p-3 bg-light rounded">
                            <img id="logoPreview" src="" alt="معاينة" style="max-width: 150px; max-height: 150px;">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-check-lg"></i> حفظ الإعدادات
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- معاينة المؤسسة الحالية -->
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-eye"></i> المعاينة الحالية
            </div>
            <div class="card-body">
                <div class="setup-preview">
                    <?php if (!empty($institution['logo_path']) && file_exists($institution['logo_path'])): ?>
                        <img src="<?= htmlspecialchars($institution['logo_path']) ?>" alt="شعار المؤسسة">
                    <?php else: ?>
                        <i class="bi bi-building" style="font-size: 5rem; color: var(--primary-blue);"></i>
                    <?php endif; ?>
                    <h4 class="mt-3 fw-bold"><?= htmlspecialchars($institution['name'] ?? 'لم يتم تعيين اسم') ?></h4>
                    <p class="text-muted mb-0">
                        <small>تاريخ الإنشاء: <?= $institution['created_at'] ?? '-' ?></small>
                    </p>
                </div>
            </div>
        </div>

        <!-- حذف الشعار -->
        <?php if (!empty($institution['logo_path'])): ?>
            <div class="card mt-3">
                <div class="card-body text-center">
                    <form method="POST" action="api/remove_logo.php">
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash"></i> حذف الشعار الحالي
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('logo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const container = document.getElementById('logoPreviewContainer');
    const preview = document.getElementById('logoPreview');

    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            preview.src = ev.target.result;
            container.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        container.style.display = 'none';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
