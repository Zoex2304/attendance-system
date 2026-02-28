<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Attendance_session_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Attendance Session Model
 * Handles attendance session-related database operations
 */
class Attendance_session_model extends MY_Model
{

    // Database table
    protected $table = 'attendance_sessions';

    // Fillable fields
    // Fillable fields
    protected $fillable = [
        'course_id',
        'session_name',
        'session_date',
        'start_time',
        'end_time',
        'location',
        'description',
        'is_active',
        'created_by_teacher_id',  // Add this field
        'admin_id'  // Keep existing fields
    ];

    // Validation rules
    protected $rules = [
        'course_id' => 'required|numeric',
        'session_name' => 'required|max_length[100]',
        'session_date' => 'required',
        'start_time' => 'required',
        'end_time' => 'required',
        'location' => 'max_length[100]'
    ];

    // Relationships
    protected $with = [
        'course' => [
            'model' => 'Course_model',
            'type' => 'belongs_to',
            'foreign_key' => 'course_id'
        ],
        'attendance_records' => [
            'model' => 'Attendance_record_model',
            'type' => 'has_many',
            'foreign_key' => 'session_id'
        ],
        'qr_codes' => [
            'model' => 'Qr_code_model',
            'type' => 'has_many',
            'foreign_key' => 'session_id'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load needed models
        $this->load->model('Course_model');
    }

    /**
     * Check if session is active
     * 
     * @param int $session_id Session ID
     * @return bool True if active, false otherwise
     */
    public function is_session_active($session_id)
    {
        $session = $this->get($session_id);
        return ($session && $session->is_active);
    }

    /**
     * Check if session is in time range
     * 
     * @param int $session_id Session ID
     * @return bool True if in range, false otherwise
     */
    public function is_session_in_time_range($session_id)
    {
        $session = $this->get($session_id);

        if (!$session) {
            return false;
        }

        // Check if session is today
        if ($session->session_date != date('Y-m-d')) {
            return false;
        }

        // Get current time
        $current_time = strtotime(date('H:i:s'));

        // Get start and end times with buffer (15 min before and 30 min after)
        $start_time = strtotime($session->start_time) - (15 * 60);
        $end_time = strtotime($session->end_time) + (30 * 60);

        // Check if current time is in range
        return ($current_time >= $start_time && $current_time <= $end_time);
    }

    /**
     * Get session with course details
     * 
     * @param int $session_id Session ID
     * @return object|null Session with details
     */
    public function get_session_with_details($session_id)
    {
        return $this->get($session_id, ['with' => ['course']]);
    }

    /**
     * Get sessions for a course
     * 
     * @param int $course_id Course ID
     * @return array Session list
     */
    public function get_by_course($course_id)
    {
        return $this->get_many_by(['course_id' => $course_id]);
    }

    /**
     * Get active sessions for a course
     * 
     * @param int $course_id Course ID
     * @return array Active session list
     */
    public function get_active_by_course($course_id)
    {
        return $this->get_many_by([
            'course_id' => $course_id,
            'is_active' => 1
        ]);
    }

    /**
     * Get active sessions for today
     * 
     * @return array Active session list
     */
    public function get_active_today()
    {
        return $this->get_many_by([
            'session_date' => date('Y-m-d'),
            'is_active' => 1
        ]);
    }

    /**
     * Get upcoming sessions
     * 
     * @param int $limit Limit
     * @return array Upcoming session list
     */
    public function get_upcoming($limit = 5)
    {
        $this->db->where('session_date >=', date('Y-m-d'));
        $this->db->order_by('session_date', 'ASC');
        $this->db->order_by('start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get($this->table);
        return $query->result();
    }
    
    /**
 * Delete expired sessions and their related records
 * 
 * @return int Number of sessions deleted
 */
public function delete_expired_sessions()
{
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');
    
    // Find active sessions that have ended
    $this->db->where("(session_date < '$current_date' OR (session_date = '$current_date' AND end_time < '$current_time'))");
    
    // Get IDs of sessions to delete
    $query = $this->db->get($this->table);
    $expired_sessions = $query->result();
    $count = $query->num_rows();
    
    // If there are sessions to delete
    if ($count > 0) {
        // Extract session IDs
        $session_ids = array_map(function($session) {
            return $session->id;
        }, $expired_sessions);
        
        // Delete related records first (respect foreign key constraints)
        // QR codes
        $this->db->where_in('session_id', $session_ids);
        $this->db->delete('qr_codes');
        
        // Attendance records - you might want to keep these for historical record
        // Uncomment if you want to delete attendance records too
        // $this->db->where_in('session_id', $session_ids);
        // $this->db->delete('attendance_records');
        
        // Finally delete the sessions
        $this->db->where_in('id', $session_ids);
        $this->db->delete($this->table);
    }
    
    // Return the number of sessions deleted
    return $count;
}

    /**
     * Get sessions with attendance count
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Sessions with attendance count
     */
    public function get_with_attendance_count($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code,
            COUNT(DISTINCT attendance_records.student_id) as attendance_count
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->join('attendance_records', 'attendance_records.session_id = attendance_sessions.id', 'left');

        // Apply filters
        if (!empty($filters['course_id'])) {
            $this->db->where('attendance_sessions.course_id', $filters['course_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('attendance_sessions.is_active', $filters['is_active']);
        }

        // Group and order
        $this->db->group_by('attendance_sessions.id');
        $this->db->order_by('attendance_sessions.session_date', 'DESC');
        $this->db->order_by('attendance_sessions.start_time', 'DESC');

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $query = $this->db->get();
        return $query->result();
    }
}