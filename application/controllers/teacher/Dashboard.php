<?php
// Path: application/controllers/teacher/Dashboard.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Dashboard Controller
 * Handles dashboard functionality for teachers
 */
class Dashboard extends Teacher_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        // Load models
        $this->load->model([
            'Teacher_model',
            'Course_model',
            'Teacher_course_model',
            'Course_schedule_model'
        ]);
        // Load libraries
        $this->load->library(['Active_session_service']);
    }

    /**
     * Dashboard index
     */
    public function index()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Load necessary models
        $this->load->model('Teacher_course_model');
        $this->load->model('Course_model');

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);

        // Get active course
        $active_course = $this->Teacher_course_model->get_active_course($teacher->id);

        // ===== NEW CODE - Get active schedules first =====
        $current_day = strtolower(date('l'));
        $current_time = date('H:i:s');

        // Use the library method directly to get active schedules
        $active_schedules = $this->active_session_service->get_active_schedules_for_current_time(
            $teacher->id,
            $current_day,
            $current_time
        );

        // If we have an active schedule right now, we can use it to determine if QR code button should show
        $has_active_schedule = !empty($active_schedules);

        // Get upcoming schedules for today
        $upcoming_schedules = $this->active_session_service->get_upcoming_schedules_for_today($teacher->id);

        // Get next upcoming schedule
        $next_schedule = $this->active_session_service->get_next_upcoming_schedule($teacher->id);

        // Get weekly schedules
        $weekly_schedules = $this->Course_schedule_model->get_teacher_schedules($teacher->id, [
            'academic_year' => $this->Teacher_course_model->get_current_academic_year(),
            'semester' => $this->Teacher_course_model->get_current_semester(),
            'is_active' => 1
        ]);

        // Create basic stats array
        $stats = [
            'total_courses' => count($assigned_courses),
        ];

        // Set view data - including has_active_schedule and active_schedules
        $data = [
            'title' => 'Dashboard',
            'teacher' => $teacher,
            'assigned_courses' => $assigned_courses,
            'active_course' => $active_course,
            'next_schedule' => $next_schedule,
            'upcoming_schedules' => $upcoming_schedules,
            'weekly_schedules' => $weekly_schedules,
            'stats' => $stats,
            'has_active_schedule' => $has_active_schedule,
            'active_schedules' => $active_schedules
        ];
        // echo "<pre>";
        // print_r($data);
        // echo "</pre>";
        // die();
        // Render view
        $this->render('teacher/dashboard/index', $data);
    }

    /**
     * Set active course
     */
    public function set_active_course()
    {
        // Check if this is an AJAX request
        if (!$this->input->is_ajax_request()) {
            redirect('teacher/dashboard');
        }

        // Get assignment ID from POST
        $assignment_id = $this->input->post('assignment_id');
        if (!$assignment_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'error' => 'Assignment ID is required'
            ]));
            return;
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'error' => 'Teacher profile not found'
            ]));
            return;
        }

        // Set active course
        $success = $this->Teacher_course_model->set_active_course($teacher->id, $assignment_id);
        if ($success) {
            // Get course details for response
            $assignment = $this->db->select('courses.name, courses.code')
                ->from('teacher_courses')
                ->join('courses', 'courses.id = teacher_courses.course_id')
                ->where('teacher_courses.id', $assignment_id)
                ->get()
                ->row();
            $course_name = $assignment ? $assignment->name : '';
            $course_code = $assignment ? $assignment->code : '';

            // Return success response
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => true,
                'message' => 'Active course set to ' . $course_name . ' (' . $course_code . ')'
            ]));
        } else {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'error' => 'Failed to set active course'
            ]));
        }
    }

    /**
     * Get teacher statistics
     * 
     * @param int $teacher_id Teacher ID
     * @return array Statistics
     */
    private function _get_teacher_stats($teacher_id)
    {
        // Get total assigned courses
        $this->db->where('teacher_id', $teacher_id);
        $this->db->where('status', 'active');
        $total_courses = $this->db->count_all_results('teacher_courses');

        // Return stats
        return [
            'total_courses' => $total_courses,
        ];
    }

    /**
     * AJAX endpoint to check for schedule changes
     */
    public function check_schedule_updates()
    {
        // Check if this is an AJAX request
        if (!$this->input->is_ajax_request()) {
            redirect('teacher/dashboard');
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'error' => 'Teacher profile not found'
            ]));
            return;
        }

        // Get next upcoming schedule
        $next_schedule = $this->active_session_service->get_next_upcoming_schedule($teacher->id);

        // Prepare response data
        $response = [
            'success' => true,
            'next_schedule_time' => $next_schedule ? $next_schedule->start_time : null,
            'current_time' => date('H:i:s')
        ];

        // Return response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }
}
