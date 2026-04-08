<?php
/**
 * footer.php — Shared page footer
 */
?>
    </main><!-- /.content -->
</div><!-- /.main-wrapper -->

<script>
// Sidebar toggle for mobile
document.getElementById('sidebarToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('open');
});

// Auto-dismiss alerts after 4 seconds
document.querySelectorAll('.alert').forEach(function (el) {
    setTimeout(function () {
        el.style.transition = 'opacity .5s';
        el.style.opacity = '0';
        setTimeout(function () { el.remove(); }, 500);
    }, 4000);
});
</script>
</body>
</html>
