<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu Order Model
 * Handles database operations for menu ordering
 */
class MenuOrder_model extends CI_Model
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Update positions for multiple containers
     * 
     * @param array $container_ids Array of container IDs
     * @param array $positions Array of positions (in same order as IDs)
     * @return bool
     */
    public function update_container_positions($container_ids, $positions)
    {
        if (empty($container_ids) || empty($positions) || count($container_ids) !== count($positions)) {
            return false;
        }

        $success = true;

        // Start a transaction
        $this->db->trans_start();

        foreach ($container_ids as $key => $id) {
            $this->db->set('order_position', $positions[$key]);
            $this->db->where('id', $id);
            $success = $success && $this->db->update('menu_containers');
        }

        // Complete the transaction
        $this->db->trans_complete();

        return $success && $this->db->trans_status();
    }

    /**
     * Update positions for multiple menu items
     * 
     * @param array $menu_ids Array of menu IDs
     * @param array $positions Array of positions (in same order as IDs)
     * @param array $container_ids Array of container IDs (in same order as IDs)
     * @return bool
     */
    public function update_menu_positions($menu_ids, $positions, $container_ids = null)
    {
        if (empty($menu_ids) || empty($positions) || count($menu_ids) !== count($positions)) {
            return false;
        }

        // If container_ids is provided, it must match the count of menu_ids
        if ($container_ids !== null && count($container_ids) !== count($menu_ids)) {
            return false;
        }

        $success = true;

        // Start a transaction
        $this->db->trans_start();

        foreach ($menu_ids as $key => $id) {
            $this->db->set('order_position', $positions[$key]);
            
            // Update container assignment if provided
            if ($container_ids !== null) {
                $container_id = $container_ids[$key];
                // Empty string or 'null' means no container (independent menu item)
                $this->db->set('container_id', (empty($container_id) || $container_id === 'null') ? null : $container_id);
            }
            
            $this->db->where('id', $id);
            $success = $success && $this->db->update('menus');
        }

        // Complete the transaction
        $this->db->trans_complete();

        return $success && $this->db->trans_status();
    }

    /**
     * Get maximum order position for a container
     * 
     * @param int $container_id Container ID
     * @return int Maximum order position
     */
    public function get_max_menu_position($container_id = null)
    {
        $this->db->select_max('order_position');
        
        if ($container_id) {
            $this->db->where('container_id', $container_id);
        } else {
            $this->db->where('container_id IS NULL', null, false);
        }
        
        $query = $this->db->get('menus');
        $result = $query->row();
        
        return $result->order_position ?: 0;
    }

    /**
     * Get maximum order position for containers
     * 
     * @return int Maximum order position
     */
    public function get_max_container_position()
    {
        $this->db->select_max('order_position');
        $query = $this->db->get('menu_containers');
        $result = $query->row();
        
        return $result->order_position ?: 0;
    }
}