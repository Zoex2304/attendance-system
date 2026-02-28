<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Rooms extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Room_model',
            'Building_model',
            'Course_schedule_model'
        ]);
        $this->building_model = $this->Building_model;
        $this->course_schedule_model = $this->Course_schedule_model;
        // Load form validation
        $this->load->library('form_validation');
    }

    /**
     * Rooms list
     */
    public function index()
    {
        // Get filters
        $filters = [
            'building_id' => $this->input->get('building_id'),
            'name' => $this->input->get('name'),
            'room_number' => $this->input->get('room_number'),
            'room_type' => $this->input->get('room_type'),
            'is_active' => $this->input->get('is_active')
        ];

        // Set up pagination
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // Get rooms with usage data
        $rooms_data = $this->Room_model->get_with_usage_data($filters, $limit, $offset);

        // Get options for filters
        $building_options = $this->Building_model->get_dropdown_options();

        // Set view data
        $data = [
            'title' => 'Rooms',
            'rooms' => $rooms_data['records'],
            'filters' => $filters,
            'building_options' => $building_options,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $rooms_data['total'],
                'total_pages' => ceil($rooms_data['total'] / $limit)
            ]
        ];

        // Render view
        $this->render('admin/rooms/index', $data);
    }

    /**
     * Create new room
     */
    public function create()
    {
        // Check if building_id is provided in URL
        $building_id = $this->input->get('building_id');

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('building_id', 'Building', 'required|numeric');
            $this->form_validation->set_rules('name', 'Room Name', 'trim|required|max_length[50]');
            $this->form_validation->set_rules('room_number', 'Room Number', 'trim|required|max_length[20]');
            $this->form_validation->set_rules('room_type', 'Room Type', 'required|in_list[classroom,lab,lecture_hall,office,other]');
            $this->form_validation->set_rules('capacity', 'Capacity', 'numeric');

            if ($this->form_validation->run() === TRUE) {
                // Check if room number is unique for this building
                $building_id = $this->input->post('building_id');
                $room_number = $this->input->post('room_number');

                if (!$this->Room_model->is_room_number_unique($room_number, $building_id)) {
                    $this->session->set_flashdata('error', 'This room number already exists in the selected building.');
                } else {
                    // Handle is_active field - use the value from the checkbox or the unchecked value
                    $is_active = $this->input->post('is_active');

                    // If is_active not set from checkbox, use the unchecked value
                    if ($is_active === NULL) {
                        $is_active = $this->input->post('is_active_unchecked');
                    }

                    // Prepare room data
                    $room_data = [
                        'building_id' => $building_id,
                        'name' => $this->input->post('name'),
                        'room_number' => $room_number,
                        'capacity' => $this->input->post('capacity') ?: NULL,
                        'room_type' => $this->input->post('room_type'),
                        'notes' => $this->input->post('notes'),
                        'is_active' => $is_active,
                        'created_by' => $this->user->id,
                        'created_at' => date('Y-m-d H:i:s')
                    ];

                    // Insert room
                    $room_id = $this->Room_model->insert($room_data);

                    if ($room_id) {
                        $this->session->set_flashdata('success', 'Room created successfully.');

                        // Log action
                        $this->log_library->info('Admin created room', [
                            'admin_id' => $this->user->id,
                            'room_id' => $room_id
                        ]);

                        // Check if the user wants to add another room to the same building
                        if ($this->input->post('add_another')) {
                            redirect('admin/rooms/create?building_id=' . $building_id);
                        } else {
                            redirect('admin/rooms');
                        }
                    } else {
                        $this->session->set_flashdata('error', 'Failed to create room. Please try again.');
                    }
                }
            }
        }

        // Get building options
        $building_options = $this->Building_model->get_dropdown_options();

        // If building_id is provided, get building details
        $selected_building = NULL;
        if ($building_id) {
            $selected_building = $this->Building_model->get($building_id);
        }

        // Room type options
        $room_type_options = [
            'classroom' => 'Classroom',
            'lab' => 'Laboratory',
            'lecture_hall' => 'Lecture Hall',
            'office' => 'Office',
            'other' => 'Other'
        ];

        // Set view data
        $data = [
            'title' => 'Create Room',
            'building_options' => $building_options,
            'selected_building' => $selected_building,
            'building_id' => $building_id,
            'room_type_options' => $room_type_options
        ];

        // Render view
        $this->render('admin/rooms/create', $data);
    }

    /**
     * Edit room
     */
    public function edit($id)
    {
        // Get room with building
        $room = $this->Room_model->get($id, ['with' => ['building']]);

        if (!$room) {
            $this->session->set_flashdata('error', 'Room not found.');
            redirect('admin/rooms');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('building_id', 'Building', 'required|numeric');
            $this->form_validation->set_rules('name', 'Room Name', 'trim|required|max_length[50]');
            $this->form_validation->set_rules('room_number', 'Room Number', 'trim|required|max_length[20]');
            $this->form_validation->set_rules('capacity', 'Capacity', 'numeric');
            $this->form_validation->set_rules('room_type', 'Room Type', 'required|in_list[classroom,lab,lecture_hall,office,other]');
            $this->form_validation->set_rules('notes', 'Notes', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Check if room number is unique for this building
                $building_id = $this->input->post('building_id');
                $room_number = $this->input->post('room_number');

                if (!$this->Room_model->is_room_number_unique($room_number, $building_id, $id)) {
                    $this->session->set_flashdata('error', 'This room number already exists in the selected building.');
                } else {
                    // Prepare room data
                    $room_data = [
                        'building_id' => $building_id,
                        'name' => $this->input->post('name'),
                        'room_number' => $room_number,
                        'capacity' => $this->input->post('capacity') ? $this->input->post('capacity') : NULL,
                        'room_type' => $this->input->post('room_type'),
                        'notes' => $this->input->post('notes'),
                        'is_active' => $this->input->post('is_active') ? 1 : 0
                    ];

                    // Update room
                    $updated = $this->Room_model->update($id, $room_data);

                    if ($updated) {
                        $this->session->set_flashdata('success', 'Room updated successfully.');
                        redirect('admin/rooms');
                    } else {
                        $this->session->set_flashdata('error', 'Failed to update room. Please try again.');
                    }
                }
            }
        }

        // Get building options
        $building_options = $this->Building_model->get_dropdown_options();

        // Get schedules using this room
        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name
        ');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');
        $this->db->where('course_schedules.room_id', $id);
        $this->db->order_by('course_schedules.day_of_week', 'ASC');
        $this->db->order_by('course_schedules.start_time', 'ASC');
        $schedules = $this->db->get()->result();

        // Set view data
        $data = [
            'title' => 'Edit Room',
            'room' => $room,
            'building_options' => $building_options,
            'schedules' => $schedules
        ];

        // Render view
        $this->render('admin/rooms/edit', $data);
    }

    /**
     * View room
     */
    public function view($id)
    {
        // Get room with building
        $room = $this->Room_model->get($id, ['with' => ['building']]);

        if (!$room) {
            $this->session->set_flashdata('error', 'Room not found.');
            redirect('admin/rooms');
        }

        // Get schedules for this room
        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name
        ');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');
        $this->db->where('course_schedules.room_id', $id);
        $this->db->order_by('course_schedules.day_of_week', 'ASC');
        $this->db->order_by('course_schedules.start_time', 'ASC');
        $schedules = $this->db->get()->result();

        // Format schedules by day
        $schedules_by_day = [];
        foreach ($schedules as $schedule) {
            $day = $schedule->day_of_week;
            if (!isset($schedules_by_day[$day])) {
                $schedules_by_day[$day] = [];
            }
            $schedules_by_day[$day][] = $schedule;
        }

        // Set view data
        $data = [
            'title' => 'Room Details',
            'room' => $room,
            'schedules' => $schedules,
            'schedules_by_day' => $schedules_by_day
        ];

        // Render view
        $this->render('admin/rooms/view', $data);
    }

    /**
     * Delete room
     */
    public function delete($id)
    {
        // Get room
        $room = $this->Room_model->get($id);

        if (!$room) {
            $this->session->set_flashdata('error', 'Room not found.');
            redirect('admin/rooms');
        }

        // Check if room is used in schedules
        $this->db->where('room_id', $id);
        $schedule_count = $this->db->count_all_results('course_schedules');

        if ($schedule_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete room that is used in schedules. Update those schedules first or set the room to inactive.');
            redirect('admin/rooms');
        }

        // Delete room
        $deleted = $this->Room_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Room deleted successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to delete room. Please try again.');
        }

        redirect('admin/rooms');
    }

    /**
     * Get rooms by building (AJAX)
     */
    public function get_by_building()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $building_id = $this->input->post('building_id');

        if (!$building_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Building ID is required']));
            return;
        }

        // Get rooms for this building
        $rooms = $this->Room_model->get_by_building($building_id);

        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'data' => $rooms
        ]));
    }

    /**
     * Check if room number is unique for a building (AJAX)
     */
    public function check_room_number()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $room_number = $this->input->post('room_number');
        $building_id = $this->input->post('building_id');
        $room_id = $this->input->post('room_id');

        if (!$room_number || !$building_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Room number and building ID are required'
            ]));
            return;
        }

        // Check if room number exists in this building
        $is_unique = $this->Room_model->is_room_number_unique($room_number, $building_id, $room_id);

        if ($is_unique) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'success',
                'message' => 'Room number is available'
            ]));
        } else {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'This room number already exists in the selected building'
            ]));
        }
    }

    /**
     * Toggle room status
     */
    public function toggle_status($id)
    {
        // Get room
        $room = $this->Room_model->get($id);

        if (!$room) {
            $this->session->set_flashdata('error', 'Room not found.');
            redirect('admin/rooms');
        }

        // Toggle status
        $status = $room->is_active ? 0 : 1;
        $updated = $this->Room_model->update($id, ['is_active' => $status]);

        if ($updated) {
            $status_text = $status ? 'activated' : 'deactivated';
            $this->session->set_flashdata('success', 'Room has been ' . $status_text . ' successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to update room status. Please try again.');
        }

        redirect('admin/rooms');
    }
}
