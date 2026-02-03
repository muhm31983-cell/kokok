<?php
/**
 * Dashboard Admin - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan rangkuman data sistem
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role - only admin can access
requireRole('admin');

$pageTitle = 'Dashboard';
$userId = getUserId();

// Get admin data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$admin = $stmt->fetch();

// Count all users by role
$stmtUsers = $pdo->query("
    SELECT role, COUNT(*) as total 
    FROM users 
    GROUP BY role
");
$usersByRole = [];
while ($row = $stmtUsers->fetch()) {
    $usersByRole[$row['role']] = $row['total'];
}

$totalSiswa = $usersByRole['siswa'] ?? 0;
$totalGuru = $usersByRole['guru'] ?? 0;
$totalPetugas = $usersByRole['petugas'] ?? 0;
$totalAdmin = $usersByRole['admin'] ?? 0;
$totalUsers = array_sum($usersByRole);

// Count mapel
$stmtMapel = $pdo->query("SELECT COUNT(*) as total FROM mapel");
$totalMapel = $stmtMapel->fetch()['total'];

// Get recent users
$stmtRecent = $pdo->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recentUsers = $stmtRecent->fetchAll();

// Get absensi hari ini
$stmtAbsensi = $pdo->query("
    SELECT a.*, u.full_name, sd.kelas
    FROM absensi a
    JOIN users u ON a.siswa_id = u.id
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE DATE(a.waktu_scan) = CURDATE()
    ORDER BY a.waktu_scan DESC
    LIMIT 5
");
$absensiHariIni = $stmtAbsensi->fetchAll();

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
            <!-- Welcome Banner -->
            <div class="glass-card p-6 fade-in">
                <div class="flex flex-col md:flex-row items-center gap-6">
                    <img src="<?= getPhotoUrl($admin['foto']) ?>" 
                         alt="Profile" 
                         class="w-24 h-24 rounded-2xl object-cover border-4 border-white/20 shadow-xl"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($admin['full_name']) ?>&background=ef4444&color=fff&size=96'">
                    <div class="text-center md:text-left">
                        <p class="text-white/60 text-sm">Selamat datang,</p>
                        <h1 class="text-2xl lg:text-3xl font-bold mb-1"><?= htmlspecialchars($admin['full_name']) ?></h1>
                        <p class="text-red-400">Administrator</p>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Total Users -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.1s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-slate-500 to-slate-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-users text-xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-xs">Total Users</p>
                            <p class="text-2xl font-bold"><?= $totalUsers ?></p>
                        </div>
                    </div>
                </div>

                <!-- Total Siswa -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.15s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-user-graduate text-xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-xs">Siswa</p>
                            <p class="text-2xl font-bold"><?= $totalSiswa ?></p>
                        </div>
                    </div>
                </div>

                <!-- Total Guru -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-chalkboard-user text-xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-xs">Guru</p>
                            <p class="text-2xl font-bold"><?= $totalGuru ?></p>
                        </div>
                    </div>
                </div>

                <!-- Total Petugas -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.25s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-purple-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-user-shield text-xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-xs">Petugas</p>
                            <p class="text-2xl font-bold"><?= $totalPetugas ?></p>
                        </div>
                    </div>
                </div>

                <!-- Total Mapel -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.3s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-yellow-500 to-orange-600 flex items-center justify-center shadow-lg">
                            <i class="fas fa-book text-xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-xs">Mapel</p>
                            <p class="text-2xl font-bold"><?= $totalMapel ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Users -->
                <div class="glass-card p-6 fade-in" style="animation-delay: 0.4s">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <i class="fas fa-user-plus text-blue-400"></i>
                            User Terbaru
                        </h2>
                        <a href="users.php" class="text-blue-400 hover:text-blue-300 text-sm flex items-center gap-1">
                            Kelola <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <div class="space-y-3">
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5">
                                <img src="<?= getPhotoUrl($user['foto']) ?>" 
                                     alt="<?= htmlspecialchars($user['full_name']) ?>"
                                     class="w-10 h-10 rounded-full object-cover"
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['full_name']) ?>&background=3b82f6&color=fff'">
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium truncate"><?= htmlspecialchars($user['full_name']) ?></p>
                                    <p class="text-xs text-white/50">@<?= htmlspecialchars($user['username']) ?></p>
                                </div>
                                <span class="px-2 py-1 rounded-full text-xs 
                                    <?php
                                    switch($user['role']) {
                                        case 'admin': echo 'bg-red-500/20 text-red-400'; break;
                                        case 'guru': echo 'bg-green-500/20 text-green-400'; break;
                                        case 'siswa': echo 'bg-blue-500/20 text-blue-400'; break;
                                        case 'petugas': echo 'bg-purple-500/20 text-purple-400'; break;
                                    }
                                    ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Absensi Hari Ini -->
                <div class="glass-card p-6 fade-in" style="animation-delay: 0.5s">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <i class="fas fa-clipboard-check text-green-400"></i>
                            Absensi Hari Ini
                        </h2>
                    </div>

                    <?php if (empty($absensiHariIni)): ?>
                        <div class="text-center py-8 text-white/50">
                            <i class="fas fa-qrcode text-4xl mb-3"></i>
                            <p>Belum ada absensi hari ini</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($absensiHariIni as $absen): ?>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-white/5">
                                    <div>
                                        <p class="font-medium"><?= htmlspecialchars($absen['full_name']) ?></p>
                                        <p class="text-xs text-white/50"><?= htmlspecialchars($absen['kelas'] ?? '-') ?></p>
                                    </div>
                                    <div class="text-right">
                                        <span class="px-2 py-1 rounded-full text-xs <?= $absen['status'] === 'Hadir' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400' ?>">
                                            <?= $absen['status'] ?>
                                        </span>
                                        <p class="text-xs text-white/50 mt-1"><?= date('H:i', strtotime($absen['waktu_scan'])) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="glass-card p-6 fade-in" style="animation-delay: 0.6s">
                <h2 class="text-lg font-semibold flex items-center gap-2 mb-4">
                    <i class="fas fa-bolt text-yellow-400"></i>
                    Aksi Cepat
                </h2>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="users.php" class="p-5 rounded-xl bg-white/5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                        <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-users-gear text-xl text-blue-400"></i>
                        </div>
                        <p class="font-medium">Kelola Users</p>
                    </a>
                    <a href="users.php?action=add" class="p-5 rounded-xl bg-white/5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                        <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-user-plus text-xl text-green-400"></i>
                        </div>
                        <p class="font-medium">Tambah User</p>
                    </a>
                    <a href="#" onclick="showSystemInfo()" class="p-5 rounded-xl bg-white/5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                        <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-server text-xl text-purple-400"></i>
                        </div>
                        <p class="font-medium">Info Sistem</p>
                    </a>
                    <a href="<?= base_url('pages/auth/logout.php') ?>" class="p-5 rounded-xl bg-white/5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                        <div class="w-12 h-12 rounded-xl bg-red-500/20 flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-right-from-bracket text-xl text-red-400"></i>
                        </div>
                        <p class="font-medium">Logout</p>
                    </a>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>

<script>
function showSystemInfo() {
    Swal.fire({
        title: 'Informasi Sistem',
        html: `
            <div class="text-left space-y-2">
                <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
                <p><strong>Database:</strong> MySQL</p>
                <p><strong>Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Apache' ?></p>
                <p><strong>SIAKAD Version:</strong> 2.0</p>
            </div>
        `,
        background: 'rgba(15, 23, 42, 0.95)',
        color: '#fff',
        confirmButtonColor: '#3b82f6'
    });
}
</script>
