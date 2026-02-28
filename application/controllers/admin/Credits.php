<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Credits Controller
 * Handles credit hour definitions management
 */
class Credits extends Admin_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Credit_definition_model',
            'Program_model',
            'Course_model' // Added for related courses management
        ]);

        // Load libraries
        $this->load->library(['form_validation']);
    }

    /**
     * Credit definitions list
     */
    public function index()
    {
        // Get credit definitions with program details
        $credits = $this->Credit_definition_model->get_all_with_program();

        // Get counts of courses using each credit definition
        foreach ($credits as &$credit) {
            $this->db->where('credit_definition_id', $credit->id);
            $credit->courses_count = $this->db->count_all_results('courses');
        }

        // Set view data
        $data = [
            'title' => 'Credit Hour Definitions',
            'credits' => $credits
        ];

        // Render view
        $this->render('admin/credits/index', $data);
    }

    /**
     * Create new credit definition
     */
    public function create()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('program_id', 'Program', 'required|numeric');
            $this->form_validation->set_rules('name', 'Name', 'required|max_length[50]');
            $this->form_validation->set_rules('credit_hours', 'Credit Hours', 'required|numeric');
            $this->form_validation->set_rules('minutes_per_credit', 'Minutes Per Credit', 'required|numeric');
            $this->form_validation->set_rules('description', 'Description', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Prepare credit data
                $credit_data = [
                    'program_id' => $this->input->post('program_id'),
                    'name' => $this->input->post('name'),
                    'credit_hours' => $this->input->post('credit_hours'),
                    'minutes_per_credit' => $this->input->post('minutes_per_credit'),
                    'description' => $this->input->post('description')
                ];

                // Insert credit definition
                $credit_id = $this->Credit_definition_model->insert($credit_data);

                if ($credit_id) {
                    $this->session->set_flashdata('success', 'Credit hour definition created successfully.');

                    // Log action
                    $this->log_library->info('Admin created credit hour definition', [
                        'admin_id' => $this->user->id,
                        'credit_id' => $credit_id
                    ]);

                    // Redirect to credit list
                    redirect('admin/credits');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create credit hour definition. Please try again.');
                }
            }
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options();

        // Set view data
        $data = [
            'title' => 'Create Credit Hour Definition',
            'program_options' => $program_options
        ];

        // Render view
        $this->render('admin/credits/create', $data);
    }

    /**
     * Edit credit definition
     * 
     * @param int $id Credit definition ID
     */
    public function edit($id)
    {
        // Get credit definition details
        $credit = $this->Credit_definition_model->get($id, ['with' => ['program']]);

        if (!$credit) {
            $this->session->set_flashdata('error', 'Credit hour definition not found.');
            redirect('admin/credits');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('program_id', 'Program', 'required|numeric');
            $this->form_validation->set_rules('name', 'Name', 'required|max_length[50]');
            $this->form_validation->set_rules('credit_hours', 'Credit Hours', 'required|numeric');
            $this->form_validation->set_rules('minutes_per_credit', 'Minutes Per Credit', 'required|numeric');
            $this->form_validation->set_rules('description', 'Description', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Prepare credit data
                $credit_data = [
                    'program_id' => $this->input->post('program_id'),
                    'name' => $this->input->post('name'),
                    'credit_hours' => $this->input->post('credit_hours'),
                    'minutes_per_credit' => $this->input->post('minutes_per_credit'),
                    'description' => $this->input->post('description')
                ];

                // Update credit definition
                $updated = $this->Credit_definition_model->update($id, $credit_data);

                if ($updated) {
                    $this->session->set_flashdata('success', 'Credit hour definition updated successfully.');

                    // Log action
                    $this->log_library->info('Admin updated credit hour definition', [
                        'admin_id' => $this->user->id,
                        'credit_id' => $id
                    ]);

                    // Redirect to credit list
                    redirect('admin/credits');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update credit hour definition. Please try again.');
                }
            }
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options();

        // Get courses using this credit definition
        $this->db->select('courses.*, programs.name as program_name');
        $this->db->from('courses');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('courses.credit_definition_id', $id);
        $this->db->order_by('courses.name', 'ASC');
        $related_courses = $this->db->get()->result();

        // Set view data
        $data = [
            'title' => 'Edit Credit Hour Definition',
            'credit' => $credit,
            'program_options' => $program_options,
            'related_courses' => $related_courses
        ];

        // Render view
        $this->render('admin/credits/edit', $data);
    }

    /**
     * View credit definition details
     * 
     * @param int $id Credit definition ID
     */
    public function view($id)
    {
        // Get credit definition details
        $credit = $this->Credit_definition_model->get($id, ['with' => ['program']]);

        if (!$credit) {
            $this->session->set_flashdata('error', 'Credit hour definition not found.');
            redirect('admin/credits');
        }

        // Get courses using this credit definition
        $this->db->select('
            courses.*, 
            programs.name as program_name,
            (
                SELECT COUNT(*) FROM course_schedules 
                WHERE course_schedules.course_id = courses.id
            ) as schedules_count,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = courses.id
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as active_students_count
        ');
        $this->db->from('courses');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('courses.credit_definition_id', $id);
        $this->db->order_by('courses.name', 'ASC');
        $related_courses = $this->db->get()->result();

        // Set view data
        $data = [
            'title' => 'Credit Hour Definition Details',
            'credit' => $credit,
            'related_courses' => $related_courses,
            'total_courses' => count($related_courses)
        ];

        // Render view
        $this->render('admin/credits/view', $data);
    }

    /**
     * Get credit definitions by program (AJAX)
     * Used in courses create/edit form
     */
    public function get_by_program()
    {
        // Check if this is an AJAX request
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get program_id from POST
        $program_id = $this->input->post('program_id');

        if (!$program_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Program ID is required'
            ]));
            return;
        }

        // Get credit definitions for this program
        $credit_definitions = $this->Credit_definition_model->get_by_program($program_id);

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'data' => $credit_definitions
        ]));
    }

    /**
     * Delete credit definition
     * 
     * @param int $id Credit definition ID
     */
    public function delete($id)
    {
        // Get credit definition
        $credit = $this->Credit_definition_model->get($id);

        if (!$credit) {
            $this->session->set_flashdata('error', 'Credit hour definition not found.');
            redirect('admin/credits');
        }

        // Check if the credit definition is used by any courses
        $this->db->where('credit_definition_id', $id);
        $course_count = $this->db->count_all_results('courses');

        if ($course_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete credit hour definition that is used by ' . $course_count . ' course(s). Please update those courses first to use a different credit definition or set to NULL.');
            redirect('admin/credits');
        }

        // Delete credit definition
        $deleted = $this->Credit_definition_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Credit hour definition deleted successfully.');

            // Log action
            $this->log_library->info('Admin deleted credit hour definition', [
                'admin_id' => $this->user->id,
                'credit_id' => $id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete credit hour definition. Please try again.');
        }

        // Redirect to credit list
        redirect('admin/credits');
    }

    /**
     * Calculate course hours based on credit definition
     * AJAX endpoint for course form calculations
     */
    public function calculate_hours()
    {
        // Check if this is an AJAX request
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get parameters from POST
        $credit_definition_id = $this->input->post('credit_definition_id');
        $credits = $this->input->post('credits');

        if (!$credit_definition_id || !$credits) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Credit definition ID and credits are required'
            ]));
            return;
        }

        // Get credit definition
        $credit_definition = $this->Credit_definition_model->get($credit_definition_id);

        if (!$credit_definition) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Credit definition not found'
            ]));
            return;
        }

        // Calculate total minutes
        $total_minutes = $credit_definition->minutes_per_credit * $credits;

        // Convert to hours and minutes
        $hours = floor($total_minutes / 60);
        $minutes = $total_minutes % 60;

        // Calculate sessions per week (assuming 16-week semester)
        $total_hours_per_semester = $total_minutes / 60;
        $sessions_per_week = round($total_hours_per_semester / 16, 1);
        
        // Calculate recommended session length (for 1 session per week)
        $single_session_minutes = $total_minutes / 16;
        $single_session_hours = floor($single_session_minutes / 60);
        $single_session_mins = round($single_session_minutes % 60);
        
        // Calculate for 2 sessions per week
        $two_sessions_minutes = $total_minutes / 32;
        $two_sessions_hours = floor($two_sessions_minutes / 60);
        $two_sessions_mins = round($two_sessions_minutes % 60);

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'data' => [
                'total_minutes' => $total_minutes,
                'hours_display' => $hours . 'h ' . $minutes . 'm',
                'sessions_per_week' => $sessions_per_week,
                'single_session' => [
                    'hours' => $single_session_hours,
                    'minutes' => $single_session_mins,
                    'display' => $single_session_hours . 'h ' . $single_session_mins . 'm'
                ],
                'two_sessions' => [
                    'hours' => $two_sessions_hours,
                    'minutes' => $two_sessions_mins,
                    'display' => $two_sessions_hours . 'h ' . $two_sessions_mins . 'm'
                ]
            ]
        ]));
    }

    /**
     * Batch update courses
     * Change credit definition for multiple courses at once
     */
    public function batch_update()
    {
        // Check if this is a POST request
        if ($this->input->method() !== 'post') {
            redirect('admin/credits');
        }

        // Get parameters from POST
        $source_id = $this->input->post('source_id');
        $target_id = $this->input->post('target_id');

        if (!$source_id || !$target_id) {
            $this->session->set_flashdata('error', 'Source and target credit definitions are required.');
            redirect('admin/credits');
        }

        // Get source and target credit definitions
        $source = $this->Credit_definition_model->get($source_id, ['with' => ['program']]);
        $target = $this->Credit_definition_model->get($target_id, ['with' => ['program']]);

        if (!$source || !$target) {
            $this->session->set_flashdata('error', 'Source or target credit definition not found.');
            redirect('admin/credits');
        }

        // Get courses using the source credit definition
        $this->db->where('credit_definition_id', $source_id);
        $courses = $this->db->get('courses')->result();

        // Update courses to use the target credit definition
        $this->db->where('credit_definition_id', $source_id);
        $updated = $this->db->update('courses', ['credit_definition_id' => $target_id]);

        if ($updated) {
            $this->session->set_flashdata('success', 'Successfully updated ' . count($courses) . ' course(s) from "' . $source->name . '" to "' . $target->name . '" credit definition.');

            // Log action
            $this->log_library->info('Admin performed batch credit definition update', [
                'admin_id' => $this->user->id,
                'source_id' => $source_id,
                'target_id' => $target_id,
                'courses_updated' => count($courses)
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to update courses. Please try again.');
        }

        // Redirect to credit list
        redirect('admin/credits');
    }
}