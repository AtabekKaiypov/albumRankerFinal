    <!-- Footer Start -->
    <footer class="footer-area">
        <!-- Container: limits content width -->
        <div class="container">
            <!-- Row: uses flex to align content -->
            <div class="row d-flex flex-wrap align-items-center">
                <!-- Left Column: logo and copyright -->
                <div class="col-12 col-md-6">
                    <!-- Site logo and title -->
                    <a href="index.php"><span style="font-size:1.5rem;font-weight:bold;color:#fff;letter-spacing:2px;">AlbumRanker</span></a>
                    <!-- Copyright text with current year -->
                    <p class="copywrite-text">
                        Copyright &copy;<?php echo date('Y'); ?> All rights reserved | AlbumRanker
                    </p>
                </div>
                <!-- Right Column: navigation menu -->
                <div class="col-12 col-md-6">
                    <!-- Footer navigation menu -->
                    <div class="footer-nav">
                        <ul>
                            <!-- Home page link -->
                            <li><a href="index.php">Home</a></li>
                            <!-- Album discovery page link -->
                            <li><a href="albums-store.php">Discover</a></li>
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <!-- Show upload link if logged in -->
                            <li><a href="album-upload.php">Upload Album</a></li>
                            <?php endif; ?>
                            <!-- Copyright and terms page link -->
                            <li><a href="copyright.php">Copyright & Usage</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer End -->

    <!-- JavaScript Files -->
    <!-- jQuery library - needed for basic functions -->
    <script src="js/jquery/jquery-2.2.4.min.js"></script>
    <!-- Bootstrap JavaScript (currently disabled) -->
    <!-- <script src="js/bootstrap/bootstrap.bundle.min.js"></script> -->
    <!-- Plugin management -->
    <script src="js/plugins/plugins.js"></script>
    <!-- Main JavaScript file - custom functions -->
    <script src="js/active.js"></script>
</body>
</html> 