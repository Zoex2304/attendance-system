<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Attendance_history_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Attendance History Model
 * Handles attendance history-related database operations
 */
class Attendance_history_model extends MY_Model
{
    // Database table
    protected $table = 'attendance_history';

    // Fillable fields
    protected $fillable = [
        'student_id',
        'schedule_id',
        'attendance_id',
        'action',
        'action_time',
        'performed_by',
        'notes'
    ];

    // Validation rules
    protected $rules = [
        'student_id' => 'required|numeric',
        'schedule_id' => 'required|numeric',
        'attendance_id' => 'required|numeric',
        'action' => 'required|max_length[50]',
        'performed_by' => 'required|numeric'
    ];

    // Relationships
    protected $with = [
        'student' => [
            'model' => 'Student_model',
            'type' => 'belongs_to',
            'foreign_key' => 'student_id'
        ],
        'schedule' => [
            'model' => 'Course_schedule_model',
            'type' => 'belongs_to',
            'foreign_key' => 'schedule_id'
        ],
        'attendance' => [
            'model' => 'Attendance_record_model',
            'type' => 'belongs_to',
            'foreign_key' => 'attendance_id'
        ],
        'user' => [
            'model' => 'User_model',
            'type' => 'belongs_to',
            'foreign_key' => 'performed_by'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model('Student_model');
        $this->load->model('Course_schedule_model');
        $this->load->model('Attendance_record_model');
        $this->load->model('User_model');
    }

    /**
     * Log attendance history
     * 
     * @param array $data History data
     * @return int|bool ID on success, false on failure
     */
    public function log_history($data)
    {
        // Set action time if not provided
        if (!isset($data['action_time'])) {
            $data['action_time'] = date('Y-m-d H:i:s');
        }

        return $this->insert($data);
    }

    /**
     * Get history for an attendance record
     * 
     * @param int $attendance_id Attendance ID
     * @return array History records
     */
    public function get_for_attendance($attendance_id)
    {
        $this->db->select('
            attendance_history.*,
            users.username as performed_by_username,
            users.role as performed_by_role
        ');
        $this->db->from($this->table);
        $this->db->join('users', 'users.id = attendance_history.performed_by', 'left');
        $this->db->where('attendance_id', $attendance_id);
        $this->db->order_by('action_time', 'DESC');
        
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get history for a student
     * 
     * @param int $student_id Student ID
     * @param array $filters Filters
     * @return array History records
     */
    public function get_for_student($student_id, $filters = [])
    {
        $this->db->select('
            attendance_history.*,
            users.username as performed_by_username,
            users.role as performed_by_role,
            attendance_records.attendance_time,
            attendance_records.status,
            course_schedules.day_of_week,
            course_schedules.start_time,
            course_schedules.end_time,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from($this->table);
        $this->db->join('users', 'users.id = attendance_history.performed_by', 'left');
        $this->db->join('attendance_records', 'attendance_records.id = attendance_history.attendance_id', 'left');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_history.schedule_id', 'left');
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        $this->db->where('attendance_history.student_id', $student_id);

        // Apply filters
        if (!empty($filters['date_from'])) {
            $this->db->where('attendance_history.action_time >=', $filters['date_from'] . ' 00:00:00');
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_history.action_time <=', $filters['date_to'] . ' 23:59:59');
        }

        if (!empty($filters['action'])) {
            $this->db->where('attendance_history.action', $filters['action']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        // Order by
        $this->db->order_by('attendance_history.action_time', 'DESC');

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
     * Get history for a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @param array $filters Filters
     * @return array History records
     */
    public function get_for_schedule($schedule_id, $filters = [])
    {
        $this->db->select('
            attendance_history.*,
            users.username as performed_by_username,
            users.role as performed_by_role,
            students.full_name as student_name,
            students.nim,
            attendance_records.attendance_time,
            attendance_records.status,
            attendance_records.attendance_method
        ');
        $this->db->from($this->table);
        $this->db->join('users', 'users.id = attendance_history.performed_by', 'left');
        $this->db->join('students', 'students.id = attendance_history.student_id', 'left');
        $this->db->join('attendance_records', 'attendance_records.id = attendance_history.attendance_id', 'left');
        $this->db->where('attendance_history.schedule_id', $schedule_id);

        // Apply filters
        if (!empty($filters['date_from'])) {
            $this->db->where('attendance_history.action_time >=', $filters['date_from'] . ' 00:00:00');
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_history.action_time <=', $filters['date_to'] . ' 23:59:59');
        }

        if (!empty($filters['action'])) {
            $this->db->where('attendance_history.action', $filters['action']);
        }

        if (!empty($filters['student_id'])) {
            $this->db->where('attendance_history.student_id', $filters['student_id']);
        }

        // Order by
        $this->db->order_by('attendance_history.action_time', 'DESC');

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
     * Get recent history
     * 
     * @param int $limit Limit
     * @return array History records
     */
    public function get_recent($limit = 20)
    {
        $this->db->select('
            attendance_history.*,
            users.username as performed_by_username,
            users.role as performed_by_role,
            students.full_name as student_name,
            students.nim,
            course_schedules.day_of_week,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from($this->table);
        $this->db->join('users', 'users.id = attendance_history.performed_by', 'left');
        $this->db->join('students', 'students.id = attendance_history.student_id', 'left');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_history.schedule_id', 'left');
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        
        // Order by action time, most recent first
        $this->db->order_by('attendance_history.action_time', 'DESC');
        
        // Limit results
        $this->db->limit($limit);
        
        // Execute query
        $query = $this->db->get();
        return $query->result();
    }
}