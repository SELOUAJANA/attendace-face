<?php
/**
 * تسجيل الحضور - Attendance Registration
 * يدعم: التعرف على الوجه + QR Code
 */
require_once 'config/database.php';

$pdo = getDBConnection();
$institution = getCurrentInstitution();
$institutionId = $institution['id'] ?? 0;

// جلب الموظفين النشطين (للتعرف على الوجه)
$stmt = $pdo->prepare("SELECT id, name, employee_code, department, photo_path FROM employees WHERE institution_id = ? AND status = 'active' AND photo_path IS NOT NULL");
$stmt->execute([$institutionId]);
$employeesWithPhotos = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row fade-in">
    <div class="col-12 mb-4">
        <h4 class="fw-bold"><i class="bi bi-camera text-primary"></i> تسجيل الحضور</h4>
        <p class="text-muted">اختر طريقة تسجيل الحضور</p>
    </div>
</div>

<!-- رسالة النتيجة -->
<div id="attendanceResult" class="mb-4" style="display:none;"></div>

<!-- اختيار طريقة التسجيل -->
<ul class="nav nav-tabs nav-justified mb-4" id="attendanceMethod" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#faceTab" type="button">
            <i class="bi bi-person-bounding-box fs-5"></i><br>
            التعرف على الوجه
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#qrTab" type="button">
            <i class="bi bi-qr-code-scan fs-5"></i><br>
            مسح QR Code
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- ===== التعرف على الوجه ===== -->
    <div class="tab-pane fade show active" id="faceTab">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-person-bounding-box"></i> تسجيل الحضور بالتعرف على الوجه
                    </div>
                    <div class="card-body text-center">
                        <div class="camera-container mb-3">
                            <video id="faceVideo" autoplay playsinline></video>
                            <canvas id="faceCanvas"></canvas>
                            <div class="camera-overlay"></div>
                        </div>

                        <div class="mb-3">
                            <button class="btn btn-primary btn-lg" id="startFaceCamera">
                                <i class="bi bi-camera-video"></i> تشغيل الكاميرا
                            </button>
                            <button class="btn btn-success btn-lg d-none" id="scanFaceBtn">
                                <i class="bi bi-search"></i> مسح الوجه والتسجيل
                            </button>
                            <button class="btn btn-secondary d-none" id="stopFaceCamera">
                                <i class="bi bi-stop-circle"></i> إيقاف
                            </button>
                        </div>

                        <div id="faceStatus" class="text-muted">
                            <i class="bi bi-info-circle"></i> اضغط على "تشغيل الكاميرا" للبدء
                        </div>

                        <div id="faceLoading" class="d-none">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">جاري المعالجة...</span>
                            </div>
                            <p class="mt-2">جاري التعرف على الوجه...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== مسح QR Code ===== -->
    <div class="tab-pane fade" id="qrTab">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-qr-code-scan"></i> تسجيل الحضور بمسح QR Code
                    </div>
                    <div class="card-body text-center">
                        <div id="qr-reader" class="mb-3"></div>

                        <div class="mb-3">
                            <button class="btn btn-primary btn-lg" id="startQrScanner">
                                <i class="bi bi-qr-code-scan"></i> بدء المسح
                            </button>
                            <button class="btn btn-secondary btn-lg d-none" id="stopQrScanner">
                                <i class="bi bi-stop-circle"></i> إيقاف المسح
                            </button>
                        </div>

                        <div id="qrStatus" class="text-muted">
                            <i class="bi bi-info-circle"></i> اضغط على "بدء المسح" لتشغيل الكاميرا
                        </div>

                        <!-- إدخال يدوي -->
                        <hr>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="manualCode"
                                           placeholder="أو أدخل رقم الموظف يدوياً">
                                    <button class="btn btn-success" id="manualSubmit">
                                        <i class="bi bi-check-lg"></i> تسجيل
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- بيانات الموظفين للتعرف على الوجه -->
<script>
const employeesData = <?= json_encode($employeesWithPhotos, JSON_UNESCAPED_UNICODE) ?>;
</script>

