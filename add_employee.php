<?php
/**
 * إضافة موظف جديد - Add New Employee
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $employeeCode = trim($_POST['employee_code'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // التحقق
    if (empty($name)) $errors[] = 'الاسم مطلوب';
    if (empty($employeeCode)) $errors[] = 'رقم الموظف مطلوب';

    // التحقق من عدم تكرار رقم الموظف
    if ($employeeCode) {
        $check = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ? AND institution_id = ? AND status = 'active'");
        $check->execute([$employeeCode, $institutionId]);
        if ($check->fetch()) {
            $errors[] = 'رقم الموظف موجود مسبقاً';
        }
    }

    // التحقق من البريد
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }

    // معالجة الصورة
    $photoPath = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $fileType = mime_content_type($_FILES['photo']['tmp_name']);

        if (in_array($fileType, $allowedTypes)) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = 'emp_' . $employeeCode . '_' . time() . '.' . $ext;

            if (!is_dir(UPLOAD_EMPLOYEES)) {
                mkdir(UPLOAD_EMPLOYEES, 0755, true);
            }

            if (move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_EMPLOYEES . $filename)) {
                $photoPath = 'uploads/employees/' . $filename;
            }
        } else {
            $errors[] = 'نوع الصورة غير مدعوم (JPG, PNG, WEBP فقط)';
        }
    }

    // معالجة الصورة من الكاميرا (Base64)
    if (empty($photoPath) && !empty($_POST['camera_photo'])) {
        $imageData = $_POST['camera_photo'];
        if (preg_match('/^data:image\/(jpeg|png|webp);base64,/', $imageData, $matches)) {
            $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $imageData);
            $imageData = base64_decode($imageData);

            if ($imageData !== false) {
                $filename = 'emp_' . $employeeCode . '_' . time() . '.' . $ext;

                if (!is_dir(UPLOAD_EMPLOYEES)) {
                    mkdir(UPLOAD_EMPLOYEES, 0755, true);
                }

                if (file_put_contents(UPLOAD_EMPLOYEES . $filename, $imageData)) {
                    $photoPath = 'uploads/employees/' . $filename;
                }
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO employees (name, employee_code, department, email, photo_path, institution_id, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
        $stmt->execute([$name, $employeeCode, $department ?: null, $email ?: null, $photoPath, $institutionId]);

        header('Location: employees.php?msg=added');
        exit;
    }
}

include 'includes/header.php';
?>

<div class="row fade-in">
    <div class="col-12 mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-person-plus text-primary"></i> إضافة موظف جديد</h4>
                <p class="text-muted mb-0">أدخل بيانات الموظف الجديد</p>
            </div>
            <a href="employees.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> العودة للقائمة
            </a>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i>
        <ul class="mb-0 mt-1">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-person-vcard"></i> بيانات الموظف
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="addEmployeeForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="employee_code" class="form-label">رقم الموظف <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="employee_code" name="employee_code"
                                   value="<?= htmlspecialchars($_POST['employee_code'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">القسم</label>
                            <input type="text" class="form-control" id="department" name="department"
                                   value="<?= htmlspecialchars($_POST['department'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- صورة الموظف -->
                    <div class="mb-3">
                        <label class="form-label">صورة الموظف (للتعرف على الوجه)</label>
                        <ul class="nav nav-tabs mb-3" id="photoTab" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#uploadTab" type="button">
                                    <i class="bi bi-upload"></i> رفع صورة
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#cameraTab" type="button">
                                    <i class="bi bi-camera"></i> التقاط بالكاميرا
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- رفع صورة -->
                            <div class="tab-pane fade show active" id="uploadTab">
                                <input type="file" class="form-control" name="photo" id="photoUpload"
                                       accept="image/jpeg,image/png,image/webp">
                                <div class="mt-2 text-center" id="uploadPreview" style="display:none;">
                                    <img id="uploadPreviewImg" src="" class="employee-photo-large" alt="معاينة">
                                </div>
                            </div>

                            <!-- التقاط بالكاميرا -->
                            <div class="tab-pane fade" id="cameraTab">
                                <div class="camera-container mb-3">
                                    <video id="cameraVideo" autoplay playsinline></video>
                                    <div class="camera-overlay"></div>
                                </div>
                                <div class="text-center mb-3">
                                    <button type="button" class="btn btn-primary" id="startCamera">
                                        <i class="bi bi-camera-video"></i> تشغيل الكاميرا
                                    </button>
                                    <button type="button" class="btn btn-success d-none" id="captureBtn">
                                        <i class="bi bi-camera"></i> التقاط صورة
                                    </button>
                                    <button type="button" class="btn btn-warning d-none" id="retakeBtn">
                                        <i class="bi bi-arrow-counterclockwise"></i> إعادة التقاط
                                    </button>
                                </div>
                                <canvas id="captureCanvas" style="display:none;"></canvas>
                                <div class="text-center" id="capturedPreview" style="display:none;">
                                    <img id="capturedImg" src="" class="employee-photo-large" alt="صورة ملتقطة">
                                </div>
                                <input type="hidden" name="camera_photo" id="cameraPhotoData">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg flex-grow-1">
                            <i class="bi bi-person-plus"></i> إضافة الموظف
                        </button>
                        <a href="employees.php" class="btn btn-outline-secondary btn-lg">إلغاء</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- إرشادات -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle"></i> إرشادات
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="bi bi-check text-success"></i> الاسم ورقم الموظف إلزاميان</li>
                    <li class="mb-2"><i class="bi bi-check text-success"></i> رقم الموظف يجب أن يكون فريداً</li>
                    <li class="mb-2"><i class="bi bi-check text-success"></i> الصورة مطلوبة لاستخدام التعرف على الوجه</li>
                    <li class="mb-2"><i class="bi bi-check text-success"></i> يمكنك رفع صورة أو التقاطها بالكاميرا</li>
                    <li class="mb-2"><i class="bi bi-check text-success"></i> سيتم إنشاء QR Code تلقائياً</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// معاينة الصورة المرفوعة
document.getElementById('photoUpload').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('uploadPreviewImg').src = ev.target.result;
            document.getElementById('uploadPreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// الكاميرا
let stream = null;
const video = document.getElementById('cameraVideo');
const canvas = document.getElementById('captureCanvas');

document.getElementById('startCamera').addEventListener('click', async function() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { width: 640, height: 480, facingMode: 'user' }
        });
        video.srcObject = stream;
        this.classList.add('d-none');
        document.getElementById('captureBtn').classList.remove('d-none');
    } catch (err) {
        alert('لم يتم العثور على كاميرا أو تم رفض الإذن');
    }
});

document.getElementById('captureBtn').addEventListener('click', function() {
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
    document.getElementById('cameraPhotoData').value = dataUrl;
    document.getElementById('capturedImg').src = dataUrl;
    document.getElementById('capturedPreview').style.display = 'block';

    this.classList.add('d-none');
    document.getElementById('retakeBtn').classList.remove('d-none');

    if (stream) {
        stream.getTracks().forEach(t => t.stop());
    }
});

document.getElementById('retakeBtn').addEventListener('click', async function() {
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('cameraPhotoData').value = '';
    this.classList.add('d-none');

    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { width: 640, height: 480, facingMode: 'user' }
        });
        video.srcObject = stream;
        document.getElementById('captureBtn').classList.remove('d-none');
    } catch (err) {
        document.getElementById('startCamera').classList.remove('d-none');
    }
});
</script>

<?php include 'includes/footer.php'; ?>
