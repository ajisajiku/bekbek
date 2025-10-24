        </div> <!-- /.col-lg-10 -->
    </div> <!-- /.row -->
</main> <!-- /.container -->

<footer class="container text-center mt-5 mb-4 text-muted">
    <hr>
    <p>&copy; <?php echo date('Y'); ?> PSI Project. All Rights Reserved.</p>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const scrollingHeader = document.getElementById('mobileScrollingHeader');
    const fixedIconNav = document.getElementById('mobileFixedIconNav');
    const body = document.body; // Get body element

    if (scrollingHeader && fixedIconNav) {
        let scrollingHeaderHeight = scrollingHeader.offsetHeight;
        let fixedIconNavHeight = fixedIconNav.offsetHeight; // Get height of fixed nav

        // Initial positioning
        fixedIconNav.style.top = scrollingHeaderHeight + 'px';
        body.style.paddingTop = (scrollingHeaderHeight + fixedIconNavHeight) + 'px'; // Initial padding for both

        window.addEventListener('scroll', function() {
            scrollingHeaderHeight = scrollingHeader.offsetHeight; // Recalculate in case of dynamic changes

            if (window.scrollY >= scrollingHeaderHeight) {
                fixedIconNav.style.top = '0px';
                body.style.paddingTop = fixedIconNavHeight + 'px'; // Only fixed nav height
            } else {
                fixedIconNav.style.top = (scrollingHeaderHeight - window.scrollY) + 'px';
                body.style.paddingTop = (scrollingHeaderHeight - window.scrollY + fixedIconNavHeight) + 'px'; // Adjust padding as scrolling header moves
            }
        });
    }
});
</script>
</body>
</html>
