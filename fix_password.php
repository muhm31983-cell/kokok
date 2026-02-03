<?php
/**
 * Fix Password Script
 * Jalankan file ini untuk mereset password semua user menjadi '123456'
 */
require_once 'config/database.php';

try {
    // Generate fresh hash for '123456'
    $newHash = password_hash('123456', PASSWORD_DEFAULT);
    
    // Update all users
    $stmt = $pdo->prepare("UPDATE users SET password = ?");
    $stmt->execute([$newHash]);
    
    // Tampilan sukses
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Fix Password Success</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-slate-900 text-white flex items-center justify-center min-h-screen">
        <div class="bg-slate-800 p-8 rounded-2xl shadow-xl text-center max-w-md border border-slate-700">
            <div class="w-16 h-16 bg-green-500/20 text-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
            <h1 class="text-2xl font-bold mb-2">Password Diperbaiki!</h1>
            <p class="text-slate-400 mb-6">Database telah diupdate. Password untuk semua akun (admin, guru, siswa, petugas) sekarang adalah:</p>
            <div class="bg-slate-900 p-4 rounded-xl font-mono text-xl tracking-wider mb-6 border border-slate-700">
                123456
            </div>
            <a href="pages/auth/login.php" class="inline-block w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-xl transition duration-300">
                Login ke Aplikasi
            </a>
            <p class="mt-4 text-xs text-slate-500">Hash baru: <?= $newHash ?></p>
        </div>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
