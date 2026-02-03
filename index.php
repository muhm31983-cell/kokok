<?php
/**
 * Index Router - SIAKAD SMKN 1 LEMAHABANG
 * Main entry point that checks session and redirects based on role
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    // Not logged in, redirect to login page
    redirect(base_url('pages/auth/login.php'));
}

// User is logged in, get their role
$role = getUserRole();

// Redirect to appropriate dashboard based on role
switch ($role) {
    case 'admin':
        redirect(base_url('pages/admin/dashboard.php'));
        break;
    
    case 'guru':
        redirect(base_url('pages/guru/dashboard.php'));
        break;
    
    case 'siswa':
        redirect(base_url('pages/siswa/dashboard.php'));
        break;
    
    case 'petugas':
        redirect(base_url('pages/petugas/dashboard.php'));
        break;
    
    default:
        // Unknown role, logout and redirect to login
        session_destroy();
        redirect(base_url('pages/auth/login.php'));
        break;
}
