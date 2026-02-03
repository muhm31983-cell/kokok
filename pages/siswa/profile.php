<?php
/**
 * Edit Profil Siswa - SIAKAD SMKN 1 LEMAHABANG
 * Form update biodata dan upload foto
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('siswa');

$pageTitle = 'Edit Profil';
$userId = getUserId();

// Get siswa data
$stmt = $pdo->prepare("
    SELECT u.*, sd.nis, sd.kelas, sd.kompetensi_keahlian, sd.email, sd.hp, sd.alamat
    FROM users u
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$siswa = $stmt->fetch();

$errors = [];
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token';
    } else {
        // Sanitize input
        $email = sanitize($_POST['email'] ?? '');
        $hp = sanitize($_POST['hp'] ?? '');
        $alamat = sanitize($_POST['alamat'] ?? '');
        
        // Validate
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid';
        }
        
        // Handle photo upload
        $newPhoto = $siswa['foto'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['foto'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($file['type'], $allowedTypes)) {
                $errors[] = 'Format foto harus JPG, PNG, GIF, atau WebP';
            } elseif ($file['size'] > $maxSize) {
                $errors[] = 'Ukuran foto maksimal 2MB';
            } else {
                // Generate unique filename
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newFilename = 'user_' . $userId . '_' . time() . '.' . $ext;
                $uploadPath = __DIR__ . '/../../assets/uploads/' . $newFilename;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Delete old photo if not default
                    if ($siswa['foto'] !== 'default.png' && file_exists(__DIR__ . '/../../assets/uploads/' . $siswa['foto'])) {
                        unlink(__DIR__ . '/../../assets/uploads/' . $siswa['foto']);
                    }
                    $newPhoto = $newFilename;
                } else {
                    $errors[] = 'Gagal mengupload foto';
                }
            }
        }
        
        // Update if no errors
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                // Update users table (photo)
                $stmtUser = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
                $stmtUser->execute([$newPhoto, $userId]);
                
                // Check if siswa_details exists
                $stmtCheck = $pdo->prepare("SELECT id FROM siswa_details WHERE user_id = ?");
                $stmtCheck->execute([$userId]);
                
                if ($stmtCheck->fetch()) {
                    // Update existing
                    $stmtDetail = $pdo->prepare("
                        UPDATE siswa_details 
                        SET email = ?, hp = ?, alamat = ?
                        WHERE user_id = ?
                    ");
                    $stmtDetail->execute([$email, $hp, $alamat, $userId]);
                } else {
                    // Insert new (should have NIS and kelas from admin)
                    $stmtDetail = $pdo->prepare("
                        INSERT INTO siswa_details (user_id, nis, kelas, kompetensi_keahlian, email, hp, alamat)
                        VALUES (?, '', '', '', ?, ?, ?)
                    ");
                    $stmtDetail->execute([$userId, $email, $hp, $alamat]);
                }
                
                $pdo->commit();
                
                // Update session photo
                $_SESSION['user_photo'] = $newPhoto;
                
                setFlashMessage('success', 'Profil berhasil diperbarui!');
                redirect(base_url('pages/siswa/profile.php'));
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

// Refresh data after potential update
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
                <!-- Profile Header -->
                <div class="glass-card p-6 text-center fade-in">
                    <div class="relative inline-block">
                        <img src="<?= getPhotoUrl($siswa['foto']) ?>" 
                             alt="Profile" 
                             id="previewPhoto"
                             class="w-32 h-32 rounded-full object-cover border-4 border-white/20 shadow-xl mx-auto"
                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($siswa['full_name']) ?>&background=3b82f6&color=fff&size=128'">
                        <label for="foto" class="absolute bottom-0 right-0 w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center cursor-pointer hover:bg-blue-600 transition-colors shadow-lg">
                            <i class="fas fa-camera"></i>
                        </label>
                    </div>
                    <h2 class="text-xl font-bold mt-4"><?= htmlspecialchars($siswa['full_name']) ?></h2>
                    <p class="text-white/60"><?= htmlspecialchars($siswa['kelas'] ?? '-') ?></p>
                </div>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="bg-red-500/20 border border-red-500/50 text-red-200 px-4 py-3 rounded-xl">
                        <ul class="list-disc list-inside space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Edit Form -->
                <form method="POST" enctype="multipart/form-data" class="glass-card p-6 space-y-5 fade-in" style="animation-delay: 0.1s">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <!-- Hidden file input -->
                    <input type="file" id="foto" name="foto" accept="image/*" class="hidden" onchange="previewImage(this)">

                    <!-- Data Diri (Read Only) -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold flex items-center gap-2 text-white/80">
                            <i class="fas fa-user text-blue-400"></i>
                            Data Diri
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm text-white/60 mb-1">Nama Lengkap</label>
                                <input type="text" value="<?= htmlspecialchars($siswa['full_name']) ?>" 
                                       class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white/70" 
                                       disabled>
                            </div>
                            <div>
                                <label class="block text-sm text-white/60 mb-1">NIS</label>
                                <input type="text" value="<?= htmlspecialchars($siswa['nis'] ?? '-') ?>" 
                                       class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white/70" 
                                       disabled>
                            </div>
                            <div>
                                <label class="block text-sm text-white/60 mb-1">Kelas</label>
                                <input type="text" value="<?= htmlspecialchars($siswa['kelas'] ?? '-') ?>" 
                                       class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white/70" 
                                       disabled>
                            </div>
                            <div>
                                <label class="block text-sm text-white/60 mb-1">Kompetensi Keahlian</label>
                                <input type="text" value="<?= htmlspecialchars($siswa['kompetensi_keahlian'] ?? '-') ?>" 
                                       class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white/70" 
                                       disabled>
                            </div>
                        </div>
                        <p class="text-xs text-white/40">* Data di atas hanya dapat diubah oleh Admin</p>
                    </div>

                    <hr class="border-white/10">

                    <!-- Contact Info (Editable) -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold flex items-center gap-2 text-white/80">
                            <i class="fas fa-address-book text-green-400"></i>
                            Informasi Kontak
                        </h3>
                        
                        <div>
                            <label class="block text-sm text-white/60 mb-1">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($siswa['email'] ?? '') ?>" 
                                   placeholder="email@example.com"
                                   class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm text-white/60 mb-1">No. HP</label>
                            <input type="tel" name="hp" value="<?= htmlspecialchars($siswa['hp'] ?? '') ?>" 
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:border-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm text-white/60 mb-1">Alamat</label>
                            <textarea name="alamat" rows="3" 
                                      placeholder="Alamat lengkap"
                                      class="w-full px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/40 focus:outline-none focus:border-blue-500 resize-none"><?= htmlspecialchars($siswa['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4">
                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-500 to-blue-700 rounded-xl font-semibold hover:from-blue-600 hover:to-blue-800 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-save"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewPhoto').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
