    </div><!-- /.content-area -->

    <footer class="bg-white border-top py-3 px-4 text-center text-muted small mt-auto">
        <div>Computer Engineering Department &bull; Marwadi University ERP &copy; <?php echo date('Y'); ?>. All rights reserved.</div>
    </footer>
</div><!-- /.faculty-main -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function toggleFacultySidebar() {
    const sidebar = document.getElementById('facultySidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar) sidebar.classList.toggle('active');
    if (backdrop) backdrop.classList.toggle('active');
}
</script>
</body>
</html>
