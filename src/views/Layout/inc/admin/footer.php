  <!-- Start footer -->
  <footer class="dashboard__footer">
      &copy; 2025 ShopAdmin. All rights reserved.
  </footer>
  </div>

  <!-- Custom -->
  <?= $this->content('footer'); ?>

  <!-- DevServer Reload Client (dev mode only) -->
  <?php if (($_ENV['APP_ENV'] ?? 'development') !== 'production'): ?>
  <script src="/__dev__/reload-client.js"></script>
  <?php endif; ?>

  </body>

  </html>