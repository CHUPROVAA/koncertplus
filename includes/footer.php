</div><!-- /container -->
<footer class="mt-5 py-4 text-center text-muted small">
  © <?= date('Y') ?> <?= SITE_NAME ?> — все права защищены
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  var btn = document.getElementById('themeToggle');
  if (!btn) return;
  function applyTheme(t) {
    document.documentElement.setAttribute('data-theme', t);
    btn.textContent = t === 'dark' ? '🌙' : '☀️';
    localStorage.setItem('theme', t);
  }
  applyTheme(localStorage.getItem('theme') || 'dark');
  btn.addEventListener('click', function(){
    var cur = document.documentElement.getAttribute('data-theme');
    applyTheme(cur === 'dark' ? 'light' : 'dark');
  });
})();
</script>
</body>
</html>
