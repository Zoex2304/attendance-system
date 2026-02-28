<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\templates\sidebar.php -->
    <h5 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>Main Menu</span>
    </h5>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link active" href="<?= site_url('dashboard') ?>">
                Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="<?= site_url('tasks') ?>">
                Tasks
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="<?= site_url('auth/logout') ?>">
                Logout
            </a>
        </li>
    </ul>
</div>
