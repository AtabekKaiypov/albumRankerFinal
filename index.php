<?php
/**
 * AlbumRanker - Home Page
 * 
 * This file makes the main page:
 * - Latest albums
 * - Most voted albums this week
 * - High rated albums with few votes
 * 
 * @author AlbumRanker Team
 * @version 1.0
 */

$pageTitle = 'AlbumRanker - Modern Album Reviews';
require_once 'includes/header.php';

/**
 * Get albums with ratings
 * 
 * Gets albums and their ratings with SQL
 * 
 * @param string $where WHERE condition
 * @param string $orderBy Sort order
 * @param string $having HAVING condition
 * @param int $limit Number of albums to get
 * @return array List of albums
 */
function getAlbumsWithRatings($where = '', $orderBy = 'a.created_at DESC', $having = '', $limit = 6) {
    global $conn;
    $sql = "
        SELECT 
            a.id,
            a.title,
            a.artist,
            a.cover_image,
            a.created_at,
            a.user_id,
            u.username,
            COALESCE(AVG(r.rating), 0) as avg_rating,
            COUNT(r.id) as rating_count
        FROM albums a
        LEFT JOIN users u ON a.user_id = u.id
        LEFT JOIN ratings r ON a.id = r.album_id
        $where
        GROUP BY a.id, a.title, a.artist, a.cover_image, a.created_at, a.user_id, u.username
        $having
        ORDER BY $orderBy
        LIMIT $limit
    ";
    return $conn->query($sql)->fetchAll();
}

/**
 * Show album card
 * 
 * Makes HTML for one album card
 * 
 * @param array $album Album info
 */
function displayAlbumCard($album) { ?>
    <div class="col d-flex align-items-stretch">
        <div class="single-album-area w-100">
            <div class="album-thumb">
                <img src="<?php echo h(getAlbumCover($album['cover_image'])); ?>" alt="<?php echo h($album['title']); ?>">
                <div class="album-info">
                    <a href="album-detail.php?id=<?php echo $album['id']; ?>">
                        <h5><?php echo h($album['title']); ?></h5>
                    </a>
                    <p><?php echo h(    $album['artist']); ?></p>
                    <div class="album-rating">
                        <i class="fa fa-star"></i>
                        <span><?php echo formatRating($album['avg_rating']); ?></span>
                        <small>(<?php echo $album['rating_count']; ?> ratings)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php }

/**
 * Show album cards
 * 
 * Shows many album cards
 * 
 * @param array $albums List of albums
 */
function displayAlbumCards($albums) {
    foreach ($albums as $album) {
        displayAlbumCard($album);
    }
}

/**
 * Show section
 * 
 * Makes a section with title and albums
 * 
 * @param string $title Section title
 * @param array $albums List of albums
 * @param string $sectionClass Extra CSS class
 */
function displaySection($title, $albums, $sectionClass = '') { ?>
    <section class="section-padding-100 <?php echo $sectionClass; ?>">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="section-heading style-2">
                        <h2><?php echo $title; ?></h2>
                    </div>
                </div>
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-5 g-1 justify-content-center">
                <?php displayAlbumCards($albums); ?>
            </div>
        </div>
    </section>
<?php }

/**
 * Show hero section
 * 
 * Makes the slider on main page
 * 
 * @param array $albums Albums to show in slider
 */
function displayHeroSection($albums) { ?>
    <section class="hero-area">
        <div class="hero-slides owl-carousel">
            <?php foreach ($albums as $album): ?>
            <div class="single-hero-slide d-flex align-items-center justify-content-center">
                <div class="slide-img bg-img" style="background-image: url(<?php echo h(getAlbumCover($album['cover_image'])); ?>);"></div>
                <div class="container">
                    <div class="row">
                        <div class="col-12">
                            <div class="hero-slides-content text-center">
                                <h6 data-animation="fadeInUp" data-delay="100ms">Latest album</h6>
                                <h2 data-animation="fadeInUp" data-delay="300ms">
                                    <?php echo h($album['title']); ?> 
                                    <span><?php echo h($album['artist']); ?></span>
                                </h2>
                                <a data-animation="fadeInUp" data-delay="500ms" 
                                   href="album-detail.php?id=<?php echo $album['id']; ?>" 
                                   class="btn oneMusic-btn mt-50">
                                    Discover <i class="fa fa-angle-double-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php }

/**
 * Get data
 * 
 * Get album lists for the page
 */

// Get latest albums
$latestAlbums = getAlbumsWithRatings();

// Get most voted albums this week
$topAlbums = getAlbumsWithRatings(
    "WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
    "rating_count DESC, avg_rating DESC",
    "HAVING rating_count > 0"
);

// Get high rated albums with few votes
$underratedAlbums = getAlbumsWithRatings(
    "",
    "avg_rating DESC",
    "HAVING rating_count BETWEEN 1 AND 5 AND avg_rating >= 4"
);

/**
 * Show page
 * 
 * Make page sections with the data
 */
displayHeroSection($latestAlbums);
displaySection('Uploaded Albums', $latestAlbums, 'latest-albums-area');
displaySection('Most Voted Albums of the Week', $topAlbums, 'top-albums-area');
displaySection('High Rated Albums with Few Votes', $underratedAlbums, 'underrated-albums-area');
?>

<?php require_once 'includes/footer.php'; ?>
</body>
</html>