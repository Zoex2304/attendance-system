<?php
// Location: application/models/Container_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Container Model
 * Handles container-related database operations
 */
class Container_model extends MY_Model
{
    // Database table
    protected $table = 'menu_containers';

    // Fillable fields
    protected $fillable = ['name', 'icon', 'area_id', 'order_position', 'is_active'];

    // Validation rules
    protected $rules = [
        'name' => 'trim|required|min_length[3]|max_length[100]',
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
     * Get containers as dropdown options
     * 
     * @param bool $include_empty Whether to include an empty option
     * @param int|null $exclude_id Exclude a specific container ID
     * @return array Container options
     */
    public function get_dropdown($include_empty = true, $exclude_id = null)
    {
        // Get containers
        $this->db->select('id, name');

        // Exclude specific container ID if provided
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }

        $this->db->where('is_active', 1);
        $this->db->order_by('order_position', 'ASC');
        $query = $this->db->get($this->table);
        $containers = $query->result();

        // Initialize options
        $options = [];

        // Add empty option if requested
        if ($include_empty) {
            $options[''] = '-- Select Container --';
        }

        // Add containers to options
        foreach ($containers as $container) {
            $options[$container->id] = $container->name;
        }

        return $options;
    }

    /**
     * Get containers with their menu items
     * 
     * @param array $filters Optional filters
     * @param int $limit Results limit
     * @param int $offset Results offset
     * @return array Containers with menu items
     */
    public function get_with_menu_items($filters = [], $limit = null, $offset = null)
    {
        // Build query for containers
        $this->db->select('c.*, a.name as area_name, a.prefix as area_prefix');
        $this->db->from($this->table . ' c');
        $this->db->join('menu_areas a', 'a.id = c.area_id', 'left');

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->like('c.name', $filters['search']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('c.is_active', $filters['is_active']);
        }

        if (isset($filters['area_id']) && $filters['area_id']) {
            $this->db->where('c.area_id', $filters['area_id']);
        }

        // Order results
        $this->db->order_by('c.order_position', 'ASC');

        // Add limit and offset for pagination
        if ($limit !== null) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $containers = $this->db->get()->result();

        // Get menu items for each container
        foreach ($containers as $container) {
            $this->db->select('*');
            $this->db->from('menus');
            $this->db->where('container_id', $container->id);
            $this->db->order_by('order_position', 'ASC');
            $container->menu_items = $this->db->get()->result();
        }

        return $containers;
    }

    /**
     * Count containers with search filters
     * 
     * @param array $filters Search filters
     * @return int Count
     */
    public function count_with_filters($filters = [])
    {
        // Build query
        $this->db->select('c.id');
        $this->db->from($this->table . ' c');
        $this->db->join('menu_areas a', 'a.id = c.area_id', 'left');

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->like('c.name', $filters['search']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('c.is_active', $filters['is_active']);
        }

        if (isset($filters['area_id']) && $filters['area_id']) {
            $this->db->where('c.area_id', $filters['area_id']);
        }

        // Count results
        return $this->db->count_all_results();
    }

    /**
     * Create container
     * 
     * @param array $container_data Container data
     * @return int|bool Container ID on success, false on failure
     */
    public function create($container_data)
    {
        // Start transaction
        $this->db->trans_start();

        // Make sure we don't try to explicitly set the ID
        if (isset($container_data['id'])) {
            unset($container_data['id']);
        }

        // Insert container
        $this->db->insert($this->table, $container_data);

        // Get the ID of the just inserted record
        $container_id = $this->db->insert_id();

        // Complete transaction
        $this->db->trans_complete();

        // Return container ID on success
        if ($this->db->trans_status() === FALSE) {
            return false;
        }

        return $container_id;
    }

    /**
     * Delete container and unassign menu items
     * 
     * @param int $container_id Container ID
     * @return bool Success or failure
     */
    public function delete_with_menu_items($container_id)
    {
        // Start transaction
        $this->db->trans_start();

        // Update menus to remove container association
        $this->db->where('container_id', $container_id);
        $this->db->update('menus', ['container_id' => NULL]);

        // Delete container
        $this->db->where('id', $container_id);
        $this->db->delete($this->table);

        // Complete transaction
        $this->db->trans_complete();

        // Return success or failure
        return ($this->db->trans_status() !== FALSE);
    }

    /**
     * Count all containers
     * 
     * @return int Count
     */
    public function count_all()
    {
        return $this->db->count_all($this->table);
    }

    /**
     * Update positions of multiple containers
     * 
     * @param array $ids Container IDs
     * @param array $positions Container positions
     * @return bool Success or failure
     */
    public function update_positions($ids, $positions)
    {
        if (!is_array($ids) || !is_array($positions) || count($ids) !== count($positions)) {
            return false;
        }

        $success = true;
        for ($i = 0; $i < count($ids); $i++) {
            // Gunakan DB langsung untuk bypass validasi
            $this->db->where($this->primary_key, $ids[$i]);
            $updated = $this->db->update($this->table, [
                'order_position' => $positions[$i],
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            if (!$updated) {
                $success = false;
            }
        }

        return $success;
    }
}
