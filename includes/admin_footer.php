        </div>
        <footer class="bg-white border-top px-4 py-3 small text-muted d-flex justify-content-between flex-wrap gap-2">
            <span>&copy; <?= date('Y') ?> <?= e($siteSettings['site_name'] ?? 'Portal Karir UAM') ?></span>
            <span>Panel Pengelola (PHP Native + PDO)</span>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/main.js')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: '1' ?>"></script>
</body>
</html>
