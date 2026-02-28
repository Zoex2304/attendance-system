<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\teacher\Dashboard.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Dashboard Controller
 * Handles teacher dashboard functionality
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
            'Attendance_record_model',
            'Attendance_session_model',
            'Qr_code_model'
        ]);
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

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);

        // Get active course
        $active_course = $this->Teacher_course_model->get_active_course($teacher->id);

        // Get dashboard data
        $data = [
            'title' => 'Teacher Dashboard',
            'teacher' => $teacher,
            'assigned_courses' => $assigned_courses,
            'active_course' => $active_course,
            'stats' => $this->_get_dashboard_stats($teacher->id),
            'recent_sessions' => $this->_get_recent_sessions($teacher->id, 5),
            'upcoming_sessions' => $this->_get_upcoming_sessions($teacher->id, 5)
        ];

        // Render dashboard
        $this->render('teacher/dashboard/index', $data);
    }

    /**
     * Generate QR code for attendance
     */
    public function generate_qr()
    {
        // Check if AJAX request
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$teacher) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Teacher profile not found.']));
            return;
        }

        // Get active session ID from POST
        $session_id = $this->input->post('session_id');
        
        if (!$session_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'No active session selected.']));
            return;
        }

        // Check if session belongs to this teacher
        $session = $this->Attendance_session_model->get($session_id);
        
        if (!$session) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Session not found.']));
            return;
        }

        // Generate QR code for this session
        $qr_code = $this->Qr_code_model->generate_for_session($session_id, 0.5); // 30 seconds expiry
        
        if (!$qr_code) {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Failed to generate QR code.']));
            return;
        }

        // Generate QR code image
        $qr_image = $this->Qrcode_library->generate($qr_code->qr_value);

        // Return QR code data
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'qr_image' => $qr_image,
            'random_code' => $qr_code->random_code,
            'expires_at' => strtotime($qr_code->expires_at) * 1000 // Convert to milliseconds for JS
        ]));
    }

    /**
     * Set active course
     */
    public function set_active_course()
    {
        // Check if AJAX request
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$teacher) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Teacher profile not found.']));
            return;
        }

        // Get assignment ID from POST
        $assignment_id = $this->input->post('assignment_id');
        
        if (!$assignment_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'No course selected.']));
            return;
        }

        // Set active course
        $success = $this->Teacher_course_model->set_active_course($teacher->id, $assignment_id);
        
        if (!$success) {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['error' => 'Failed to set active course.']));
            return;
        }

        // Get updated active course
        $active_course = $this->Teacher_course_model->get_active_course($teacher->id);

        // Return success
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'success' => true,
            'message' => 'Active course set successfully.',
            'course' => $active_course
        ]));
    }

    /**
     * Get dashboard statistics
     * 
     * @param int $teacher_id Teacher ID
     * @return array Statistics
     */
    private function _get_dashboard_stats($teacher_id)
    {
        // Get total courses assigned
        $total_courses = count($this->Teacher_model->get_assigned_courses($teacher_id));

        // Get all attendance sessions created by this teacher
        $this->db->where('created_by_teacher_id', $teacher_id);
        $total_sessions = $this->db->count_all_results('attendance_sessions');

        // Get attendance records for teacher's sessions
        $this->db->select('COUNT(DISTINCT attendance_records.student_id) as total_attendances');
        $this->db->from('attendance_records');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);
        $query = $this->db->get();
        $total_attendances = $query->row()->total_attendances;

        // Get current month statistics
        $month_start = date('Y-m-01');
        $month_end = date('Y-m-t');

        $this->db->where('created_by_teacher_id', $teacher_id);
        $this->db->where('session_date >=', $month_start);
        $this->db->where('session_date <=', $month_end);
        $month_sessions = $this->db->count_all_results('attendance_sessions');

        return [
            'total_courses' => $total_courses,
            'total_sessions' => $total_sessions,
            'total_attendances' => $total_attendances,
            'month_sessions' => $month_sessions
        ];
    }

    /**
     * Get recent attendance sessions
     * 
     * @param int $teacher_id Teacher ID
     * @param int $limit Limit
     * @return array Sessions
     */
    private function _get_recent_sessions($teacher_id, $limit = 5)
    {
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code,
            (
                SELECT COUNT(*) FROM attendance_records 
                WHERE attendance_records.session_id = attendance_sessions.id
            ) as attendance_count
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);
        $this->db->order_by('attendance_sessions.session_date', 'DESC');
        $this->db->order_by('attendance_sessions.start_time', 'DESC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get upcoming attendance sessions
     * 
     * @param int $teacher_id Teacher ID
     * @param int $limit Limit
     * @return array Sessions
     */
    private function _get_upcoming_sessions($teacher_id, $limit = 5)
    {
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);
        $this->db->where('attendance_sessions.session_date >=', date('Y-m-d'));
        $this->db->order_by('attendance_sessions.session_date', 'ASC');
        $this->db->order_by('attendance_sessions.start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }
}