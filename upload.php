<?php
/**
 * File upload for AlbumRanker – v1.4 (24 May 2025)
 *
 *  • `remove_profile` sets `profile_pic = 'default.jpg'` in DB.
 *  • Only saves file name in DB (not URL) → matches front‑end `uploads/profile/<file>` logic.
 */

declare(strict_types=1);
header('Content-Type: application/json');

session_start();
require_once 'config.php';

$response = ['success' => false, 'message' => 'Unknown error'];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Invalid request method');
    }

    $action = $_POST['action'] ?? null;
    if (!$action) throw new RuntimeException('Invalid action');

    /* ------------------------------------------------------------
       1) REMOVE PROFILE PICTURE (remove_profile)
    ------------------------------------------------------------ */
    if ($action === 'remove_profile') {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) throw new RuntimeException('Not logged in');

        // Get old picture name
        $stmt = $conn->prepare('SELECT profile_pic FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $oldPic = $stmt->fetchColumn();

        // Default file name
        $defaultFilename = 'default.jpg';

        // Delete old custom image (don't delete default.jpg!)
        if ($oldPic && $oldPic !== $defaultFilename) {
            $path = __DIR__ . '/uploads/profile/' . basename($oldPic);
            if (is_file($path)) @unlink($path);
        }

        // Update DB to default.jpg
        $conn->prepare('UPDATE users SET profile_pic = ? WHERE id = ?')
             ->execute([$defaultFilename, $userId]);

        echo json_encode(['success' => true, 'message' => 'Profile picture reset to default.']);
        exit;
    }

    /* ------------------------------------------------------------
       2) UPLOAD FILES (profile / cover
    ------------------------------------------------------------ */
    $cfg = [
        'upload_profile' => [
            'input' => 'profile',
            'dir'   => __DIR__ . '/uploads/profiles/',
            'types' => ['image/jpeg','image/png','image/webp','image/gif'],
            'max'   => 5 * 1024 * 1024,
        ],
        'upload_cover' => [
            'input' => 'cover',
            'dir'   => __DIR__ . '/uploads/cover/',
            'types' => ['image/jpeg','image/png','image/webp'],
            'max'   => 8 * 1024 * 1024,
        ],
       
    ];

    if (!isset($cfg[$action])) throw new RuntimeException('Invalid action');
    $s = $cfg[$action];

    if (!isset($_FILES[$s['input']])) throw new RuntimeException('No file provided');
    $f = $_FILES[$s['input']];
    if ($f['error'] !== UPLOAD_ERR_OK)        throw new RuntimeException('Upload error: '.$f['error']);
    if ($f['size'] > $s['max'])               throw new RuntimeException('File too large');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, $s['types'], true))  throw new RuntimeException('Invalid file type');

    if (!is_dir($s['dir'])) {
        if (!mkdir($s['dir'], 0775, true)) {
            throw new RuntimeException('Failed to create upload directory: ' . $s['dir']);
        }
    }

    $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $name = bin2hex(random_bytes(8)).'.'.$ext;
    $dest = $s['dir'].$name;
    if (!move_uploaded_file($f['tmp_name'], $dest))
        throw new RuntimeException('Failed to move uploaded file');
    chmod($dest, 0644);

    /* ----- Update DB (profile) ----- */
    if ($action === 'upload_profile') {
        $uid = $_SESSION['user_id'] ?? null;
        if ($uid) {
            // Save only file name
            $conn->prepare('UPDATE users SET profile_pic = ? WHERE id = ?')
                 ->execute([$name, $uid]);
        }
    }

    // Response
    $relativePath = str_replace(__DIR__, '', $s['dir']) . $name;

    $response['success'] = true;
    $response['file']    = $relativePath;
    $response['message'] = 'File uploaded successfully';

} catch (Throwable $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
