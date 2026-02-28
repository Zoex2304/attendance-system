<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\teacher\Course.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Teacher Course Controller
 * Handles course-related functionality for teachers
 */
class Course extends Teacher_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load models
        $this->load->model([
            'Teacher_model',
            'Course_model',
            'Teacher_course_model',
            'Program_model'
        ]);
    }
    
    /**
     * Course index
     */
    public function index() {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$teacher) {
            show_error('Teacher profile not found.');
        }
        
        // Get current academic year and semester
        $current_year = $this->Teacher_course_model->get_current_academic_year();
        $current_semester = $this->Teacher_course_model->get_current_semester();
        
        // Get filters from query string
        $filters = [
            'academic_year' => $this->input->get('academic_year') ?: $current_year,
            'semester' => $this->input->get('semester') ?: $current_semester,
            'status' => $this->input->get('status') ?: 'active'
        ];
        
        // Get assigned courses with filters
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id, $filters['status']);
        
        // Get academic years for filter dropdown
        $years = [];
        $current_year_parts = explode('/', $current_year);
        $start_year = (int)$current_year_parts[0];
        
        for ($i = 0; $i < 5; $i++) {
            $year = ($start_year - $i) . '/' . ($start_year - $i + 1);
            $years[$year] = $year;
        }
        
        // Set view data
        $data = [
            'title' => 'My Courses',
            'teacher' => $teacher,
            'assigned_courses' => $assigned_courses,
            'filters' => $filters,
            'academic_years' => $years,
            'current_year' => $current_year,
            'current_semester' => $current_semester
        ];
        
        // Render view
        $this->render('teacher/course/index', $data);
    }
    
    /**
     * View course details
     * 
     * @param int $course_id Course ID
     */
    public function view($course_id) {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$teacher) {
            show_error('Teacher profile not found.');
        }
        
        // Get course details
        $course = $this->Course_model->get($course_id, ['with' => ['program']]);
        
        if (!$course) {
            show_error('Course not found.');
        }
        
        // Check if teacher is assigned to this course
        $assignment = $this->db->where('teacher_id', $teacher->id)
                            ->where('course_id', $course_id)
                            ->where('status', 'active')
                            ->get('teacher_courses')
                            ->row();
        
        if (!$assignment) {
            show_error('You are not assigned to this course.');
        }
        
        // Set this course as active course for the teacher
        $this->Teacher_course_model->set_active_course($teacher->id, $assignment->id);
        
        // Get course statistics
        $stats = $this->_get_course_stats($teacher->id, $course_id);
        
        // Set view data
        $data = [
            'title' => 'Course Details: ' . $course->name,
            'teacher' => $teacher,
            'course' => $course,
            'assignment' => $assignment,
            'stats' => $stats
        ];
        
        // Render view
        $this->render('teacher/course/view', $data);
    }
    
    /**
     * Get course statistics
     * 
     * @param int $teacher_id Teacher ID
     * @param int $course_id Course ID
     * @return array Course statistics
     */
    private function _get_course_stats($teacher_id, $course_id) {
        // Get total sessions for this course
        $this->db->where('created_by_teacher_id', $teacher_id);
        $this->db->where('course_id', $course_id);
        $total_sessions = $this->db->count_all_results('attendance_sessions');
        
        // Get active sessions for this course
        $this->db->where('created_by_teacher_id', $teacher_id);
        $this->db->where('course_id', $course_id);
        $this->db->where('is_active', 1);
        $active_sessions = $this->db->count_all_results('attendance_sessions');
        
        // Get total attendance records for this course
        $this->db->select('COUNT(DISTINCT attendance_records.id) as count');
        $this->db->from('attendance_records');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);
        $this->db->where('attendance_sessions.course_id', $course_id);
        $query = $this->db->get();
        $total_attendance = $query->row()->count;
        
        // Get total students enrolled in the course's program
        $this->db->select('program_id');
        $this->db->from('courses');
        $this->db->where('id', $course_id);
        $course_query = $this->db->get();
        $program_id = $course_query->row()->program_id;
        
        $this->db->where('program_id', $program_id);
        $total_students = $this->db->count_all_results('students');
        
        // Return stats
        return [
            'total_sessions' => $total_sessions,
            'active_sessions' => $active_sessions,
            'total_attendance' => $total_attendance,
            'total_students' => $total_students
        ];
    }
}