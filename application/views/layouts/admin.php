<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Admin Dashboard' ?> | <?= env('SITE_TITLE', 'Attendance System') ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <!-- Favicon -->
    <link rel="shortcut icon" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/svgs/solid/graduation-cap.svg" type="image/svg+xml">
    <!-- Font Awesome (untuk ikon) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Google Fonts (digunakan oleh template SB Admin) -->
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">

    <!-- DataTables Bootstrap 5 CSS (agar tabel terlihat bagus dengan Bootstrap) -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" />

    <!-- CSS kustom Anda (jika ada) -->
    <!-- <link href="<?= base_url('assets/css/sb-admin-2.min.css') ?>" rel="stylesheet"> -->

    <!-- jQuery (diperlukan oleh Bootstrap dan DataTables) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">

    <!-- Font Awesome 5 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- jQuery UI CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/themes/base/jquery-ui.min.css" />

    <!-- Bootstrap Datepicker CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css" />

    <!-- Date Range Picker CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <!-- jQuery UI - AFTER jQuery -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/jquery-ui.min.js"></script>

    <!-- Bootstrap 5 Bundle with Popper -->
    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>

    <!-- Moment.js - Required for Date Range Picker -->
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>

    <!-- Date-related plugins - MUST BE AFTER jQuery and Moment.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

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
            <?php $this->load->view('partials/delete_modal'); ?>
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

    <!-- SCRIPTS - CORRECT ORDER IS IMPORTANT -->

    <!-- jQuery - MUST LOAD FIRST -->

    <!-- SweetAlert2 -->
    <script src="<?= base_url('assets/plugins/sweetalert.all.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>

    <!-- DataTables JS -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- DataTables Bootstrap 5 JS -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <!-- Common JS Functions -->
    <script src="<?= base_url('assets/js/common.js') ?>"></script>
    <script src="<?= base_url('assets/js/menu-manager.js') ?>"></script>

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