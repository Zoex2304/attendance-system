<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\student\Dashboard.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Student Dashboard Controller
 * Handles student dashboard functionality
 */
class Dashboard extends Student_Controller
{

    /**
     * Constructor
     */
    // Load models in student/Dashboard.php constructor
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Student_model',
            'Course_model',
            'Attendance_record_model',
            'Program_model' // Added Program_model
        ]);
    }

    /**
     * Dashboard index
     */
    public function index()
    {
        // Get student details with program information
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get program information explicitly
        $program = $this->Program_model->get($student->program_id);
        if ($program) {
            $student->program = $program;
        }

        // Get dashboard data
        $data = [
            'title' => 'Student Dashboard',
            'student' => $student,
            'stats' => $this->_get_dashboard_stats($student->id),
            'recent_attendance' => $this->_get_recent_attendance($student->id),
            'active_sessions' => $this->_get_active_sessions($student->program_id),
            'upcoming_sessions' => $this->_get_upcoming_sessions($student->program_id),
            'attendance_chart_data' => $this->_get_attendance_chart_data($student->id)
        ];

        // Render dashboard
        $this->render('student/dashboard/index', $data);
    }

    /**
     * Get dashboard statistics
     * 
     * @param int $student_id Student ID
     * @return array Statistics
     */
    private function _get_dashboard_stats($student_id)
    {
        // Get all attendance statistics
        $all_stats = $this->Attendance_record_model->get_student_statistics($student_id);

        // Get current month statistics
        $month_start = date('Y-m-01');
        $month_end = date('Y-m-t');
        $month_stats = $this->Attendance_record_model->get_student_statistics($student_id, [
            'date_from' => $month_start,
            'date_to' => $month_end
        ]);

        // Default values in case stats are not available
        $default_stats = [
            'total_sessions' => 0,
            'attended_sessions' => 0,
            'attendance_rate' => 0,
            'by_method' => [
                'qr_code' => 0,
                'random_code' => 0,
                'nim_input' => 0
            ]
        ];

        // Use default stats if empty
        $all_stats = is_array($all_stats) ? $all_stats : $default_stats;
        $month_stats = is_array($month_stats) ? $month_stats : $default_stats;

        return [
            'total_sessions' => $all_stats['total_sessions'],
            'attended_sessions' => $all_stats['attended_sessions'],
            'attendance_rate' => $all_stats['attendance_rate'],
            'month_sessions' => $month_stats['total_sessions'],
            'month_attended' => $month_stats['attended_sessions'],
            'month_rate' => $month_stats['attendance_rate'],
            'qr_scans' => isset($all_stats['by_method']['qr_code']) ? $all_stats['by_method']['qr_code'] : 0,
            'code_entries' => isset($all_stats['by_method']['random_code']) ? $all_stats['by_method']['random_code'] : 0,
            'manual_entries' => isset($all_stats['by_method']['nim_input']) ? $all_stats['by_method']['nim_input'] : 0
        ];
    }

    /**
     * Get recent attendance records
     * 
     * @param int $student_id Student ID
     * @param int $limit Limit
     * @return array Attendance records
     */
    private function _get_recent_attendance($student_id, $limit = 5)
    {
        // Get recent attendance records
        return $this->Attendance_record_model->get_student_report($student_id, ['limit' => $limit]);
    }

    /**
     * Get active attendance sessions
     * 
     * @param int $program_id Program ID
     * @param int $limit Limit
     * @return array Active sessions
     */
    private function _get_active_sessions($program_id, $limit = 5)
    {
        // Get active sessions for student's program
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.is_active', 1);
        $this->db->where('attendance_sessions.session_date', date('Y-m-d'));
        $this->db->where('courses.program_id', $program_id);
        $this->db->order_by('attendance_sessions.start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get upcoming attendance sessions
     * 
     * @param int $program_id Program ID
     * @param int $limit Limit
     * @return array Upcoming sessions
     */
    private function _get_upcoming_sessions($program_id, $limit = 5)
    {
        // Get upcoming sessions for student's program
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.session_date >=', date('Y-m-d'));
        $this->db->where('courses.program_id', $program_id);
        $this->db->order_by('attendance_sessions.session_date', 'ASC');
        $this->db->order_by('attendance_sessions.start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get attendance chart data
     * 
     * @param int $student_id Student ID
     * @return array Chart data
     */
    private function _get_attendance_chart_data($student_id)
    {
        // Get attendance data per course
        $this->db->select('
            courses.name as course_name,
            courses.code as course_code,
            COUNT(attendance_records.id) as attendance_count,
            (
                SELECT COUNT(*) FROM attendance_sessions
                WHERE attendance_sessions.course_id = courses.id
            ) as total_sessions
        ');
        $this->db->from('attendance_records');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_records.student_id', $student_id);
        $this->db->group_by('courses.id');
        $this->db->order_by('courses.name', 'ASC');

        $query = $this->db->get();
        $results = $query->result();

        // Format data for chart
        $data = [];
        foreach ($results as $result) {
            $data[] = [
                'course' => $result->course_code,
                'attended' => (int) $result->attendance_count,
                'total' => (int) $result->total_sessions,
                'percentage' => ($result->total_sessions > 0) ? round(($result->attendance_count / $result->total_sessions) * 100, 2) : 0
            ];
        }

        return $data;
    }
}