        </div>
        <?php if (!empty($guideHtml)): ?>
          <aside class="panel listing-guide">
            <?= $guideHtml ?>
          </aside>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>
<div id="toast" role="status"></div>
<?php include __DIR__ . '/footer.php'; ?>
<script>
(function () {
  try {
    const user = JSON.parse(localStorage.getItem('kasiev-user') || 'null');
    if (user && user.name) {
      $('#header-user-name').text(user.name + (user.role ? ' · ' + user.role : ''));
      if (user.role) $('#side-role').text(user.role);
    }
  } catch (e) {}

  $('#logout').on('click', KV.logout);
  $('#mobileMenu').on('click', function () {
    $('#ops-sidebar').toggleClass('open');
  });
})();
</script>

