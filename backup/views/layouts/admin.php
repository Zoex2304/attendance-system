<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\layouts\admin.php -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Admin Dashboard' ?> | <?= env('SITE_TITLE', 'Attendance System') ?></title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/svgs/solid/graduation-cap.svg" type="image/svg+xml">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">

    <!-- Font Awesome 5 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/sweetalert.all.js') ?>">

    <!-- Custom styles for admin -->
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">

    <!-- Theme stylesheet -->
    <link rel="stylesheet" href="<?= base_url('assets/css/themes/' . $theme . '.css') ?>">

    <!-- Additional header scripts -->
    <?php if (isset($header_scripts)) echo $header_scripts; ?>
</head>

<body class="<?= get_theme_class() ?>">

    <div class="wrapper">
        <!-- Sidebar -->
        <?php $this->load->view('partials/admin_sidebar'); ?>

        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <?php $this->load->view('partials/admin_navbar'); ?>

            <!-- Breadcrumb -->
            <?php $this->load->view('partials/breadcrumb'); ?>

            <!-- Flash Messages -->
            <?php $this->load->view('partials/flash_messages'); ?>

            <!-- Main Content -->
            <div class="container-fluid content-wrapper">
                <?= $content ?>
            </div>

            <!-- Footer -->
            <?php $this->load->view('partials/footer'); ?>
        </div>
    </div>



    <!-- Bootstrap 5 Bundle with Popper -->
    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/menu-manager.js') ?>"></script>

    <!-- SweetAlert2 -->
    <script src="<?= base_url('assets/plugins/sweetalert.all.js') ?>"></script>

    <!-- Common JS Functions -->
    <script src="<?= base_url('assets/js/common.js') ?>"></script>

    <!-- Admin specific JS -->
    <script src="<?= base_url('assets/js/admin.js') ?>"></script>

    <!-- Page specific scripts -->
    <?php if (isset($footer_scripts)) echo $footer_scripts; ?>

    <!-- Initialize SweetAlert based on flash messages -->
    <script>
        <?php if ($flash_success): ?>
            showToast('success', '<?= $flash_success ?>');
        <?php endif; ?>

        <?php if ($flash_error): ?>
            showToast('error', '<?= $flash_error ?>');
        <?php endif; ?>

        <?php if ($flash_warning): ?>
            showToast('warning', '<?= $flash_warning ?>');
        <?php endif; ?>

        <?php if ($flash_info): ?>
            showToast('info', '<?= $flash_info ?>');
        <?php endif; ?>
    </script>
</body>

</html>