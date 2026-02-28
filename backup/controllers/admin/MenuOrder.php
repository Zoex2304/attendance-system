<?php
// Location: application/controllers/admin/MenuOrder.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu Order Controller
 * Dedicated controller for handling menu ordering operations
 */
class MenuOrder extends Admin_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model(['Menu_model', 'Container_model']);
    }

    /**
     * Save menu order after drag and drop
     */
    public function save()
    {
        // Only accept AJAX requests
        if (!$this->input->is_ajax_request()) {
            show_error('Invalid request method.');
        }

        // Get data from POST (tanpa parent_id)
        $container_ids = $this->input->post('container_ids');
        $container_positions = $this->input->post('container_positions');
        $menu_ids = $this->input->post('menu_ids');
        $menu_positions = $this->input->post('menu_positions');
        $menu_containers = $this->input->post('menu_containers');
        log_message('debug', 'container_ids: ' . json_encode($this->input->post('container_ids')));
        log_message('debug', 'container_positions: ' . json_encode($this->input->post('container_positions')));
        log_message('debug', 'menu_ids: ' . json_encode($this->input->post('menu_ids')));
        log_message('debug', 'menu_positions: ' . json_encode($this->input->post('menu_positions')));
        log_message('debug', 'menu_containers: ' . json_encode($this->input->post('menu_containers')));

        // Validasi data
        $valid_container_data = $container_ids && $container_positions &&
            count($container_ids) === count($container_positions);

        $valid_menu_data = $menu_ids && $menu_positions &&
            count($menu_ids) === count($menu_positions);

        if (!$valid_container_data && !$valid_menu_data) {
            $this->output->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Invalid data provided.'
                ]));
            return;
        }

        // Start transaction
        $this->db->trans_start();

        // Update urutan container
        if ($valid_container_data) {
            $this->Container_model->update_positions($container_ids, $container_positions);
        }

        // Update urutan menu
        if ($valid_menu_data) {
            $this->Menu_model->update_positions($menu_ids, $menu_positions, $menu_containers);
        }

        // Complete transaction
        $this->db->trans_complete();

        // Log aksi
        $this->log_library->info('Updated menu order', [
            'menu_ids' => is_array($menu_ids) ? implode(',', $menu_ids) : 'none',
            'container_ids' => is_array($container_ids) ? implode(',', $container_ids) : 'none'
        ]);

        // Return response
        if ($this->db->trans_status() !== FALSE) {
            $this->output->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Menu order updated successfully.'
                ]));
        } else {
            $this->output->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update menu order.'
                ]));
        }
    }
}
