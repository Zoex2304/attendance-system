<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\templates\header.php -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? $title : 'My CodeIgniter App' ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    
    <!-- Additional CSS -->
    <?php if(isset($css)): ?>
        <?php foreach($css as $stylesheet): ?>
            <link rel="stylesheet" href="<?= base_url('assets/css/'.$stylesheet.'.css') ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container mt-4">
