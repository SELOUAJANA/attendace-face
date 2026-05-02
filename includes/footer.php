    </main>

    <!-- الفوتر -->
    <footer class="footer-custom text-center py-3 mt-4">
        <div class="container">
            <p class="mb-0">
                <i class="bi bi-shield-check"></i>
                نظام الحضور اليومي &copy; <?= date('Y') ?> -
                <?= htmlspecialchars($institution['name'] ?? 'مؤسستي') ?>
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <!-- QR Code Scanner -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <!-- Face API -->
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/dist/face-api.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/app.js"></script>
</body>
</html>
