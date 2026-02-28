<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\views\partials\breadcrumb.php
// D:\xamp\htdocs\attendance-system\application\views\partials\breadcrumb.php
// View untuk menampilkan breadcrumb navigation
?>

<?php if (!empty($breadcrumbs) && !empty($current_page)): ?>
<nav aria-label="breadcrumb" class="breadcrumb-wrapper">
    <ol class="breadcrumb">
        <?php foreach ($breadcrumbs as $breadcrumb): ?>
            <li class="breadcrumb-item">
                <a href="<?= $breadcrumb['url'] ?>">
                    <?php if (!empty($breadcrumb['icon'])): ?>
                        <i class="fas <?= $breadcrumb['icon'] ?>"></i>
                    <?php endif; ?>
                    <?= $breadcrumb['label'] ?>
                </a>
            </li>
        <?php endforeach; ?>
        <li class="breadcrumb-item active" aria-current="page"><?= $current_page ?></li>
    </ol>
</nav>
<?php endif; ?>