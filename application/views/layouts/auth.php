<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\layouts\auth.php -->
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Authentication' ?> | <?= env('SITE_TITLE', 'Student Attendance System') ?></title>

    <!-- Favicon -->

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">



    <!-- Custom styles for authentication pages -->
    <link rel="stylesheet" href="<?= base_url('assets/css/auth.css') ?>">

    <!-- Theme stylesheet - this is the key change -->
    <link rel="stylesheet" href="<?= base_url('assets/css/themes/' . ($theme ?? 'light') . '.css') ?>">

    <!-- Additional header scripts -->
    <?php if (isset($header_scripts)) echo $header_scripts; ?>
</head>

<body class="<?= get_theme_class() ?>">

    <div class="auth-wrapper">
        <!-- Main Content -->
        <div class="container auth-container">
            <!-- Logo -->
            <div class="text-center mb-4">
                <img src="<?= base_url('assets/images/logo.svg') ?>" alt="Logo" class="img-fluid auth-logo">
            </div>

            <!-- Flash Messages -->
            <?php $this->load->view('partials/flash_messages'); ?>

            <!-- Authentication Content -->
            <div class="auth-content">
                <?= $content ?>
            </div>

            <!-- Footer -->
            <div class="auth-footer text-center mt-4">
                <p>&copy; <?= date('Y') ?> <?= env('SITE_TITLE', 'Student Attendance System') ?>. All rights reserved.</p>
                <div class="theme-switcher">
                    <span class="me-2">Theme:</span>
                    <a href="<?= base_url('theme/set/light') ?>" class="theme-option <?= is_theme_active('light') ? 'active' : '' ?>" title="Light">
                        <i class="fas fa-sun"></i>
                    </a>
                    <a href="<?= base_url('theme/set/dark') ?>" class="theme-option <?= is_theme_active('dark') ? 'active' : '' ?>" title="Dark">
                        <i class="fas fa-moon"></i>
                    </a>
                    <a href="<?= base_url('theme/set/system') ?>" class="theme-option <?= is_theme_active('system') ? 'active' : '' ?>" title="System">
                        <i class="fas fa-laptop"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Dependencies -->
    <!-- jQuery -->


    <!-- Bootstrap 5 Bundle with Popper -->
    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="<?= base_url('assets/plugins/sweetalert.all.js') ?>"></script>

    <!-- Common JS Functions -->
    <script src="<?= base_url('assets/js/common.js') ?>"></script>

    <!-- Auth specific JS -->
    <script src="<?= base_url('assets/js/auth.js') ?>"></script>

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