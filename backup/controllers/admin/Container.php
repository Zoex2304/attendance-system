<?php
// Location: application/controllers/admin/Container.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Container Controller
 * Handles menu container management functionality
 */
class Container extends Admin_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model(['Container_model', 'Menu_model']);

        // Load libraries
        $this->load->library('form_validation');
    }

    /**
     * Container index
     */
    public function index()
    {
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'is_active' => $this->input->get('is_active'),
            'area_id' => $this->input->get('area_id')
        ];

        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get containers with filters
        $containers = $this->Container_model->get_with_menu_items($filters, $limit, $offset);
        $total = $this->Container_model->count_with_filters($filters);

        // Get area options for filter
        $area_options = ['' => '-- All Areas --'];
        $areas = $this->db->get('menu_areas')->result();

        if (!empty($areas)) {
            foreach ($areas as $area) {
                $area_options[$area->id] = $area->name;
            }
        }

        // Set view data
        $data = [
            'title' => 'Container Management',
            'containers' => $containers,
            'total' => $total,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ],
            'status_options' => [
                '' => '-- All Status --',
                '1' => 'Active',
                '0' => 'Inactive'
            ],
            'area_options' => $area_options
        ];
        
        // Add header scripts for menu management
        $data['header_scripts'] = '<link rel="stylesheet" href="' . base_url('assets/css/menu-manager.css') . '">';

        // Render view
        $this->render('admin/menu/container/index', $data);
    }

    /**
     * Create new container
     */
    public function create()
    {
        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Container Name', 'required|trim');
            $this->form_validation->set_rules('icon', 'Icon', 'required|trim');
            $this->form_validation->set_rules('order_position', 'Order Position', 'required|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare container data
                $container_data = [
                    'name' => $this->input->post('name'),
                    'icon' => $this->input->post('icon'),
                    'area_id' => $this->input->post('area_id') ?: null,
                    'order_position' => $this->input->post('order_position'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Create container
                $container_id = $this->Container_model->create($container_data);

                if ($container_id) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Container created successfully.');

                    // Log action
                    $this->log_library->info('Created container', ['container_id' => $container_id, 'container_name' => $container_data['name']]);

                    // Redirect to menu manager
                    redirect('admin/menu');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create container.');
                }
            }
        }

        // Get areas for dropdown
        $areas = $this->db->get('menu_areas')->result();

        // Set view data
        $data = [
            'title' => 'Create Container',
            'areas' => $areas,
            'area_id' => $this->input->get('area_id') // Pre-select area if provided in URL
        ];

        // Add header scripts for menu management
        $data['header_scripts'] = '<link rel="stylesheet" href="' . base_url('assets/css/menu-manager.css') . '">';

        // Render view
        $this->render('admin/menu/container/create', $data);
    }

    /**
     * Edit container
     * 
     * @param int $container_id Container ID
     */
    public function edit($container_id)
    {
        // Get container
        $container = $this->Container_model->get($container_id);

        if (!$container) {
            show_error('Container not found.');
        }

        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Container Name', 'required|trim');
            $this->form_validation->set_rules('icon', 'Icon', 'required|trim');
            $this->form_validation->set_rules('order_position', 'Order Position', 'required|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare container data
                $container_data = [
                    'name' => $this->input->post('name'),
                    'icon' => $this->input->post('icon'),
                    'area_id' => $this->input->post('area_id') ?: null,
                    'order_position' => $this->input->post('order_position'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Update container
                $updated = $this->Container_model->update($container_id, $container_data);

                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Container updated successfully.');

                    // Log action
                    $this->log_library->info('Updated container', ['container_id' => $container_id, 'container_name' => $container_data['name']]);

                    // Redirect to menu manager
                    redirect('admin/menu');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update container.');
                }
            }
        }

        // Get areas for dropdown
        $areas = $this->db->get('menu_areas')->result();

        // Get menu items in this container
        $this->db->where('container_id', $container_id);
        $this->db->order_by('order_position', 'ASC');
        $menu_items = $this->db->get('menus')->result();

        // Set view data
        $data = [
            'title' => 'Edit Container',
            'container' => $container,
            'areas' => $areas,
            'menu_items' => $menu_items
        ];

        // Add header scripts for menu management
        $data['header_scripts'] = '<link rel="stylesheet" href="' . base_url('assets/css/menu-manager.css') . '">';

        // Render view
        $this->render('admin/menu/container/edit', $data);
    }

    /**
     * Delete container
     * 
     * @param int $container_id Container ID
     */
    public function delete($container_id)
    {
        // Get container
        $container = $this->Container_model->get($container_id);

        if (!$container) {
            show_error('Container not found.');
        }

        // Check if container has menu items
        $this->db->where('container_id', $container_id);
        $has_items = $this->db->count_all_results('menus') > 0;

        if ($has_items) {
            // Set flash message
            $this->session->set_flashdata('warning', 'Container has menu items. The items will be moved to top level.');
        }

        // Delete container
        $deleted = $this->Container_model->delete_with_menu_items($container_id);

        if ($deleted) {
            // Set flash message
            $this->session->set_flashdata('success', 'Container deleted successfully.');

            // Log action
            $this->log_library->info('Deleted container', ['container_id' => $container_id, 'container_name' => $container->name]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete container.');
        }

        // Redirect to menu manager
        redirect('admin/menu');
    }

    /**
     * Toggle container active status
     * 
     * @param int $container_id Container ID
     */
    public function toggle_status($container_id)
    {
        // Get container
        $container = $this->Container_model->get($container_id);

        if (!$container) {
            // For AJAX requests
            if ($this->input->is_ajax_request()) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'success' => false,
                    'message' => 'Container not found.'
                ]));
                return;
            }

            show_error('Container not found.');
        }

        // Toggle status
        $new_status = $container->is_active ? 0 : 1;
        $updated = $this->Container_model->update($container_id, ['is_active' => $new_status]);

        if ($updated) {
            // Set status text
            $status_text = $new_status ? 'activated' : 'deactivated';
            $message = 'Container ' . $status_text . ' successfully.';

            // For AJAX requests
            if ($this->input->is_ajax_request()) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'success' => true,
                    'message' => $message,
                    'status' => $new_status
                ]));
                return;
            }

            // Set flash message for regular requests
            $this->session->set_flashdata('success', $message);

            // Log action
            $this->log_library->info('Toggled container status', [
                'container_id' => $container_id,
                'container_name' => $container->name,
                'new_status' => $new_status
            ]);
        } else {
            // For AJAX requests
            if ($this->input->is_ajax_request()) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'success' => false,
                    'message' => 'Failed to update status.'
                ]));
                return;
            }

            $this->session->set_flashdata('error', 'Failed to update container status.');
        }

        // Redirect to container list for regular requests
        if (!$this->input->is_ajax_request()) {
            redirect('admin/menu');
        }
    }
}