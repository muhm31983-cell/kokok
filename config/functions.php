<?php
/**
 * Global Helper Functions - SIAKAD SMKN 1 LEMAHABANG
 * Contains utility functions for security, formatting, and navigation
 * 
 * @version 2.0
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Get base URL of the application
 * 
 * @param string $path Additional path to append
 * @return string Full URL
 */
function base_url(string $path = ''): string {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    
    // Calculate Project Root URL segment based on file location
    // Assumes this file is in [ROOT]/config/functions.php
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/../'));
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    
    // Handle case where project is in a subdirectory
    $baseDir = str_replace($docRoot, '', $projectRoot);
    
    return $protocol . '://' . $host . $baseDir . '/' . ltrim($path, '/');
}

/**
 * Sanitize input to prevent XSS attacks
 * 
 * @param string $data Input data to sanitize
 * @return string Sanitized data
 */
function sanitize(string $data): string {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user's role
 * 
 * @return string|null User role or null if not logged in
 */
function getUserRole(): ?string {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get current user's ID
 * 
 * @return int|null User ID or null if not logged in
 */
function getUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current user's full name
 * 
 * @return string|null
 */
function getUserName(): ?string {
    return $_SESSION['user_name'] ?? null;
}

/**
 * Redirect to a URL
 * 
 * @param string $url URL to redirect to
 * @return void
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit();
}

/**
 * Check if user has required role, redirect if not
 * 
 * @param array|string $allowedRoles Allowed role(s)
 * @return void
 */
function requireRole($allowedRoles): void {
    if (!isLoggedIn()) {
        redirect(base_url('pages/auth/login.php'));
    }
    
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    
    if (!in_array(getUserRole(), $roles)) {
        // Redirect to their own dashboard based on role
        $role = getUserRole();
        redirect(base_url("pages/{$role}/dashboard.php"));
    }
}

/**
 * Format date to Indonesian format
 * 
 * @param string $date Date string
 * @param bool $withTime Include time
 * @return string Formatted date
 */
function formatTanggal(string $date, bool $withTime = false): string {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $day = date('d', $timestamp);
    $month = $bulan[(int)date('m', $timestamp)];
    $year = date('Y', $timestamp);
    
    $formatted = "$day $month $year";
    
    if ($withTime) {
        $formatted .= ' ' . date('H:i', $timestamp) . ' WIB';
    }
    
    return $formatted;
}

/**
 * Format time to HH:MM format
 * 
 * @param string $time Time string
 * @return string Formatted time
 */
function formatJam(string $time): string {
    return date('H:i', strtotime($time));
}

/**
 * Display flash message (for SweetAlert)
 * 
 * @param string $type Type: success, error, warning, info
 * @param string $message Message to display
 * @return void
 */
function setFlashMessage(string $type, string $message): void {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 * 
 * @return array|null Flash message or null
 */
function getFlashMessage(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Generate CSRF Token
 * 
 * @return string CSRF Token
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 * 
 * @param string $token Token to verify
 * @return bool
 */
function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get profile photo URL
 * 
 * @param string|null $foto Photo filename
 * @return string Full URL to photo
 */
function getPhotoUrl(?string $foto): string {
    $foto = $foto ?? 'default.png';
    return base_url('assets/uploads/' . $foto);
}
