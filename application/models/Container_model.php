<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Container Model
 * Handles database operations for menu containers
 */
class Container_model extends CI_Model
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Menu_model');
    }

    /**
     * Get all containers
     * 
     * @return array
     */
    public function get_all()
    {
        $this->db->order_by('order_position', 'ASC');
        $query = $this->db->get('menu_containers');
        return $query->result();
    }

    /**
     * Get single container by ID
     * 
     * @param int $id Container ID
     * @return object|null
     */
    public function get($id)
    {
        $this->db->where('id', $id);
        $query = $this->db->get('menu_containers');
        return $query->row();
    }

    /**
     * Get container with permissions
     * 
     * @param int $id Container ID
     * @return object|null
     */
    public function get_with_permissions($id)
    {
        // Get container
        $container = $this->get($id);
        
        if (!$container) {
            return null;
        }
        
        // Get menu items in this container
        $this->db->where('container_id', $id);
        $this->db->order_by('order_position', 'ASC');
        $query = $this->db->get('menus');
        $container->menu_items = $query->result();
        
        // Get permissions
        $container->permissions = [
            'admin' => $this->get_permissions_for_role($id, 'admin'),
            'student' => $this->get_permissions_for_role($id, 'student'),
            'teacher' => $this->get_permissions_for_role($id, 'teacher')
        ];
        
        return $container;
    }

    /**
     * Get permissions for a specific role
     * 
     * @param int $container_id Container ID
     * @param string $role Role name (admin, student, teacher)
     * @return array
     */
    public function get_permissions_for_role($container_id, $role)
    {
        $this->db->where('container_id', $container_id);
        $this->db->where('role', $role);
        $query = $this->db->get('role_container_permissions');
        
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
     * Create a new container with permissions
     * 
     * @param array $data Container data
     * @param array $permissions Permissions data
     * @return int|bool
     */
    public function create_with_permissions($data, $permissions)
    {
        // Determine order position if not provided
        if (!isset($data['order_position'])) {
            $this->db->select_max('order_position');
            $query = $this->db->get('menu_containers');
            $result = $query->row();
            $data['order_position'] = ($result->order_position ?: 0) + 1;
        }
        
        // Insert container
        $this->db->insert('menu_containers', $data);
        $container_id = $this->db->insert_id();
        
        if (!$container_id) {
            return false;
        }
        
        // Insert permissions
        foreach ($permissions as $role => $perms) {
            $permission_data = [
                'container_id' => $container_id,
                'role' => $role,
                'can_view' => $perms['view'] ? 1 : 0,
                'can_add' => $perms['add'] ? 1 : 0,
                'can_edit' => $perms['edit'] ? 1 : 0,
                'can_delete' => $perms['delete'] ? 1 : 0
            ];
            
            $this->db->insert('role_container_permissions', $permission_data);
        }
        
        return $container_id;
    }

    /**
     * Update container with permissions
     * 
     * @param int $container_id Container ID
     * @param array $data Container data
     * @param array $permissions Permissions data
     * @return bool
     */
    public function update_with_permissions($container_id, $data, $permissions)
    {
        // Update container
        $this->db->where('id', $container_id);
        $updated = $this->db->update('menu_containers', $data);
        
        if (!$updated) {
            return false;
        }
        
        // Update permissions
        foreach ($permissions as $role => $perms) {
            $permission_data = [
                'can_view' => $perms['view'] ? 1 : 0,
                'can_add' => $perms['add'] ? 1 : 0,
                'can_edit' => $perms['edit'] ? 1 : 0,
                'can_delete' => $perms['delete'] ? 1 : 0
            ];
            
            // Check if permission exists
            $this->db->where('container_id', $container_id);
            $this->db->where('role', $role);
            $query = $this->db->get('role_container_permissions');
            
            if ($query->num_rows() > 0) {
                // Update existing permission
                $this->db->where('container_id', $container_id);
                $this->db->where('role', $role);
                $this->db->update('role_container_permissions', $permission_data);
            } else {
                // Insert new permission
                $permission_data['container_id'] = $container_id;
                $permission_data['role'] = $role;
                $this->db->insert('role_container_permissions', $permission_data);
            }
        }
        
        return true;
    }

    /**
     * Delete container with permissions
     * 
     * @param int $container_id Container ID
     * @return bool
     */
    public function delete_with_permissions($container_id)
    {
        // Start transaction
        $this->db->trans_start();
        
        // Unassign menu items (set container_id to NULL)
        $this->db->set('container_id', null);
        $this->db->where('container_id', $container_id);
        $this->db->update('menus');
        
        // Delete permissions
        $this->db->where('container_id', $container_id);
        $this->db->delete('role_container_permissions');
        
        // Delete container
        $this->db->where('id', $container_id);
        $this->db->delete('menu_containers');
        
        // Complete transaction
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }

    /**
     * Get containers with menu items (for menu management view)
     * 
     * @param array $filters Filter parameters
     * @param int $limit Limit results
     * @param int $offset Offset results
     * @return array
     */
    public function get_with_menu_items($filters = [], $limit = null, $offset = null)
    {
        // Apply filters
        if (isset($filters['search']) && !empty($filters['search'])) {
            $this->db->group_start();
            $this->db->like('menu_containers.name', $filters['search']);
            $this->db->group_end();
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('menu_containers.is_active', $filters['is_active']);
        }
        
        if (isset($filters['area_id']) && $filters['area_id'] !== '') {
            $this->db->where('menu_containers.area_id', $filters['area_id']);
        }
        
        // Get containers
        $this->db->select('menu_containers.*, menu_areas.name as area_name');
        $this->db->from('menu_containers');
        $this->db->join('menu_areas', 'menu_areas.id = menu_containers.area_id', 'left');
        $this->db->order_by('menu_containers.order_position', 'ASC');
        
        if ($limit !== null) {
            $this->db->limit($limit, $offset);
        }
        
        $query = $this->db->get();
        $containers = $query->result();
        
        // Get menu items for each container
        foreach ($containers as &$container) {
            $this->db->select('menus.*');
            $this->db->from('menus');
            $this->db->where('menus.container_id', $container->id);
            $this->db->order_by('menus.order_position', 'ASC');
            $query = $this->db->get();
            $container->menu_items = $query->result();
        }
        
        return $containers;
    }

    /**
     * Count containers with filters
     * 
     * @param array $filters Filter parameters
     * @return int
     */
    public function count_with_filters($filters = [])
    {
        // Apply filters
        if (isset($filters['search']) && !empty($filters['search'])) {
            $this->db->group_start();
            $this->db->like('name', $filters['search']);
            $this->db->group_end();
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('is_active', $filters['is_active']);
        }
        
        if (isset($filters['area_id']) && $filters['area_id'] !== '') {
            $this->db->where('area_id', $filters['area_id']);
        }
        
        return $this->db->count_all_results('menu_containers');
    }

    /**
     * Get dropdown options for containers
     * 
     * @param bool $include_inactive Include inactive containers
     * @param int|null $except_id Exclude a specific container
     * @param bool $include_ids Include IDs in dropdown text
     * @return array
     */
    public function get_dropdown($include_inactive = false, $except_id = null, $include_ids = false)
    {
        $options = [];
        
        $this->db->select('id, name');
        
        if (!$include_inactive) {
            $this->db->where('is_active', 1);
        }
        
        if ($except_id !== null) {
            $this->db->where('id !=', $except_id);
        }
        
        $this->db->order_by('name', 'ASC');
        $query = $this->db->get('menu_containers');
        
        foreach ($query->result() as $row) {
            $options[$row->id] = $include_ids ? $row->name . ' (' . $row->id . ')' : $row->name;
        }
        
        return $options;
    }

    /**
     * Update positions for multiple containers
     * 
     * @param array $container_ids Container IDs
     * @param array $positions Positions (in same order as IDs)
     * @return bool
     */
    public function update_positions($container_ids, $positions)
    {
        if (empty($container_ids) || empty($positions) || count($container_ids) !== count($positions)) {
            return false;
        }

        $this->db->trans_start();

        foreach ($container_ids as $index => $id) {
            $this->db->set('order_position', $positions[$index]);
            $this->db->where('id', $id);
            $this->db->update('menu_containers');
        }

        $this->db->trans_complete();

        return $this->db->trans_status() !== FALSE;
    }
}