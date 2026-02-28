<?php
// Location: application/controllers/admin/Menu.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Menu Controller
 * Handles menu management functionality
 */
class Menu extends Admin_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model(['Menu_model', 'Container_model']);

        // Load libraries
        $this->load->library('form_validation');

        // Load helpers
        $this->load->helper('menu_helper');
    }

    /**
     * Menu index
     */
    public function index()
    {
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'container_id' => $this->input->get('container_id'),
            'is_active' => $this->input->get('is_active'),
            'area_id' => $this->input->get('area_id'),
            'tab' => $this->input->get('tab') ?: 'containers' // Default to containers tab
        ];

        // Pagination setup
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get containers with menu items
        $containers = $this->Container_model->get_with_menu_items($filters, $limit, $offset);
        $total_containers = $this->Container_model->count_with_filters($filters);

        // For independent menus (not in containers)
        $menus = $this->Menu_model->get_menus_with_filters(
            array_merge($filters, ['container_id' => 'null']),
            $limit,
            $offset
        );
        $total_menus = $this->Menu_model->count_menus_with_filters(
            array_merge($filters, ['container_id' => 'null'])
        );

        // Fetch independent menus (not in containers) from the model
        $independent_menus = $this->Menu_model->get_independent_menus();

        // Parent options
        $parent_options = $this->Menu_model->get_parent_dropdown();
        $parent_options['null'] = '-- Top Level Menus --';

        // Container options
        $container_options = ['' => '-- All Containers --', 'null' => '-- No Container --'];
        $container_list = $this->Container_model->get_dropdown(false);
        $container_options = array_merge($container_options, $container_list);

        // Area options
        $area_options = ['' => '-- All Areas --'];
        $areas = $this->db->get('menu_areas')->result();
        $has_areas = !empty($areas);
        if ($has_areas) {
            foreach ($areas as $area) {
                $area_options[$area->id] = $area->name;
            }
        }

        // Get custom scripts
        $footer_scripts = $this->load->view('admin/menu/dependencies/_footer_scripts', [], true);
        $custom_css = $this->load->view('admin/menu/dependencies/_custom_css', [], true);

        // Set view data
        $data = [
            'title' => 'Menu Management',
            'containers' => $containers,
            'menus' => $menus,
            'total_containers' => $total_containers,
            'total_menus' => $total_menus,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total_menus / $limit)
            ],
            'parent_options' => $parent_options,
            'container_options' => $container_options,
            'status_options' => [
                '' => '-- All Status --',
                '1' => 'Active',
                '0' => 'Inactive'
            ],
            'area_options' => $area_options,
            'footer_scripts' => $footer_scripts,
            'header_scripts' => $custom_css,
            'independent_menus' => $independent_menus,
            'menus' => $this->Menu_model->get_accessible_menus($this->session->userdata('role'))
        ];

        $this->render('admin/menu/index', $data);
    }

    /**
     * Create new menu
     */
    public function create()
    {
        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Menu Name', 'required|trim');
            $this->form_validation->set_rules('url', 'URL', 'required|trim');
            $this->form_validation->set_rules('icon', 'Icon', 'required|trim');

            if ($this->form_validation->run() === TRUE) {
                // Get the area_id and URL from form
                $area_id = $this->input->post('area_id') ?: null;
                $container_id = $this->input->post('container_id') ?: null;
                $url = $this->input->post('url');

                // If area_id is provided, get the area prefix and prepend it to the URL
                if ($area_id) {
                    $this->db->select('prefix');
                    $this->db->from('menu_areas');
                    $this->db->where('id', $area_id);
                    $area = $this->db->get()->row();

                    if ($area && !empty($area->prefix)) {
                        // Check if the URL already starts with the area prefix
                        if (strpos($url, $area->prefix . '/') !== 0) {
                            $url = $area->prefix . '/' . $url;
                        }
                    }
                }

                // Prepare menu data (no parent_id and has_children)
                $menu_data = [
                    'container_id' => $container_id,
                    'area_id' => $area_id,
                    'name' => $this->input->post('name'),
                    'url' => $url,
                    'icon' => $this->input->post('icon'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Prepare permissions data based on selected checkboxes
                $permissions = [
                    'admin' => [
                        'view' => $this->input->post('admin_view') ? true : false,
                        'add' => $this->input->post('admin_add') ? true : false,
                        'edit' => $this->input->post('admin_edit') ? true : false,
                        'delete' => $this->input->post('admin_delete') ? true : false
                    ],
                    'student' => [
                        'view' => $this->input->post('student_view') ? true : false,
                        'add' => $this->input->post('student_add') ? true : false,
                        'edit' => $this->input->post('student_edit') ? true : false,
                        'delete' => $this->input->post('student_delete') ? true : false
                    ],
                    'teacher' => [
                        'view' => $this->input->post('teacher_view') ? true : false,
                        'add' => $this->input->post('teacher_add') ? true : false,
                        'edit' => $this->input->post('teacher_edit') ? true : false,
                        'delete' => $this->input->post('teacher_delete') ? true : false
                    ]
                ];

                // Create menu with permissions
                $menu_id = $this->Menu_model->create_menu_with_permissions($menu_data, $permissions);

                if ($menu_id) {
                    $this->session->set_flashdata('success', 'Menu item created successfully.');
                    $this->log_library->info('Created menu item', ['menu_id' => $menu_id, 'menu_name' => $menu_data['name']]);
                    redirect('admin/menu');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create menu item.');
                }
            }
        }

        // Get container options
        $container_options = $this->Container_model->get_dropdown();

        // Get areas
        $areas = $this->db->get('menu_areas')->result();

        // Get container_id and area_id from query parameters
        $container_id = $this->input->get('container_id');
        $area_id = $this->input->get('area_id');

        // Set view data
        $data = [
            'title' => 'Create Menu Item',
            'container_options' => $container_options,
            'areas' => $areas,
            'container_id' => $container_id,
            'area_id' => $area_id
        ];

        // Load custom scripts and styles
        $this->load->view('admin/menu/dependencies/_footer_scripts');
        $this->load->view('admin/menu/dependencies/_custom_css');

        // Render view
        $this->render('admin/menu/create', $data);
    }

    /**
     * Delete menu
     * 
     * @param int $menu_id Menu ID
     */
    public function delete($menu_id)
    {
        // Get menu
        $menu = $this->Menu_model->get($menu_id);

        if (!$menu) {
            show_error('Menu not found.');
        }

        // Delete menu
        $deleted = $this->Menu_model->delete_menu_with_permissions($menu_id);

        if ($deleted) {
            // Set flash message
            $this->session->set_flashdata('success', 'Menu item deleted successfully.');

            // Log action
            $this->log_library->info('Deleted menu item', ['menu_id' => $menu_id, 'menu_name' => $menu->name]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete menu item.');
        }

        // Redirect to menu list
        redirect('admin/menu');
    }


    /**
     * Toggle menu active status
     * 
     * @param int $menu_id Menu ID
     */
    public function toggle_status($menu_id)
    {
        // Get menu
        $menu = $this->Menu_model->get($menu_id);

        if (!$menu) {
            // For AJAX requests
            if ($this->input->is_ajax_request()) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'success' => false,
                    'message' => 'Menu not found.'
                ]));
                return;
            }

            show_error('Menu not found.');
        }

        // Toggle status
        $new_status = $menu->is_active ? 0 : 1;
        $updated = $this->Menu_model->update($menu_id, ['is_active' => $new_status]);

        if ($updated) {
            // Set status text
            $status_text = $new_status ? 'activated' : 'deactivated';
            $message = 'Menu item ' . $status_text . ' successfully.';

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
            $this->log_library->info('Toggled menu item status', [
                'menu_id' => $menu_id,
                'menu_name' => $menu->name,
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

            $this->session->set_flashdata('error', 'Failed to update menu status.');
        }

        // Redirect to menu list for regular requests
        if (!$this->input->is_ajax_request()) {
            redirect('admin/menu');
        }
    }

    /**
     * List all menu areas
     */
    public function areas()
    {
        // Get all menu areas
        $this->db->select('*');
        $this->db->from('menu_areas');
        $this->db->order_by('order_position', 'ASC');
        $query = $this->db->get();
        $areas = $query->result();

        // Set view data
        $data = [
            'title' => 'Menu Areas',
            'areas' => $areas
        ];

        // Render view
        $this->render('admin/menu/area/index', $data);
    }

    /**
     * Create a new menu area
     */
    public function create_area()
    {
        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Area Name', 'required|trim');
            $this->form_validation->set_rules('prefix', 'Prefix', 'required|trim');
            $this->form_validation->set_rules('icon', 'Icon', 'required|trim');
            $this->form_validation->set_rules('order_position', 'Order Position', 'required|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare area data
                $area_data = [
                    'name' => $this->input->post('name'),
                    'prefix' => $this->input->post('prefix'),
                    'icon' => $this->input->post('icon'),
                    'order_position' => $this->input->post('order_position'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'created_at' => date('Y-m-d H:i:s')
                ];

                // Insert into database
                $inserted = $this->db->insert('menu_areas', $area_data);

                if ($inserted) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Menu area created successfully.');

                    // Log action
                    $this->log_library->info('Created menu area', [
                        'area_name' => $area_data['name']
                    ]);

                    // Redirect to areas list
                    redirect('admin/menu/areas');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create menu area.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Create Menu Area'
        ];

        // Render view
        $this->render('admin/menu/area/create', $data);
    }

    /**
     * Edit a menu area
     * 
     * @param int $area_id Area ID
     */
    public function edit_area($area_id)
    {
        // Get area
        $this->db->where('id', $area_id);
        $query = $this->db->get('menu_areas');
        $area = $query->row();

        if (!$area) {
            show_error('Menu area not found.');
        }

        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Area Name', 'required|trim');
            $this->form_validation->set_rules('prefix', 'Prefix', 'required|trim');
            $this->form_validation->set_rules('icon', 'Icon', 'required|trim');
            $this->form_validation->set_rules('order_position', 'Order Position', 'required|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare area data
                $area_data = [
                    'name' => $this->input->post('name'),
                    'prefix' => $this->input->post('prefix'),
                    'icon' => $this->input->post('icon'),
                    'order_position' => $this->input->post('order_position'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Update area
                $this->db->where('id', $area_id);
                $updated = $this->db->update('menu_areas', $area_data);

                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Menu area updated successfully.');

                    // Log action
                    $this->log_library->info('Updated menu area', [
                        'area_id' => $area_id,
                        'area_name' => $area_data['name']
                    ]);

                    // Redirect to areas list
                    redirect('admin/menu/area/');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update menu area.');
                }
            }
        }

        // Get menus and containers in this area
        $this->db->where('area_id', $area_id);
        $menus = $this->db->get('menus')->result();

        $this->db->where('area_id', $area_id);
        $containers = $this->db->get('menu_containers')->result();

        // Set view data
        $data = [
            'title' => 'Edit Menu Area',
            'area' => $area,
            'menus' => $menus,
            'containers' => $containers
        ];

        // Render view
        $this->render('admin/menu/edit_area', $data);
    }

    /**
     * Delete a menu area
     * 
     * @param int $area_id Area ID
     */
    public function delete_area($area_id)
    {
        // Get area
        $this->db->where('id', $area_id);
        $query = $this->db->get('menu_areas');
        $area = $query->row();

        if (!$area) {
            show_error('Menu area not found.');
        }

        // Check if area has menus
        $this->db->where('area_id', $area_id);
        $menus_count = $this->db->count_all_results('menus');

        // Check if area has containers
        $this->db->where('area_id', $area_id);
        $containers_count = $this->db->count_all_results('menu_containers');

        if ($menus_count > 0 || $containers_count > 0) {
            // Set error message
            $this->session->set_flashdata('error', 'Cannot delete menu area with assigned items. Please reassign or delete the menus and containers first.');
            redirect('admin/menu/areas');
        }

        // Delete area
        $this->db->where('id', $area_id);
        $deleted = $this->db->delete('menu_areas');

        if ($deleted) {
            // Set flash message
            $this->session->set_flashdata('success', 'Menu area deleted successfully.');

            // Log action
            $this->log_library->info('Deleted menu area', [
                'area_id' => $area_id,
                'area_name' => $area->name
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete menu area.');
        }

        // Redirect to areas list
        redirect('admin/menu/areas');
    }

    /**
     * Toggle menu area active status
     * 
     * @param int $area_id Area ID
     */
    public function toggle_area_status($area_id)
    {
        // Get area
        $this->db->where('id', $area_id);
        $query = $this->db->get('menu_areas');
        $area = $query->row();

        if (!$area) {
            show_error('Menu area not found.');
        }

        // Toggle status
        $new_status = $area->is_active ? 0 : 1;

        $this->db->where('id', $area_id);
        $updated = $this->db->update('menu_areas', ['is_active' => $new_status]);

        if ($updated) {
            // Set flash message
            $status_text = $new_status ? 'activated' : 'deactivated';
            $this->session->set_flashdata('success', 'Menu area ' . $status_text . ' successfully.');

            // Log action
            $this->log_library->info('Toggled menu area status', [
                'area_id' => $area_id,
                'area_name' => $area->name,
                'new_status' => $new_status
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to update menu area status.');
        }

        // Redirect to areas list
        redirect('admin/menu/area/');
    }

    /**
     * Get available icons
     */
    public function icons()
    {
        // Set view data
        $data = [
            'title' => 'Font Awesome Icons'
        ];

        // Add header scripts for icon browser
        $data['header_scripts'] = '<link rel="stylesheet" href="' . base_url('assets/css/icon-browser.css') . '">';

        // Add footer scripts for icon browser
        $data['footer_scripts'] = '<script src="' . base_url('assets/js/icon-browser.js') . '"></script>';

        // Render view
        $this->render('admin/menu/icons', $data);



        // Get container options
        $container_options = $this->Container_model->get_dropdown();

        // Get areas
        $areas = $this->db->get('menu_areas')->result();

        // Get container_id and area_id from query parameters
        $container_id = $this->input->get('container_id');
        $area_id = $this->input->get('area_id');

        // Set view data
        $data = [
            'title' => 'Create Menu Item',
            'container_options' => $container_options,
            'areas' => $areas,
            'container_id' => $container_id,
            'area_id' => $area_id
        ];

        // Load custom scripts and styles
        $this->load->view('admin/menu/dependencies/_footer_scripts');
        $this->load->view('admin/menu/dependencies/_custom_css');

        // Render view
        $this->render('admin/menu/create', $data);
    }
    public function edit($menu_id)
    {
        // Get menu with permissions
        $menu = $this->Menu_model->get_menu_with_permissions($menu_id);

        if (!$menu) {
            show_error('Menu not found.');
        }

        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Menu Name', 'required|trim');
            $this->form_validation->set_rules('url', 'URL', 'required|trim');
            $this->form_validation->set_rules('icon', 'Icon', 'required|trim');
            $this->form_validation->set_rules('order_position', 'Order Position', 'required|numeric');
            

            if ($this->form_validation->run() === TRUE) {
                // Get container_id and area_id
                $container_id = $this->input->post('container_id') ?: null;
                $area_id = $this->input->post('area_id') ?: null;
                $url = $this->input->post('url');

                // If area_id is provided, prepend area prefix to URL if needed
                if ($area_id) {
                    $this->db->select('prefix');
                    $this->db->from('menu_areas');
                    $this->db->where('id', $area_id);
                    $area = $this->db->get()->row();

                    if ($area && !empty($area->prefix)) {
                        if (strpos($url, $area->prefix . '/') !== 0) {
                            $url = $area->prefix . '/' . $url;
                        }
                    }
                }

                // Prepare menu data without parent_id
                $menu_data = [
                    'container_id' => $container_id,
                    'area_id' => $area_id,
                    'name' => $this->input->post('name'),
                    'url' => $url,
                    'icon' => $this->input->post('icon'),
                    'order_position' => $this->input->post('order_position'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Prepare permissions data
                $permissions = [
                    'admin' => [
                        'view' => $this->input->post('admin_view') ? true : false,
                        'add' => $this->input->post('admin_add') ? true : false,
                        'edit' => $this->input->post('admin_edit') ? true : false,
                        'delete' => $this->input->post('admin_delete') ? true : false
                    ],
                    'student' => [
                        'view' => $this->input->post('student_view') ? true : false,
                        'add' => $this->input->post('student_add') ? true : false,
                        'edit' => $this->input->post('student_edit') ? true : false,
                        'delete' => $this->input->post('student_delete') ? true : false
                    ],
                    'teacher' => [
                        'view' => $this->input->post('teacher_view') ? true : false,
                        'add' => $this->input->post('teacher_add') ? true : false,
                        'edit' => $this->input->post('teacher_edit') ? true : false,
                        'delete' => $this->input->post('teacher_delete') ? true : false
                    ]
                ];

                // Update menu with permissions
                $updated = $this->Menu_model->update_menu_with_permissions($menu_id, $menu_data, $permissions);

                if ($updated) {
                    $this->session->set_flashdata('success', 'Menu item updated successfully.');
                    $this->log_library->info('Updated menu item', ['menu_id' => $menu_id, 'menu_name' => $menu_data['name']]);
                    redirect('admin/menu');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update menu item.');
                }
            }
        }
        // Get areas
        $areas = $this->db->get('menu_areas')->result();
        $container_options = ['' => '-- None --'];  // Keep this simpler like in the create method
        $container_options = $this->Container_model->get_dropdown(true, null, true);

        // Set view data
        $data = [
            'title' => 'Edit Menu',
            'menu' => $menu,
            'areas' => $areas,
            'container_options' => $container_options
        ];

        // Load custom scripts and styles
        $this->load->view('admin/menu/dependencies/_footer_scripts');
        $this->load->view('admin/menu/dependencies/_custom_css');

        // Render view
        $this->render('admin/menu/edit', $data);
    }
}
