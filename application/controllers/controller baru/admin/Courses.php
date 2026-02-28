<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin Courses Controller
 * Handles course management for administrators
 */
class Courses extends Admin_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load required models
        $this->load->model([
            'Course_model',
            'Program_model',
            'Credit_definition_model',
            'Course_schedule_model',
            'Course_enrolment_model'
        ]);
        
        // Load form validation library
        $this->load->library('form_validation');
    }
    
    /**
     * Course list
     */
    public function index() {
        // Get filters from query string
        $filters = [
            'name' => $this->input->get('name'),
            'code' => $this->input->get('code'),
            'program_id' => $this->input->get('program_id'),
            'is_active' => $this->input->get('is_active'),
            'credit_definition_id' => $this->input->get('credit_definition_id')
        ];
        
        // Set up pagination
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        
        // Get courses with stats
        $courses_data = $this->Course_model->get_with_stats($filters, $limit, $offset);
        
        // Get options for filters
        $program_options = $this->Program_model->get_dropdown_options();
        $credit_definition_options = $this->Credit_definition_model->get_dropdown_options();
        
        // Set view data
        $data = [
            'title' => 'Courses',
            'courses' => $courses_data['records'],
            'filters' => $filters,
            'program_options' => $program_options,
            'credit_definition_options' => $credit_definition_options,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $courses_data['total'],
                'total_pages' => ceil($courses_data['total'] / $limit)
            ]
        ];
        
        // Render view
        $this->render('admin/courses/index', $data);
    }
    
    /**
     * Create new course
     */
    public function create() {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('program_id', 'Program', 'required|numeric');
            $this->form_validation->set_rules('name', 'Course Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Course Code', 'trim|required|max_length[20]|is_unique[courses.code]');
            $this->form_validation->set_rules('credits', 'Credits', 'required|numeric');
            $this->form_validation->set_rules('credit_definition_id', 'Credit Definition', 'numeric');
            
            if ($this->form_validation->run() === TRUE) {
                // Prepare course data
                $course_data = [
                    'program_id' => $this->input->post('program_id'),
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'description' => $this->input->post('description'),
                    'credits' => $this->input->post('credits'),
                    'credit_definition_id' => $this->input->post('credit_definition_id'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];
                
                // Insert course
                $course_id = $this->Course_model->insert($course_data);
                
                if ($course_id) {
                    $this->session->set_flashdata('success', 'Course created successfully.');
                    
                    // Check if the user wants to add schedules
                    if ($this->input->post('add_schedules')) {
                        redirect('admin/schedules/create_for_course/' . $course_id);
                    } else {
                        redirect('admin/courses');
                    }
                } else {
                    $this->session->set_flashdata('error', 'Failed to create course. Please try again.');
                }
            }
        }
        
        // Get program options
        $program_options = $this->Program_model->get_dropdown_options();
        
        // Get credit definition options
        $credit_definition_options = $this->Credit_definition_model->get_dropdown_options(true);
        
        // Set view data
        $data = [
            'title' => 'Create Course',
            'program_options' => $program_options,
            'credit_definition_options' => $credit_definition_options
        ];
        
        // Render view
        $this->render('admin/courses/create', $data);
    }
    
    /**
     * Edit course
     * 
     * @param int $id Course ID
     */
    public function edit($id) {
        // Get course details
        $course = $this->Course_model->get($id);
        
        if (!$course) {
            $this->session->set_flashdata('error', 'Course not found.');
            redirect('admin/courses');
        }
        
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('program_id', 'Program', 'required|numeric');
            $this->form_validation->set_rules('name', 'Course Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Course Code', 'trim|required|max_length[20]|callback_check_code_unique[' . $id . ']');
            $this->form_validation->set_rules('credits', 'Credits', 'required|numeric');
            $this->form_validation->set_rules('credit_definition_id', 'Credit Definition', 'numeric');
            
            if ($this->form_validation->run() === TRUE) {
                // Prepare course data
                $course_data = [
                    'program_id' => $this->input->post('program_id'),
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'description' => $this->input->post('description'),
                    'credits' => $this->input->post('credits'),
                    'credit_definition_id' => $this->input->post('credit_definition_id'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];
                
                // Update course
                $updated = $this->Course_model->update($id, $course_data);
                
                if ($updated) {
                    $this->session->set_flashdata('success', 'Course updated successfully.');
                    redirect('admin/courses');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update course. Please try again.');
                }
            }
        }
        
        // Get program options
        $program_options = $this->Program_model->get_dropdown_options();
        
        // Get credit definition options
        $credit_definition_options = $this->Credit_definition_model->get_dropdown_options(true);
        
        // Get course schedules
        $schedules = $this->Course_schedule_model->get_many_by(['course_id' => $id]);
        
        // Get enrollment statistics
        $enrollment_stats = $this->Course_model->get_enrollment_statistics($id);
        
        // Set view data
        $data = [
            'title' => 'Edit Course',
            'course' => $course,
            'program_options' => $program_options,
            'credit_definition_options' => $credit_definition_options,
            'schedules' => $schedules,
            'enrollment_stats' => $enrollment_stats
        ];
        
        // Render view
        $this->render('admin/courses/edit', $data);
    }
    
    /**
     * View course details
     * 
     * @param int $id Course ID
     */
    public function view($id) {
        // Get course with full details
        $course = $this->Course_model->get_with_full_details($id);
        
        if (!$course) {
            $this->session->set_flashdata('error', 'Course not found.');
            redirect('admin/courses');
        }
        
        // Get attendance statistics
        $attendance_stats = $this->Course_model->get_attendance_statistics($id);
        
        // Set view data
        $data = [
            'title' => 'Course Details',
            'course' => $course,
            'attendance_stats' => $attendance_stats
        ];
        
        // Render view
        $this->render('admin/courses/view', $data);
    }
    
    /**
     * Delete course
     * 
     * @param int $id Course ID
     */
    public function delete($id) {
        // Get course details
        $course = $this->Course_model->get($id);
        
        if (!$course) {
            $this->session->set_flashdata('error', 'Course not found.');
            redirect('admin/courses');
        }
        
        // Check if there are enrollments for this course
        $enrollments_count = $this->db->where('course_id', $id)->count_all_results('course_enrolments');
        
        if ($enrollments_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete course with existing enrollments. Set it to inactive instead.');
            redirect('admin/courses');
        }
        
        // Check if there are schedules for this course
        $schedules_count = $this->db->where('course_id', $id)->count_all_results('course_schedules');
        
        if ($schedules_count > 0) {
            // Delete related schedules
            $this->db->where('course_id', $id)->delete('course_schedules');
        }
        
        // Delete the course
        $deleted = $this->Course_model->delete($id);
        
        if ($deleted) {
            $this->session->set_flashdata('success', 'Course deleted successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to delete course. Please try again.');
        }
        
        redirect('admin/courses');
    }
    
    /**
     * Check if course code is unique (for edit validation)
     * 
     * @param string $code Course code
     * @param int $id Course ID
     * @return bool True if unique, false otherwise
     */
    public function check_code_unique($code, $id) {
        $existing = $this->Course_model->get_by(['code' => $code]);
        
        if ($existing && $existing->id != $id) {
            $this->form_validation->set_message('check_code_unique', 'The {field} must be unique.');
            return FALSE;
        }
        
        return TRUE;
    }
    
    /**
     * Get credit definitions by program (AJAX)
     */
    public function get_credit_definitions_by_program() {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $program_id = $this->input->post('program_id');
        
        if (!$program_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Program ID is required']));
            return;
        }
        
        // Get credit definitions for the program
        $this->load->model('Credit_definition_model');
        $definitions = $this->Credit_definition_model->get_by_program($program_id);
        
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'data' => $definitions
        ]));
    }
    
    /**
     * Calculate course hours (AJAX)
     */
    public function calculate_hours() {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $credit_definition_id = $this->input->post('credit_definition_id');
        $credits = $this->input->post('credits');
        
        if (!$credit_definition_id || !$credits) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Credit definition ID and credits are required']));
            return;
        }
        
        // Get credit definition
        $this->load->model('Credit_definition_model');
        $definition = $this->Credit_definition_model->get($credit_definition_id);
        
        if (!$definition) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Credit definition not found']));
            return;
        }
        
        // Calculate total minutes
        $total_minutes = $definition->minutes_per_credit * $credits;
        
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
}