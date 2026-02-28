 <!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\partials\admin_sidebar.php -->

 <nav id="sidebar" class="<?= $this->session->userdata('sidebar_collapsed') ? 'collapsed' : '' ?>">
     <div class="sidebar-header">
         <div class="logo-container">
             <img src="<?= base_url('assets/images/logo.svg') ?>" alt="Logo" class="logo">
             <span class="logo-text"><?= env('APP_NAME', 'Attendance System') ?></span>
         </div>
         <div class="sidebar-toggle d-none d-md-block">
             <button type="button" id="sidebarCollapse" class="btn btn-sidebar-toggle">
                 <i class="fas fa-bars"></i>
             </button>
         </div>
     </div>

     <div class="user-profile">
         <div class="user-profile-image">
             <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="User" class="rounded-circle">
         </div>
         <div class="user-profile-info">
             <h6 class="user-name"><?= $user->details->full_name ?? 'Admin User' ?></h6>
             <p class="user-role"><?= ucfirst($user->role ?? 'Admin') ?></p>
         </div>
     </div>

     <ul class="list-unstyled components">
         <?php if (isset($menus) && !empty($menus)): ?>
             <?php foreach ($menus as $menu): ?>
                 <?php if (empty($menu->children)): ?>
                     <!-- Single menu item without children -->
                     <li class="<?= $current_controller == explode('/', $menu->url)[0] ? 'active' : '' ?>">
                         <a href="<?= base_url($menu->url) ?>" class="sidebar-link">
                             <i class="fas <?= $menu->icon ?>"></i>
                             <span class="menu-text"><?= $menu->name ?></span>
                         </a>
                     </li>
                 <?php else: ?>
                     <!-- Menu item with submenu -->
                     <li class="<?= $current_controller == explode('/', $menu->url)[0] ? 'active' : '' ?>">
                         <a href="#submenu-<?= $menu->id ?>" data-bs-toggle="collapse" class="sidebar-link dropdown-toggle <?= $current_controller == explode('/', $menu->url)[0] ? '' : 'collapsed' ?>">
                             <i class="fas <?= $menu->icon ?>"></i>
                             <span class="menu-text"><?= $menu->name ?></span>
                         </a>
                         <ul class="collapse list-unstyled <?= $current_controller == explode('/', $menu->url)[0] ? 'show' : '' ?>" id="submenu-<?= $menu->id ?>">
                             <?php foreach ($menu->children as $child): ?>
                                 <li class="<?= $current_controller == explode('/', $child->url)[0] && $current_method == explode('/', $child->url)[1] ? 'active' : '' ?>">
                                     <a href="<?= base_url($child->url) ?>" class="sidebar-link">
                                         <i class="fas <?= $child->icon ?>"></i>
                                         <span class="menu-text"><?= $child->name ?></span>
                                     </a>
                                 </li>
                             <?php endforeach; ?>
                         </ul>
                     </li>
                 <?php endif; ?>
             <?php endforeach; ?>
         
         <?php endif; ?>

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