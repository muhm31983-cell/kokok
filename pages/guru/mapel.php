<?php
/**
 * Manajemen Mapel - SIAKAD SMKN 1 LEMAHABANG
 * CRUD Data Mata Pelajaran (Guru only)
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('guru');

$pageTitle = 'Kelola Mata Pelajaran';
$userId = getUserId();

// Handle Actions
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

$errors = [];
$success = '';

// Handle Form Submission (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF Token';
    } else {
        $nama_mapel = sanitize($_POST['nama_mapel'] ?? '');
        $hari = $_POST['hari'] ?? '';
        $jam_mulai = $_POST['jam_mulai'] ?? '';
        $jam_selesai = $_POST['jam_selesai'] ?? '';
        
        // Validation
        if (empty($nama_mapel)) $errors[] = 'Nama Mata Pelajaran wajib diisi';
        if (empty($hari)) $errors[] = 'Hari wajib dipilih';
        if (empty($jam_mulai) || empty($jam_selesai)) $errors[] = 'Jam Mulai dan Selesai wajib diisi';
        
        if (empty($errors)) {
            try {
                if ($action === 'add') {
                    // Add Mapel
                    $stmt = $pdo->prepare("INSERT INTO mapel (nama_mapel, guru_id, hari, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$nama_mapel, $userId, $hari, $jam_mulai, $jam_selesai]);
                    
                    setFlashMessage('success', 'Mata Pelajaran berhasil ditambahkan');
                    redirect('mapel.php');
                } elseif ($action === 'edit' && $editId > 0) {
                    // Update Mapel (ensure belongs to this guru)
                    // Check ownership first
                    $check = $pdo->prepare("SELECT id FROM mapel WHERE id = ? AND guru_id = ?");
                    $check->execute([$editId, $userId]);
                    if ($check->rowCount() === 0) {
                        setFlashMessage('error', 'Data tidak ditemukan atau bukan milik Anda');
                        redirect('mapel.php');
                    }
                    
                    $stmt = $pdo->prepare("UPDATE mapel SET nama_mapel = ?, hari = ?, jam_mulai = ?, jam_selesai = ? WHERE id = ?");
                    $stmt->execute([$nama_mapel, $hari, $jam_mulai, $jam_selesai, $editId]);
                    
                    setFlashMessage('success', 'Mata Pelajaran berhasil diperbarui');
                    redirect('mapel.php');
                }
            } catch (Exception $e) {
                $errors[] = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// Handle Delete
if ($action === 'delete' && $editId > 0) {
    if ($_GET['token'] === $_SESSION['csrf_token']) {
        // Check ownership
        $check = $pdo->prepare("SELECT id FROM mapel WHERE id = ? AND guru_id = ?");
        $check->execute([$editId, $userId]);
        
        if ($check->rowCount() > 0) {
            $pdo->prepare("DELETE FROM mapel WHERE id = ?")->execute([$editId]);
            setFlashMessage('success', 'Mata Pelajaran berhasil dihapus');
        } else {
            setFlashMessage('error', 'Gagal menghapus data');
        }
        redirect('mapel.php');
    }
}

// Get Mapel Data for Edit
$editData = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM mapel WHERE id = ? AND guru_id = ?");
    $stmt->execute([$editId, $userId]);
    $editData = $stmt->fetch();
    if (!$editData) redirect('mapel.php');
}

// Get Mapel List
$stmt = $pdo->prepare("SELECT * FROM mapel WHERE guru_id = ? ORDER BY nama_mapel ASC");
$stmt->execute([$userId]);
$mapels = $stmt->fetchAll();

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
            
            <!-- List View -->
            <?php if ($action === 'list'): ?>
                <div class="glass-card p-6 fade-in">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
                        <h2 class="text-xl font-bold flex items-center gap-2">
                            <i class="fas fa-book text-blue-400"></i>
                            Kelola Mata Pelajaran
                        </h2>
                        <a href="?action=add" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-xl transition-colors flex items-center gap-2">
                            <i class="fas fa-plus"></i> Tambah Mapel
                        </a>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-white/50 uppercase bg-white/5 border-b border-white/10">
                                <tr>
                                    <th class="px-4 py-3">Mata Pelajaran</th>
                                    <th class="px-4 py-3">Hari</th>
                                    <th class="px-4 py-3">Jam</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/5">
                                <?php if (empty($mapels)): ?>
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-white/50">Belum ada mata pelajaran.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($mapels as $m): ?>
                                        <tr class="hover:bg-white/5 transition-colors">
                                            <td class="px-4 py-3 font-medium"><?= htmlspecialchars($m['nama_mapel']) ?></td>
                                            <td class="px-4 py-3"><?= htmlspecialchars($m['hari']) ?></td>
                                            <td class="px-4 py-3 font-mono text-white/70">
                                                <?= substr($m['jam_mulai'], 0, 5) ?> - <?= substr($m['jam_selesai'], 0, 5) ?>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="?action=edit&id=<?= $m['id'] ?>" class="text-blue-400 hover:text-blue-300 mr-3"><i class="fas fa-edit"></i></a>
                                                <a href="?action=delete&id=<?= $m['id'] ?>&token=<?= generateCsrfToken() ?>" 
                                                   onclick="return confirm('Yakin hapus mapel ini?')"
                                                   class="text-red-400 hover:text-red-300"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            
            <!-- Add/Edit Form -->
            <?php elseif ($action === 'add' || $action === 'edit'): ?>
                <div class="max-w-xl mx-auto glass-card p-6 fade-in">
                    <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
                        <i class="fas fa-<?= $action === 'add' ? 'plus' : 'edit' ?> text-blue-400"></i>
                        <?= $action === 'add' ? 'Tambah Mapel' : 'Edit Mapel' ?>
                    </h2>

                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-500/20 text-red-200 p-4 rounded-xl mb-4">
                            <ul class="list-disc list-inside">
                                <?php foreach ($errors as $e) echo "<li>$e</li>"; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div>
                            <label class="block text-sm text-white/60 mb-2">Nama Mata Pelajaran</label>
                            <input type="text" name="nama_mapel" value="<?= htmlspecialchars($editData['nama_mapel'] ?? '') ?>" required
                                   class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500"
                                   placeholder="Contoh: Matematika">
                        </div>

                        <div>
                            <label class="block text-sm text-white/60 mb-2">Hari</label>
                            <select name="hari" required class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                                <option value="">Pilih Hari</option>
                                <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h): ?>
                                    <option value="<?= $h ?>" <?= ($editData['hari'] ?? '') === $h ? 'selected' : '' ?>><?= $h ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm text-white/60 mb-2">Jam Mulai</label>
                                <input type="time" name="jam_mulai" value="<?= htmlspecialchars($editData['jam_mulai'] ?? '') ?>" required
                                    class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm text-white/60 mb-2">Jam Selesai</label>
                                <input type="time" name="jam_selesai" value="<?= htmlspecialchars($editData['jam_selesai'] ?? '') ?>" required
                                    class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                            </div>
                        </div>

                        <div class="flex gap-3 pt-4">
                            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 py-3 rounded-xl font-semibold transition-colors">Simpan</button>
                            <a href="mapel.php" class="flex-1 bg-white/10 hover:bg-white/20 py-3 rounded-xl font-semibold text-center transition-colors">Batal</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
