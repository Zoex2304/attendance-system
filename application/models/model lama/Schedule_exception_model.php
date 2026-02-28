<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Schedule_exception_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Schedule Exception Model
 * Handles schedule exception operations (cancellations, reschedules)
 */
class Schedule_exception_model extends MY_Model
{

    // Database table
    protected $table = 'schedule_exceptions';

    // Fillable fields
    protected $fillable = [
        'schedule_id',
        'exception_date',
        'exception_type',
        'replacement_date',
        'replacement_start_time',
        'replacement_end_time',
        'replacement_room',
        'reason',
        'created_by'
    ];

    // Validation rules
    protected $rules = [
        'schedule_id' => 'required|numeric',
        'exception_date' => 'required|valid_date',
        'exception_type' => 'required|in_list[cancel,reschedule,special_session]',
        'created_by' => 'required|numeric'
    ];

    // Relationships
    protected $with = [
        'schedule' => [
            'model' => 'Course_schedule_model',
            'type' => 'belongs_to',
            'foreign_key' => 'schedule_id'
        ],
        'user' => [
            'model' => 'User_model',
            'type' => 'belongs_to',
            'foreign_key' => 'created_by'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Course_schedule_model',
            'User_model'
        ]);
    }

    /**
     * Get exceptions for a specific date
     * 
     * @param string $date Date in Y-m-d format
     * @return array Exceptions for date
     */
    public function get_for_date($date)
    {
        $this->db->where('exception_date', $date);
        return $this->db->get($this->table)->result();
    }

    /**
     * Get reschedules for a specific date
     * 
     * @param string $date Date in Y-m-d format
     * @return array Reschedules for date
     */
    public function get_rescheduled_for_date($date)
    {
        $this->db->select('
            schedule_exceptions.*,
            course_schedules.course_id,
            course_schedules.teacher_id,
            course_schedules.academic_year,
            course_schedules.semester,
            course_schedules.room as original_room,
            course_schedules.building as original_building,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig
        ');
        $this->db->from($this->table);
        $this->db->join('course_schedules', 'course_schedules.id = schedule_exceptions.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        $this->db->where('exception_type', 'reschedule');
        $this->db->where('replacement_date', $date);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Check if a schedule has an exception for a specific date
     * 
     * @param int $schedule_id Schedule ID
     * @param string $date Date in Y-m-d format
     * @return object|bool Exception object or false if not found
     */
    public function has_exception($schedule_id, $date)
    {
        $exception = $this->get_by([
            'schedule_id' => $schedule_id,
            'exception_date' => $date
        ]);

        return $exception ? $exception : false;
    }

    /**
     * Create a cancellation exception
     * 
     * @param int $schedule_id Schedule ID
     * @param string $date Date to cancel in Y-m-d format
     * @param int $user_id User ID creating the exception
     * @param string $reason Reason for cancellation
     * @return int|bool Exception ID or false on failure
     */
    public function create_cancellation($schedule_id, $date, $user_id, $reason = '')
    {
        // Check if exception already exists
        $existing = $this->has_exception($schedule_id, $date);
        if ($existing) {
            // Update existing exception
            return $this->update($existing->id, [
                'exception_type' => 'cancel',
                'reason' => $reason,
                'created_by' => $user_id,
                'replacement_date' => NULL,
                'replacement_start_time' => NULL,
                'replacement_end_time' => NULL,
                'replacement_room' => NULL
            ]);
        }

        // Create new exception
        $data = [
            'schedule_id' => $schedule_id,
            'exception_date' => $date,
            'exception_type' => 'cancel',
            'reason' => $reason,
            'created_by' => $user_id
        ];

        return $this->insert($data);
    }

    /**
     * Create a reschedule exception
     * 
     * @param int $schedule_id Schedule ID
     * @param string $date Date to reschedule in Y-m-d format
     * @param string $replacement_date New date in Y-m-d format
     * @param string $replacement_start_time New start time
     * @param string $replacement_end_time New end time
     * @param string $replacement_room New room
     * @param int $user_id User ID creating the exception
     * @param string $reason Reason for rescheduling
     * @return int|bool Exception ID or false on failure
     */
    public function create_reschedule(
        $schedule_id,
        $date,
        $replacement_date,
        $replacement_start_time,
        $replacement_end_time,
        $replacement_room,
        $user_id,
        $reason = ''
    ) {
        // Check if exception already exists
        $existing = $this->has_exception($schedule_id, $date);
        if ($existing) {
            // Update existing exception
            return $this->update($existing->id, [
                'exception_type' => 'reschedule',
                'replacement_date' => $replacement_date,
                'replacement_start_time' => $replacement_start_time,
                'replacement_end_time' => $replacement_end_time,
                'replacement_room' => $replacement_room,
                'reason' => $reason,
                'created_by' => $user_id
            ]);
        }

        // Create new exception
        $data = [
            'schedule_id' => $schedule_id,
            'exception_date' => $date,
            'exception_type' => 'reschedule',
            'replacement_date' => $replacement_date,
            'replacement_start_time' => $replacement_start_time,
            'replacement_end_time' => $replacement_end_time,
            'replacement_room' => $replacement_room,
            'reason' => $reason,
            'created_by' => $user_id
        ];

        return $this->insert($data);
    }

    /**
     * Create a special session exception
     * 
     * @param int $schedule_id Schedule ID
     * @param string $date Original date in Y-m-d format
     * @param int $user_id User ID creating the exception
     * @param string $reason Reason for special session
     * @return int|bool Exception ID or false on failure
     */
    public function create_special_session($schedule_id, $date, $user_id, $reason = '')
    {
        // Check if exception already exists
        $existing = $this->has_exception($schedule_id, $date);
        if ($existing) {
            // Update existing exception
            return $this->update($existing->id, [
                'exception_type' => 'special_session',
                'reason' => $reason,
                'created_by' => $user_id
            ]);
        }

        // Create new exception
        $data = [
            'schedule_id' => $schedule_id,
            'exception_date' => $date,
            'exception_type' => 'special_session',
            'reason' => $reason,
            'created_by' => $user_id
        ];

        return $this->insert($data);
    }

    /**
     * Remove an exception
     * 
     * @param int $schedule_id Schedule ID
     * @param string $date Date in Y-m-d format
     * @return bool Success or failure
     */
    public function remove_exception($schedule_id, $date)
    {
        $this->db->where('schedule_id', $schedule_id);
        $this->db->where('exception_date', $date);
        return $this->db->delete($this->table);
    }

    /**
     * Get exceptions for a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @param array $filters Filters
     * @return array Exceptions
     */
    public function get_schedule_exceptions($schedule_id, $filters = [])
    {
        $this->db->where('schedule_id', $schedule_id);

        // Apply filters
        if (!empty($filters['type'])) {
            $this->db->where('exception_type', $filters['type']);
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $this->db->where('exception_date >=', $filters['start_date']);
            $this->db->where('exception_date <=', $filters['end_date']);
        } else if (!empty($filters['start_date'])) {
            $this->db->where('exception_date >=', $filters['start_date']);
        } else if (!empty($filters['end_date'])) {
            $this->db->where('exception_date <=', $filters['end_date']);
        }

        // Order by date
        $this->db->order_by('exception_date', 'ASC');

        return $this->db->get($this->table)->result();
    }

    /**
     * Get detailed exceptions list with schedule and user info
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Exceptions with details
     */
    public function get_with_details($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            schedule_exceptions.*,
            course_schedules.day_of_week,
            course_schedules.start_time as original_start_time,
            course_schedules.end_time as original_end_time,
            course_schedules.room, 
            course_schedules.building,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            users.username as created_by_username
        ');
        $this->db->from($this->table);
        $this->db->join('course_schedules', 'course_schedules.id = schedule_exceptions.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');
        $this->db->join('users', 'users.id = schedule_exceptions.created_by');

        // Apply filters
        if (!empty($filters['exception_type'])) {
            $this->db->where('schedule_exceptions.exception_type', $filters['exception_type']);
        }

        if (!empty($filters['teacher_id'])) {
            $this->db->where('teachers.id', $filters['teacher_id']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        if (!empty($filters['start_date'])) {
            $this->db->where('schedule_exceptions.exception_date >=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $this->db->where('schedule_exceptions.exception_date <=', $filters['end_date']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $this->db->group_start();
            $this->db->like('courses.name', $search);
            $this->db->or_like('courses.code', $search);
            $this->db->or_like('teachers.full_name', $search);
            $this->db->or_like('schedule_exceptions.reason', $search);
            $this->db->group_end();
        }

        // Count total records before applying limit
        $total = $this->db->count_all_results('', FALSE);

        // Apply ordering
        $this->db->order_by('schedule_exceptions.exception_date', 'DESC');

        // Apply limit/offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();

        return [
            'records' => $query->result(),
            'total' => $total
        ];
    }
    /**
     * Get exceptions for a specific week
     * 
     * @param string $start_date Start date in Y-m-d format
     * @param string $end_date End date in Y-m-d format
     * @return array Exceptions for the week
     */
    public function get_for_week($start_date, $end_date)
    {
        $this->db->select('
        schedule_exceptions.*,
        course_schedules.course_id,
        course_schedules.teacher_id,
        course_schedules.room,
        course_schedules.building,
        courses.name as course_name,
        courses.code as course_code,
        teachers.full_name as teacher_name
    ');
        $this->db->from($this->table);
        $this->db->join('course_schedules', 'course_schedules.id = schedule_exceptions.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Get both original exceptions and rescheduled exceptions that fall within the week
        $this->db->group_start();

        // Original exceptions for the week
        $this->db->where('schedule_exceptions.exception_date >=', $start_date);
        $this->db->where('schedule_exceptions.exception_date <=', $end_date);

        // OR rescheduled exceptions for the week
        $this->db->or_group_start();
        $this->db->where('schedule_exceptions.exception_type', 'reschedule');
        $this->db->where('schedule_exceptions.replacement_date >=', $start_date);
        $this->db->where('schedule_exceptions.replacement_date <=', $end_date);
        $this->db->group_end();

        $this->db->group_end();

        $query = $this->db->get();
        return $query->result();
    }
}
