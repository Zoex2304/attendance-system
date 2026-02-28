<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Fix.php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fix extends CI_Controller {
    
    public function permissions() {
        // Cek menu student dashboard
        $this->db->where('url', 'student/dashboard');
        $query = $this->db->get('menus');
        
        if ($query->num_rows() === 0) {
            // Buat menu baru
            $menu_data = [
                'name' => 'Dashboard',
                'url' => 'student/dashboard',
                'icon' => 'fas fa-tachometer-alt',
                'order_position' => 1,
                'is_active' => 1
            ];
            
            $this->db->insert('menus', $menu_data);
            $menu_id = $this->db->insert_id();
        } else {
            $menu_id = $query->row()->id;
        }
        
        // Set izin student
        $this->db->where('role', 'student');
        $this->db->where('menu_id', $menu_id);
        $perm_query = $this->db->get('role_menu_permissions');
        
        if ($perm_query->num_rows() === 0) {
            // Buat izin baru
            $perm_data = [
                'role' => 'student',
                'menu_id' => $menu_id,
                'can_view' => 1,
                'can_add' => 0,
                'can_edit' => 0,
                'can_delete' => 0
            ];
            
            $this->db->insert('role_menu_permissions', $perm_data);
        } else {
            // Update izin
            $this->db->where('role', 'student');
            $this->db->where('menu_id', $menu_id);
            $this->db->update('role_menu_permissions', ['can_view' => 1]);
        }
        
        echo "Permissions fixed. <a href='".base_url('student/dashboard')."'>Go to dashboard</a>";
    }
}