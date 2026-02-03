<?php
/**
 * Process Scan Ajax Handler - SIAKAD SMKN 1 LEMAHABANG
 * Menangani request AJAX dari halaman scan
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Set header JSON
header('Content-Type: application/json');

// Check role
if (!isLoggedIn() || getUserRole() !== 'petugas') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Function to get current stats
function getStats($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT 
                SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat
            FROM absensi 
            WHERE DATE(waktu_scan) = CURDATE()
        ");
        $result = $stmt->fetch();
        return [
            'hadir' => (int)($result['hadir'] ?? 0),
            'terlambat' => (int)($result['terlambat'] ?? 0)
        ];
    } catch (Exception $e) {
        return ['hadir' => 0, 'terlambat' => 0];
    }
}

// Handle GET request for stats only
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'stats') {
    echo json_encode([
        'success' => true,
        'stats' => getStats($pdo)
    ]);
    exit;
}

// Handle POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Check CSRF Token (sent via Header X-CSRF-Token)
    $headers = getallheaders();
    // Normalize headers keys to lowercase
    $headers = array_change_key_case($headers, CASE_LOWER);
    $csrfToken = $headers['x-csrf-token'] ?? '';
    
    if (!verifyCsrfToken($csrfToken)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF Token']);
        exit;
    }

    $siswaId = (int)($input['siswa_id'] ?? 0);
    
    if ($siswaId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Data Siswa tidak valid']);
        exit;
    }

    try {
        // 1. Check if siswa exists
        $stmtUser = $pdo->prepare("
            SELECT u.full_name, u.foto, sd.kelas 
            FROM users u
            LEFT JOIN siswa_details sd ON u.id = sd.user_id
            WHERE u.id = ? AND u.role = 'siswa'
        ");
        $stmtUser->execute([$siswaId]);
        $siswa = $stmtUser->fetch();
        
        if (!$siswa) {
            throw new Exception('Siswa tidak ditemukan');
        }

        // 2. Check if already scanned today
        $stmtCheck = $pdo->prepare("
            SELECT id, waktu_scan 
            FROM absensi 
            WHERE siswa_id = ? AND DATE(waktu_scan) = CURDATE()
        ");
        $stmtCheck->execute([$siswaId]);
        
        if ($stmtCheck->rowCount() > 0) {
            $existing = $stmtCheck->fetch();
            echo json_encode([
                'success' => false,
                'message' => 'Siswa sudah absen hari ini pada jam ' . date('H:i', strtotime($existing['waktu_scan']))
            ]);
            exit;
        }

        // 3. Determine status (Terlambat if > 07:15)
        $currentTime = date('H:i');
        $status = ($currentTime > '07:15') ? 'Terlambat' : 'Hadir';

        // 4. Insert into DB
        $stmtInsert = $pdo->prepare("
            INSERT INTO absensi (siswa_id, waktu_scan, status) 
            VALUES (?, NOW(), ?)
        ");
        $stmtInsert->execute([$siswaId, $status]);

        // 5. Response
        echo json_encode([
            'success' => true,
            'message' => 'Absensi berhasil',
            'data' => [
                'student_name' => $siswa['full_name'],
                'kelas' => $siswa['kelas'] ?? '-',
                'photo_url' => getPhotoUrl($siswa['foto']),
                'status' => $status,
                'time' => date('H:i:s')
            ],
            'stats' => getStats($pdo)
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Invalid Request
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
