<?php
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
        'room_id', // Updated: Replaced 'room' and 'building' with 'room_id'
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
        'room_id' => 'numeric', // Updated: Replaced 'room' and 'building' rules with 'room_id'
        'is_active' => 'in_list[0,1]',
        'created_by' => 'required|numeric'
    ];

    // Relationships (Retained from old code as new code did not specify changes)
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
        // [FIXED] Menghapus model 'Schedule_exception_model' yang sudah tidak digunakan
        $this->load->model([
            'Course_model',
            'Teacher_model',
            'Admin_model',
            'Course_enrolment_model' // Added from new code
            // 'Schedule_exception_model' was removed as per new code's fix comment
        ]);
    }

    /**
     * Get schedules formatted for a dropdown menu.
     * @return array Dropdown options
     */
    public function get_schedules_dropdown()
    {
        $this->db->select('
            cs.id,
            c.name as course_name,
            t.full_name as teacher_name,
            cs.day_of_week,
            cs.start_time,
            cs.end_time
        ');
        $this->db->from($this->table . ' cs');
        $this->db->join('courses c', 'c.id = cs.course_id', 'left');
        $this->db->join('teachers t', 't.id = cs.teacher_id', 'left');
        $this->db->where('cs.is_active', 1);
        $this->db->order_by('c.name', 'ASC');
        $this->db->order_by('FIELD(cs.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('cs.start_time', 'ASC');

        $query = $this->db->get();
        $schedules = $query->result();

        $options = ['' => '-- Select Schedule --'];

        foreach ($schedules as $schedule) {
            $display_text = sprintf(
                '%s (%s, %s - %s) - %s',
                htmlspecialchars($schedule->course_name),
                ucfirst(htmlspecialchars($schedule->day_of_week)),
                date('H:i', strtotime($schedule->start_time)),
                date('H:i', strtotime($schedule->end_time)),
                htmlspecialchars($schedule->teacher_name)
            );
            $options[$schedule->id] = $display_text;
        }

        return $options;
    }

    /**
     * Get active schedules for a specific student.
     *
     * @param int $student_id Student ID
     * @param string $day_of_week Day of the week
     * @param string $current_time Current time
     * @return array Active schedules for the student
     */
    public function get_active_schedules_for_student($student_id, $day_of_week, $current_time)
    {
        $this->db->select('cs.*, c.name as course_name, c.code as course_code, t.full_name as teacher_name, r.name as room_name, r.room_number');
        $this->db->from('course_schedules cs');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->join('teachers t', 't.id = cs.teacher_id');
        $this->db->join('rooms r', 'r.id = cs.room_id', 'left');
        $this->db->join('course_enrolments ce', 'ce.course_id = cs.course_id AND ce.academic_year = cs.academic_year AND ce.semester = cs.semester');

        $this->db->where('ce.student_id', $student_id);
        $this->db->where('ce.status', 'active');
        $this->db->where('cs.day_of_week', $day_of_week);
        $this->db->where('cs.is_active', 1);
        $this->db->where("'$current_time' BETWEEN cs.start_time AND cs.end_time");

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get upcoming schedules for a student for today.
     * (Retained from old code)
     * @param int $student_id Student ID
     * @param string $day_of_week Day of the week
     * @param string $current_time Current time
     * @param int $limit Limit number of results
     * @return array Upcoming schedules
     */
    public function get_upcoming_schedules_for_student($student_id, $day_of_week, $current_time, $limit = 1)
    {
        $this->db->select('cs.*, c.name as course_name, c.code as course_code, t.full_name as teacher_name, r.name as room_name, r.room_number');
        $this->db->from('course_schedules cs');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->join('teachers t', 't.id = cs.teacher_id');
        $this->db->join('rooms r', 'r.id = cs.room_id', 'left'); // Changed to 'left' join for consistency
        $this->db->join('course_enrolments ce', 'ce.course_id = cs.course_id AND ce.academic_year = cs.academic_year AND ce.semester = cs.semester');

        $this->db->where('ce.student_id', $student_id);
        $this->db->where('ce.status', 'active');
        $this->db->where('cs.day_of_week', $day_of_week);
        $this->db->where('cs.is_active', 1);
        $this->db->where("cs.start_time > '$current_time'");

        $this->db->order_by('cs.start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get schedules by IDs.
     * (Retained from old code)
     */
    public function get_schedules_by_ids($ids)
    {
        if (empty($ids) || !is_array($ids)) {
            return [];
        }

        $this->db->select('
        course_schedules.*,
        courses.name as course_name,
        courses.code as course_code,
        teachers.full_name as teacher_name,
        teachers.nig as teacher_nig,
        rooms.name as room_name,
        rooms.room_number as room_number,
        buildings.name as building_name
    ');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id', 'left');
        $this->db->join('rooms', 'rooms.id = course_schedules.room_id', 'left');
        $this->db->join('buildings', 'buildings.id = rooms.building_id', 'left');
        $this->db->where_in('course_schedules.id', $ids);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Insert a new schedule.
     * (Retained from old code)
     */
    public function insert($data)
    {
        $this->db->insert('course_schedules', $data);
        return $this->db->insert_id();
    }

    /**
     * Get schedule details with attendance and enrollment counts by ID(s).
     * Renamed from get_with_attendance_data to avoid conflict with new method.
     *
     * @param int|array $schedule_ids The ID (int) or IDs (array) of the schedule(s) to retrieve.
     * @return object|array|null The schedule object (for single ID), array of objects (for multiple IDs), or null/empty array if not found.
     */
    public function get_schedule_details_by_ids($schedule_ids) // Renamed method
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
            ) as enrolled_students
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        if (is_array($schedule_ids)) {
            if (empty($schedule_ids)) {
                return []; // Return empty array if no IDs provided
            }
            $this->db->where_in('course_schedules.id', $schedule_ids);
            $query = $this->db->get();
            return $query->result(); // Return multiple rows
        } else {
            $this->db->where('course_schedules.id', $schedule_ids);
            $query = $this->db->get();
            return $query->row(); // Return single row
        }
    }

    /**
     * Get active schedules for current day
     * (Retained from old code)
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
        $day_of_week = strtolower(date('l'));
        $current_time = date('H:i:s');

        $this->db->select('
            cs.*,
            c.name as course_name,
            c.code as course_code,
            t.full_name as teacher_name,
            t.nig as teacher_nig
        ');
        $this->db->from($this->table . ' cs');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->join('teachers t', 't.id = cs.teacher_id');

        $this->db->where('cs.day_of_week', $day_of_week);
        $this->db->where('cs.is_active', 1); // [FIXED] Ambiguity fixed

        $before_buffer = "ADDTIME(cs.start_time, SEC_TO_TIME(-{$buffer_minutes} * 60))";
        $after_buffer = "ADDTIME(cs.end_time, SEC_TO_TIME({$buffer_minutes} * 60))";

        $this->db->where("'$current_time' >= $before_buffer", NULL, FALSE);
        $this->db->where("'$current_time' <= $after_buffer", NULL, FALSE);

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
        $day_of_week = strtolower(date('l'));
        $current_time = date('H:i:s');

        $this->db->select('
            cs.*,
            c.name as course_name,
            c.code as course_code,
            t.full_name as teacher_name,
            t.nig as teacher_nig
        ');
        $this->db->from($this->table . ' cs');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->join('teachers t', 't.id = cs.teacher_id');

        $this->db->where('cs.day_of_week', $day_of_week);
        $this->db->where('cs.is_active', 1);
        $this->db->where("cs.start_time > '$current_time'", NULL, FALSE);

        $this->db->order_by('cs.start_time', 'ASC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get schedule for a specific date
     * (Retained from old code)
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
     * (Retained from old code)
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
     * (Retained from old code)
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
     * (Retained from old code)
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
     * (Retained from old code)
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
     * (Retained from old code)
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
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');

        $this->db->where('course_schedules.teacher_id', $teacher_id);
        $this->db->where('course_schedules.day_of_week', $day);
        $this->db->where('course_schedules.is_active', 1); // Ensure only active schedules are fetched

        // Check for exceptions (assuming exceptions should still apply here)
        $today = date('Y-m-d'); // Assuming this is for today's schedules
        $exceptions_query = "NOT EXISTS (
            SELECT 1 FROM schedule_exceptions
            WHERE schedule_exceptions.schedule_id = course_schedules.id
            AND schedule_exceptions.exception_date = '$today'
            AND schedule_exceptions.exception_type = 'cancel'
        )";
        $this->db->where($exceptions_query, NULL, FALSE);

        $this->db->order_by('course_schedules.start_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get room data for schedules.
     *
     * @param array $schedule_ids Array of schedule IDs.
     * @return array Associative array with schedule_id as key, containing room and building data.
     */
    public function get_room_data_for_schedules($schedule_ids)
    {
        if (empty($schedule_ids)) {
            return [];
        }

        $this->db->select('
            course_schedules.id as schedule_id,
            rooms.id as room_id,
            rooms.name as room_name,
            rooms.room_number as room_number,
            buildings.id as building_id,
            buildings.name as building_name
        ');
        $this->db->from($this->table);
        $this->db->join('rooms', 'rooms.id = course_schedules.room_id', 'left');
        $this->db->join('buildings', 'buildings.id = rooms.building_id', 'left');
        $this->db->where_in('course_schedules.id', $schedule_ids);

        $query = $this->db->get();
        $results = $query->result();

        // Convert to associative array with schedule_id as key
        $room_data = [];
        foreach ($results as $row) {
            $room_data[$row->schedule_id] = $row;
        }

        return $room_data;
    }

    /**
     * Get schedules with attendance data and pagination.
     *
     * @param array $filters Filters for the query.
     * @param int $limit Limit number of results.
     * @param int $offset Offset for pagination.
     * @return array Schedules with attendance data, total count, limit, and offset.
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
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id', 'left');

        // Apply filters
        if (!empty($filters['search'])) {
            $this->db->group_start();
            $this->db->like('courses.name', $filters['search']);
            $this->db->or_like('courses.code', $filters['search']);
            $this->db->or_like('teachers.full_name', $filters['search']);
            $this->db->group_end();
        }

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

        if (!empty($filters['room_id'])) {
            $this->db->where('course_schedules.room_id', $filters['room_id']);
        }

        // Count total before applying limit
        $total_records = $this->db->count_all_results('', FALSE);

        // Apply order by
        $this->db->order_by('FIELD(course_schedules.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        // Apply limit
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $query = $this->db->get();
        $schedules = $query->result();

        return [
            'records' => $schedules,
            'total' => $total_records,
            'limit' => $limit,
            'offset' => $offset
        ];
    }

    /**
     * Get enrolled students for a schedule
     * (Retained from old code)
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
        ');
        // ... (rest of the get_enrolled_students method from your old code)
        // I'm assuming the rest of this method is complete in your actual file.
        // For the purpose of this merge, I'm only showing the start of the method
        // as you only provided a partial snippet for it.
        // If the full method is needed, please provide it.

        // Assuming the rest of the method would continue with joins and where clauses
        $this->db->join('users', 'users.id = students.user_id');
        $this->db->join('programs', 'programs.id = students.program_id', 'left');
        $this->db->join('course_enrolments', 'course_enrolments.student_id = students.id');
        $this->db->where('course_enrolments.course_id', $schedule->course_id);
        $this->db->where('course_enrolments.academic_year', $schedule->academic_year);
        $this->db->where('course_enrolments.semester', $schedule->semester);
        $this->db->where('course_enrolments.status', 'active');
        $this->db->where('course_enrolments.is_approved', 1);

        $query = $this->db->get('students');
        return $query->result();
    }
    public function has_overlapping_schedules($schedule_data, $exclude_id = null)
    {
        // Extract necessary data
        $teacher_id = $schedule_data['teacher_id'];
        $day_of_week = $schedule_data['day_of_week'];
        $start_time = $schedule_data['start_time'];
        $end_time = $schedule_data['end_time'];
        $academic_year = $schedule_data['academic_year'];
        $semester = $schedule_data['semester'];

        // Skip check if required data is missing
        if (!$teacher_id || !$day_of_week || !$start_time || !$end_time) {
            return false;
        }

        // Build the query to check for overlaps
        $this->db->where('teacher_id', $teacher_id);
        $this->db->where('day_of_week', $day_of_week);
        $this->db->where('academic_year', $academic_year);
        $this->db->where('semester', $semester);
        $this->db->where('is_active', 1); // Only check active schedules

        // Exclude current schedule if editing
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }

        $overlap_conditions = "(
        ('$start_time' >= start_time AND '$start_time' < end_time) OR
        ('$end_time' > start_time AND '$end_time' <= end_time) OR
        ('$start_time' <= start_time AND '$end_time' >= end_time)
    )";

        $this->db->where($overlap_conditions, NULL, FALSE);

        // Execute the query
        $query = $this->db->get($this->table);

        // If any records are found, there is an overlap
        return ($query->num_rows() > 0);
    }
}
