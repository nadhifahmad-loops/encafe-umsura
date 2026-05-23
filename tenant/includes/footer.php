  </main><!-- /.t-content -->
</div><!-- /.t-main -->

<script>
// Mobile sidebar toggle
const sidebar = document.getElementById('tSidebar');
function toggleSidebar() {
  sidebar.classList.toggle('open');
}

// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
  if (window.innerWidth <= 768 && !sidebar.contains(e.target)) {
    sidebar.classList.remove('open');
  }
});
</script>
</body>
</html>
