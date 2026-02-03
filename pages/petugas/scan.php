<?php
/**
 * Scan QR Code - SIAKAD SMKN 1 LEMAHABANG
 * Halaman untuk scan QR Absensi Siswa
 * 
 * @version 2.1 (Refactored for Html5Qrcode Pro API)
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('petugas');

$pageTitle = 'Scan Absensi';
$userId = getUserId();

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
        <main class="flex-1 p-4 lg:p-6 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Camera Section -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Scanner Card -->
                    <div class="glass-card p-6 fade-in">
                        <div class="text-center mb-4">
                            <h2 class="text-xl font-bold flex items-center justify-center gap-2">
                                <i class="fas fa-camera text-purple-400"></i>
                                Scanner Kamera
                            </h2>
                            <p class="text-white/60 text-sm">Arahkan kamera ke QR Code Kartu Pelajar</p>
                        </div>
                        
                        <!-- Reader Element -->
                        <div class="relative overflow-hidden rounded-2xl border-2 border-white/20 bg-black aspect-video flex items-center justify-center">
                            <div id="reader" class="w-full h-full object-cover"></div>
                            
                            <!-- Custom Overlay -->
                            <div id="scanOverlay" class="absolute inset-0 pointer-events-none flex items-center justify-center hidden">
                                <div class="w-64 h-64 border-2 border-purple-500 rounded-xl relative shadow-[0_0_100px_rgba(168,85,247,0.4)]">
                                    <div class="absolute top-0 left-0 w-8 h-8 border-t-4 border-l-4 border-purple-500 -mt-1 -ml-1"></div>
                                    <div class="absolute top-0 right-0 w-8 h-8 border-t-4 border-r-4 border-purple-500 -mt-1 -mr-1"></div>
                                    <div class="absolute bottom-0 left-0 w-8 h-8 border-b-4 border-l-4 border-purple-500 -mb-1 -ml-1"></div>
                                    <div class="absolute bottom-0 right-0 w-8 h-8 border-b-4 border-r-4 border-purple-500 -mb-1 -mr-1"></div>
                                    
                                    <!-- Parsing Indicator -->
                                    <div id="parsingIndicator" class="absolute inset-0 flex items-center justify-center bg-black/60 hidden">
                                        <div class="text-center">
                                            <i class="fas fa-circle-notch fa-spin text-3xl text-purple-400 mb-2"></i>
                                            <p class="text-sm font-semibold text-white">Memproses...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Start/Error UI -->
                            <div id="cameraUI" class="absolute inset-0 flex flex-col items-center justify-center bg-black/80 z-10">
                                <i class="fas fa-camera text-4xl text-white/50 mb-3"></i>
                                <button onclick="startScanner()" class="px-6 py-2 bg-purple-600 hover:bg-purple-700 rounded-lg font-medium transition-colors">
                                    Mulai Kamera
                                </button>
                                <p id="cameraError" class="mt-3 text-red-400 text-sm text-center px-4 hidden"></p>
                            </div>
                        </div>
                        
                        <!-- Camera Selector -->
                        <div class="mt-4 flex justify-center">
                            <select id="cameraSelection" class="bg-white/10 border border-white/20 rounded-lg px-4 py-2 text-sm text-white focus:outline-none focus:border-purple-500 hidden">
                                <option value="">Pilih Kamera...</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Recent Scans & Stats -->
                <div class="space-y-6">
                    <!-- Stats Card -->
                    <div class="glass-card p-6 fade-in" style="animation-delay: 0.1s">
                        <h3 class="font-semibold mb-4 text-white/80">Statistik Hari Ini</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="p-3 bg-green-500/10 rounded-xl border border-green-500/20 text-center">
                                <p class="text-2xl font-bold text-green-400" id="statHadir">-</p>
                                <p class="text-xs text-white/50">Hadir</p>
                            </div>
                            <div class="p-3 bg-yellow-500/10 rounded-xl border border-yellow-500/20 text-center">
                                <p class="text-2xl font-bold text-yellow-400" id="statTerlambat">-</p>
                                <p class="text-xs text-white/50">Terlambat</p>
                            </div>
                        </div>
                    </div>

                    <!-- Last Scan Result -->
                    <div class="glass-card p-6 fade-in" style="animation-delay: 0.2s">
                        <h3 class="font-semibold mb-4 text-white/80 flex items-center gap-2">
                            <i class="fas fa-clock-rotate-left text-blue-400"></i>
                            Hasil Scan Terakhir
                        </h3>
                        <div id="lastScanResult">
                            <div class="text-center py-8 text-white/30">
                                <i class="fas fa-qrcode text-4xl mb-2"></i>
                                <p class="text-sm">Belum ada scan</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>

<script>
    let html5QrCode;
    let isScanning = false;
    let isProcessing = false;

    document.addEventListener('DOMContentLoaded', () => {
        fetchStats();
        
        // Check HTTPS
        if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
             Swal.fire({
                icon: 'warning',
                title: 'Perhatian',
                text: 'Fitur kamera browser memerlukan HTTPS (Aman) atau Localhost.',
                confirmButtonText: 'Saya Mengerti'
            });
        }
    });

    function startScanner() {
        document.getElementById('cameraUI').classList.add('hidden');
        document.getElementById('cameraError').classList.add('hidden');
        
        // Instance
        if(!html5QrCode) {
            html5QrCode = new Html5Qrcode("reader");
        }

        const config = { fps: 10, qrbox: { width: 250, height: 250 } };
        
        // Request Camera
        Html5Qrcode.getCameras().then(devices => {
            if (devices && devices.length) {
                const cameraId = devices[0].id;
                
                // Show selector if multiple cameras
                if (devices.length > 1) {
                    const select = document.getElementById('cameraSelection');
                    select.classList.remove('hidden');
                    select.innerHTML = '';
                    devices.forEach(device => {
                        const opt = document.createElement('option');
                        opt.value = device.id;
                        opt.text = device.label || `Kamera ${select.options.length + 1}`;
                        select.appendChild(opt);
                    });
                    
                    // Listener for camera change
                    select.onchange = () => {
                        html5QrCode.stop().then(() => {
                           startScanning(select.value, config);
                        });
                    };
                }

                startScanning(cameraId, config);
            } else {
                showError("Tidak ada kamera ditemukan.");
            }
        }).catch(err => {
            showError("Gagal akses kamera: " + err);
        });
    }

    function startScanning(cameraId, config) {
        html5QrCode.start(
            cameraId, 
            config,
            (decodedText, decodedResult) => {
                onScanSuccess(decodedText);
            },
            (errorMessage) => {
                // Ignore errors
            }
        ).then(() => {
            isScanning = true;
            document.getElementById('scanOverlay').classList.remove('hidden');
        }).catch(err => {
            showError("Gagal memulai scan: " + err);
        });
    }

    function showError(msg) {
        document.getElementById('cameraUI').classList.remove('hidden');
        const errEl = document.getElementById('cameraError');
        errEl.textContent = msg;
        errEl.classList.remove('hidden');
    }

    function onScanSuccess(decodedText) {
        if (isProcessing) return;
        
        // Show processing indicator
        isProcessing = true;
        document.getElementById('parsingIndicator').classList.remove('hidden');
        
        // Pause scanner momentarily if desired, but we just lock logic with isProcessing
        
        try {
            const data = JSON.parse(decodedText);
            if (!data.id) throw new Error('Data QR tidak valid');
            
            // Send to backend
            processAbsensi(data);
            
        } catch (e) {
            Swal.fire({
                icon: 'error',
                title: 'QR Code Salah',
                text: 'Format QR Code tidak dikenali.',
                timer: 1500,
                showConfirmButton: false, 
                toast: true,
                position: 'top'
            });
            resetProcessing();
        }
    }

    async function processAbsensi(data) {
        try {
            const result = await fetchAPI('process_scan.php', {
                method: 'POST',
                body: JSON.stringify({
                    siswa_id: data.id,
                    nis: data.nis
                })
            });

            if (result.success) {
                // Success feedback
                const audio = new Audio('<?= base_url('assets/audio/beep.mp3') ?>'); // Ensure file exists or remove
                audio.play().catch(e => {}); 

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    html: `<span class="text-xl font-bold">${result.data.student_name}</span><br>${result.data.status}`,
                    timer: 1500,
                    showConfirmButton: false,
                    background: 'rgba(15, 23, 42, 0.95)',
                    color: '#fff'
                });
                
                updateUI(result.data, result.stats);
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: error.message,
                timer: 2000,
                showConfirmButton: false,
                background: 'rgba(15, 23, 42, 0.95)',
                color: '#fff'
            });
        } finally {
            // Wait a bit before allowing next scan
            setTimeout(() => {
                resetProcessing();
            }, 2000);
        }
    }

    function resetProcessing() {
        isProcessing = false;
        document.getElementById('parsingIndicator').classList.add('hidden');
    }

    function updateUI(data, stats) {
        if (stats) {
            document.getElementById('statHadir').textContent = stats.hadir;
            document.getElementById('statTerlambat').textContent = stats.terlambat;
        }

        const lastScanHTML = `
            <div class="flex items-start gap-4 animate-pulse-once">
                <img src="${data.photo_url}" class="w-16 h-16 rounded-xl object-cover border-2 border-white/20">
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-lg truncate">${data.student_name}</p>
                    <p class="text-white/60 text-sm">${data.kelas}</p>
                    <div class="flex items-center gap-2 mt-2">
                        <span class="px-2 py-1 rounded-md text-xs font-bold ${data.status === 'Hadir' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400'}">
                            ${data.status}
                        </span>
                        <span class="text-xs text-white/50">${data.time}</span>
                    </div>
                </div>
            </div>
        `;
        document.getElementById('lastScanResult').innerHTML = lastScanHTML;
    }

    async function fetchStats() {
        try {
            const resp = await fetchAPI('process_scan.php?action=stats', { method: 'GET' });
            if (resp.success) {
                document.getElementById('statHadir').textContent = resp.stats.hadir;
                document.getElementById('statTerlambat').textContent = resp.stats.terlambat;
            }
        } catch (e) { console.error(e); }
    }
</script>

<style>
    /* Clean up the reader */
    #reader video {
        object-fit: cover;
        width: 100% !important;
        height: 100% !important;
        border-radius: 1rem;
    }
</style>
