<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu Model
 * Handles menu-related database operations with enhanced functionality
 */
class Menu_model extends CI_Model
{
    // Database table
    protected $table = 'menus';

    // Fillable fields
    protected $fillable = [
        'name',
        'url',
        'icon',
        'container_id',
        'area_id',
        'order_position',
        'is_active'
    ];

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
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get all active menus organized in a tree structure
     * 
     * @return array Menu tree
     */
    public function get_menu_tree()
    {
        // Get all active menu containers
        $this->db->select('c.*, a.name as area_name, a.prefix as area_prefix');
        $this->db->from('menu_containers c');
        $this->db->join('menu_areas a', 'a.id = c.area_id', 'left');
        $this->db->where('c.is_active', 1);
        $this->db->order_by('c.order_position', 'ASC');
        $containers = $this->db->get()->result();

        $this->db->select('m.*, a.name as area_name');
        $this->db->from('menus m');
        $this->db->join('menu_areas a', 'a.id = m.area_id', 'left');
        $this->db->where('m.container_id IS NULL');
        $this->db->where('m.is_active', 1);
        $this->db->order_by('m.order_position', 'ASC');
        $independent_menus = $this->db->get()->result();

        foreach ($containers as $container) {
            $this->db->select('*');
            $this->db->from('menus');
            $this->db->where('container_id', $container->id);
            $this->db->where('is_active', 1);
            $this->db->order_by('order_position', 'ASC');
            $container->children = $this->db->get()->result();
        }

        // Get all active menus
        $menu_tree = array_merge($containers, $independent_menus);

        return $menu_tree;
    }

    /**
     * Get all accessible menus for a role (enhanced version)
     * 
     * @param string $role User role
     * @return array
     */
    public function get_accessible_menus($role = 'admin')
    {
        // Get containers first
        $containers = $this->get_accessible_containers($role);

        // Get independent menu items (not in containers)
        $independent_menus = $this->get_accessible_independent_menus($role);

        // Combine containers and independent menus
        $menus = array_merge($containers, $independent_menus);

        // Sort by order position
        usort($menus, function ($a, $b) {
            return $a->order_position - $b->order_position;
        });

        return $menus;
    }

    /**
     * Get accessible containers with their menu items
     * 
     * @param string $role User role
     * @return array
     */
    public function get_accessible_containers($role = 'admin')
    {
        // Query to get containers with permission to view for the role
        $query = "
            SELECT c.*, a.name as area_name, a.prefix as area_prefix
            FROM menu_containers c
            JOIN role_container_permissions p ON c.id = p.container_id
            LEFT JOIN menu_areas a ON a.id = c.area_id
            WHERE c.is_active = 1
            AND p.role = ?
            AND p.can_view = 1
            ORDER BY c.order_position ASC
        ";

        $containers = $this->db->query($query, [$role])->result();

        // Get menu items for each container
        foreach ($containers as &$container) {
            $menu_items = $this->get_menu_items_for_container($container->id, $role);

            // Only include container if it has at least one accessible menu item
            if (!empty($menu_items)) {
                $container->children = $menu_items;
                $container->has_active = $this->check_if_container_has_active($container->children);
            }
        }

        // Filter out containers with no accessible menu items
        $containers = array_filter($containers, function ($container) {
            return isset($container->children) && !empty($container->children);
        });

        return $containers;
    }

    /**
     * Get accessible independent menu items (not in containers)
     * 
     * @param string $role User role
     * @return array
     */
    public function get_accessible_independent_menus($role = 'admin')
    {
        // Query to get menu items not in containers
        $query = "
            SELECT m.*, a.name as area_name
            FROM menus m
            JOIN role_menu_permissions p ON m.id = p.menu_id
            LEFT JOIN menu_areas a ON a.id = m.area_id
            WHERE m.container_id IS NULL
            AND m.is_active = 1
            AND p.role = ?
            AND p.can_view = 1
            ORDER BY m.order_position ASC
        ";

        return $this->db->query($query, [$role])->result();
    }

