/**
 * نظام الحضور اليومي - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // تنشيط tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));

    // إخفاء التنبيهات تلقائياً بعد 5 ثوان
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getInstance(alert) || new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
