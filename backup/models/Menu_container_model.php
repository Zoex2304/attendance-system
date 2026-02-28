<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Menu Container Model
 * Handles database operations for menu containers
 */
class Menu_container_model extends CI_Model {
    
    /**
     * Table name
     */
    private $table = 'menu_containers';
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        $this->load->database();
    }
    
    /**
     * Get all containers
     * 
     * @param array $filters Optional filter parameters
     * @param bool $paginate Whether to paginate results
     * @param int $page Page number for pagination
     * @param int $per_page Items per page
     * @return array Containers with pagination data if requested
     */
    public function get_all($filters = array(), $paginate = FALSE, $page = 1, $per_page = 10) {
        // Apply filters
        if (!empty($filters['search'])) {
            $this->db->like('name', $filters['search']);
        }
        
        if (isset($filters['area_id']) && $filters['area_id'] !== '') {
            $this->db->where('area_id', $filters['area_id']);
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('is_active', $filters['is_active']);
        }
        
        // Join with area table to get area name
        $this->db->select($this->table . '.*, menu_areas.name as area_name, menu_areas.icon as area_icon');
        $this->db->join('menu_areas', 'menu_areas.id = ' . $this->table . '.area_id', 'left');
        
        // Order by area and position
        $this->db->order_by('menu_areas.order_position', 'ASC');
        $this->db->order_by($this->table . '.order_position', 'ASC');
        
        if ($paginate) {
            // Get total count for pagination
            $total = $this->db->count_all_results($this->table, FALSE);
            
            // Paginate
            $this->db->limit($per_page, ($page - 1) * $per_page);
            
            $containers = $this->db->get($this->table)->result();
            
            return array(
                'containers' => $containers,
                'total' => $total,
                'page' => $page,
                'per_page' => $per_page,
                'total_pages' => ceil($total / $per_page)
            );
        }
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get container by ID
     * 
     * @param int $id Container ID
     * @return object Container object
     */
    public function get_by_id($id) {
        return $this->db->get_where($this->table, array('id' => $id))->row();
    }
    
    /**
     * Get containers by area ID
     * 
     * @param int $area_id Area ID
     * @return array Containers
     */
    public function get_by_area($area_id) {
        $this->db->where('area_id', $area_id);
        $this->db->where('is_active', 1);
        $this->db->order_by('order_position', 'ASC');
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get containers for dropdown
     * 
     * @param int $area_id Optional area ID to filter by
     * @return array Container options for dropdown
     */
    public function get_dropdown_options($area_id = NULL) {
        $this->db->select('id, name');
        
        if ($area_id) {
            $this->db->where('area_id', $area_id);
        }
        
        $this->db->where('is_active', 1);
        $this->db->order_by('order_position', 'ASC');
        
        $containers = $this->db->get($this->table)->result();
        
        $options = array('' => '-- None --');
        
        foreach ($containers as $container) {
            $options[$container->id] = $container->name;
        }
        
        return $options;
    }
    
    /**
     * Create new container
     * 
     * @param array $data Container data
     * @return int|bool Inserted ID or FALSE on failure
     */
    public function create($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }
    
    /**
     * Update container
     * 
     * @param int $id Container ID
     * @param array $data Container data
     * @return bool Success or failure
     */
    public function update($id, $data) {
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete container
     * 
     * @param int $id Container ID
     * @return bool Success or failure
     */
    public function delete($id) {
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Toggle container status
     * 
     * @param int $id Container ID
     * @return bool Status after toggle
     */
    public function toggle_status($id) {
        $container = $this->get_by_id($id);
        
        if (!$container) {
            return FALSE;
        }
        
        $new_status = $container->is_active ? 0 : 1;
        
        $this->db->where('id', $id);
        $this->db->update($this->table, array('is_active' => $new_status, 'updated_at' => date('Y-m-d H:i:s')));
        
        return $new_status;
    }
    
    /**
     * Get container with its child menus
     * 
     * @param int $id Container ID
     * @return object Container with children
     */
    public function get_with_menus($id) {
        // Get container
        $container = $this->get_by_id($id);
        
        if (!$container) {
            return NULL;
        }
        
        // Get menus in this container
        $this->db->where('container_id', $id);
        $this->db->order_by('order_position', 'ASC');
        $container->menus = $this->db->get('menus')->result();
        
        return $container;
    }
    
    /**
     * Update container order
     * 
     * @param array $container_order Array of container IDs in order
     * @return bool Success or failure
     */
    public function update_order($container_order) {
        $this->db->trans_start();
        
        foreach ($container_order as $position => $id) {
            $this->db->where('id', $id);
            $this->db->update($this->table, array(
                'order_position' => $position,
                'updated_at' => date('Y-m-d H:i:s')
            ));
        }
        
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }
}