<script>
// =============================================
// QR Code Scanner
// =============================================
let qrScanner = null;

document.getElementById('startQrScanner').addEventListener('click', function() {
    this.classList.add('d-none');
    document.getElementById('stopQrScanner').classList.remove('d-none');
    document.getElementById('qrStatus').innerHTML = '<i class="bi bi-camera-video text-success"></i> الكاميرا نشطة - وجه رمز QR نحو الكاميرا';

    qrScanner = new Html5Qrcode("qr-reader");
    qrScanner.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        (decodedText) => {
            // تم مسح QR بنجاح
            qrScanner.stop().then(() => {
                document.getElementById('startQrScanner').classList.remove('d-none');
                document.getElementById('stopQrScanner').classList.add('d-none');
            });
            recordAttendance(decodedText, 'qr');
        },
        (errorMessage) => {
            // تجاهل أخطاء المسح المستمرة
        }
    ).catch(err => {
        document.getElementById('qrStatus').innerHTML = '<i class="bi bi-exclamation-triangle text-danger"></i> خطأ في تشغيل الكاميرا';
        document.getElementById('startQrScanner').classList.remove('d-none');
        document.getElementById('stopQrScanner').classList.add('d-none');
    });
});

document.getElementById('stopQrScanner').addEventListener('click', function() {
    if (qrScanner) {
        qrScanner.stop().then(() => {
            document.getElementById('startQrScanner').classList.remove('d-none');
            this.classList.add('d-none');
            document.getElementById('qrStatus').innerHTML = '<i class="bi bi-info-circle"></i> تم إيقاف المسح';
        });
    }
});

// الإدخال اليدوي
document.getElementById('manualSubmit').addEventListener('click', function() {
    const code = document.getElementById('manualCode').value.trim();
    if (code) {
        recordAttendance(code, 'qr');
        document.getElementById('manualCode').value = '';
    }
});

document.getElementById('manualCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('manualSubmit').click();
    }
});

// =============================================
// Face Recognition
// =============================================
let faceStream = null;
const faceVideo = document.getElementById('faceVideo');
const faceCanvas = document.getElementById('faceCanvas');
let modelsLoaded = false;

document.getElementById('startFaceCamera').addEventListener('click', async function() {
    document.getElementById('faceStatus').innerHTML = '<i class="bi bi-hourglass-split text-warning"></i> جاري تحميل نماذج التعرف...';

    try {
        // تحميل نماذج face-api.js
        if (!modelsLoaded) {
            const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/model/';
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL)
            ]);
            modelsLoaded = true;
        }

        // تشغيل الكاميرا
        faceStream = await navigator.mediaDevices.getUserMedia({
            video: { width: 640, height: 480, facingMode: 'user' }
        });
        faceVideo.srcObject = faceStream;

        this.classList.add('d-none');
        document.getElementById('scanFaceBtn').classList.remove('d-none');
        document.getElementById('stopFaceCamera').classList.remove('d-none');
        document.getElementById('faceStatus').innerHTML = '<i class="bi bi-camera-video text-success"></i> الكاميرا نشطة - اضغط "مسح الوجه" للتسجيل';
    } catch (err) {
        document.getElementById('faceStatus').innerHTML = '<i class="bi bi-exclamation-triangle text-danger"></i> خطأ: ' + err.message;
    }
});

document.getElementById('stopFaceCamera').addEventListener('click', function() {
    if (faceStream) {
        faceStream.getTracks().forEach(t => t.stop());
        faceStream = null;
    }
    this.classList.add('d-none');
    document.getElementById('scanFaceBtn').classList.add('d-none');
    document.getElementById('startFaceCamera').classList.remove('d-none');
    document.getElementById('faceStatus').innerHTML = '<i class="bi bi-info-circle"></i> تم إيقاف الكاميرا';
});

