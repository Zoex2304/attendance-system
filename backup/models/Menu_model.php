<?php
// Location: application/models/Menu_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu Model
 * Handles menu-related database operations
 */
class Menu_model extends MY_Model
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
        'is_active',
        'has_children'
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
        'order_position' => 0,
        'has_children' => 0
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

    public function get_independent_menus()
    {
        // Select necessary fields
        $this->db->select('m.*, a.name as area_name');

        // From the 'menus' table
        $this->db->from('menus m');

        // Left join with the 'menu_areas' table to get the area name
        $this->db->join('menu_areas a', 'a.id = m.area_id', 'left');

        // Filter menus where container_id is NULL and only active menus
        $this->db->where('m.container_id IS NULL');
        $this->db->where('m.is_active', 1);

        // Order by the 'order_position'
        $this->db->order_by('m.order_position', 'ASC');

        // Get the results
        $independent_menus = $this->db->get()->result();

        return $independent_menus;
    }

    /**
     * Get accessible menus for a specific role
     * 
     * @param string $role User role
     * @return array Accessible menus
     */
    public function get_accessible_menus($role)
    {
        // Get containers with permissions for this role
        $this->db->select('c.*, a.name as area_name, a.prefix as area_prefix');
        $this->db->from('menu_containers c');
        $this->db->join('menu_areas a', 'a.id = c.area_id', 'left');
        $this->db->where('c.is_active', 1);
        $this->db->order_by('c.order_position', 'ASC');
        $containers = $this->db->get()->result();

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

        // Organize menus into a tree structure with containers
        $menu_tree = [];
        $container_lookup = [];

        // Setup containers
        foreach ($containers as $container) {
            $container->children = [];
            $container_lookup[$container->id] = $container;
        }

        // Assign menus to containers
        foreach ($menus as $menu) {
            if ($menu->container_id !== null && isset($container_lookup[$menu->container_id])) {
                $container_lookup[$menu->container_id]->children[] = $menu;
                if (!in_array($container_lookup[$menu->container_id], $menu_tree)) {
                    $menu_tree[] = $container_lookup[$menu->container_id];
                }
            } else {
                // Menus without container go directly to tree
                $menu_tree[] = $menu;
            }
        }

        usort($menu_tree, function ($a, $b) {
            return $a->order_position <=> $b->order_position;
        });
        // ✅ Sort children by order_position inside each container
        foreach ($container_lookup as $container) {
            if (!empty($container->children)) {
                usort($container->children, function ($a, $b) {
                    return $a->order_position <=> $b->order_position;
                });
            }
        }

        log_message('debug', 'menu_tree: ' . json_encode($menu_tree));

        return $menu_tree;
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
     * Create a new menu and set permissions
     * 
     * @param array $menu_data Menu data
     * @param array $permissions Permission data
     * @return int|bool Menu ID on success, false on failure
     */
    public function create_menu_with_permissions($menu_data, $permissions)
    {
        // Start transaction
        $this->db->trans_start();

        // Insert menu
        $this->db->insert('menus', $menu_data);

        // Get the ID of the just inserted record
        $menu_id = $this->db->insert_id();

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

        $success = true;
        for ($i = 0; $i < count($ids); $i++) {
            $data = ['order_position' => $positions[$i]];

            // If container IDs are provided, update the container assignment
            if (is_array($container_ids) && isset($container_ids[$i])) {
                $data['container_id'] = $container_ids[$i] ?: null;
            }

            $updated = $this->update($ids[$i], $data);
            if (!$updated) {
                $success = false;
            }
        }

        return $success;
    }
}
