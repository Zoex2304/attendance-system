<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\layouts\student.php -->
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Student Dashboard' ?> | <?= env('SITE_TITLE', 'Student Attendance System') ?></title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Favicon -->

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">

    <!-- Font Awesome 5 -->
    <!-- <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome/css/all.min.css') ?>"> -->

    <!-- SweetAlert2 -->


    <!-- Custom styles for this template -->
    <link rel="stylesheet" href="<?= base_url('assets/css/student.css') ?>">

    <!-- Theme stylesheet -->
    <link rel="stylesheet" href="<?= base_url('assets/css/themes/' . $theme . '.css') ?>">

    <!-- Additional header scripts -->
    <?php if (isset($header_scripts)) echo $header_scripts; ?>
</head>

<body class="<?= get_theme_class() ?>">

    <div class="wrapper">
        <!-- Sidebar -->
        <?php $this->load->view('partials/student_sidebar'); ?>

        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <?php $this->load->view('partials/student_navbar'); ?>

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

    <!-- JavaScript Dependencies -->
    <!-- jQuery -->


    <!-- Bootstrap 5 Bundle with Popper -->
    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>

    <!-- SweetAlert2 -->
    <script src="<?= base_url('assets/plugins/sweetalert.all.js') ?>"></script>

    <!-- Common JS Functions -->
    <script src="<?= base_url('assets/js/common.js') ?>"></script>

    <!-- Student specific JS -->
    <script src="<?= base_url('assets/js/student.js') ?>"></script>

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