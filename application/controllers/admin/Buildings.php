<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Buildings extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Building_model',
            'Room_model'
        ]);

        // Load form validation
        $this->load->library('form_validation');
    }

    /**
     * Buildings list
     */
    public function index()
    {
        // Get filters
        $filters = [
            'name' => $this->input->get('name'),
            'code' => $this->input->get('code'),
            'is_active' => $this->input->get('is_active')
        ];

        // Set up pagination
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // Get buildings with room count
        $buildings_data = $this->Building_model->get_with_room_count($filters, $limit, $offset);

        // Set view data
        $data = [
            'title' => 'Buildings',
            'buildings' => $buildings_data['records'],
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $buildings_data['total'],
                'total_pages' => ceil($buildings_data['total'] / $limit)
            ]
        ];

        // Render view
        $this->render('admin/buildings/index', $data);
    }

    /**
     * Create building
     */
    public function create()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Building Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Building Code', 'trim|required|max_length[20]|is_unique[buildings.code]');
            $this->form_validation->set_rules('address', 'Address', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Handle is_active field - use the value from the checkbox or the unchecked value
                $is_active = $this->input->post('is_active');

                // If is_active not set from checkbox, use the unchecked value
                if ($is_active === NULL) {
                    $is_active = $this->input->post('is_active_unchecked');
                }

                // Prepare building data
                $building_data = [
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'address' => $this->input->post('address'),
                    'is_active' => $is_active  // Use the value we determined above
                ];

                // Insert building
                $building_id = $this->Building_model->insert($building_data);

                if ($building_id) {
                    $this->session->set_flashdata('success', 'Building created successfully.');

                    // Check if the user wants to add rooms
                    $add_rooms = $this->input->post('add_rooms');

                    // Debug - log the value
                    log_message('debug', 'Add rooms checkbox value: ' . ($add_rooms ? 'YES' : 'NO'));

                    if ($add_rooms) {
                        // Debug - log the redirect
                        log_message('debug', 'Redirecting to room creation with building_id: ' . $building_id);

                        redirect('admin/rooms/create?building_id=' . $building_id);
                    } else {
                        // Debug - log the redirect
                        log_message('debug', 'Redirecting to buildings list');

                        redirect('admin/buildings');
                    }
                } else {
                    $this->session->set_flashdata('error', 'Failed to create building. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Create Building'
        ];

        // Render view
        $this->render('admin/buildings/create', $data);
    }

    /**
     * Edit building
     */
    public function edit($id)
    {
        // Get building
        $building = $this->Building_model->get($id);

        if (!$building) {
            $this->session->set_flashdata('error', 'Building not found.');
            redirect('admin/buildings');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Building Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Building Code', 'trim|required|max_length[20]|callback_check_code_unique[' . $id . ']');
            $this->form_validation->set_rules('address', 'Address', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Handle is_active field - use the value from the checkbox or the unchecked value
                $is_active = $this->input->post('is_active');

                // If is_active not set from checkbox, use the unchecked value
                if ($is_active === NULL) {
                    $is_active = $this->input->post('is_active_unchecked');
                }

                // Prepare building data
                $building_data = [
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'address' => $this->input->post('address'),
                    'is_active' => $is_active  // Use the value we determined above
                ];

                // Update building
                $updated = $this->Building_model->update($id, $building_data);

                if ($updated) {
                    $this->session->set_flashdata('success', 'Building updated successfully.');
                    redirect('admin/buildings');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update building. Please try again.');
                }
            }
        }

        // Get rooms for this building
        $rooms = $this->Room_model->get_by_building($id, false);

        // Set view data
        $data = [
            'title' => 'Edit Building',
            'building' => $building,
            'rooms' => $rooms
        ];

        // Render view
        $this->render('admin/buildings/edit', $data);
    }
    /**
     * View building
     */
    public function view($id)
    {
        // Get building
        $building = $this->Building_model->get($id);

        if (!$building) {
            $this->session->set_flashdata('error', 'Building not found.');
            redirect('admin/buildings');
        }

        // Get rooms for this building
        $rooms = $this->Room_model->get_by_building($id, false);

        // Set view data
        $data = [
            'title' => 'Building Details',
            'building' => $building,
            'rooms' => $rooms
        ];

        // Render view
        $this->render('admin/buildings/view', $data);
    }

    /**
     * Delete building
     */
    public function delete($id)
    {
        // Get building
        $building = $this->Building_model->get($id);

        if (!$building) {
            $this->session->set_flashdata('error', 'Building not found.');
            redirect('admin/buildings');
        }

        // Check if building has rooms
        $this->db->where('building_id', $id);
        $rooms_count = $this->db->count_all_results('rooms');

        if ($rooms_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete building with existing rooms. Delete the rooms first or set the building to inactive.');
            redirect('admin/buildings');
        }

        // Delete building
        $deleted = $this->Building_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Building deleted successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to delete building. Please try again.');
        }

        redirect('admin/buildings');
    }

    /**
     * Check if building code is unique (for AJAX validation)
     */
    public function check_code()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $code = $this->input->post('code');
        $building_id = $this->input->post('building_id');

        if (!$code) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Building code is required']));
            return;
        }

        // Check if code exists
        $this->db->where('code', $code);

        if ($building_id) {
            $this->db->where('id !=', $building_id);
        }

        $exists = $this->db->count_all_results('buildings') > 0;

        if ($exists) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Building code already exists']));
        } else {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'success', 'message' => 'Building code is available']));
        }
    }

    /**
     * Check if building code is unique (for form validation)
     */
    public function check_code_unique($code, $id)
    {
        $this->db->where('code', $code);
        $this->db->where('id !=', $id);
        $exists = $this->db->count_all_results('buildings') > 0;

        if ($exists) {
            $this->form_validation->set_message('check_code_unique', 'The {field} must be unique.');
            return FALSE;
        }

        return TRUE;
    }

    /**
     * Toggle building status
     */
    public function toggle_status($id)
    {
        // Get building
        $building = $this->Building_model->get($id);

        if (!$building) {
            $this->session->set_flashdata('error', 'Building not found.');
            redirect('admin/buildings');
        }

        // Toggle status
        $status = $building->is_active ? 0 : 1;
        $updated = $this->Building_model->update($id, ['is_active' => $status]);

        if ($updated) {
            $status_text = $status ? 'activated' : 'deactivated';
            $this->session->set_flashdata('success', 'Building has been ' . $status_text . ' successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to update building status. Please try again.');
        }

        redirect('admin/buildings');
    }
}
