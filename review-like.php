<?php
session_start();
require_once 'config.php';

// Set JSON response
header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You need to be logged in.']);
    exit;
}

// Check review ID
if (!isset($_POST['review_id']) || !is_numeric($_POST['review_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid review ID.']);
    exit;
}

$userId = $_SESSION['user_id'];
$reviewId = (int)$_POST['review_id'];

try {
    // Check if review exists
    $stmt = $conn->prepare("SELECT 1 FROM reviews WHERE id = ?");
    $stmt->execute([$reviewId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Review not found.']);
        exit;
    }

    // Check if user liked before
    $stmt = $conn->prepare("SELECT 1 FROM review_likes WHERE user_id = ? AND review_id = ?");
    $stmt->execute([$userId, $reviewId]);
    $isLiked = $stmt->fetch();

    if ($isLiked) {
        // Remove like
        $stmt = $conn->prepare("DELETE FROM review_likes WHERE user_id = ? AND review_id = ?");
        $stmt->execute([$userId, $reviewId]);
    } else {
        // Add like
        $stmt = $conn->prepare("INSERT INTO review_likes (user_id, review_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$userId, $reviewId]);
    }

    // Get new like count
    $stmt = $conn->prepare("SELECT COUNT(*) FROM review_likes WHERE review_id = ?");
    $stmt->execute([$reviewId]);
    $likeCount = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'like_count' => $likeCount,
        'message' => $isLiked ? 'Like removed.' : 'Like added.'
    ]);
} catch (PDOException $e) {
    error_log("Like error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred.']);
} 