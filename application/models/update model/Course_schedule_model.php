<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Course_schedule_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course Schedule Model
 * Handles recurring course schedule operations
 */
class Course_schedule_model extends MY_Model
{

    // Database table
    protected $table = 'course_schedules';

    // Fillable fields
    protected $fillable = [
        'course_id',
        'teacher_id',
        'academic_year',
        'semester',
        'day_of_week',
        'start_time',
        'end_time',
        'room',
        'building',
        'is_active',
        'created_by',
        'notes'
    ];

    // Validation rules
    protected $rules = [
        'course_id' => 'required|numeric',
        'teacher_id' => 'required|numeric',
        'academic_year' => 'required|max_length[10]',
        'semester' => 'required|in_list[1,2,summer]',
        'day_of_week' => 'required|in_list[monday,tuesday,wednesday,thursday,friday,saturday,sunday]',
        'start_time' => 'required',
        'end_time' => 'required',
        'room' => 'max_length[50]',
        'building' => 'max_length[50]',
        'is_active' => 'in_list[0,1]',
        'created_by' => 'required|numeric'
    ];

    // Relationships
    protected $with = [
        'course' => [
            'model' => 'Course_model',
            'type' => 'belongs_to',
            'foreign_key' => 'course_id'
        ],
        'teacher' => [
            'model' => 'Teacher_model',
            'type' => 'belongs_to',
            'foreign_key' => 'teacher_id'
        ],
        'admin' => [
            'model' => 'Admin_model',
            'type' => 'belongs_to',
            'foreign_key' => 'created_by'
        ],
        'attendance_records' => [
            'model' => 'Attendance_record_model',
            'type' => 'has_many',
            'foreign_key' => 'schedule_id'
        ],
        'qr_codes' => [
            'model' => 'Qr_code_model',
            'type' => 'has_many',
            'foreign_key' => 'schedule_id'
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
            'Course_model',
            'Teacher_model',
            'Admin_model',
            'Schedule_exception_model',
            'Course_enrolment_model'
        ]);
    }

    /**
     * Get active schedules for current day
     * 
     * @return array Active schedules
     */
    public function get_active_for_today()
    {
        $day_of_week = strtolower(date('l')); // Get current day name in lowercase
        $current_time = date('H:i:s');

        $this->db->where('day_of_week', $day_of_week);
        $this->db->where('is_active', 1);

        // Check if there are any exceptions for today
        $today = date('Y-m-d');
        $exceptions_query = "NOT EXISTS (
            SELECT 1 FROM schedule_exceptions 
            WHERE schedule_exceptions.schedule_id = course_schedules.id 
            AND schedule_exceptions.exception_date = '$today' 
            AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        // Get all schedules for today
        $query = $this->db->get($this->table);
        return $query->result();
    }

    /**
     * Get currently active schedules based on current time
     * 
     * @param int $buffer_minutes Minutes to add as buffer before and after
     * @return array Currently active schedules
     */
    public function get_currently_active($buffer_minutes = 15)
    {
        $day_of_week = strtolower(date('l')); // Get current day name in lowercase
        $current_time = date('H:i:s');

        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
            ) as attendance_count,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Time calculation for buffer
        $this->db->where('day_of_week', $day_of_week);
        $this->db->where('is_active', 1);

        // Create the SQL for time comparison with buffers
        $before_buffer = "ADDTIME(start_time, SEC_TO_TIME(-{$buffer_minutes} * 60))";
        $after_buffer = "ADDTIME(end_time, SEC_TO_TIME({$buffer_minutes} * 60))";

        $this->db->where("'$current_time' >= $before_buffer", NULL, FALSE);
        $this->db->where("'$current_time' <= $after_buffer", NULL, FALSE);

        // Check if there are any exceptions for today
        $today = date('Y-m-d');
        $exceptions_query = "NOT EXISTS (
            SELECT 1 FROM schedule_exceptions 
            WHERE schedule_exceptions.schedule_id = course_schedules.id 
            AND schedule_exceptions.exception_date = '$today' 
            AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get upcoming schedules for today
     * 
     * @param int $limit Limit number of results
     * @return array Upcoming schedules
     */
    public function get_upcoming_today($limit = 5)
    {
        $day_of_week = strtolower(date('l')); // Get current day name in lowercase
        $current_time = date('H:i:s');

        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        $this->db->where('day_of_week', $day_of_week);
        $this->db->where('is_active', 1);
        $this->db->where("start_time > '$current_time'", NULL, FALSE);

        // Check if there are any exceptions for today
        $today = date('Y-m-d');
        $exceptions_query = "NOT EXISTS (
            SELECT 1 FROM schedule_exceptions 
            WHERE schedule_exceptions.schedule_id = course_schedules.id 
            AND schedule_exceptions.exception_date = '$today' 
            AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        $this->db->order_by('start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get schedule for a specific date
     * 
     * @param string $date Date in Y-m-d format
     * @param array $filters Additional filters
     * @return array Schedules for date
     */
    public function get_schedules_for_date($date, $filters = [])
    {
        // Get day of week for the given date
        $day_of_week = strtolower(date('l', strtotime($date)));

        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
            ) as attendance_count,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Apply main conditions
        $this->db->where('day_of_week', $day_of_week);
        $this->db->where('is_active', 1);

        // Check for rescheduled sessions (exceptions)
        $exceptions_query = "NOT EXISTS (
            SELECT 1 FROM schedule_exceptions 
            WHERE schedule_exceptions.schedule_id = course_schedules.id 
            AND schedule_exceptions.exception_date = '$date' 
            AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        // Apply additional filters
        if (!empty($filters['course_id'])) {
            $this->db->where('course_schedules.course_id', $filters['course_id']);
        }

        if (!empty($filters['teacher_id'])) {
            $this->db->where('course_schedules.teacher_id', $filters['teacher_id']);
        }

        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        // Order by time
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $query = $this->db->get();
        $schedules = $query->result();

        // Also get special sessions for this date from exceptions
        $this->load->model('Schedule_exception_model');
        $exceptions = $this->Schedule_exception_model->get_rescheduled_for_date($date);

        // Combine both results
        $combined = array_merge($schedules, $exceptions);

        // Sort by start time
        usort($combined, function ($a, $b) {
            $time_a = isset($a->replacement_start_time) ? $a->replacement_start_time : $a->start_time;
            $time_b = isset($b->replacement_start_time) ? $b->replacement_start_time : $b->start_time;
            return strcmp($time_a, $time_b);
        });

        return $combined;
    }

    /**
     * Get schedules for a teacher
     * 
     * @param int $teacher_id Teacher ID
     * @param array $filters Filters
     * @return array Teacher schedules
     */
    public function get_teacher_schedules($teacher_id, $filters = [])
    {
        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            programs.name as program_name,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
            ) as attendance_count,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('course_schedules.teacher_id', $teacher_id);

        // Apply additional filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (isset($filters['is_active'])) {
            $this->db->where('course_schedules.is_active', $filters['is_active']);
        }

        // Order by day and time
        $this->db->order_by('FIELD(course_schedules.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get active schedules for a teacher
     * 
     * @param int $teacher_id Teacher ID
     * @param string|null $day_of_week Day of week (if null, uses current day)
     * @param string|null $current_time Current time (if null, uses current time)
     * @return array Active schedules for teacher
     */
    public function get_active_schedules_for_teacher($teacher_id, $day_of_week = null, $current_time = null)
    {
        // Use current day and time if not provided
        $day_of_week = $day_of_week ?: strtolower(date('l'));
        $current_time = $current_time ?: date('H:i:s');

        $this->db->select('
        course_schedules.*,
        courses.name as course_name,
        courses.code as course_code,
        teachers.full_name as teacher_name,
        teachers.nig as teacher_nig,
        (
            SELECT COUNT(*) FROM attendance_records
            WHERE attendance_records.schedule_id = course_schedules.id
        ) as attendance_count,
        (
            SELECT COUNT(*) FROM course_enrolments
            WHERE course_enrolments.course_id = course_schedules.course_id
            AND course_enrolments.academic_year = course_schedules.academic_year
            AND course_enrolments.semester = course_schedules.semester
            AND course_enrolments.status = "active"
            AND course_enrolments.is_approved = 1
        ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Teacher condition
        $this->db->where('course_schedules.teacher_id', $teacher_id);

        // Day and time conditions
        $this->db->where('course_schedules.day_of_week', $day_of_week);
        $this->db->where('course_schedules.is_active', 1);

        // Active class: current time is between exact start_time and end_time
        $this->db->where("'$current_time' >= course_schedules.start_time", NULL, FALSE);
        $this->db->where("'$current_time' <= course_schedules.end_time", NULL, FALSE);

        // Check for exceptions
        $today = date('Y-m-d');
        $exceptions_query = "NOT EXISTS (
        SELECT 1 FROM schedule_exceptions 
        WHERE schedule_exceptions.schedule_id = course_schedules.id 
        AND schedule_exceptions.exception_date = '$today' 
        AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get upcoming schedules for a teacher for today
     * 
     * @param int $teacher_id Teacher ID
     * @param string|null $day_of_week Day of week (if null, uses current day)
     * @param string|null $current_time Current time (if null, uses current time)
     * @param int $limit Limit number of results
     * @return array Upcoming schedules
     */
    public function get_upcoming_schedules_for_teacher($teacher_id, $day_of_week = null, $current_time = null, $limit = 5)
    {
        // Use current day and time if not provided
        $day_of_week = $day_of_week ?: strtolower(date('l'));
        $current_time = $current_time ?: date('H:i:s');

        $this->db->select('
        course_schedules.*,
        courses.name as course_name,
        courses.code as course_code,
        teachers.full_name as teacher_name,
        teachers.nig as teacher_nig,
        (
            SELECT COUNT(*) FROM course_enrolments
            WHERE course_enrolments.course_id = course_schedules.course_id
            AND course_enrolments.academic_year = course_schedules.academic_year
            AND course_enrolments.semester = course_schedules.semester
            AND course_enrolments.status = "active"
            AND course_enrolments.is_approved = 1
        ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Teacher condition
        $this->db->where('course_schedules.teacher_id', $teacher_id);

        // Day and time conditions
        $this->db->where('course_schedules.day_of_week', $day_of_week);
        $this->db->where('course_schedules.is_active', 1);

        // Get schedules that haven't started yet - using exact start time
        $this->db->where("'$current_time' < course_schedules.start_time", NULL, FALSE);

        // Check for exceptions
        $today = date('Y-m-d');
        $exceptions_query = "NOT EXISTS (
        SELECT 1 FROM schedule_exceptions 
        WHERE schedule_exceptions.schedule_id = course_schedules.id 
        AND schedule_exceptions.exception_date = '$today' 
        AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        // Order by start time
        $this->db->order_by('course_schedules.start_time', 'ASC');

        // Apply limit
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get completed schedules for a teacher for today
     * 
     * @param int $teacher_id Teacher ID
     * @param string|null $day_of_week Day of week (if null, uses current day)
     * @param string|null $current_time Current time (if null, uses current time)
     * @return array Completed schedules
     */
    public function get_completed_schedules_for_teacher($teacher_id, $day_of_week = null, $current_time = null)
    {
        // Use current day and time if not provided
        $day_of_week = $day_of_week ?: strtolower(date('l'));
        $current_time = $current_time ?: date('H:i:s');

        $this->db->select('
        course_schedules.*,
        courses.name as course_name,
        courses.code as course_code,
        teachers.full_name as teacher_name,
        teachers.nig as teacher_nig,
        (
            SELECT COUNT(*) FROM attendance_records 
            WHERE attendance_records.schedule_id = course_schedules.id
        ) as attendance_count,
        (
            SELECT COUNT(*) FROM course_enrolments
            WHERE course_enrolments.course_id = course_schedules.course_id
            AND course_enrolments.academic_year = course_schedules.academic_year
            AND course_enrolments.semester = course_schedules.semester
            AND course_enrolments.status = "active"
            AND course_enrolments.is_approved = 1
        ) as enrolled_students
    ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Teacher condition
        $this->db->where('course_schedules.teacher_id', $teacher_id);

        // Day and time conditions
        $this->db->where('course_schedules.day_of_week', $day_of_week);
        $this->db->where('course_schedules.is_active', 1);
        $this->db->where("course_schedules.end_time < '$current_time'", NULL, FALSE);

        // Order by start time
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get schedules for teacher by day
     * 
     * @param int $teacher_id Teacher ID
     * @param string $day Day of week
     * @return array Schedules
     */
    public function get_schedules_for_teacher_by_day($teacher_id, $day)
    {
        if (!$teacher_id || !$day) {
            return [];
        }

        // Select schedule data along with course and teacher information
        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students
        ');

        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id', 'left');

        // Filter by teacher and day
        $this->db->where('course_schedules.teacher_id', $teacher_id);
        $this->db->where('course_schedules.day_of_week', strtolower($day));

        // Order by start time
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get schedules with attendance data
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Schedules with attendance data
     */
    public function get_with_attendance_data($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            course_schedules.*,
            courses.name as course_name,
            courses.code as course_code,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
            ) as attendance_count,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
                AND attendance_records.status = "present"
            ) as present_count,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
                AND attendance_records.status = "late"
            ) as late_count,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
                AND attendance_records.status = "absent"
            ) as absent_count,
            (
                SELECT COUNT(*) FROM attendance_records
                WHERE attendance_records.schedule_id = course_schedules.id
                AND attendance_records.status = "excused"
            ) as excused_count
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        // Apply filters
        if (!empty($filters['course_id'])) {
            $this->db->where('course_schedules.course_id', $filters['course_id']);
        }

        if (!empty($filters['teacher_id'])) {
            $this->db->where('course_schedules.teacher_id', $filters['teacher_id']);
        }

        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (!empty($filters['day_of_week'])) {
            $this->db->where('course_schedules.day_of_week', $filters['day_of_week']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('course_schedules.is_active', $filters['is_active']);
        }

        // Count total before applying limit
        $total_records = $this->db->count_all_results('', FALSE);

        // Apply ordering
        $this->db->order_by('FIELD(course_schedules.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        // Apply limit/offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        $query = $this->db->get();

        // Return results with pagination data
        return [
            'records' => $query->result(),
            'total' => $total_records,
            'limit' => $limit,
            'offset' => $offset
        ];
    }

    /**
     * Get enrolled students for a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @return array Enrolled students
     */
    public function get_enrolled_students($schedule_id)
    {
        $schedule = $this->get($schedule_id);
        
        if (!$schedule) {
            return [];
        }
        
        $this->db->select('
            students.*,
            users.email,
            users.username,
            programs.name as program_name,
            (
                SELECT status FROM attendance_records
                WHERE attendance_records.student_id = students.id
                AND attendance_records.schedule_id = ' . $schedule_id . '
                LIMIT 1
            ) as attendance_status
        ');
        $this->db->from('students');
        $this->db->join('course_enrolments', 'course_enrolments.student_id = students.id');
        $this->db->join('users', 'users.id = students.user_id');
        $this->db->join('programs', 'programs.id = students.program_id');
        $this->db->where([
            'course_enrolments.course_id' => $schedule->course_id,
            'course_enrolments.academic_year' => $schedule->academic_year,
            'course_enrolments.semester' => $schedule->semester,
            'course_enrolments.status' => 'active',
            'course_enrolments.is_approved' => 1
        ]);
        
        // Order by name
        $this->db->order_by('students.full_name', 'ASC');
        
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Activate a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @return bool Success status
     */
    public function activate_schedule($schedule_id)
    {
        if (!$schedule_id) {
            return false;
        }

        // Set is_active to 1
        $this->db->where('id', $schedule_id);
        $result = $this->db->update($this->table, ['is_active' => 1]);

        return $result;
    }
}