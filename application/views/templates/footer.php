<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\templates\footer.php -->
<script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>

<!-- Additional JS -->
<?php if(isset($js)): ?>
    <?php foreach($js as $script): ?>
        <script src="<?= base_url('assets/js/'.$script.'.js') ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
