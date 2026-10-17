</div><!-- /am-content -->
</main>
</div>
<div class="am-toast-container"></div>
<?php if (!empty($adminUsesEditor)): ?><script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script><?php endif; ?>
<script src="/admin/js/admin.js?v=<?= ASSET_VERSION ?>"></script>
<?php if (!empty($adminUsesEditor)): ?><script>amInitEditors();</script><?php endif; ?>
<?= $adminFootScripts ?? '' ?>
</body>
</html>
