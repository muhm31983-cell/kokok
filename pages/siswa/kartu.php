<?php
/**
 * Kartu Pelajar Digital - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan kartu pelajar dengan QR Code
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('siswa');

$pageTitle = 'Kartu Pelajar';
$userId = getUserId();

// Get siswa details
$stmt = $pdo->prepare("
    SELECT u.*, sd.nis, sd.kelas, sd.kompetensi_keahlian, sd.email, sd.hp, sd.alamat
    FROM users u
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$siswa = $stmt->fetch();

// Include header
include __DIR__ . '/../../layout/header.php';
?>

<!-- Main Layout Container -->
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 lg:ml-64 flex flex-col">
        <!-- Topbar -->
        <?php include __DIR__ . '/../../layout/topbar.php'; ?>

        <!-- Page Content -->
        <main class="flex-1 p-4 lg:p-6">
            <div class="max-w-2xl mx-auto space-y-6">
                <!-- Kartu Pelajar Digital -->
                <div class="glass-card overflow-hidden fade-in" id="kartuPelajar">
                    <!-- Header Kartu -->
                    <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-4 text-center">
                        <h2 class="text-lg font-bold">KARTU PELAJAR DIGITAL</h2>
                        <p class="text-sm text-blue-200">SMK NEGERI 1 LEMAHABANG</p>
                    </div>

                    <!-- Body Kartu -->
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row gap-6 items-center">
                            <!-- Foto -->
                            <div class="relative">
                                <img src="<?= getPhotoUrl($siswa['foto']) ?>" 
                                     alt="Foto Siswa" 
                                     class="w-32 h-40 object-cover rounded-xl border-4 border-white/20 shadow-xl"
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($siswa['full_name']) ?>&background=3b82f6&color=fff&size=128'">
                                <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center border-2 border-white/20">
                                    <i class="fas fa-check text-sm"></i>
                                </div>
                            </div>

                            <!-- Info Siswa -->
                            <div class="flex-1 text-center md:text-left space-y-2">
                                <h3 class="text-2xl font-bold"><?= htmlspecialchars($siswa['full_name']) ?></h3>
                                
                                <div class="space-y-1 text-sm">
                                    <p class="flex items-center justify-center md:justify-start gap-2">
                                        <span class="text-white/60 w-20">NIS</span>
                                        <span class="font-semibold">: <?= htmlspecialchars($siswa['nis'] ?? '-') ?></span>
                                    </p>
                                    <p class="flex items-center justify-center md:justify-start gap-2">
                                        <span class="text-white/60 w-20">Kelas</span>
                                        <span class="font-semibold">: <?= htmlspecialchars($siswa['kelas'] ?? '-') ?></span>
                                    </p>
                                    <p class="flex items-center justify-center md:justify-start gap-2">
                                        <span class="text-white/60 w-20">Jurusan</span>
                                        <span class="font-semibold">: <?= htmlspecialchars($siswa['kompetensi_keahlian'] ?? '-') ?></span>
                                    </p>
                                </div>

                                <!-- Status Badge -->
                                <div class="inline-flex items-center gap-2 px-3 py-1 bg-green-500/20 text-green-400 rounded-full text-sm mt-2">
                                    <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                                    Siswa Aktif
                                </div>
                            </div>

                            <!-- QR Code -->
                            <div class="text-center">
                                <div id="qrcode" class="bg-white p-3 rounded-xl inline-block"></div>
                                <p class="text-xs text-white/50 mt-2">Scan untuk absensi</p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Kartu -->
                    <div class="bg-white/5 px-6 py-3 flex items-center justify-between text-xs text-white/50">
                        <span>ID: <?= $siswa['id'] ?></span>
                        <span>Berlaku: <?= date('Y') ?>/<?= date('Y') + 1 ?></span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3 justify-center fade-in" style="animation-delay: 0.2s">
                    <button onclick="downloadKartu()" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 rounded-xl font-medium flex items-center gap-2 transition-colors">
                        <i class="fas fa-download"></i>
                        Download Kartu
                    </button>
                    <button onclick="printKartu()" class="px-6 py-3 bg-white/10 hover:bg-white/20 rounded-xl font-medium flex items-center gap-2 transition-colors">
                        <i class="fas fa-print"></i>
                        Cetak
                    </button>
                </div>

                <!-- Info -->
                <div class="glass-card p-4 text-center text-sm text-white/60 fade-in" style="animation-delay: 0.3s">
                    <i class="fas fa-info-circle mr-2"></i>
                    Tunjukkan QR Code ini kepada petugas untuk melakukan absensi otomatis
                </div>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>

<!-- QRCode.js sudah di-load di footer.php -->
<script>
// Generate QR Code with student NIS
document.addEventListener('DOMContentLoaded', function() {
    const qrData = JSON.stringify({
        id: <?= $siswa['id'] ?>,
        nis: '<?= $siswa['nis'] ?? '' ?>',
        name: '<?= addslashes($siswa['full_name']) ?>'
    });
    
    new QRCode(document.getElementById("qrcode"), {
        text: qrData,
        width: 100,
        height: 100,
        colorDark: "#1e40af",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
});

// Download Kartu as Image
function downloadKartu() {
    showLoading('Menyiapkan kartu...');
    
    // Using html2canvas (we'll add this library)
    if (typeof html2canvas === 'undefined') {
        // Load html2canvas dynamically
        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
        script.onload = function() {
            captureAndDownload();
        };
        document.head.appendChild(script);
    } else {
        captureAndDownload();
    }
}

function captureAndDownload() {
    html2canvas(document.getElementById('kartuPelajar'), {
        backgroundColor: '#1e293b',
        scale: 2
    }).then(canvas => {
        hideLoading();
        const link = document.createElement('a');
        link.download = 'kartu-pelajar-<?= $siswa['nis'] ?? $siswa['id'] ?>.png';
        link.href = canvas.toDataURL();
        link.click();
        showToast('success', 'Kartu berhasil didownload!');
    });
}

// Print Kartu
function printKartu() {
    window.print();
}
</script>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #kartuPelajar, #kartuPelajar * {
        visibility: visible;
    }
    #kartuPelajar {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
}
</style>
