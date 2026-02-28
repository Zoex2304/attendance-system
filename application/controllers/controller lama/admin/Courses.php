<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\admin\Courses.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Courses Controller
 * Handles course management functionality
 */
class Courses extends Admin_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Course_model',
            'Program_model',
            'Teacher_course_model',
            'Attendance_session_model'
        ]);

        // Load libraries
        $this->load->library(['form_validation']);
    }

    /**
     * Courses index
     */
    public function index()
    {
        // Get filters from query string
        $filters = [
            'name' => $this->input->get('name'),
            'code' => $this->input->get('code'),
            'program_id' => $this->input->get('program_id'),
            'is_active' => $this->input->get('is_active')
        ];

        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get courses with stats
        $courses = $this->Course_model->get_with_stats($filters, $limit, $offset);

        // Count total courses for pagination
        $this->db->from('courses');
        if (!empty($filters['name'])) {
            $this->db->like('name', $filters['name']);
        }
        if (!empty($filters['code'])) {
            $this->db->like('code', $filters['code']);
        }
        if (!empty($filters['program_id'])) {
            $this->db->where('program_id', $filters['program_id']);
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('is_active', $filters['is_active']);
        }
        $total_courses = $this->db->count_all_results();

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options(true);

        // Set view data
        $data = [
            'title' => 'Manage Courses',
            'courses' => $courses,
            'filters' => $filters,
            'program_options' => $program_options,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total_courses / $limit),
                'total_records' => $total_courses
            ]
        ];

        // Render view
        $this->render('admin/courses/index', $data);
    }

    /**
     * Create new course
     */
    public function create()
    {
        // Get program options
        $program_options = $this->Program_model->get_dropdown_options(true);

        // Get credit definition options
        $this->load->model('Credit_definition_model');
        $credit_definition_options = $this->Credit_definition_model->get_dropdown_options(true);

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Course Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Course Code', 'trim|required|max_length[20]|is_unique[courses.code]');
            $this->form_validation->set_rules('program_id', 'Program', 'trim|required|numeric');
            $this->form_validation->set_rules('credits', 'Credits', 'trim|numeric');
            $this->form_validation->set_rules('credit_definition_id', 'Credit Definition', 'trim|numeric');
            $this->form_validation->set_rules('description', 'Description', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Prepare course data
                $course_data = [
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'program_id' => $this->input->post('program_id'),
                    'credits' => $this->input->post('credits'),
                    'credit_definition_id' => $this->input->post('credit_definition_id'),
                    'description' => $this->input->post('description'),
                    'is_active' => $this->input->post('is_active') ? '1' : '0'
                ];

                // Create course
                $course_id = $this->Course_model->insert($course_data);

                if ($course_id) {
                    // Set success message
                    $this->session->set_flashdata('success', 'Course created successfully.');

                    // Log action
                    $this->log_library->info('Admin created course', [
                        'admin_id' => $this->user->admin->id,
                        'course_id' => $course_id,
                        'course_name' => $course_data['name']
                    ]);

                    // Redirect to courses list
                    redirect('admin/courses');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create course. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Add New Course',
            'program_options' => $program_options,
            'credit_definition_options' => $credit_definition_options
        ];

        // Render view
        $this->render('admin/courses/create', $data);
    }

    /**
     * Edit course
     * 
     * @param int $course_id Course ID
     */
    public function edit($course_id)
    {
        // Get course details
        $course = $this->Course_model->get($course_id);

        if (!$course) {
            $this->session->set_flashdata('error', 'Course not found.');
            redirect('admin/courses');
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options(true);

        // Get credit definition options
        $this->load->model('Credit_definition_model');
        $credit_definition_options = $this->Credit_definition_model->get_dropdown_options(true);

        // Get course statistics
        $stats = $this->_get_course_stats($course_id);

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $code_rule = $this->input->post('code') !== $course->code ? '|is_unique[courses.code]' : '';
            $this->form_validation->set_rules('name', 'Course Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Course Code', 'trim|required|max_length[20]' . $code_rule);
            $this->form_validation->set_rules('program_id', 'Program', 'trim|required|numeric');
            $this->form_validation->set_rules('credits', 'Credits', 'trim|numeric');
            $this->form_validation->set_rules('credit_definition_id', 'Credit Definition', 'trim|numeric');
            $this->form_validation->set_rules('description', 'Description', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Prepare course data
                $course_data = [
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'program_id' => $this->input->post('program_id'),
                    'credits' => $this->input->post('credits'),
                    'credit_definition_id' => $this->input->post('credit_definition_id'),
                    'description' => $this->input->post('description'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Update course
                $updated = $this->Course_model->update($course_id, $course_data);

                if ($updated) {
                    // Set success message
                    $this->session->set_flashdata('success', 'Course updated successfully.');

                    // Log action
                    $this->log_library->info('Admin updated course', [
                        'admin_id' => $this->user->admin->id,
                        'course_id' => $course_id,
                        'course_name' => $course_data['name']
                    ]);

                    // Redirect to courses list
                    redirect('admin/courses');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update course. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Edit Course',
            'course' => $course,
            'program_options' => $program_options,
            'credit_definition_options' => $credit_definition_options,
            'stats' => $stats
        ];

        // Render view
        $this->render('admin/courses/edit', $data);
    }

    /**
     * Delete course
     * 
     * @param int $course_id Course ID
     */
    public function delete($course_id)
    {
        // Get course details
        $course = $this->Course_model->get($course_id);

        if (!$course) {
            $this->session->set_flashdata('error', 'Course not found.');
            redirect('admin/courses');
        }

        // Check if course is used in sessions
        $this->db->where('course_id', $course_id);
        $sessions_count = $this->db->count_all_results('attendance_sessions');

        if ($sessions_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete course that is used in attendance sessions. Please delete the sessions first or deactivate the course instead.');
            redirect('admin/courses');
        }

        // Check if course is assigned to teachers
        $this->db->where('course_id', $course_id);
        $assignments_count = $this->db->count_all_results('teacher_courses');

        if ($assignments_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete course that is assigned to teachers. Please remove the assignments first or deactivate the course instead.');
            redirect('admin/courses');
        }

        // Delete course
        $deleted = $this->Course_model->delete($course_id);

        if ($deleted) {
            // Set success message
            $this->session->set_flashdata('success', 'Course deleted successfully.');

            // Log action
            $this->log_library->info('Admin deleted course', [
                'admin_id' => $this->user->admin->id,
                'course_id' => $course_id,
                'course_name' => $course->name
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete course. Please try again.');
        }

        // Redirect to courses list
        redirect('admin/courses');
    }

    /**
     * Get course statistics
     * 
     * @param int $course_id Course ID
     * @return object Statistics
     */
    private function _get_course_stats($course_id)
    {
        // Get total sessions
        $this->db->where('course_id', $course_id);
        $total_sessions = $this->db->count_all_results('attendance_sessions');

        // Get active sessions
        $this->db->where('course_id', $course_id);
        $this->db->where('is_active', 1);
        $active_sessions = $this->db->count_all_results('attendance_sessions');

        // Get teacher assignments
        $this->db->where('course_id', $course_id);
        $teacher_assignments = $this->db->count_all_results('teacher_courses');

        // Return stats object
        return (object) [
            'total_sessions' => $total_sessions,
            'active_sessions' => $active_sessions,
            'teacher_assignments' => $teacher_assignments
        ];
    }
}
