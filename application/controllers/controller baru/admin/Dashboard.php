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
            'Attendance_record_model',
            'Course_enrolment_model', // Added for enrollment statistics
            'Course_schedule_model',  // Added for schedule statistics
            'Teacher_model'           // Added for teacher statistics
        ]);
    }
    
    /**
     * Dashboard index
     */
    public function index() {
        // Get current academic year and semester
        $current_academic_year = $this->get_current_academic_year();
        $current_semester = $this->get_current_semester();
        
        // Get dashboard statistics
        $data = [
            'title' => 'Admin Dashboard',
            'stats' => $this->_get_dashboard_stats(),
            'recent_students' => $this->_get_recent_students(),
            'attendance_chart_data' => $this->_get_attendance_chart_data(),
            'enrollment_chart_data' => $this->_get_enrollment_chart_data($current_academic_year, $current_semester),
            'current_academic_year' => $current_academic_year,
            'current_semester' => $current_semester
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
        // Get current academic year and semester
        $current_academic_year = $this->get_current_academic_year();
        $current_semester = $this->get_current_semester();
        
        // Get enrollment statistics for current semester
        $active_enrollments = $this->db->where([
            'academic_year' => $current_academic_year,
            'semester' => $current_semester,
            'status' => 'active',
            'is_approved' => 1
        ])->count_all_results('course_enrolments');
        
        // Get pending enrollments for current semester
        $pending_enrollments = $this->db->where([
            'academic_year' => $current_academic_year,
            'semester' => $current_semester,
            'status' => 'active',
            'is_approved' => 0
        ])->count_all_results('course_enrolments');
        
        // Get active schedules for current semester
        $active_schedules = $this->db->where([
            'academic_year' => $current_academic_year,
            'semester' => $current_semester,
            'is_active' => 1
        ])->count_all_results('course_schedules');
        
        return [
            'total_students' => $this->Student_model->count(),
            'total_programs' => $this->Program_model->count(),
            'total_courses' => $this->Course_model->count(),
            'total_attendance' => $this->Attendance_record_model->count(),
            'today_attendance' => $this->_count_today_attendance(),
            'active_enrollments' => $active_enrollments,
            'pending_enrollments' => $pending_enrollments,
            'active_schedules' => $active_schedules,
            'active_teachers' => $this->_count_active_teachers()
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
        $this->db->where('DATE(attendance_records.attendance_time)', date('Y-m-d'));
        return $this->db->count_all_results();
    }

    /**
     * Count active teachers
     * 
     * @return int Count
     */
    private function _count_active_teachers() {
        $this->db->select('teachers.id');
        $this->db->from('teachers');
        $this->db->join('users', 'users.id = teachers.user_id');
        $this->db->where('users.is_active', 1);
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
            programs.name as program_name,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.student_id = students.id
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as active_courses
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
        
        // Get attendance count with status breakdown for each date
        foreach ($dates as $date) {
            // Get attendance statuses for this date
            $this->db->select('
                status,
                COUNT(*) as count
            ');
            $this->db->from('attendance_records');
            $this->db->where('DATE(attendance_time)', $date);
            $this->db->group_by('status');
            $status_query = $this->db->get();
            $status_results = $status_query->result();
            
            // Initialize status counts
            $present_count = 0;
            $late_count = 0;
            $absent_count = 0;
            $excused_count = 0;
            
            // Assign counts from query
            foreach ($status_results as $result) {
                if ($result->status == 'present') {
                    $present_count = (int)$result->count;
                } elseif ($result->status == 'late') {
                    $late_count = (int)$result->count;
                } elseif ($result->status == 'absent') {
                    $absent_count = (int)$result->count;
                } elseif ($result->status == 'excused') {
                    $excused_count = (int)$result->count;
                }
            }
            
            // Add to data array
            $data[] = [
                'date' => date('D, M j', strtotime($date)),
                'present' => $present_count,
                'late' => $late_count,
                'absent' => $absent_count,
                'excused' => $excused_count,
                'total' => $present_count + $late_count + $absent_count + $excused_count
            ];
        }
        
        return $data;
    }

    /**
     * Get enrollment chart data
     * 
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @return array Chart data
     */
    private function _get_enrollment_chart_data($academic_year, $semester) {
        // Get enrollment data by program for current semester
        $this->db->select('
            programs.name as program,
            COUNT(*) as total_enrollments,
            SUM(CASE WHEN course_enrolments.is_approved = 1 THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN course_enrolments.is_approved = 0 THEN 1 ELSE 0 END) as pending
        ');
        $this->db->from('course_enrolments');
        $this->db->join('courses', 'courses.id = course_enrolments.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('course_enrolments.academic_year', $academic_year);
        $this->db->where('course_enrolments.semester', $semester);
        $this->db->where('course_enrolments.status', 'active');
        $this->db->group_by('programs.id');
        $this->db->order_by('total_enrollments', 'DESC');
        
        $query = $this->db->get();
        $results = $query->result();
        
        // Format for chart
        $data = [];
        foreach ($results as $row) {
            $data[] = [
                'program' => $row->program,
                'total' => (int)$row->total_enrollments,
                'approved' => (int)$row->approved,
                'pending' => (int)$row->pending
            ];
        }
        
        return $data;
    }

    /**
     * Get current academic year
     * 
     * @return string Current academic year
     */
    private function get_current_academic_year() {
        $current_year = date('Y');
        $current_month = date('n');
        
        // If we're in second half of year, academic year is current/next
        // Otherwise it's previous/current
        if ($current_month >= 7) {
            return $current_year . '/' . ($current_year + 1);
        } else {
            return ($current_year - 1) . '/' . $current_year;
        }
    }
    
    /**
     * Get current semester
     * 
     * @return string Current semester
     */
    private function get_current_semester() {
        $current_month = date('n');
        
        // First semester: July-December (7-12)
        // Second semester: January-May (1-5)
        // Summer semester: June (6)
        if ($current_month >= 7 && $current_month <= 12) {
            return '1';
        } elseif ($current_month >= 1 && $current_month <= 5) {
            return '2';
        } else {
            return 'summer';
        }
    }
}