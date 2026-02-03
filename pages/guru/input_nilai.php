<?php
/**
 * Input Nilai Siswa - SIAKAD SMKN 1 LEMAHABANG
 * Form untuk guru input nilai siswa
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('guru');

$pageTitle = 'Input Nilai';
$userId = getUserId();

// Get mapel yang diajar guru ini
$stmtMapel = $pdo->prepare("SELECT * FROM mapel WHERE guru_id = ? ORDER BY nama_mapel");
$stmtMapel->execute([$userId]);
$mapelList = $stmtMapel->fetchAll();

// Get all siswa
$stmtSiswa = $pdo->query("
    SELECT u.id, u.full_name, sd.nis, sd.kelas 
    FROM users u 
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE u.role = 'siswa' 
    ORDER BY sd.kelas, u.full_name
");
$siswaList = $stmtSiswa->fetchAll();

$errors = [];
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $siswaId = (int)($_POST['siswa_id'] ?? 0);
        $mapelId = (int)($_POST['mapel_id'] ?? 0);
        $nilaiPengetahuan = (int)($_POST['nilai_pengetahuan'] ?? 0);
        $nilaiKeterampilan = (int)($_POST['nilai_keterampilan'] ?? 0);
        $semester = sanitize($_POST['semester'] ?? '');
        
        // Validate
        if ($siswaId === 0) $errors[] = 'Pilih siswa';
        if ($mapelId === 0) $errors[] = 'Pilih mata pelajaran';
        if ($nilaiPengetahuan < 0 || $nilaiPengetahuan > 100) $errors[] = 'Nilai pengetahuan harus 0-100';
        if ($nilaiKeterampilan < 0 || $nilaiKeterampilan > 100) $errors[] = 'Nilai keterampilan harus 0-100';
        if (!in_array($semester, ['Ganjil', 'Genap'])) $errors[] = 'Pilih semester';
        
        // Check if mapel belongs to this guru
        $stmtCheck = $pdo->prepare("SELECT id FROM mapel WHERE id = ? AND guru_id = ?");
        $stmtCheck->execute([$mapelId, $userId]);
        if (!$stmtCheck->fetch()) {
            $errors[] = 'Anda tidak mengajar mata pelajaran ini';
        }
        
        if (empty($errors)) {
            try {
                // Check if nilai already exists
                $stmtExist = $pdo->prepare("
                    SELECT id FROM nilai 
                    WHERE siswa_id = ? AND mapel_id = ? AND semester = ?
                ");
                $stmtExist->execute([$siswaId, $mapelId, $semester]);
                $existing = $stmtExist->fetch();
                
                if ($existing) {
                    // Update existing
                    $stmtUpdate = $pdo->prepare("
                        UPDATE nilai 
                        SET nilai_pengetahuan = ?, nilai_keterampilan = ?
                        WHERE id = ?
                    ");
                    $stmtUpdate->execute([$nilaiPengetahuan, $nilaiKeterampilan, $existing['id']]);
                    setFlashMessage('success', 'Nilai berhasil diperbarui!');
                } else {
                    // Insert new
                    $stmtInsert = $pdo->prepare("
                        INSERT INTO nilai (siswa_id, mapel_id, nilai_pengetahuan, nilai_keterampilan, semester)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmtInsert->execute([$siswaId, $mapelId, $nilaiPengetahuan, $nilaiKeterampilan, $semester]);
                    setFlashMessage('success', 'Nilai berhasil disimpan!');
                }
                
                redirect(base_url('pages/guru/input_nilai.php'));
                
            } catch (Exception $e) {
                $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

// Get recent nilai yang diinput guru ini
$stmtRecent = $pdo->prepare("
    SELECT n.*, m.nama_mapel, u.full_name, sd.kelas
    FROM nilai n
    JOIN mapel m ON n.mapel_id = m.id
    JOIN users u ON n.siswa_id = u.id
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE m.guru_id = ?
    ORDER BY n.created_at DESC
    LIMIT 10
");
$stmtRecent->execute([$userId]);
$recentNilai = $stmtRecent->fetchAll();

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
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Form Input Nilai -->
                <div class="glass-card p-6 fade-in">
                    <h2 class="text-lg font-semibold flex items-center gap-2 mb-6">
                        <i class="fas fa-pen-to-square text-blue-400"></i>
                        Input Nilai Baru
                    </h2>

                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-500/20 border border-red-500/50 text-red-200 px-4 py-3 rounded-xl mb-4">
                            <ul class="list-disc list-inside space-y-1">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($mapelList)): ?>
                        <div class="text-center py-8 text-white/50">
                            <i class="fas fa-exclamation-circle text-4xl mb-3"></i>
                            <p>Anda belum memiliki mata pelajaran yang diampu</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            
                            <!-- Siswa -->
                            <div>
                                <label class="block text-sm text-white/60 mb-2">Siswa</label>
                                    <select name="siswa_id" required 
                                            class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                                        <option value="" class="bg-gray-800 text-white">-- Pilih Siswa --</option>
                                        <?php 
                                        $currentKelas = '';
                                        foreach ($siswaList as $s): 
                                            if ($s['kelas'] !== $currentKelas):
                                                if ($currentKelas !== '') echo '</optgroup>';
                                                $currentKelas = $s['kelas'];
                                                echo '<optgroup label="' . htmlspecialchars($currentKelas ?: 'Belum ada kelas') . '" class="bg-gray-800 text-white">';
                                            endif;
                                        ?>
                                            <option value="<?= $s['id'] ?>" <?= (($_POST['siswa_id'] ?? '') == $s['id']) ? 'selected' : '' ?> class="bg-gray-800 text-white">
                                                <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['nis'] ?? '-') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if ($currentKelas !== '') echo '</optgroup>'; ?>
                                    </select>
                                </div>

                                <!-- Mapel -->
                                <div>
                                    <label class="block text-sm text-white/60 mb-2">Mata Pelajaran</label>
                                    <select name="mapel_id" required 
                                            class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                                        <option value="" class="bg-gray-800 text-white">-- Pilih Mapel --</option>
                                        <?php foreach ($mapelList as $m): ?>
                                            <option value="<?= $m['id'] ?>" <?= (($_POST['mapel_id'] ?? '') == $m['id']) ? 'selected' : '' ?> class="bg-gray-800 text-white">
                                                <?= htmlspecialchars($m['nama_mapel']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Semester -->
                                <div>
                                    <label class="block text-sm text-white/60 mb-2">Semester</label>
                                    <select name="semester" required 
                                            class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                                        <option value="" class="bg-gray-800 text-white">-- Pilih Semester --</option>
                                        <option value="Ganjil" <?= (($_POST['semester'] ?? '') === 'Ganjil') ? 'selected' : '' ?> class="bg-gray-800 text-white">Ganjil</option>
                                        <option value="Genap" <?= (($_POST['semester'] ?? '') === 'Genap') ? 'selected' : '' ?> class="bg-gray-800 text-white">Genap</option>
                                    </select>
                                </div>

                            <!-- Nilai -->
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm text-white/60 mb-2">Nilai Pengetahuan</label>
                                    <input type="number" name="nilai_pengetahuan" min="0" max="100" 
                                           value="<?= htmlspecialchars($_POST['nilai_pengetahuan'] ?? '') ?>"
                                           placeholder="0-100" required
                                           class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:border-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm text-white/60 mb-2">Nilai Keterampilan</label>
                                    <input type="number" name="nilai_keterampilan" min="0" max="100" 
                                           value="<?= htmlspecialchars($_POST['nilai_keterampilan'] ?? '') ?>"
                                           placeholder="0-100" required
                                           class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:border-blue-500">
                                </div>
                            </div>

                            <!-- Submit -->
                            <button type="submit" class="w-full py-3 bg-gradient-to-r from-green-500 to-green-700 rounded-xl font-semibold hover:from-green-600 hover:to-green-800 transition-all flex items-center justify-center gap-2">
                                <i class="fas fa-save"></i>
                                Simpan Nilai
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Recent Nilai -->
                <div class="glass-card p-6 fade-in" style="animation-delay: 0.1s">
                    <h2 class="text-lg font-semibold flex items-center gap-2 mb-6">
                        <i class="fas fa-history text-green-400"></i>
                        Nilai Terbaru Diinput
                    </h2>

                    <?php if (empty($recentNilai)): ?>
                        <div class="text-center py-8 text-white/50">
                            <i class="fas fa-clipboard text-4xl mb-3"></i>
                            <p>Belum ada nilai yang diinput</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3 max-h-[500px] overflow-y-auto">
                            <?php foreach ($recentNilai as $n): ?>
                                <div class="p-4 rounded-xl bg-white/5 hover:bg-white/10 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-medium truncate"><?= htmlspecialchars($n['full_name']) ?></p>
                                            <p class="text-sm text-white/60"><?= htmlspecialchars($n['kelas'] ?? '-') ?></p>
                                            <p class="text-xs text-white/40 mt-1"><?= htmlspecialchars($n['nama_mapel']) ?> • <?= $n['semester'] ?></p>
                                        </div>
                                        <div class="text-right">
                                            <div class="flex gap-2 text-sm">
                                                <span class="px-2 py-1 rounded bg-blue-500/20 text-blue-400">P: <?= $n['nilai_pengetahuan'] ?></span>
                                                <span class="px-2 py-1 rounded bg-green-500/20 text-green-400">K: <?= $n['nilai_keterampilan'] ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
