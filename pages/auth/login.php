<?php
/**
 * Login Page - SIAKAD SMKN 1 LEMAHABANG
 * Glassmorphism centered login card with Tailwind CSS
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// If already logged in, redirect to index
if (isLoggedIn()) {
    redirect(base_url('index.php'));
}

// Handle form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        // Query user from database using prepared statement
        $stmt = $pdo->prepare("SELECT id, username, password, role, full_name, foto FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        // Verify password
        if ($user && password_verify($password, $user['password'])) {
            // Login success - set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_photo'] = $user['foto'];
            $_SESSION['username'] = $user['username'];
            
            // Set flash message
            setFlashMessage('success', 'Selamat datang, ' . $user['full_name'] . '!');
            
            // Redirect to index (will route to correct dashboard)
            redirect(base_url('index.php'));
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login SIAKAD - Sistem Informasi Akademik SMKN 1 Lemahabang">
    <title>Login - SIAKAD SMKN 1 Lemahabang</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts - Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        .bg-gradient-main {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #1e40af 100%);
            min-height: 100vh;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .input-glass {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        
        .input-glass:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 40px rgba(59, 130, 246, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        /* Floating animation */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .float-animation {
            animation: float 3s ease-in-out infinite;
        }
        
        /* Fade in animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease forwards;
        }
    </style>
</head>
<body class="bg-gradient-main text-white">
    <!-- Background Decorations -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-20 left-10 w-72 h-72 bg-blue-500/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-purple-500/20 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-80 h-80 bg-cyan-500/10 rounded-full blur-3xl"></div>
    </div>

    <!-- Main Container -->
    <div class="min-h-screen flex items-center justify-center p-4 relative z-10">
        <div class="w-full max-w-md fade-in-up">
            <!-- Logo & Title -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 shadow-2xl mb-4 float-animation">
                    <i class="fas fa-graduation-cap text-4xl"></i>
                </div>
                <h1 class="text-3xl font-bold mb-2">SIAKAD</h1>
                <p class="text-white/60">SMKN 1 Lemahabang</p>
            </div>

            <!-- Login Card -->
            <div class="glass-card rounded-3xl p-8 shadow-2xl">
                <h2 class="text-xl font-semibold text-center mb-6">Masuk ke Akun Anda</h2>
                
                <?php if ($error): ?>
                    <div class="bg-red-500/20 border border-red-500/50 text-red-200 px-4 py-3 rounded-xl mb-6 flex items-center gap-3">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-5">
                    <!-- Username Field -->
                    <div>
                        <label class="block text-sm text-white/70 mb-2">Username</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-white/50">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" 
                                   name="username" 
                                   placeholder="Masukkan username" 
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                   class="w-full pl-12 pr-4 py-3 rounded-xl input-glass text-white placeholder-white/40 outline-none"
                                   required
                                   autocomplete="username">
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label class="block text-sm text-white/70 mb-2">Password</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-white/50">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" 
                                   name="password" 
                                   id="password"
                                   placeholder="Masukkan password" 
                                   class="w-full pl-12 pr-12 py-3 rounded-xl input-glass text-white placeholder-white/40 outline-none"
                                   required
                                   autocomplete="current-password">
                            <button type="button" 
                                    onclick="togglePassword()" 
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-white/50 hover:text-white transition-colors">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between text-sm">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-white/30 bg-white/10 text-blue-500 focus:ring-blue-500/50">
                            <span class="text-white/70">Ingat saya</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full py-3 rounded-xl btn-login text-white font-semibold shadow-lg flex items-center justify-center gap-2">
                        <i class="fas fa-right-to-bracket"></i>
                        <span>Masuk</span>
                    </button>
                </form>

                <!-- Demo Accounts Info -->
                <div class="mt-6 pt-6 border-t border-white/10">
                    <p class="text-center text-white/50 text-sm mb-3">Akun Demo (password: 123456)</p>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-white/5 rounded-lg p-2 text-center">
                            <span class="text-white/70">Admin:</span>
                            <span class="text-blue-400">admin</span>
                        </div>
                        <div class="bg-white/5 rounded-lg p-2 text-center">
                            <span class="text-white/70">Guru:</span>
                            <span class="text-green-400">guru1</span>
                        </div>
                        <div class="bg-white/5 rounded-lg p-2 text-center">
                            <span class="text-white/70">Siswa:</span>
                            <span class="text-yellow-400">siswa1</span>
                        </div>
                        <div class="bg-white/5 rounded-lg p-2 text-center">
                            <span class="text-white/70">Petugas:</span>
                            <span class="text-purple-400">petugas</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <p class="text-center text-white/40 text-sm mt-6">
                &copy; <?= date('Y') ?> SIAKAD SMKN 1 Lemahabang
            </p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Show error with SweetAlert if exists
        <?php if ($error): ?>
        Swal.fire({
            icon: 'error',
            title: 'Login Gagal!',
            text: '<?= addslashes($error) ?>',
            background: 'rgba(15, 23, 42, 0.95)',
            color: '#fff',
            confirmButtonColor: '#3b82f6'
        });
        <?php endif; ?>
    </script>
</body>
</html>
