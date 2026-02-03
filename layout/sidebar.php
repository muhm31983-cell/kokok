<?php
/**
 * Sidebar Navigation - Role-based Menu
 * Displays different menu items based on user role
 */

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$userRole = getUserRole();

// Menu items per role
$menuItems = [
    'admin' => [
        ['icon' => 'fa-gauge-high', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'page' => 'dashboard'],
        ['icon' => 'fa-users', 'label' => 'Kelola Users', 'url' => 'users.php', 'page' => 'users'],
    ],
    'guru' => [
        ['icon' => 'fa-gauge-high', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'page' => 'dashboard'],
        ['icon' => 'fa-book', 'label' => 'Kelola Mapel', 'url' => 'mapel.php', 'page' => 'mapel'],
        ['icon' => 'fa-pen-to-square', 'label' => 'Input Nilai', 'url' => 'input_nilai.php', 'page' => 'input_nilai'],
        ['icon' => 'fa-calendar-days', 'label' => 'Jadwal Mengajar', 'url' => 'jadwal.php', 'page' => 'jadwal'],
    ],
    'siswa' => [
        ['icon' => 'fa-gauge-high', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'page' => 'dashboard'],
        ['icon' => 'fa-id-card', 'label' => 'Kartu Pelajar', 'url' => 'kartu.php', 'page' => 'kartu'],
        ['icon' => 'fa-calendar-days', 'label' => 'Jadwal', 'url' => 'jadwal.php', 'page' => 'jadwal'],
        ['icon' => 'fa-chart-line', 'label' => 'Nilai', 'url' => 'nilai.php', 'page' => 'nilai'],
        ['icon' => 'fa-user-pen', 'label' => 'Edit Profil', 'url' => 'profile.php', 'page' => 'profile'],
    ],
    'petugas' => [
        ['icon' => 'fa-gauge-high', 'label' => 'Dashboard', 'url' => 'dashboard.php', 'page' => 'dashboard'],
        ['icon' => 'fa-qrcode', 'label' => 'Scan QR', 'url' => 'scan.php', 'page' => 'scan'],
        ['icon' => 'fa-clipboard-list', 'label' => 'Riwayat Absensi', 'url' => 'riwayat.php', 'page' => 'riwayat'],
    ],
];

$menus = $menuItems[$userRole] ?? [];
?>

<!-- Mobile Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<aside id="sidebar" class="fixed top-0 left-0 h-full w-64 glass z-50 sidebar-transition -translate-x-full lg:translate-x-0">
    <!-- Logo Section -->
    <div class="p-6 border-b border-white/10">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg">
                <i class="fas fa-graduation-cap text-xl"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold">SIAKAD</h1>
                <p class="text-xs text-white/60">SMKN 1 Lemahabang</p>
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="p-4 space-y-2">
        <p class="text-xs text-white/40 uppercase tracking-wider mb-4 px-3">Menu Utama</p>
        
        <?php foreach ($menus as $menu): ?>
            <a href="<?= $menu['url'] ?>" 
               class="nav-link flex items-center gap-3 px-4 py-3 rounded-xl text-white/80 hover:text-white <?= $currentPage === $menu['page'] ? 'active' : '' ?>">
                <i class="fas <?= $menu['icon'] ?> w-5 text-center"></i>
                <span><?= $menu['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Logout Button -->
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white/10">
        <a href="<?= base_url('pages/auth/logout.php') ?>" 
           class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-400 hover:bg-red-500/20 hover:text-red-300 transition-all"
           onclick="return confirm('Yakin ingin logout?')">
            <i class="fas fa-right-from-bracket w-5 text-center"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
}
</script>
