  </div><!-- end page-body -->

  <div class="site-footer">
    <?php
      $supportEmail = getSetting('support_email','devendrathawari4444@gmail.com');
      $footerText   = getSetting('footer_text','&copy; Copyright Devendra Thawari');
    ?>
    <?= $footerText ?> &nbsp;|&nbsp;
    Support: <a href="mailto:<?= h($supportEmail) ?>"><?= h($supportEmail) ?></a>
  </div>

</div><!-- end main-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openSidebar()  { document.getElementById('sidebar').classList.add('open'); document.getElementById('sideOverlay').style.display='block'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sideOverlay').style.display='none'; }

// Mark notifications read on bell click — include sid in fetch URL
document.querySelectorAll('[data-bs-toggle="dropdown"] .bi-bell')?.forEach(function(el) {
  el.closest('button')?.addEventListener('click', function() {
    var sid = (new URLSearchParams(window.location.search)).get('sid') || '';
    fetch('<?= APP_URL ?>/notifications.php?mark_all=1&ajax=1' + (sid ? '&sid='+encodeURIComponent(sid) : ''));
    setTimeout(function(){ location.reload(); }, 1500);
  });
});

// Auto-dismiss alerts after 4.5 seconds
document.querySelectorAll('.alert-dismissible').forEach(function(el) {
  setTimeout(function(){ el.style.opacity='0'; setTimeout(function(){ el.remove(); },300); }, 4500);
  el.style.transition='opacity .3s';
});
</script>
</body>
</html>
