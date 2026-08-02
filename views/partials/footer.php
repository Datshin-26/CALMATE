<?php $assetBase = $assetBase ?? '../'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/11.10.5/sweetalert2.all.min.js"></script>
    <script>
        const CM = {
            csrfToken: "<?= csrf_token() ?>",
            apiBase: "<?= $assetBase ?>api/",
            isAdmin: <?= is_admin() ? 'true' : 'false' ?>,
        };
    </script>
    <script src="<?= $assetBase ?>assets/js/app.js"></script>
    <?php if (!empty($extraScripts)): foreach ($extraScripts as $script): ?>
    <script src="<?= $assetBase ?><?= $script ?>"></script>
    <?php endforeach; endif; ?>
</body>
</html>
