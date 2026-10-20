<footer class="footer">
    <?= $footer ?? ''; ?>
</footer>
<noscript>
    <div style="padding: 20px; background-color: #ffe0b2; border: 1px solid #ff9800; text-align: center;">
        <p>This website requires JavaScript to function properly. Please enable JavaScript in your browser
            settings.</p>
    </div>
</noscript>
<?= $this->content('footer'); ?>
<!-- DevServer Reload Client (dev mode only) -->
<?php if (($_ENV['APP_ENV'] ?? 'development') !== 'production'): ?>
<script src="/__dev__/reload-client.js"></script>
<?php endif; ?>
</body>

</html>