    /**
     * Get menu items for a container with permission check
     * 
     * @param int $container_id Container ID
     * @param string $role User role
     * @return array
     */
    public function get_menu_items_for_container($container_id, $role = 'admin')
    {
        // Query to get menu items in container with permission to view
        $query = "
            SELECT m.*, a.name as area_name
            FROM menus m
            JOIN role_menu_permissions p ON m.id = p.menu_id
            LEFT JOIN menu_areas a ON a.id = m.area_id
            WHERE m.container_id = ?
            AND m.is_active = 1
            AND p.role = ?
            AND p.can_view = 1
            ORDER BY m.order_position ASC
        ";

        return $this->db->query($query, [$container_id, $role])->result();
    }

    /**
     * Check if container has an active menu item
     * 
     * @param array $menu_items Menu items
     * @return bool
     */
    public function check_if_container_has_active($menu_items)
    {
        $current_controller = $this->router->fetch_class();
        $current_method = $this->router->fetch_method();

        foreach ($menu_items as $item) {
            $url_parts = explode('/', $item->url);
            $item_controller = $url_parts[0];
            $item_method = isset($url_parts[1]) ? $url_parts[1] : 'index';

            if ($current_controller == $item_controller && ($current_method == $item_method || $current_method == 'index')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get independent menus (not in containers)
     * 
     * @return array
     */
    public function get_independent_menus()
    {
        $this->db->select('m.*, a.name as area_name');
        $this->db->from('menus m');
        $this->db->join('menu_areas a', 'a.id = m.area_id', 'left');
        $this->db->where('m.container_id IS NULL');
        $this->db->where('m.is_active', 1);
        $this->db->order_by('m.order_position', 'ASC');
        return $this->db->get()->result();
    }

    /**
     * Check if a user has access to a menu URL
     * 
     * @param string $role User role
     * @param string $url Menu URL
     * @return bool Has access or not
     */
    public function check_menu_access($role, $url)
    {
        // Log URL being checked
        log_message('debug', 'Checking menu access - Role: ' . $role . ', URL: ' . $url);

        // Check with adding role prefix to URL
        $prefix_url = $role . '/' . $url;
        log_message('debug', 'Also checking with prefix: ' . $prefix_url);

        // Find menu with matching URL (with or without prefix)
        $this->db->select('id');
        $this->db->from($this->table);
        $this->db->where("(url = '{$url}' OR url = '{$prefix_url}')");
        $this->db->where('is_active', 1);

        $query = $this->db->get();
        log_message('debug', 'Menu query: ' . $this->db->last_query());

        // If no menu matches
        if ($query->num_rows() === 0) {
            // Try with LIKE
            $this->db->select('id');
            $this->db->from($this->table);
            $this->db->where('is_active', 1);
            $this->db->group_start();
            $this->db->like('url', $url);
            $this->db->or_like('url', $prefix_url);
            $this->db->group_end();

            $query = $this->db->get();
            log_message('debug', 'Menu LIKE query: ' . $this->db->last_query());
        }

        // If still no menu matches
        if ($query->num_rows() === 0) {
            log_message('debug', 'No menu found for URL: ' . $url . ' or ' . $prefix_url);
            return false;
        }

        // Get all matching menu IDs
        $menu_ids = [];
        foreach ($query->result() as $row) {
            $menu_ids[] = $row->id;
        }

        // Check permission for all matching menus
        $this->db->select('can_view');
        $this->db->from('role_menu_permissions');
        $this->db->where('role', $role);
        $this->db->where_in('menu_id', $menu_ids);

        $query = $this->db->get();
        log_message('debug', 'Permission query: ' . $this->db->last_query());

        // If no permission found
        if ($query->num_rows() === 0) {
            log_message('debug', 'No permissions found for menus: ' . implode(', ', $menu_ids));
            return false;
        }

        // Check if any permission grants access
        foreach ($query->result() as $permission) {
            if ($permission->can_view == 1) {
                log_message('debug', 'Access granted: can_view = 1');
                return true;
            }
        }

        log_message('debug', 'Access denied: no permission with can_view = 1');
        return false;
    }

    /**
     * Get parent menus as dropdown options
     * 
     * @param bool $include_empty Whether to include an empty option
     * @param int|null $exclude_id Exclude a specific menu ID
     * @return array Parent menu options
     */
    public function get_parent_dropdown($include_empty = true, $exclude_id = null)
    {
        // Get parent menus
        $this->db->select('id, name');

        // Exclude specific menu ID if provided
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }

        // Only include active menus
        $this->db->where('is_active', 1);

        // Only include items without a container assigned
        $this->db->where('container_id IS NULL');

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
     * Get the next available order position
     * 
     * @param int|null $container_id Container ID or null for independent menus
     * @return int Next order position
     */
    public function get_next_order_position($container_id = null)
    {
        $this->db->select_max('order_position');

        if ($container_id === null) {
            $this->db->where('container_id IS NULL');
        } else {
            $this->db->where('container_id', $container_id);
        }

        $query = $this->db->get($this->table);
        $max_order = $query->row()->order_position;

        return ($max_order !== null) ? $max_order + 1 : 0;
    }

    /**
     * Create a new menu and set permissions based on area
     * 
     * @param array $menu_data Menu data
     * @param array $permissions Permission data (optional - will be auto-generated if not provided)
     * @return int|bool Menu ID on success, false on failure
     */
    public function create_menu_with_permissions($menu_data, $permissions = null)
    {
        // Start transaction
        $this->db->trans_start();

        // Set next order position if not specified
        if (!isset($menu_data['order_position']) || $menu_data['order_position'] === '') {
            $menu_data['order_position'] = $this->get_next_order_position($menu_data['container_id'] ?? null);
        }

        // Insert menu
        $this->db->insert('menus', $menu_data);

        // Get the ID of the just inserted record
        $menu_id = $this->db->insert_id();

        // If permissions not explicitly provided, auto-generate based on area
        if ($permissions === null && $menu_id) {
            $permissions = $this->generate_permissions_from_area($menu_data['area_id'] ?? null);
        }

        // Insert permissions for each role
        if ($menu_id) {
            foreach ($permissions as $role => $perms) {
                $permission_data = [
                    'role' => $role,
                    'menu_id' => $menu_id,
                    'can_view' => isset($perms['view']) && $perms['view'] ? 1 : 0,
                    'can_add' => isset($perms['add']) && $perms['add'] ? 1 : 0,
                    'can_edit' => isset($perms['edit']) && $perms['edit'] ? 1 : 0,
                    'can_delete' => isset($perms['delete']) && $perms['delete'] ? 1 : 0
                ];

                $this->db->insert('role_menu_permissions', $permission_data);
            }
        }

        // Complete transaction
        $this->db->trans_complete();
        return ($this->db->trans_status() !== FALSE) ? $menu_id : false;
    }

    /**
     * Generate permissions automatically based on area
     * 
     * @param int|null $area_id Area ID
     * @return array Generated permissions
     */
    private function generate_permissions_from_area($area_id)
    {
        $permissions = [
            'admin' => ['view' => false, 'add' => false, 'edit' => false, 'delete' => false],
            'teacher' => ['view' => false, 'add' => false, 'edit' => false, 'delete' => false],
            'student' => ['view' => false, 'add' => false, 'edit' => false, 'delete' => false]
        ];

        if ($area_id) {
            // Get area info
            $this->db->select('name, prefix');
            $this->db->from('menu_areas');
            $this->db->where('id', $area_id);
            $area = $this->db->get()->row();

            if ($area) {
                $area_name = strtolower($area->name);
                $area_prefix = strtolower($area->prefix);

                // Set permissions based on area name/prefix
                if (strpos($area_name, 'admin') !== false || strpos($area_prefix, 'admin') !== false) {
                    $permissions['admin'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                } elseif (strpos($area_name, 'teacher') !== false || strpos($area_prefix, 'teacher') !== false) {
                    $permissions['teacher'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                    $permissions['admin'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                } elseif (strpos($area_name, 'student') !== false || strpos($area_prefix, 'student') !== false) {
                    $permissions['student'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                    $permissions['admin'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                } else {
                    // Default to admin only for unknown areas
                    $permissions['admin'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
                }
            }
        } else {
            // No area specified, default to admin only
            $permissions['admin'] = ['view' => true, 'add' => true, 'edit' => true, 'delete' => true];
        }

        return $permissions;
    }

    /**
     * Update menu and permissions
     * 
     * @param int $menu_id Menu ID
     * @param array $menu_data Menu data
     * @param array $permissions Permission data
     * @return bool Success or failure
     */
    public function update_menu_with_permissions($menu_id, $menu_data, $permissions)
    {
        // Start transaction
        $this->db->trans_start();

        // Update menu
        $this->update($menu_id, $menu_data);

        // Update permissions for each role
        $roles = ['admin', 'student', 'teacher'];

        foreach ($roles as $role) {
            $permission_data = [
                'can_view' => isset($permissions[$role]['view']) ? 1 : 0,
                'can_add' => isset($permissions[$role]['add']) ? 1 : 0,
                'can_edit' => isset($permissions[$role]['edit']) ? 1 : 0,
                'can_delete' => isset($permissions[$role]['delete']) ? 1 : 0
            ];

            // Check if permission entry exists
            $this->db->where('role', $role);
            $this->db->where('menu_id', $menu_id);
            $exists = $this->db->count_all_results('role_menu_permissions') > 0;

            if ($exists) {
                // Update existing permission
                $this->db->where('role', $role);
                $this->db->where('menu_id', $menu_id);
                $this->db->update('role_menu_permissions', $permission_data);
            } else {
                // Insert new permission
                $permission_data['role'] = $role;
                $permission_data['menu_id'] = $menu_id;
                $this->db->insert('role_menu_permissions', $permission_data);
            }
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
    public function delete_menu_with_permissions($menu_id)
    {
        // Start transaction
        $this->db->trans_start();

        // Delete permissions
        $this->db->where('menu_id', $menu_id);
        $this->db->delete('role_menu_permissions');

        // Delete menu
        $this->db->where('id', $menu_id);
        $this->db->delete('menus');

        // After deletion, reorder the remaining items
        $this->reorder_after_deletion();

        // Complete transaction
        $this->db->trans_complete();

        // Return success or failure
        return ($this->db->trans_status() !== FALSE);
    }

    /**
     * Reorder menu items after deletion
     */
    private function reorder_after_deletion()
    {
        // Get all containers
        $this->db->select('id');
        $this->db->from('menu_containers');
        $containers = $this->db->get()->result();

        // Reorder independent menus
        $this->reorder_items(null);

        // Reorder items in each container
        foreach ($containers as $container) {
            $this->reorder_items($container->id);
        }
    }

    /**
     * Reorder items in a specific container or independent menus
     * 
     * @param int|null $container_id Container ID or null for independent menus
     */
    private function reorder_items($container_id = null)
    {
        // Get items in order
        $this->db->select('id');

        if ($container_id === null) {
            $this->db->where('container_id IS NULL');
        } else {
            $this->db->where('container_id', $container_id);
        }

        $this->db->order_by('order_position', 'ASC');
        $items = $this->db->get($this->table)->result();

        // Reorder items
        $position = 0;
        foreach ($items as $item) {
            $this->db->where('id', $item->id);
            $this->db->update($this->table, ['order_position' => $position]);
            $position++;
        }
    }

    /**
     * Get menu with permissions
     * 
     * @param int $menu_id Menu ID
     * @return object|null Menu object with permissions
     */
    public function get_menu_with_permissions($menu_id)
    {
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
        $menu->permissions = [
            'admin' => ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0],
            'student' => ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0],
            'teacher' => ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0]
        ];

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
     * Get a single menu item
     * 
     * @param int $id Menu ID
     * @return object|null
     */
    public function get($id)
    {
        $this->db->where('id', $id);
        $query = $this->db->get($this->table);
        return $query->row();
    }

    /**
     * Get permissions for a role
     * 
     * @param int $menu_id Menu ID
     * @param string $role Role name
     * @return array
     */
    public function get_permissions_for_role($menu_id, $role)
    {
        $this->db->where('menu_id', $menu_id);
        $this->db->where('role', $role);
        $query = $this->db->get('role_menu_permissions');

        if ($query->num_rows() > 0) {
            $permission = $query->row();
            return [
                'view' => (bool) $permission->can_view,
                'add' => (bool) $permission->can_add,
                'edit' => (bool) $permission->can_edit,
                'delete' => (bool) $permission->can_delete
            ];
        }

        return [
            'view' => false,
            'add' => false,
            'edit' => false,
            'delete' => false
        ];
    }

    /**
     * Get menus with search filters
     * 
     * @param array $filters Search filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Menus
     */
    public function get_menus_with_filters($filters = [], $limit = null, $offset = null)
    {
        // Build query
        $this->db->select('menus.*, container.name as container_name, area.name as area_name, area.icon as area_icon, area.prefix as area_prefix');
        $this->db->from($this->table);
        $this->db->join('menu_containers as container', 'container.id = menus.container_id', 'left');
        $this->db->join('menu_areas as area', 'area.id = menus.area_id', 'left');

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('menus.name', $filters['search']);
            $this->db->or_like('menus.url', $filters['search']);
            $this->db->group_end();
        }

        if (isset($filters['container_id']) && $filters['container_id'] !== '') {
            if ($filters['container_id'] === 'null') {
                $this->db->where('menus.container_id IS NULL');
            } else {
                $this->db->where('menus.container_id', $filters['container_id']);
            }
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('menus.is_active', $filters['is_active']);
        }

        if (isset($filters['area_id']) && $filters['area_id'] !== '') {
            $this->db->where('menus.area_id', $filters['area_id']);
        }

        // Order results
        $this->db->order_by('menus.container_id', 'asc');
        $this->db->order_by('menus.order_position', 'asc');

        // Pagination
        if ($limit !== null) {
            $this->db->limit($limit, $offset);
        }

        // Execute
        return $this->db->get()->result();
    }

    /**
     * Count menus with search filters
     * 
     * @param array $filters Search filters
     * @return int Count
     */
    public function count_menus_with_filters($filters = [])
    {
        // Build query
        $this->db->select('menus.id');
        $this->db->from($this->table);
        $this->db->join('menu_containers as container', 'container.id = menus.container_id', 'left');
        $this->db->join('menu_areas as area', 'area.id = menus.area_id', 'left');

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('menus.name', $filters['search']);
            $this->db->or_like('menus.url', $filters['search']);
            $this->db->group_end();
        }

        if (isset($filters['container_id']) && $filters['container_id'] !== '') {
            if ($filters['container_id'] === 'null') {
                $this->db->where('menus.container_id IS NULL');
            } else {
                $this->db->where('menus.container_id', $filters['container_id']);
            }
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('menus.is_active', $filters['is_active']);
        }

        if (isset($filters['area_id']) && $filters['area_id'] !== '') {
            $this->db->where('menus.area_id', $filters['area_id']);
        }

        // Count results
        return $this->db->count_all_results();
    }

    /**
     * Update positions of multiple menu items
     * 
     * @param array $ids Menu IDs
     * @param array $positions Menu positions
     * @param array $container_ids Container IDs (optional)
     * @return bool Success or failure
     */
    public function update_positions($ids, $positions, $container_ids = null)
    {
        if (!is_array($ids) || !is_array($positions) || count($ids) !== count($positions)) {
            return false;
        }

        // If container_ids is provided, it must match the count of menu_ids
        if ($container_ids !== null && count($container_ids) !== count($ids)) {
            return false;
        }

        $this->db->trans_start();

        foreach ($ids as $index => $id) {
            $data = ['order_position' => $positions[$index]];

            // Update container assignment if provided
            if ($container_ids !== null) {
                $container_id = $container_ids[$index];
                // Empty string or 'null' means no container (independent menu item)
                $data['container_id'] = (empty($container_id) || $container_id === 'null') ? null : $container_id;
            }

            $this->db->where('id', $id);
            $this->db->update($this->table, $data);
        }

        $this->db->trans_complete();

        return $this->db->trans_status() !== FALSE;
    }

    /**
     * Update menu item
     * 
     * @param int $menu_id Menu ID
     * @param array $data Menu data
     * @return bool
     */
    public function update($menu_id, $data)
    {
        $this->db->where('id', $menu_id);
        return $this->db->update($this->table, $data);
    }
}