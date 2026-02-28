<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\admin\Dashboard.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin Dashboard Controller
 * Handles admin dashboard functionality
 */
class Dashboard extends Admin_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load models
        $this->load->model([
            'Student_model',
            'Program_model',
            'Course_model',
            'Attendance_record_model'
        ]);
    }
    
    /**
     * Dashboard index
     */
    public function index() {
        // Get dashboard statistics
        $data = [
            'title' => 'Admin Dashboard',
            'stats' => $this->_get_dashboard_stats(),
            'recent_students' => $this->_get_recent_students(),
            'attendance_chart_data' => $this->_get_attendance_chart_data()
        ];
        
        // Render dashboard
        $this->render('admin/dashboard/index', $data);
    }
    
    /**
     * Get dashboard statistics
     * 
     * @return array Statistics
     */
    private function _get_dashboard_stats() {
        return [
            'total_students' => $this->Student_model->count(),
            'total_programs' => $this->Program_model->count(),
            'total_courses' => $this->Course_model->count(),
            'total_attendance' => $this->Attendance_record_model->count(),
            'today_attendance' => $this->_count_today_attendance()
        ];
    }
    
    /**
     * Count today's attendance records
     * 
     * @return int Count
     */
    private function _count_today_attendance() {
        $this->db->select('attendance_records.id');
        $this->db->from('attendance_records');
        $this->db->where('DATE(attendance_records.created_at)', date('Y-m-d'));
        return $this->db->count_all_results();
    }
    
    /**
     * Get recently registered students
     * 
     * @param int $limit Limit
     * @return array Students
     */
    private function _get_recent_students($limit = 5) {
        // Get recent students with program
        $this->db->select('
            students.*,
            users.email,
            users.is_active,
            programs.name as program_name
        ');
        $this->db->from('students');
        $this->db->join('users', 'users.id = students.user_id');
        $this->db->join('programs', 'programs.id = students.program_id');
        $this->db->order_by('students.id', 'DESC');
        $this->db->limit($limit);
        
        $query = $this->db->get();
        return $query->result();
    }
    
    /**
     * Get attendance chart data
     * 
     * @return array Chart data
     */
    private function _get_attendance_chart_data() {
        // Get attendance data for the last 7 days
        $data = [];
        
        // Define date range (last 7 days)
        $start_date = date('Y-m-d', strtotime('-6 days'));
        $end_date = date('Y-m-d');
        
        // Get dates between start and end
        $dates = [];
        $current = strtotime($start_date);
        $end = strtotime($end_date);
        
        while ($current <= $end) {
            $dates[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }
        
        // Get attendance count for each date
        foreach ($dates as $date) {
            // Count attendance records for this date
            $this->db->where('DATE(created_at)', $date);
            $attendance_count = $this->Attendance_record_model->count();
            
            // Add to data array
            $data[] = [
                'date' => date('D, M j', strtotime($date)),
                'attendance' => $attendance_count
            ];
        }
        
        return $data;
    }
}