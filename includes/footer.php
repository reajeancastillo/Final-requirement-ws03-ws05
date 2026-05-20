<?php
/* includes/footer.php */
?>

    </section>
</main>

</div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('show');
    }
}

document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.querySelector('.menu-toggle');

    if (!sidebar || !toggle) return;

    const clickedInsideSidebar = sidebar.contains(event.target);
    const clickedToggle = toggle.contains(event.target);

    if (!clickedInsideSidebar && !clickedToggle && window.innerWidth <= 900) {
        sidebar.classList.remove('show');
    }
});
</script>

</body>
</html>