<?php
/**
 * Topbar - User profile summary & Toggle menu
 * Shows user info and hamburger menu for mobile
 */

$userName = getUserName() ?? 'Guest';
$userRole = getUserRole() ?? 'guest';

// Get user photo from session or default
$userPhoto = $_SESSION['user_photo'] ?? 'default.png';

// Role labels
$roleLabels = [
    'admin' => 'Administrator',
    'guru' => 'Guru',
    'siswa' => 'Siswa',
    'petugas' => 'Petugas'
];
$roleLabel = $roleLabels[$userRole] ?? 'User';
?>

<!-- Topbar -->
<header class="glass sticky top-0 z-30 px-4 py-3 lg:px-6">
    <div class="flex items-center justify-between">
        <!-- Left: Hamburger & Page Title -->
        <div class="flex items-center gap-4">
            <!-- Hamburger Menu (Mobile Only) -->
            <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg hover:bg-white/10 transition-colors">
                <i class="fas fa-bars text-xl"></i>
            </button>
            
            <!-- Page Title -->
            <div>
                <h2 class="text-lg font-semibold"><?= $pageTitle ?? 'Dashboard' ?></h2>
                <p class="text-xs text-white/60"><?= date('l, d F Y') ?></p>
            </div>
        </div>

        <!-- Right: User Profile -->
        <div class="flex items-center gap-4">
            <!-- Notifications (Optional) -->
            <button class="relative p-2 rounded-lg hover:bg-white/10 transition-colors hidden sm:block">
                <i class="fas fa-bell text-lg"></i>
                <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
            </button>

            <!-- User Profile Dropdown -->
            <div class="relative" x-data="{ open: false }">
                <button onclick="toggleProfileDropdown()" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/10 transition-colors">
                    <img src="<?= getPhotoUrl($userPhoto) ?>" 
                         alt="Profile" 
                         class="w-10 h-10 rounded-full object-cover border-2 border-white/30"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($userName) ?>&background=3b82f6&color=fff'">
                    <div class="hidden sm:block text-left">
                        <p class="text-sm font-medium"><?= htmlspecialchars($userName) ?></p>
                        <p class="text-xs text-white/60"><?= $roleLabel ?></p>
                    </div>
                    <i class="fas fa-chevron-down text-xs text-white/60 hidden sm:block"></i>
                </button>

                <!-- Dropdown Menu -->
                <div id="profileDropdown" class="absolute right-0 mt-2 w-48 glass-card p-2 hidden">
                    <a href="<?= base_url('pages/' . $userRole . '/profile.php') ?>" 
                       class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-white/10 transition-colors">
                        <i class="fas fa-user w-5"></i>
                        <span>Profil Saya</span>
                    </a>
                    <hr class="my-2 border-white/10">
                    <a href="<?= base_url('pages/auth/logout.php') ?>" 
                       class="flex items-center gap-2 px-3 py-2 rounded-lg text-red-400 hover:bg-red-500/20 transition-colors"
                       onclick="return confirm('Yakin ingin logout?')">
                        <i class="fas fa-right-from-bracket w-5"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
function toggleProfileDropdown() {
    const dropdown = document.getElementById('profileDropdown');
    dropdown.classList.toggle('hidden');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('profileDropdown');
    const button = event.target.closest('button');
    
    if (!event.target.closest('#profileDropdown') && !button?.onclick?.toString().includes('toggleProfileDropdown')) {
        dropdown?.classList.add('hidden');
    }
});
</script>
