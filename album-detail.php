<?php
/**
 * AlbumRanker - Album Detail Page
 * 
 * Shows album details and reviews:
 * - Album info
 * - Reviews and ratings
 * - Add/remove favorites
 * - Add/edit/delete reviews
 */

// Include header
require_once 'includes/header.php';

// Include functions
require_once 'includes/functions.php';

// Get album ID from URL
$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$album_id) {
    echo '<div class="container mt-5"><div class="alert alert-danger">Album not found.</div></div>';
    exit;
}

// Get album and uploader info
$stmt = $conn->prepare("
    SELECT a.*, u.username, u.id as user_id
    FROM albums a
    JOIN users u ON a.user_id = u.id
    WHERE a.id = ?
");
$stmt->execute([$album_id]);
$album = $stmt->fetch();
if (!$album) {
    echo '<div class="container mt-5"><div class="alert alert-danger">Album not found.</div></div>';
    exit;
}

// Get uploader's first review and rating
$stmt = $conn->prepare("
    SELECT r.rating, r.created_at, u.username, u.id as user_id, r.id as rating_id
    FROM ratings r
    JOIN users u ON r.user_id = u.id
    WHERE r.album_id = ? AND r.user_id = ?
    LIMIT 1
");
$stmt->execute([$album_id, $album['user_id']]);
$first_review = $stmt->fetch();

// Get album genres
$stmt = $conn->prepare("
    SELECT g.name
    FROM album_genres ag
    JOIN genres g ON ag.genre_id = g.id
    WHERE ag.album_id = ?
");
$stmt->execute([$album_id]);
$album_genres = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get other users' reviews
$stmt = $conn->prepare("
    SELECT r.*, u.username, u.id as user_id, ra.rating
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN ratings ra ON r.user_id = ra.user_id AND r.album_id = ra.album_id
    WHERE r.album_id = ? AND r.user_id != ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$album_id, $album['user_id']]);
$other_reviews = $stmt->fetchAll();

// Handle review actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    // Check CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid security token.";
    } else {
        if (isset($_POST['delete_review'])) {
            // Handle review deletion
            $review_id = (int)$_POST['review_id'];
            
            try {
                // Check review owner
                $stmt = $conn->prepare("SELECT user_id FROM reviews WHERE id = ?");
                $stmt->execute([$review_id]);
                $review = $stmt->fetch();
                
                // Can only delete own reviews
                if ($review && $review['user_id'] == $_SESSION['user_id']) {
                    $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
                    $stmt->execute([$review_id]);
                    header("Location: album-detail.php?id=$album_id");
                    exit;
                } else {
                    $error = "You can only delete your own reviews.";
                }
            } catch (PDOException $e) {
                error_log("Error while deleting review: " . $e->getMessage());
                $error = "An error occurred while deleting the review.";
            }
        } elseif (isset($_POST['edit_review'])) {
            // Handle review edit
            $review_id = (int)$_POST['review_id'];
            $content = trim($_POST['content'] ?? '');
            
            if ($content) {
                try {
                    // Check review owner
                    $stmt = $conn->prepare("SELECT user_id FROM reviews WHERE id = ?");
                    $stmt->execute([$review_id]);
                    $review = $stmt->fetch();
                    
                    // Can only edit own reviews
                    if ($review && $review['user_id'] == $_SESSION['user_id']) {
                        $stmt = $conn->prepare("UPDATE reviews SET content = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$content, $review_id]);
                        header("Location: album-detail.php?id=$album_id");
                        exit;
                    } else {
                        $error = "You can only edit your own reviews.";
                    }
                } catch (PDOException $e) {
                    error_log("Error while editing review: " . $e->getMessage());
                    $error = "An error occurred while editing the review.";
                }
            }
        } else {
            // Handle new review
            // Check user's review count
            $stmt = $conn->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND album_id = ?");
            $stmt->execute([$_SESSION['user_id'], $album_id]);
            $user_review_count = $stmt->fetchColumn();
            
            $content = trim($_POST['content'] ?? '');
            $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : null;
            
            // Check review limit
            if ($user_review_count >= 5) {
                $error = "You can add a maximum of 5 reviews per album.";
            } elseif (!$content) {
                $error = "Please write a review.";
            } else {
                try {
                    $conn->beginTransaction();
                    
                    // Add review
                    $stmt = $conn->prepare("INSERT INTO reviews (user_id, album_id, content, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$_SESSION['user_id'], $album_id, $content]);
                    
                    // Add rating if provided and not rated before
                    if ($rating !== null && $rating >= 1 && $rating <= 10) {
                        $stmt = $conn->prepare("SELECT id FROM ratings WHERE user_id = ? AND album_id = ?");
                        $stmt->execute([$_SESSION['user_id'], $album_id]);
                        if (!$stmt->fetch()) {
                            $stmt = $conn->prepare("INSERT INTO ratings (user_id, album_id, rating, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                            $stmt->execute([$_SESSION['user_id'], $album_id, $rating]);
                        } else {
                            $error = "You have already rated this album. You can only rate once.";
                        }
                    }
                    
                    // Update album average rating
                    updateAlbumAverageRating($album_id);
                    $conn->commit();
                    header("Location: album-detail.php?id=$album_id");
                    exit;
                } catch (PDOException $e) {
                    $conn->rollBack();
                    error_log("Error while adding review: " . $e->getMessage());
                    $error = "An error occurred while adding the review.";
                }
            }
        }
    }
}

// Handle favorites
if (isLoggedIn() && isset($_POST['favorite_action'])) {
    // Check CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid security token.";
    } else {
        $user_id = getCurrentUserId();
        if ($_POST['favorite_action'] === 'add') {
            $stmt = $conn->prepare("INSERT IGNORE INTO favorites (user_id, album_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $album_id]);
        } elseif ($_POST['favorite_action'] === 'remove') {
            $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND album_id = ?");
            $stmt->execute([$user_id, $album_id]);
        }
        header("Location: album-detail.php?id=$album_id");
        exit;
    }
}

// Check if album is favorited
$is_favorited = false;
if (isLoggedIn()) {
    $stmt = $conn->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND album_id = ?");
    $stmt->execute([getCurrentUserId(), $album_id]);
    $is_favorited = $stmt->fetchColumn() ? true : false;
}

// Get rating stats
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count FROM ratings WHERE album_id = ?");
$stmt->execute([$album_id]);
$rating_stats = $stmt->fetch();
$avg_rating = $rating_stats && $rating_stats['rating_count'] > 0 ? round($rating_stats['avg_rating'], 1) : null;
$rating_count = $rating_stats ? $rating_stats['rating_count'] : 0;

// Get favorite count
$stmt = $conn->prepare("SELECT COUNT(*) as favorite_count FROM favorites WHERE album_id = ?");
$stmt->execute([$album_id]);
$favorite_count = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Album Detail - AlbumRanker</title>
    <link rel="icon" href="img/core-img/favicon.ico">
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="js/review-likes.js" defer></script>
</head>
<body>

<!-- Hero/Banner Area -->
<section class="hero-area bg-img bg-overlay" style="background-image: url('https://images.pexels.com/photos/257904/pexels-photo-257904.jpeg'); min-height: 340px; display: flex; align-items: center; position: relative;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8">
                <div class="text-center p-4 bg-white bg-opacity-75 rounded shadow" style="margin-top: 60px;">
                    <span class="text-muted">Album Detail</span>
                    <h2 class="display-5 fw-bold mb-0"><?php echo h($album['title']); ?> <small class="text-muted" style="font-size:0.6em;">- <?php echo h($album['artist']); ?></small></h2>
                    <?php if (isLoggedIn()): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <?php if ($is_favorited): ?>
                                <button type="submit" name="favorite_action" value="remove" class="btn btn-danger btn-sm ms-2"><i class="fas fa-heart-broken"></i> Remove from Favorites</button>
                            <?php else: ?>
                                <button type="submit" name="favorite_action" value="add" class="btn btn-outline-danger btn-sm ms-2"><i class="fas fa-heart"></i> Add to Favorites</button>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                    <div class="mt-2">
                        <span class="badge bg-danger"><i class="fas fa-heart"></i> <?php echo $favorite_count; ?> favorites</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container mt-5 mb-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card mb-4 shadow">
                <div class="row g-0">
                    <div class="col-md-4 position-relative">
                        <img src="<?php echo h(getAlbumCover($album['cover_image'])); ?>" class="img-fluid rounded-start" alt="<?php echo h($album['title']); ?>">
                        <?php if ($album['rating']): ?>
                        <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-primary shadow" style="font-size:1.1em; z-index:2; margin-top:10px; margin-right:10px;">
                            <?php echo createRatingBadge($album['rating'], $album['rating_count']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <div class="card-body position-relative">
                            <?php if (isLoggedIn() && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $album['user_id']): ?>
                                <button class="album-action-btn delete" id="deleteAlbumBtn" title="Delete Album" style="position:absolute;top:10px;right:10px;z-index:2;">
                                    <i class="icon-trash"></i>
                                </button>
                                <a href="edit-album.php?id=<?php echo $album_id; ?>" class="album-action-btn edit" title="Edit Album" style="position:absolute;top:10px;right:56px;z-index:2;">
                                    <i class="fas fa-edit"></i>
                                </a>
                            <?php endif; ?>
                            <h3 class="card-title mb-1"><?php echo h($album['title']); ?></h3>
                            <h5 class="card-subtitle mb-2 text-muted"><?php echo h($album['artist']); ?></h5>
                            <?php if ($album['rating']): ?>
                            <div class="mb-2">
                                <?php echo createRatingBadge($album['rating'], $album['rating_count']); ?>
                            </div>
                            <?php endif; ?>
                            <p class="mb-1"><strong>Uploaded by:</strong> <a href="profile.php?user=<?php echo $album['user_id']; ?>"><?php echo h($album['username']); ?></a></p>
                            <p class="mb-1"><strong>Release Date:</strong> <?php echo h($album['release_date'] ?? ''); ?></p>

                        <?php if (!empty($album_genres)): ?>
                            <p class="mb-1"><strong>Genres:</strong>
                                <?php echo implode(', ', array_map('h', $album_genres)); ?>
                            </p>
                        <?php endif; ?>

                            <p class="mb-1"><strong>Description:</strong> <?php echo nl2br(h($album['description'] ?? '')); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews Section -->
            <div class="card shadow">
                <div class="card-header">
                    <h4 class="mb-0">Reviews</h4>
                </div>
                <div class="card-body">
                    <?php if (isLoggedIn()): ?>
                        <!-- Review Form -->
                        <form method="post" class="mb-4">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <div class="mb-3">
                                <label for="rating" class="form-label">Rating (1-10)</label>
                                <input type="number" class="form-control" id="rating" name="rating" min="1" max="10" step="0.1">
                            </div>
                            <div class="mb-3">
                                <label for="content" class="form-label">Your Review</label>
                                <textarea class="form-control" id="content" name="content" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit Review</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info">
                            Please <a href="login.php">login</a> to write a review.
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <!-- Reviews List -->
                    <div class="reviews-list">
                        <?php if ($first_review): ?>
                            <div class="review-item mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 class="mb-0">Uploader's Review</h5>
                                    <span class="badge bg-primary">
                                        <i class="fas fa-star"></i> <?php echo number_format($first_review['rating'], 1); ?>/10
                                    </span>
                                </div>
                                <p class="mb-1"><?php echo nl2br(h($first_review['content'] ?? '')); ?></p>
                                <small class="text-muted">Posted on <?php echo date('F j, Y', strtotime($first_review['created_at'])); ?></small>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($other_reviews as $review): 
                            // Get like count for this review
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM review_likes WHERE review_id = ?");
                            $stmt->execute([$review['id']]);
                            $like_count = $stmt->fetchColumn();
                            
                            // Check if current user has liked this review
                            $is_liked = false;
                            if (isLoggedIn()) {
                                $stmt = $conn->prepare("SELECT 1 FROM review_likes WHERE user_id = ? AND review_id = ?");
                                $stmt->execute([$_SESSION['user_id'], $review['id']]);
                                $is_liked = $stmt->fetchColumn() ? true : false;
                            }
                        ?>
                            <div class="review-item mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 class="mb-0">
                                        <a href="profile.php?user=<?php echo $review['user_id']; ?>"><?php echo h($review['username']); ?></a>
                                        <?php if ($review['user_id'] == $_SESSION['user_id']): ?>
                                            <div class="btn-group ms-2">
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-review" data-review-id="<?php echo $review['id']; ?>" data-content="<?php echo h($review['content']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                                    <button type="submit" name="delete_review" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this review?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </h5>
                                    <?php if ($review['rating'] !== null): ?>
                                        <span class="badge bg-info ms-2">
                                            <i class="fas fa-star"></i> <?php echo number_format($review['rating'], 1); ?>/10
                                        </span>
                                    <?php endif; ?>
                                    <button class="btn btn-sm <?php echo $is_liked ? 'btn-danger' : 'btn-outline-danger'; ?> like-review-btn <?php echo $is_liked ? 'liked' : ''; ?>" data-review-id="<?php echo $review['id']; ?>">
                                        <i class="fas fa-heart"></i>
                                        <span class="like-count"><?php echo $like_count; ?></span>
                                    </button>
                                </div>
                                <p class="mb-1"><?php echo nl2br(h($review['content'])); ?></p>
                                <small class="text-muted">Posted on <?php echo date('F j, Y', strtotime($review['created_at'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Review Modal -->
<div class="modal fade" id="editReviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="review_id" id="edit_review_id">
                    <input type="hidden" name="edit_review" value="1">
                    <div class="mb-3">
                        <label for="edit_content" class="form-label">Your Review</label>
                        <textarea class="form-control" id="edit_content" name="content" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Album Modal -->
<div class="modal fade" id="deleteAlbumModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Album</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this album? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="delete-album.php?id=<?php echo $album_id; ?>" class="btn btn-danger">Delete Album</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Edit Review Modal
    const editReviewModal = new bootstrap.Modal(document.getElementById('editReviewModal'));
    document.querySelectorAll('.edit-review').forEach(button => {
        button.addEventListener('click', function() {
            const reviewId = this.dataset.reviewId;
            const content = this.dataset.content;
            document.getElementById('edit_review_id').value = reviewId;
            document.getElementById('edit_content').value = content;
            editReviewModal.show();
        });
    });

    // Delete Album Modal
    const deleteAlbumModal = new bootstrap.Modal(document.getElementById('deleteAlbumModal'));
    document.getElementById('deleteAlbumBtn').addEventListener('click', function() {
        deleteAlbumModal.show();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>