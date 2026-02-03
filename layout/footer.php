    <!-- Footer -->
    <footer class="mt-auto py-4 px-6 text-center text-white/40 text-sm">
        <p>&copy; <?= date('Y') ?> SIAKAD SMKN 1 Lemahabang. All rights reserved.</p>
    </footer>

    <!-- QRCode.js Library (for generating QR codes) -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    
    <!-- HTML5-QRCode Library (for scanning QR codes) -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    
    <!-- Global JavaScript -->
    <script>
        // Flash Message Handler (SweetAlert2)
        <?php 
        $flash = getFlashMessage();
        if ($flash): 
        ?>
        Swal.fire({
            icon: '<?= $flash['type'] ?>',
            title: '<?= $flash['type'] === 'success' ? 'Berhasil!' : ($flash['type'] === 'error' ? 'Gagal!' : 'Info') ?>',
            text: '<?= addslashes($flash['message']) ?>',
            background: 'rgba(15, 23, 42, 0.95)',
            color: '#fff',
            confirmButtonColor: '#3b82f6',
            backdrop: 'rgba(0,0,0,0.5)'
        });
        <?php endif; ?>

        // Format number with thousand separator
        function formatNumber(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        }

        // Format date to Indonesian format
        function formatDate(dateString) {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            return new Date(dateString).toLocaleDateString('id-ID', options);
        }

        // Confirm delete with SweetAlert
        function confirmDelete(message = 'Data yang dihapus tidak dapat dikembalikan!') {
            return Swal.fire({
                title: 'Yakin hapus?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                background: 'rgba(15, 23, 42, 0.95)',
                color: '#fff',
                backdrop: 'rgba(0,0,0,0.5)'
            });
        }

        // Toast notification
        function showToast(icon, message) {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: 'rgba(15, 23, 42, 0.95)',
                color: '#fff',
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });
            Toast.fire({ icon, title: message });
        }

        // Loading overlay
        function showLoading(message = 'Memproses...') {
            Swal.fire({
                title: message,
                allowOutsideClick: false,
                showConfirmButton: false,
                background: 'rgba(15, 23, 42, 0.95)',
                color: '#fff',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        function hideLoading() {
            Swal.close();
        }

        // AJAX helper with CSRF token
        async function fetchAPI(url, options = {}) {
            const defaultOptions = {
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?= generateCsrfToken() ?>'
                }
            };
            
            const response = await fetch(url, { ...defaultOptions, ...options });
            return response.json();
        }
    </script>

    <!-- Custom Page Scripts -->
    <?php if (isset($pageScripts)): ?>
        <?= $pageScripts ?>
    <?php endif; ?>
</body>
</html>
