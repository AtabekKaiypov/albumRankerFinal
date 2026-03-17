<?php
session_start();
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in.']);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Start transaction
    $conn->beginTransaction();

    // 1. Get album IDs for this user
    $stmt = $conn->prepare("SELECT id FROM albums WHERE user_id = ?");
    $stmt->execute([$userId]);
    $albumIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Delete album related data (tracks, reviews, ratings, album_genres, favorites)
    if (!empty($albumIds)) {
        $in = str_repeat('?,', count($albumIds) - 1) . '?';
        $tables = ['tracks', 'reviews', 'ratings', 'album_genres', 'favorites'];
        foreach ($tables as $table) {
            $stmt = $conn->prepare("DELETE FROM $table WHERE album_id IN ($in)");
            $stmt->execute($albumIds);
        }
    }

    // 3. Delete user's follows, followers, ratings, reviews
    $tables = [
        'followers' => 'follower_id = ? OR following_id = ?',
        'ratings' => 'user_id = ?',
        'reviews' => 'user_id = ?'
    ];

    foreach ($tables as $table => $condition) {
        $stmt = $conn->prepare("DELETE FROM $table WHERE $condition");
        $stmt->execute($table === 'followers' ? [$userId, $userId] : [$userId]);
    }

    // 4. Delete user's albums
    $stmt = $conn->prepare("DELETE FROM albums WHERE user_id = ?");
    $stmt->execute([$userId]);

    // 5. Delete user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);

    // Commit transaction
    $conn->commit();

    // 6. End session
    session_destroy();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    // Rollback on error
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Account deletion error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred.']);
} 