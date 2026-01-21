<?php
/**
 * File untuk pengecekan keamanan sistem
 * Hanya untuk development/testing
 */

session_start();
require 'config.php';

// 🔒 Hanya admin yang bisa akses
if(!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    die('Akses ditolak');
}

$checks = [];

// 1. Cek PHP version
$checks['php_version'] = [
    'status' => version_compare(PHP_VERSION, '7.4.0', '>=') ? '✅' : '❌',
    'message' => 'PHP ' . PHP_VERSION . ' (Minimal 7.4)'
];

// 2. Cek PDO MySQL
$checks['pdo_mysql'] = [
    'status' => extension_loaded('pdo_mysql') ? '✅' : '❌',
    'message' => 'PDO MySQL Extension'
];

// 3. Cek session security
$checks['session_httponly'] = [
    'status' => ini_get('session.cookie_httponly') ? '✅' : '❌',
    'message' => 'Session HTTP Only Cookies'
];

// 4. Cek file uploads
$checks['file_uploads'] = [
    'status' => ini_get('file_uploads') ? '✅' : '❌',
    'message' => 'File Uploads Enabled'
];

// 5. Cek upload directory permissions
$upload_dir = 'uploads';
if(is_dir($upload_dir)) {
    $perms = substr(sprintf('%o', fileperms($upload_dir)), -4);
    $checks['upload_perms'] = [
        'status' => ($perms == '0755' || $perms == '0775') ? '✅' : '⚠️',
        'message' => 'Upload directory permissions: ' . $perms
    ];
}

// 6. Cek database connection
try {
    $pdo->query("SELECT 1");
    $checks['db_connection'] = [
        'status' => '✅',
        'message' => 'Database connection OK'
    ];
} catch(Exception $e) {
    $checks['db_connection'] = [
        'status' => '❌',
        'message' => 'Database connection failed'
    ];
}

// 7. Cek CSRF token function
if(function_exists('generate_csrf_token')) {
    $checks['csrf_function'] = [
        'status' => '✅',
        'message' => 'CSRF functions exist'
    ];
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>🔒 Security Check</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #f2f2f2; }
        .success { color: green; }
        .warning { color: orange; }
        .error { color: red; }
    </style>
</head>
<body>
    <h1>🔒 Security Check Report</h1>
    <table>
        <tr><th>Check</th><th>Status</th><th>Message</th></tr>
        <?php foreach($checks as $check): ?>
        <tr>
            <td><?= htmlspecialchars($check['message']) ?></td>
            <td><strong><?= $check['status'] ?></strong></td>
            <td>
                <?php if($check['status'] == '✅'): ?>
                    <span class="success">Pass</span>
                <?php elseif($check['status'] == '⚠️'): ?>
                    <span class="warning">Warning</span>
                <?php else: ?>
                    <span class="error">Fail</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>