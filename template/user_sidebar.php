<?php
// Determine the current page to highlight the active link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="col-lg-3 mb-4 sticky-sidebar-col d-none d-lg-block"> <!-- Hide on mobile, show on large screens -->
    <div class="list-group">
        <?php include __DIR__ . '/user_nav_links.php'; ?>
    </div>
</div>