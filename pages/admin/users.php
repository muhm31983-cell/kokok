<?php
/**
 * Manajemen Users - SIAKAD SMKN 1 LEMAHABANG
 * CRUD Data Users (Admin only)
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('admin');

$pageTitle = 'Kelola Users';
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
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $fullName = sanitize($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'siswa';
        
        $nis = sanitize($_POST['nis'] ?? '');
        $kelas = sanitize($_POST['kelas'] ?? '');
        $kompetensi_keahlian = sanitize($_POST['kompetensi_keahlian'] ?? '');
        
        // Validation
        if (empty($username) || empty($fullName)) $errors[] = 'Username dan Nama Lengkap wajib diisi';
        if ($role === 'siswa' && (empty($nis) || empty($kelas))) {
             // Optional: make specific fields mandatory for Siswa
        }
        
        // Check uniqueness
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmtCheck->execute([$username, $editId]);
        if ($stmtCheck->rowCount() > 0) $errors[] = 'Username sudah digunakan';

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                if ($action === 'add') {
                    // Add User
                    if (empty($password)) $errors[] = 'Password wajib diisi untuk user baru';
                    else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$username, $hash, $fullName, $role]);
                        $newId = $pdo->lastInsertId();
                        
                        // If role siswa, add details
                        if ($role === 'siswa') {
                            $stmtDet = $pdo->prepare("INSERT INTO siswa_details (user_id, nis, kelas, kompetensi_keahlian) VALUES (?, ?, ?, ?)");
                            $stmtDet->execute([$newId, $nis, $kelas, $kompetensi_keahlian]);
                        }
                        
                        $pdo->commit();
                        setFlashMessage('success', 'User berhasil ditambahkan');
                        redirect('users.php');
                    }
                } elseif ($action === 'edit' && $editId > 0) {
                    // Update User
                    $sql = "UPDATE users SET username = ?, full_name = ?, role = ?";
                    $params = [$username, $fullName, $role];
                    
                    if (!empty($password)) {
                        $sql .= ", password = ?";
                        $params[] = password_hash($password, PASSWORD_DEFAULT);
                    }
                    
                    $sql .= " WHERE id = ?";
                    $params[] = $editId;
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    // Update or Insert Siswa Details
                    if ($role === 'siswa') {
                        // Check if details exist
                        $checkDet = $pdo->prepare("SELECT id FROM siswa_details WHERE user_id = ?");
                        $checkDet->execute([$editId]);
                        
                        if ($checkDet->rowCount() > 0) {
                            $stmtDet = $pdo->prepare("UPDATE siswa_details SET nis = ?, kelas = ?, kompetensi_keahlian = ? WHERE user_id = ?");
                            $stmtDet->execute([$nis, $kelas, $kompetensi_keahlian, $editId]);
                        } else {
                            $stmtDet = $pdo->prepare("INSERT INTO siswa_details (user_id, nis, kelas, kompetensi_keahlian) VALUES (?, ?, ?, ?)");
                            $stmtDet->execute([$editId, $nis, $kelas, $kompetensi_keahlian]);
                        }
                    } else {
                        // If switched away from siswa, optionally delete details or keep them. 
                        // Keeping them is safer to avoid data loss if accidentally switched.
                    }
                    
                    $pdo->commit();
                    setFlashMessage('success', 'User berhasil diperbarui');
                    redirect('users.php');
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// Handle Delete
if ($action === 'delete' && $editId > 0) {
    if ($_GET['token'] === $_SESSION['csrf_token']) {
        if ($editId === $userId) {
            setFlashMessage('error', 'Tidak dapat menghapus akun sendiri');
        } else {
            // Cascade delete handles siswa_details automatically if configured, but let's be safe
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$editId]);
            setFlashMessage('success', 'User berhasil dihapus');
        }
        redirect('users.php');
    }
}

// Get User Data for Edit
$editData = null;
if ($action === 'edit' && $editId > 0) {
    // JOIN with siswa_details to get those fields
    $stmt = $pdo->prepare("
        SELECT u.*, s.nis, s.kelas, s.kompetensi_keahlian 
        FROM users u 
        LEFT JOIN siswa_details s ON u.id = s.user_id 
        WHERE u.id = ?
    ");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch();
    if (!$editData) redirect('users.php');
}

// Get Users List
$search = sanitize($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? 'all';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (username LIKE ? OR full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($roleFilter !== 'all') {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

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
                            <i class="fas fa-users-gear text-blue-400"></i>
                            Manajemen Users
                        </h2>
                        <a href="?action=add" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-xl transition-colors flex items-center gap-2">
                            <i class="fas fa-plus"></i> Tambah User
                        </a>
                    </div>

                    <!-- Filter -->
                    <form class="flex flex-wrap gap-3 mb-6">
                        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari user..." 
                               class="bg-white/10 border border-white/20 rounded-lg px-4 py-2 text-white outline-none focus:border-blue-500">
                        <select name="role" class="bg-white/10 border border-white/20 rounded-lg px-4 py-2 text-white outline-none focus:border-blue-500">
                            <option value="all">Semua Role</option>
                            <option value="siswa" <?= $roleFilter === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                            <option value="guru" <?= $roleFilter === 'guru' ? 'selected' : '' ?>>Guru</option>
                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="petugas" <?= $roleFilter === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                        </select>
                        <button type="submit" class="bg-white/10 hover:bg-white/20 px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-white/50 uppercase bg-white/5 border-b border-white/10">
                                <tr>
                                    <th class="px-4 py-3">User</th>
                                    <th class="px-4 py-3">Role</th>
                                    <th class="px-4 py-3">Username</th>
                                    <th class="px-4 py-3">Bergabung</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/5">
                                <?php foreach ($users as $u): ?>
                                    <tr class="hover:bg-white/5 transition-colors">
                                        <td class="px-4 py-3 flex items-center gap-3">
                                            <img src="<?= getPhotoUrl($u['foto']) ?>" class="w-8 h-8 rounded-full object-cover">
                                            <span class="font-medium"><?= htmlspecialchars($u['full_name']) ?></span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 rounded text-xs 
                                                <?php
                                                switch($u['role']) {
                                                    case 'admin': echo 'bg-red-500/20 text-red-400'; break;
                                                    case 'guru': echo 'bg-green-500/20 text-green-400'; break;
                                                    case 'siswa': echo 'bg-blue-500/20 text-blue-400'; break;
                                                    default: echo 'bg-purple-500/20 text-purple-400';
                                                }
                                                ?>">
                                                <?= ucfirst($u['role']) ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-white/70"><?= htmlspecialchars($u['username']) ?></td>
                                        <td class="px-4 py-3 text-white/50"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="?action=edit&id=<?= $u['id'] ?>" class="text-blue-400 hover:text-blue-300 mr-3"><i class="fas fa-edit"></i></a>
                                            <?php if ($u['id'] !== $userId): ?>
                                                <a href="?action=delete&id=<?= $u['id'] ?>&token=<?= generateCsrfToken() ?>" 
                                                   onclick="return confirm('Yakin hapus user ini?')"
                                                   class="text-red-400 hover:text-red-300"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            
            <!-- Add/Edit Form -->
            <?php elseif ($action === 'add' || $action === 'edit'): ?>
                <div class="max-w-xl mx-auto glass-card p-6 fade-in">
                    <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
                        <i class="fas fa-<?= $action === 'add' ? 'plus' : 'edit' ?> text-blue-400"></i>
                        <?= $action === 'add' ? 'Tambah User Baru' : 'Edit User' ?>
                    </h2>

                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-500/20 text-red-200 p-4 rounded-xl mb-4">
                            <ul class="list-disc list-inside">
                                <?php foreach ($errors as $e) echo "<li>$e</li>"; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4" id="userForm">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div>
                            <label class="block text-sm text-white/60 mb-2">Nama Lengkap</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($editData['full_name'] ?? '') ?>" required
                                   class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm text-white/60 mb-2">Username</label>
                            <input type="text" name="username" value="<?= htmlspecialchars($editData['username'] ?? '') ?>" required
                                   class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm text-white/60 mb-2">Role</label>
                            <select name="role" id="roleSelect" class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500" onchange="toggleSiswaFields()">
                                <?php foreach (['siswa', 'guru', 'admin', 'petugas'] as $r): ?>
                                    <option value="<?= $r ?>" <?= ($editData['role'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Siswa Details Fields -->
                        <div id="siswaFields" class="<?= ($editData['role'] ?? '') === 'siswa' ? '' : 'hidden' ?> space-y-4 border-l-2 border-blue-500 pl-4">
                            <div>
                                <label class="block text-sm text-white/60 mb-2">NIS</label>
                                <input type="text" name="nis" value="<?= htmlspecialchars($editData['nis'] ?? '') ?>" 
                                       class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm text-white/60 mb-2">Kelas</label>
                                <input type="text" name="kelas" value="<?= htmlspecialchars($editData['kelas'] ?? '') ?>" placeholder="Contoh: XII RPL 1"
                                       class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm text-white/60 mb-2">Jurusan (Kompetensi Keahlian)</label>
                                <input type="text" name="kompetensi_keahlian" value="<?= htmlspecialchars($editData['kompetensi_keahlian'] ?? '') ?>" placeholder="Contoh: Rekayasa Perangkat Lunak"
                                       class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm text-white/60 mb-2">
                                Password 
                                <?php if ($action === 'edit'): ?><span class="text-xs text-white/40">(Kosongkan jika tidak diganti)</span><?php endif; ?>
                            </label>
                            <input type="password" name="password" <?= $action === 'add' ? 'required' : '' ?>
                                   class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div class="flex gap-3 pt-4">
                            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 py-3 rounded-xl font-semibold transition-colors">Simpan</button>
                            <a href="users.php" class="flex-1 bg-white/10 hover:bg-white/20 py-3 rounded-xl font-semibold text-center transition-colors">Batal</a>
                        </div>
                    </form>
                    
                    <script>
                        function toggleSiswaFields() {
                            const role = document.getElementById('roleSelect').value;
                            const fields = document.getElementById('siswaFields');
                            if (role === 'siswa') {
                                fields.classList.remove('hidden');
                            } else {
                                fields.classList.add('hidden');
                            }
                        }
                        // Run on load
                        document.addEventListener('DOMContentLoaded', toggleSiswaFields);
                    </script>
                </div>
            <?php endif; ?>

        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
