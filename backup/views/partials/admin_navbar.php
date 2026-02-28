<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\partials\admin_navbar.php -->
<nav class="navbar navbar-expand-lg navbar-top">
    <div class="container-fluid">
        <!-- Mobile Sidebar Toggle -->
        <button type="button" id="sidebarCollapseSmall" class="btn btn-sidebar-toggle d-md-none">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Page Title -->
        <div class="logo-container">
            <img src="<?= base_url('assets/images/logo.svg') ?>" alt="Logo" class="logo">
            <span class="logo-text"><?= env('APP_NAME', 'Attendance System') ?></span>
        </div>

        <!-- Navbar Right Side -->
        <div class="ms-auto d-flex align-items-center">
            <!-- Date & Time -->
            <div class="navbar-date-time me-3 d-none d-md-block">
                <div class="current-date">
                    <i class="fas fa-calendar-alt"></i>
                    <span id="currentDate"><?= date('l, d F Y') ?></span>
                </div>
                <div class="current-time">
                    <i class="fas fa-clock"></i>
                    <span id="currentTime"><?= date('H:i:s') ?></span>
                </div>
            </div>

            <!-- Notifications Dropdown -->
            <div class="dropdown me-2">
                <button class="btn btn-icon" type="button" id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-bell"></i>
                    <span class="badge bg-danger">3</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationsDropdown">
                    <li class="dropdown-header">
                        <h6>Notifications</h6>
                        <span class="badge bg-primary">3 New</span>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item notification-item" href="#">
                            <div class="notification-icon bg-primary">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="notification-content">
                                <p class="notification-text">New student registration</p>
                                <p class="notification-time">10 minutes ago</p>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item notification-item" href="#">
                            <div class="notification-icon bg-success">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                            <div class="notification-content">
                                <p class="notification-text">Attendance session started</p>
                                <p class="notification-time">30 minutes ago</p>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item notification-item" href="#">
                            <div class="notification-icon bg-info">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="notification-content">
                                <p class="notification-text">System update completed</p>
                                <p class="notification-time">1 hour ago</p>
                            </div>
                        </a>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item text-center view-all" href="#">
                            View All Notifications
                        </a>
                    </li>
                </ul>
            </div>

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="btn user-dropdown" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="User" class="rounded-circle user-image">
                    <span class="user-name d-none d-lg-inline-block"><?= $user->details->full_name ?? 'Admin User' ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                    <li>
                        <a class="dropdown-item" href="<?= base_url('admin/settings/profile') ?>">
                            <i class="fas fa-user me-2"></i> My Profile
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('admin/settings/change-password') ?>">
                            <i class="fas fa-key me-2"></i> Change Password
                        </a>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('admin/settings') ?>">
                            <i class="fas fa-cogs me-2"></i> Settings
                        </a>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('logout') ?>">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>