<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Menu Model
 * Handles menu-related database operations
 */
class Menu_model extends MY_Model {
    
    // Database table
    protected $table = 'menus';
    
    // Fillable fields
    protected $fillable = ['parent_id', 'name', 'url', 'icon', 'order_position', 'is_active'];
    
    // Validation rules
    protected $rules = [
        'name' => 'trim|required|min_length[3]|max_length[100]',
        'url' => 'trim|required|min_length[1]|max_length[255]',
        'icon' => 'trim|required|min_length[2]|max_length[50]',
        'order_position' => 'trim|required|numeric',
        'is_active' => 'trim|required|in_list[0,1]'
    ];
    
    // Default values
    protected $defaults = [
        'is_active' => 1,
        'order_position' => 0
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Get all active menus organized in a tree structure
     * 
     * @return array Menu tree
     */
    public function get_menu_tree() {
        // Get all active menus
        $menus = $this->get_many_by(['is_active' => 1], ['order_by' => ['order_position' => 'ASC']]);
        
        // Organize menus into a tree structure
        $menu_tree = [];
        $menu_lookup = [];
        
        // First, create a lookup array
        foreach ($menus as $menu) {
            $menu_lookup[$menu->id] = $menu;
            $menu->children = [];
        }
        
        // Then, build the tree
        foreach ($menus as $menu) {
            if ($menu->parent_id === null) {
                // This is a root menu
                $menu_tree[] = $menu;
            } else {
                // This is a child menu
                if (isset($menu_lookup[$menu->parent_id])) {
                    $menu_lookup[$menu->parent_id]->children[] = $menu;
                }
            }
        }
        
        return $menu_tree;
    }
    
    /**
     * Get accessible menus for a specific role
     * 
     * @param string $role User role
     * @return array Accessible menus
     */
    public function get_accessible_menus($role) {
        // Get role menu permissions
        $this->db->select('menus.*, role_menu_permissions.can_view, role_menu_permissions.can_add, role_menu_permissions.can_edit, role_menu_permissions.can_delete');
        $this->db->from($this->table);
        $this->db->join('role_menu_permissions', 'role_menu_permissions.menu_id = menus.id');
        $this->db->where('role_menu_permissions.role', $role);
        $this->db->where('role_menu_permissions.can_view', 1);
        $this->db->where('menus.is_active', 1);
        $this->db->order_by('menus.order_position', 'ASC');
        
        // Execute query
        $query = $this->db->get();
        $menus = $query->result();
        
        // Organize menus into a tree structure
        $menu_tree = [];
        $menu_lookup = [];
        
        // First, create a lookup array
        foreach ($menus as $menu) {
            $menu_lookup[$menu->id] = $menu;
            $menu->children = [];
        }
        
        // Then, build the tree
        foreach ($menus as $menu) {
            if ($menu->parent_id === null) {
                // This is a root menu
                $menu_tree[] = $menu;
            } else {
                // This is a child menu
                if (isset($menu_lookup[$menu->parent_id])) {
                    $menu_lookup[$menu->parent_id]->children[] = $menu;
                }
            }
        }
        
        return $menu_tree;
    }
    
    /**
     * Check if a user has access to a menu URL
     * 
     * @param string $role User role
     * @param string $url Menu URL
     * @return bool Has access or not
     */
    public function check_menu_access($role, $url) {
        // Get menu by URL
        $menu = $this->get_by(['url' => $url]);
        
        // If menu doesn't exist, check if it's a submenu
        if (!$menu) {
            // Try to match partial URL
            $this->db->like('url', $url);
            $query = $this->db->get($this->table);
            $menu = $query->row();
            
            if (!$menu) {
                // Menu doesn't exist
                return false;
            }
        }
        
        // Check role permission
        $this->db->select('can_view');
        $this->db->from('role_menu_permissions');
        $this->db->where('role', $role);
        $this->db->where('menu_id', $menu->id);
        $query = $this->db->get();
        $permission = $query->row();
        
        // Return access status
        return $permission && $permission->can_view == 1;
    }
    
    /**
     * Get parent menus as dropdown options
     * 
     * @param bool $include_empty Whether to include an empty option
     * @param int|null $exclude_id Exclude a specific menu ID
     * @return array Parent menu options
     */
    public function get_parent_dropdown($include_empty = true, $exclude_id = null) {
        // Get parent menus
        $this->db->select('id, name');
        
        // Exclude specific menu ID if provided
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        // Get only parent menus (parent_id is NULL)
        $this->db->where('parent_id', null);
        $this->db->order_by('order_position', 'ASC');
        $query = $this->db->get($this->table);
        $menus = $query->result();
        
        // Initialize options
        $options = [];
        
        // Add empty option if requested
        if ($include_empty) {
            $options[''] = '-- None (Top Level Menu) --';
        }
        
        // Add menus to options
        foreach ($menus as $menu) {
            $options[$menu->id] = $menu->name;
        }
        
        return $options;
    }
    
    /**
     * Create a new menu and set permissions
     * 
     * @param array $menu_data Menu data
     * @param array $permissions Permission data
     * @return int|bool Menu ID on success, false on failure
     */
    public function create_menu_with_permissions($menu_data, $permissions) {
        // Start transaction
        $this->db->trans_start();
        
        // Insert menu
        $menu_id = $this->insert($menu_data);
        
        // Insert permissions for each role
        if ($menu_id) {
            $roles = ['admin', 'student'];
            
            foreach ($roles as $role) {
                $permission_data = [
                    'role' => $role,
                    'menu_id' => $menu_id,
                    'can_view' => isset($permissions[$role]['view']) ? 1 : 0,
                    'can_add' => isset($permissions[$role]['add']) ? 1 : 0,
                    'can_edit' => isset($permissions[$role]['edit']) ? 1 : 0,
                    'can_delete' => isset($permissions[$role]['delete']) ? 1 : 0
                ];
                
                $this->db->insert('role_menu_permissions', $permission_data);
            }
        }
        
        // Complete transaction
        $this->db->trans_complete();
        
        // Return menu ID on success
        if ($this->db->trans_status() === FALSE) {
            return false;
        }
        
        return $menu_id;
    }
    
    /**
     * Update menu and permissions
     * 
     * @param int $menu_id Menu ID
     * @param array $menu_data Menu data
     * @param array $permissions Permission data
     * @return bool Success or failure
     */
    public function update_menu_with_permissions($menu_id, $menu_data, $permissions) {
        // Start transaction
        $this->db->trans_start();
        
        // Update menu
        $this->update($menu_id, $menu_data);
        
        // Update permissions for each role
        $roles = ['admin', 'student'];
        
        foreach ($roles as $role) {
            $permission_data = [
                'can_view' => isset($permissions[$role]['view']) ? 1 : 0,
                'can_add' => isset($permissions[$role]['add']) ? 1 : 0,
                'can_edit' => isset($permissions[$role]['edit']) ? 1 : 0,
                'can_delete' => isset($permissions[$role]['delete']) ? 1 : 0
            ];
            
            $this->db->where('role', $role);
            $this->db->where('menu_id', $menu_id);
            $this->db->update('role_menu_permissions', $permission_data);
        }
        
        // Complete transaction
        $this->db->trans_complete();
        
        // Return success or failure
        return ($this->db->trans_status() !== FALSE);
    }
    
    /**
     * Delete menu and permissions
     * 
     * @param int $menu_id Menu ID
     * @return bool Success or failure
     */
    public function delete_menu_with_permissions($menu_id) {
        // Start transaction
        $this->db->trans_start();
        
        // Delete permissions
        $this->db->where('menu_id', $menu_id);
        $this->db->delete('role_menu_permissions');
        
        // Delete menu
        $this->delete($menu_id);
        
        // Complete transaction
        $this->db->trans_complete();
        
        // Return success or failure
        return ($this->db->trans_status() !== FALSE);
    }
    
    /**
     * Get menu with permissions
     * 
     * @param int $menu_id Menu ID
     * @return object|null Menu object with permissions
     */
    public function get_menu_with_permissions($menu_id) {
        // Get menu
        $menu = $this->get($menu_id);
        
        if (!$menu) {
            return null;
        }
        
        // Get permissions
        $this->db->select('role, can_view, can_add, can_edit, can_delete');
        $this->db->from('role_menu_permissions');
        $this->db->where('menu_id', $menu_id);
        $query = $this->db->get();
        $permissions = $query->result();
        
        // Add permissions to menu object
        $menu->permissions = [];
        
        foreach ($permissions as $permission) {
            $menu->permissions[$permission->role] = [
                'view' => $permission->can_view,
                'add' => $permission->can_add,
                'edit' => $permission->can_edit,
                'delete' => $permission->can_delete
            ];
        }
        
        return $menu;
    }
    
    /**
     * Get menus with search filters
     * 
     * @param array $filters Search filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Menus
     */
    public function get_menus_with_filters($filters = [], $limit = 10, $offset = 0) {
        // Build query
        $this->db->select('menus.*, parent.name as parent_name');
        $this->db->from($this->table);
        $this->db->join('menus as parent', 'parent.id = menus.parent_id', 'left');
        
        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('menus.name', $filters['search']);
            $this->db->or_like('menus.url', $filters['search']);
            $this->db->group_end();
        }
        
        if (isset($filters['parent_id']) && $filters['parent_id'] !== '') {
            if ($filters['parent_id'] === 'null') {
                $this->db->where('menus.parent_id IS NULL');
            } else {
                $this->db->where('menus.parent_id', $filters['parent_id']);
            }
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('menus.is_active', $filters['is_active']);
        }
        
        // Order by
        $this->db->order_by('menus.order_position', 'ASC');
        
        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        // Execute query
        $query = $this->db->get();
        
        // Return results
        return $query->result();
    }
    
    /**
     * Count menus with search filters
     * 
     * @param array $filters Search filters
     * @return int Count
     */
    public function count_menus_with_filters($filters = []) {
        // Build query
        $this->db->select('menus.id');
        $this->db->from($this->table);
        $this->db->join('menus as parent', 'parent.id = menus.parent_id', 'left');
        
        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('menus.name', $filters['search']);
            $this->db->or_like('menus.url', $filters['search']);
            $this->db->group_end();
        }
        
        if (isset($filters['parent_id']) && $filters['parent_id'] !== '') {
            if ($filters['parent_id'] === 'null') {
                $this->db->where('menus.parent_id IS NULL');
            } else {
                $this->db->where('menus.parent_id', $filters['parent_id']);
            }
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('menus.is_active', $filters['is_active']);
        }
        
        // Count results
        return $this->db->count_all_results();
    }
}