document.getElementById('scanFaceBtn').addEventListener('click', async function() {
    this.disabled = true;
    document.getElementById('faceLoading').classList.remove('d-none');
    document.getElementById('faceStatus').innerHTML = '';

    try {
        // التقاط الوجه من الفيديو
        const detection = await faceapi.detectSingleFace(faceVideo, new faceapi.SsdMobilenetv1Options())
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (!detection) {
            showResult('لم يتم اكتشاف وجه. يرجى التأكد من أن وجهك واضح أمام الكاميرا.', 'error');
            this.disabled = false;
            document.getElementById('faceLoading').classList.add('d-none');
            return;
        }

        const queryDescriptor = detection.descriptor;

        // مقارنة مع صور الموظفين المخزنة
        let bestMatch = null;
        let bestDistance = 1.0;

        for (const emp of employeesData) {
            if (!emp.photo_path) continue;

            try {
                const img = await faceapi.fetchImage(emp.photo_path);
                const refDetection = await faceapi.detectSingleFace(img, new faceapi.SsdMobilenetv1Options())
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                if (refDetection) {
                    const distance = faceapi.euclideanDistance(queryDescriptor, refDetection.descriptor);
                    if (distance < bestDistance) {
                        bestDistance = distance;
                        bestMatch = emp;
                    }
                }
            } catch (imgErr) {
                console.warn('تعذر تحميل صورة:', emp.photo_path);
            }
        }

        // عتبة التطابق
        const THRESHOLD = 0.6;

        if (bestMatch && bestDistance < THRESHOLD) {
            recordAttendance(bestMatch.employee_code, 'face');
        } else {
            showResult('لم يتم التعرف على الوجه. تأكد من تسجيل صورتك في النظام.', 'error');
        }
    } catch (err) {
        showResult('حدث خطأ أثناء التعرف: ' + err.message, 'error');
    }

    this.disabled = false;
    document.getElementById('faceLoading').classList.add('d-none');
});

// =============================================
// تسجيل الحضور
// =============================================
async function recordAttendance(employeeCode, type) {
    try {
        const response = await fetch('api/record_attendance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ employee_code: employeeCode, type: type })
        });

        const data = await response.json();

        if (data.success) {
            let html = `
                <div class="d-flex align-items-center justify-content-center gap-3">
                    ${data.photo_path ? `<img src="${data.photo_path}" class="employee-photo-large" alt="">` : ''}
                    <div>
                        <h5 class="mb-1">${data.employee_name}</h5>
                        <p class="mb-0">${data.department || ''}</p>
                        <p class="mb-0"><small>الوقت: ${data.check_in_time} | النوع: ${type === 'face' ? 'تعرف على الوجه' : 'QR Code'}</small></p>
                    </div>
                </div>
            `;
            showResult(html, 'success', true);

            // صوت نجاح
            try {
                const audioCtx = new AudioContext();
                const osc = audioCtx.createOscillator();
                osc.frequency.value = 800;
                osc.connect(audioCtx.destination);
                osc.start();
                setTimeout(() => osc.stop(), 200);
            } catch(e) {}
        } else {
            showResult(data.message, data.already_recorded ? 'info' : 'error');
        }
    } catch (err) {
        showResult('خطأ في الاتصال بالخادم', 'error');
    }
}

function showResult(message, type, isHtml = false) {
    const resultDiv = document.getElementById('attendanceResult');
    const cssClass = type === 'success' ? 'attendance-success' : (type === 'info' ? 'attendance-info' : 'attendance-error');
    const icon = type === 'success' ? 'check-circle-fill' : (type === 'info' ? 'info-circle-fill' : 'exclamation-triangle-fill');

    resultDiv.innerHTML = `
        <div class="alert-attendance ${cssClass}">
            <i class="bi bi-${icon} fs-4"></i><br>
            ${isHtml ? message : '<span>' + message + '</span>'}
        </div>
    `;
    resultDiv.style.display = 'block';

    // إخفاء بعد 8 ثوان
    setTimeout(() => {
        resultDiv.style.display = 'none';
    }, 8000);
}

// إيقاف الكاميرات عند مغادرة الصفحة
window.addEventListener('beforeunload', () => {
    if (faceStream) faceStream.getTracks().forEach(t => t.stop());
    if (qrScanner) qrScanner.stop().catch(() => {});
});
</script>

<?php include 'includes/footer.php'; ?>
