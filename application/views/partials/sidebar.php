<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\partials\sidebar.php -->
<nav id="sidebar" class="<?= $this->session->userdata('sidebar_collapsed') ? 'collapsed' : '' ?>">
    <div class="sidebar-header">
        <div class="logo-container">
            <img src="<?= base_url('assets/images/logo.svg') ?>" alt="Logo" class="logo">
            <span class="logo-text"><?= env('APP_NAME', 'Attendance') ?></span>
        </div>
        <button type="button" id="sidebarCollapse" class="btn btn-sidebar-toggle d-none d-md-flex">
            <i class="fas fa-chevron-left"></i>
        </button>
    </div>

    <div class="user-profile">
        <div class="user-profile-image">
            <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="User" class="rounded-circle">
        </div>
        <div class="user-profile-info">
            <h6 class="user-name"><?= $user->details->full_name ?? ($user->teacher->full_name ?? ($user->admin->full_name ?? 'User')) ?></h6>
            <p class="user-role"><?= ucfirst($user->role ?? 'user') ?></p>
        </div>
    </div>

    <ul class="list-unstyled components">
        <?php 
        // Extract independent links (not in containers) to display at the top
        $independent_links = [];
        $container_menus = [];
        
        if (isset($menus) && !empty($menus)): 
            foreach ($menus as $menu):
                if (!isset($menu->children) || empty($menu->children)) {
                    // This is an independent link
                    $independent_links[] = $menu;
                } else {
                    // This is a container with children
                    $container_menus[] = $menu;
                }
            endforeach;
        endif;
        
        // First, display all independent links
        if (!empty($independent_links)):
            foreach ($independent_links as $menu):
        ?>
            <li class="<?= isset($current_controller) && $current_controller == explode('/', $menu->url)[0] ? 'active' : '' ?>">
                <a href="<?= base_url($menu->url) ?>" class="sidebar-link">
                    <i class="fas <?= $menu->icon ?>"></i>
                    <span class="menu-text"><?= $menu->name ?></span>
                </a>
            </li>
        <?php 
            endforeach;
        endif;
        
        // Then, display all containers with their children
        if (!empty($container_menus)):
            foreach ($container_menus as $menu):
                $is_container = isset($menu->children) && is_array($menu->children) && !empty($menu->children);
        ?>
                <?php if ($is_container): ?>
                    <!-- Container with submenu items -->
                    <li class="<?= isset($menu->has_active) && $menu->has_active ? 'active' : '' ?>">
                        <a href="#submenu-<?= $menu->id ?>" data-bs-toggle="collapse" class="sidebar-link dropdown-toggle <?= isset($menu->has_active) && $menu->has_active ? '' : 'collapsed' ?>">
                            <i class="fas <?= $menu->icon ?>"></i>
                            <span class="menu-text"><?= $menu->name ?></span>
                        </a>
                        <ul class="collapse list-unstyled <?= isset($menu->has_active) && $menu->has_active ? 'show' : '' ?>" id="submenu-<?= $menu->id ?>">
                            <?php foreach ($menu->children as $child): ?>
                                <li class="<?= isset($current_controller) && $current_controller == explode('/', $child->url)[0] &&
                                                (isset($current_method) ? $current_method == (isset(explode('/', $child->url)[1]) ? explode('/', $child->url)[1] : 'index') : true) ? 'active' : '' ?>">
                                    <a href="<?= base_url($child->url) ?>" class="sidebar-link">
                                        <i class="fas <?= $child->icon ?>"></i>
                                        <span class="menu-text"><?= $child->name ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
        <?php 
            endforeach;
        endif;
        ?>

        <!-- Logout (always shown) -->
        <li>
            <a href="<?= base_url('logout') ?>" class="sidebar-link">
                <i class="fas fa-sign-out-alt"></i>
                <span class="menu-text">Logout</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="theme-switcher">
            <a href="<?= base_url('admin/settings/set_theme/light') ?>" class="theme-option <?= is_theme_active('light') ? 'active' : '' ?>" title="Light Theme">
                <i class="fas fa-sun"></i>
            </a>
            <a href="<?= base_url('admin/settings/set_theme/dark') ?>" class="theme-option <?= is_theme_active('dark') ? 'active' : '' ?>" title="Dark Theme">
                <i class="fas fa-moon"></i>
            </a>
            <a href="<?= base_url('admin/settings/set_theme/system') ?>" class="theme-option <?= is_theme_active('system') ? 'active' : '' ?>" title="System Theme">
                <i class="fas fa-laptop"></i>
            </a>
        </div>
        <div class="version">
            <span>v1.0.0</span>
        </div>
    </div>
</nav>

<!-- Overlay for sidebar on mobile -->
<div class="overlay"></div>