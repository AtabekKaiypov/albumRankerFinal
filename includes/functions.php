<?php
/**
 * functions.php
 * Helper functions
 */

/**
 * Clean data
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format date
 */
function formatDate($date, $format = 'F j, Y') {
    return date($format, strtotime($date));
}

/**
 * Format time
 */
function formatDuration($seconds) {
    return sprintf("%d:%02d", floor($seconds / 60), $seconds % 60);
}

/**
 * Check file upload
 */
function validateFileUpload($file, $allowedTypes, $maxSize) {
    $errors = [];
    
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['Invalid file parameter.'];
    }

    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'File is too big.',
        UPLOAD_ERR_FORM_SIZE => 'File is too big.',
        UPLOAD_ERR_PARTIAL => 'File upload incomplete.',
        UPLOAD_ERR_NO_FILE => 'No file selected.'
    ];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [$errorMessages[$file['error']] ?? 'Unknown error.'];
    }

    if ($file['size'] > $maxSize) {
        $errors[] = 'File size exceeds limit.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedTypes)) {
        $errors[] = 'Invalid file type.';
    }

    return $errors;
}

/**
 * Make safe file name
 */
function generateSafeFileName($originalName) {
    $info = pathinfo($originalName);
    return preg_replace('/[^a-zA-Z0-9]/', '_', basename($originalName, '.' . $info['extension'])) . '_' . time() . '.' . $info['extension'];
}

/**
 * Get album cover path
 */
function getAlbumCover($coverImage) {
    if (!$coverImage) {
        return 'img/default-album.jpg';
    }
    return preg_match('/^https?:\/\//i', $coverImage) ? $coverImage : 'uploads/covers/' . $coverImage;
}

/**
 * Check if user logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Update album rating
 */
function updateAlbumAverageRating($albumId) {
    global $conn;
    
    try {
        // Get average rating
        $stmt = $conn->prepare("
            SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count 
            FROM ratings 
            WHERE album_id = ?
        ");
        $stmt->execute([$albumId]);
        $result = $stmt->fetch();
        
        if ($result && $result['rating_count'] > 0) {
            // Update album rating
            $stmt = $conn->prepare("
                UPDATE albums 
                SET rating = ?, 
                    rating_count = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                round($result['avg_rating'], 1),
                $result['rating_count'],
                $albumId
            ]);
            
            return round($result['avg_rating'], 1);
        }
        
        return null;
    } catch (PDOException $e) {
        error_log("Error updating album rating: " . $e->getMessage());
        return null;
    }
}

/**
 * Check user permission
 */
function checkPermission($requiredRole = null) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    if ($requiredRole !== null && $_SESSION['role'] !== $requiredRole) {
        header('Location: index.php');
        exit();
    }
}

/**
 * Make flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Show flash message
 */
function showFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);
        return "<div class='alert alert-{$type}'>{$message}</div>";
    }
    return '';
}

/**
 * Pagination
 */
function paginate($totalItems, $itemsPerPage, $currentPage) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    
    return [
        'currentPage' => $currentPage,
        'totalPages' => $totalPages,
        'start' => ($currentPage - 1) * $itemsPerPage,
        'itemsPerPage' => $itemsPerPage
    ];
}

/**
 * Clean output for XSS
 */
function h($string) {
    if ($string === null) {
        return '';
    }
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Check if menu is active
 */
function isActiveMenu($page) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $page;
}

/**
 * Format rating number
 */
function formatRating($rating) {
    return number_format($rating, 1);
}

/**
 * Make rating badge
 */
function createRatingBadge($rating, $count = null, $size = 'normal') {
    $sizeClass = $size === 'small' ? 'badge-sm' : '';
    $countText = $count ? " ({$count})" : '';
    return "<span class='badge badge-primary {$sizeClass}'>{$rating}{$countText}</span>";
}

/**
 * Get user profile picture
 */
function getUserProfilePic($profilePic) {
    if (!$profilePic) {
        return 'img/default-profile.jpg';
    }
    return 'uploads/profiles/' . $profilePic;
}

/**
 * Get user stats
 */
function getUserStats($userId) {
    global $conn;
    $stats = [
        'album_count' => 0,
        'follower_count' => 0,
        'following_count' => 0
    ];
    
    try {
        // Get album count
        $stmt = $conn->prepare("SELECT COUNT(*) FROM albums WHERE user_id = ?");
        $stmt->execute([$userId]);
        $stats['album_count'] = $stmt->fetchColumn();
        
        // Get follower count
        $stmt = $conn->prepare("SELECT COUNT(*) FROM followers WHERE following_id = ?");
        $stmt->execute([$userId]);
        $stats['follower_count'] = $stmt->fetchColumn();
        
        // Get following count
        $stmt = $conn->prepare("SELECT COUNT(*) FROM followers WHERE follower_id = ?");
        $stmt->execute([$userId]);
        $stats['following_count'] = $stmt->fetchColumn();
        
    } catch (PDOException $e) {
        error_log("Error getting user stats: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Get profile picture path
 */
function getProfilePicturePath($profilePic) {
    if (!$profilePic) {
        return 'img/default-profile.jpg';
    }
    return 'uploads/profiles/' . $profilePic;
}