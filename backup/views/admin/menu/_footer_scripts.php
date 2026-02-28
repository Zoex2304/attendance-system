<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\menu\_footer_scripts.php -->
<?php
// Add menu manager script to footer
$footer_scripts = '<script src="' . base_url('assets/js/menu-manager.js') . '"></script>';
$this->data['footer_scripts'] = isset($this->data['footer_scripts']) ? $this->data['footer_scripts'] . $footer_scripts : $footer_scripts;
?>