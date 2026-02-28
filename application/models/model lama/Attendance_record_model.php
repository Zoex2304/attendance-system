<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Attendance_record_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Attendance Record Model
 * Handles attendance record-related database operations
 */
class Attendance_record_model extends MY_Model
{
    // Database table
    protected $table = 'attendance_records';

    // Fillable fields
    protected $fillable = [
        'schedule_id',
        'student_id',
        'qr_code_id',
        'attendance_time',
        'attendance_method',
        'is_valid',
        'remarks'
    ];

    // Validation rules
    protected $rules = [
        'schedule_id' => 'required|numeric',
        'student_id' => 'required|numeric',
        'attendance_time' => 'required',
        'attendance_method' => 'required|in_list[qr_code,random_code,nim_input]'
    ];

    // Relationships
    protected $with = [
        'schedule' => [
            'model' => 'Course_schedule_model',
            'type' => 'belongs_to',
            'foreign_key' => 'schedule_id'
        ],
        'student' => [
            'model' => 'Student_model',
            'type' => 'belongs_to',
            'foreign_key' => 'student_id'
        ],
        'qr_code' => [
            'model' => 'Qr_code_model',
            'type' => 'belongs_to',
            'foreign_key' => 'qr_code_id'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load needed models
        $this->load->model('Course_schedule_model');
        $this->load->model('Student_model');
    }

    /**
     * Get attendance count for a specific schedule
     * @param int $schedule_id Schedule ID
     * @return int Attendance count
     */
    public function get_attendance_count($schedule_id)
    {
        $this->db->select('COUNT(*) as count');
        $this->db->from($this->table);
        $this->db->where('schedule_id', $schedule_id);
        $query = $this->db->get();
        $result = $query->row();
        return $result ? $result->count : 0;
    }

    /**
     * Record attendance
     * 
     * @param array $data Attendance data
     * @return int|bool Record ID on success, false on failure
     */
    public function record_attendance($data)
    {
        // Check if student has already attended this schedule
        if ($this->has_attended($data['schedule_id'], $data['student_id'])) {
            return false;
        }

        // Insert record
        return $this->insert($data);
    }

    /**
     * Check if student has attended a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @param int $student_id Student ID
     * @return bool True if attended, false otherwise
     */
    public function has_attended($schedule_id, $student_id)
    {
        return $this->db->where([
            'schedule_id' => $schedule_id,
            'student_id' => $student_id
        ])->count_all_results($this->table) > 0;
    }

    /**
     * Get student attendance report
     * 
     * @param int $student_id Student ID
     * @param array $filters Filters
     * @return array Attendance records
     */
    public function get_student_report($student_id, $filters = [])
    {
        $this->db->select('
            attendance_records.*,
            course_schedules.schedule_name,
            course_schedules.schedule_date,
            course_schedules.start_time,
            course_schedules.end_time,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from($this->table);
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->where('attendance_records.student_id', $student_id);

        // Apply filters
        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->where('course_schedules.schedule_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('course_schedules.schedule_date <=', $filters['date_to']);
        }

        // Order by
        $this->db->order_by('course_schedules.schedule_date', 'DESC');
        $this->db->order_by('course_schedules.start_time', 'DESC');

        // Apply limit and offset
        if (isset($filters['limit'])) {
            $offset = isset($filters['offset']) ? $filters['offset'] : 0;
            $this->db->limit($filters['limit'], $offset);
        }

        // Execute query
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get student attendance statistics
     * 
     * @param int $student_id Student ID
     * @param array $filters Filters
     * @return array Statistics
     */
    public function get_student_statistics($student_id, $filters = [])
    {
        // Build query for total schedules
        $this->db->select('COUNT(DISTINCT course_schedules.id) as total_schedules');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('students', 'students.program_id = courses.program_id');
        $this->db->where('students.id', $student_id);

        // Apply date filters
        if (!empty($filters['date_from'])) {
            $this->db->where('course_schedules.schedule_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('course_schedules.schedule_date <=', $filters['date_to']);
        }

        // Apply course filter
        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        $total_query = $this->db->get();
        $total_result = $total_query->row();
        $total_schedules = $total_result ? $total_result->total_schedules : 0;

        // Build query for attended schedules
        $this->db->select('COUNT(DISTINCT attendance_records.schedule_id) as attended_schedules');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->where('attendance_records.student_id', $student_id);

        // Apply date filters
        if (!empty($filters['date_from'])) {
            $this->db->where('course_schedules.schedule_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('course_schedules.schedule_date <=', $filters['date_to']);
        }

        // Apply course filter
        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        $attended_query = $this->db->get();
        $attended_result = $attended_query->row();
        $attended_schedules = $attended_result ? $attended_result->attended_schedules : 0;

        // Calculate attendance rate
        $attendance_rate = ($total_schedules > 0) ? ($attended_schedules / $total_schedules) * 100 : 0;

        // Get attendance methods breakdown
        $this->db->select('attendance_method, COUNT(*) as count');
        $this->db->from($this->table);
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->where('attendance_records.student_id', $student_id);

        // Apply date filters
        if (!empty($filters['date_from'])) {
            $this->db->where('course_schedules.schedule_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('course_schedules.schedule_date <=', $filters['date_to']);
        }

        // Apply course filter
        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        $this->db->group_by('attendance_method');
        $methods_query = $this->db->get();
        $methods_result = $methods_query->result();

        // Format methods data
        $methods = [
            'qr_code' => 0,
            'random_code' => 0,
            'nim_input' => 0
        ];

        foreach ($methods_result as $method) {
            $methods[$method->attendance_method] = (int)$method->count;
        }

        // Return statistics
        return [
            'total_schedules' => (int)$total_schedules,
            'attended_schedules' => (int)$attended_schedules,
            'attendance_rate' => round($attendance_rate, 2),
            'by_method' => $methods
        ];
    }

    /**
     * Get schedule attendance summary
     * 
     * @param int $schedule_id Schedule ID
     * @return object Summary data
     */
    public function get_schedule_summary($schedule_id)
    {
        // Get schedule first to get course info
        $this->load->model('Course_schedule_model');
        $schedule = $this->Course_schedule_model->get($schedule_id, ['with' => ['course']]);

        if (!$schedule) {
            return null;
        }

        // Get total students in program
        $this->db->select('COUNT(*) as total_students');
        $this->db->from('students');
        $this->db->where('program_id', $schedule->course->program_id);
        $total_query = $this->db->get();
        $total_students = $total_query->row()->total_students;

        // Get attended students count
        $this->db->select('COUNT(*) as attended_students');
        $this->db->from($this->table);
        $this->db->where('schedule_id', $schedule_id);
        $attended_query = $this->db->get();
        $attended_students = $attended_query->row()->attended_students;

        // Get attendance methods breakdown
        $this->db->select('attendance_method, COUNT(*) as count');
        $this->db->from($this->table);
        $this->db->where('schedule_id', $schedule_id);
        $this->db->group_by('attendance_method');
        $methods_query = $this->db->get();
        $methods_result = $methods_query->result();

        // Format methods data
        $methods = [
            'qr_code' => 0,
            'random_code' => 0,
            'nim_input' => 0
        ];

        foreach ($methods_result as $method) {
            $methods[$method->attendance_method] = (int)$method->count;
        }

        // Calculate attendance rate
        $attendance_rate = ($total_students > 0) ? ($attended_students / $total_students) * 100 : 0;

        // Return summary
        return (object)[
            'schedule' => $schedule,
            'total_students' => (int)$total_students,
            'attended_students' => (int)$attended_students,
            'attendance_rate' => round($attendance_rate, 2),
            'by_method' => $methods
        ];
    }
}
