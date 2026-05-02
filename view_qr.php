<?php
/**
 * عرض QR Code للموظف - View Employee QR Code
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

$employeeId = intval($_GET['id'] ?? 0);
if (!$employeeId) {
    header('Location: employees.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ? AND institution_id = ?");
$stmt->execute([$employeeId, $institutionId]);
$employee = $stmt->fetch();

if (!$employee) {
    header('Location: employees.php');
    exit;
}

include 'includes/header.php';
?>

<div class="row fade-in">
    <div class="col-12 mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-qr-code text-primary"></i> QR Code - <?= htmlspecialchars($employee['name']) ?></h4>
                <p class="text-muted mb-0">رقم الموظف: <?= htmlspecialchars($employee['employee_code']) ?></p>
            </div>
            <a href="employees.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> العودة
            </a>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card text-center">
            <div class="card-body py-4">
                <?php if (!empty($employee['photo_path']) && file_exists($employee['photo_path'])): ?>
                    <img src="<?= htmlspecialchars($employee['photo_path']) ?>" class="employee-photo-large mb-3" alt="">
                <?php endif; ?>
                <h5 class="fw-bold"><?= htmlspecialchars($employee['name']) ?></h5>
                <p class="text-muted"><?= htmlspecialchars($employee['department'] ?? '') ?></p>

                <!-- QR Code -->
                <div class="my-4" id="qrcode"></div>

                <p class="text-muted small">رقم الموظف: <strong><?= htmlspecialchars($employee['employee_code']) ?></strong></p>

                <div class="d-flex gap-2 justify-content-center mt-3 no-print">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="bi bi-printer"></i> طباعة
                    </button>
                    <button onclick="downloadQR()" class="btn btn-outline-primary">
                        <i class="bi bi-download"></i> تحميل
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QRCode.js library -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
const qrData = '<?= htmlspecialchars($employee['employee_code']) ?>';
const qrContainer = document.getElementById('qrcode');

const qr = new QRCode(qrContainer, {
    text: qrData,
    width: 250,
    height: 250,
    colorDark: '#2C3E50',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.H
});

function downloadQR() {
    const canvas = qrContainer.querySelector('canvas');
    if (canvas) {
        const link = document.createElement('a');
        link.download = 'QR_<?= $employee['employee_code'] ?>.png';
        link.href = canvas.toDataURL();
        link.click();
    }
}
</script>

<?php include 'includes/footer.php'; ?>
