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
        'status', // Added status field
        'is_valid',
        'remarks'
    ];

    // Validation rules
    protected $rules = [
        'schedule_id' => 'required|numeric',
        'student_id' => 'required|numeric',
        'attendance_time' => 'required',
        'attendance_method' => 'required|in_list[qr_code,random_code,nim_input]',
        'status' => 'in_list[present,late,absent,excused]' // Added validation for status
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
        $this->load->model('Course_enrolment_model'); // Add the new model
    }

    /**
     * Record attendance
     * 
     * @param array $data Attendance data
     * @return int|bool Record ID on success, false on failure
     */
    public function record_attendance($data)
    {
        log_message('debug', '===== START RECORD ATTENDANCE =====');
        log_message('debug', 'Input data: ' . print_r($data, true));

        // Set default status if not provided
        if (!isset($data['status'])) {
            $data['status'] = 'present';
            log_message('debug', 'Set default status: present');
        }

        // Check if student is enrolled for this course schedule
        log_message('debug', 'Checking student enrollment...');
        $is_enrolled = $this->is_student_enrolled($data['student_id'], $data['schedule_id']);
        log_message('debug', 'Student enrollment check result: ' . ($is_enrolled ? 'ENROLLED' : 'NOT ENROLLED'));

        if (!$is_enrolled) {
            log_message('error', 'Attendance failed: Student not enrolled in this course schedule');
            log_message('debug', 'Student ID: ' . $data['student_id'] . ' | Schedule ID: ' . $data['schedule_id']);
            log_message('debug', '===== END RECORD ATTENDANCE (FAIL - NOT ENROLLED) =====');
            return false;
        }

        // Check if student has already attended this schedule
        log_message('debug', 'Checking for duplicate attendance...');
        $has_attended = $this->has_attended($data['schedule_id'], $data['student_id']);
        log_message('debug', 'Duplicate attendance check result: ' . ($has_attended ? 'ALREADY ATTENDED' : 'NOT ATTENDED'));

        if ($has_attended) {
            log_message('warning', 'Attendance failed: Duplicate attendance detected');
            log_message('debug', '===== END RECORD ATTENDANCE (FAIL - DUPLICATE) =====');
            return false;
        }

        // Insert record
        log_message('debug', 'Attempting to insert attendance record...');
        $insert_result = $this->insert($data);

        if ($insert_result) {
            log_message('debug', 'Attendance recorded successfully. ID: ' . $insert_result);
            log_message('debug', '===== END RECORD ATTENDANCE (SUCCESS) =====');
        } else {
            log_message('error', 'Failed to insert attendance record');
            log_message('debug', 'Database error: ' . print_r($this->db->error(), true));
            log_message('debug', '===== END RECORD ATTENDANCE (FAIL - INSERT ERROR) =====');
        }

        return $insert_result;
    }

    /**
     * Check if student is enrolled for the course associated with this schedule
     * 
     * @param int $student_id Student ID
     * @param int $schedule_id Schedule ID
     * @return bool True if enrolled, false otherwise
     */
    public function is_student_enrolled($student_id, $schedule_id)
    {
        log_message('debug', '===== START is_student_enrolled CHECK =====');
        log_message('debug', 'Parameters - Student ID: ' . $student_id . ', Schedule ID: ' . $schedule_id);

        // Get course, academic year and semester for this schedule
        log_message('debug', 'Getting schedule details...');
        $this->db->select('course_id, academic_year, semester');
        $this->db->from('course_schedules');
        $this->db->where('id', $schedule_id);
        $query = $this->db->get();

        log_message('debug', 'Schedule query: ' . $this->db->last_query());
        $schedule = $query->row();
        log_message('debug', 'Schedule details: ' . print_r($schedule, true));

        if (!$schedule) {
            log_message('error', 'Schedule not found for ID: ' . $schedule_id);
            log_message('debug', '===== END is_student_enrolled (FAIL - SCHEDULE NOT FOUND) =====');
            return false;
        }

        // Check if student is enrolled
        log_message('debug', 'Checking student enrollment with criteria:');
        log_message('debug', 'Course ID: ' . $schedule->course_id);
        log_message('debug', 'Academic Year: ' . $schedule->academic_year);
        log_message('debug', 'Semester: ' . $schedule->semester);

        $this->db->where([
            'student_id' => $student_id,
            'course_id' => $schedule->course_id,
            'academic_year' => $schedule->academic_year,
            'semester' => $schedule->semester,
            'status' => 'active',
            'is_approved' => 1
        ]);

        $count = $this->db->count_all_results('course_enrolments');
        log_message('debug', 'Enrollment check query: ' . $this->db->last_query());
        log_message('debug', 'Enrollment count: ' . $count);

        $result = $count > 0;
        log_message('debug', 'Enrollment status: ' . ($result ? 'ENROLLED' : 'NOT ENROLLED'));
        log_message('debug', '===== END is_student_enrolled =====');

        return $result;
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
     * Update attendance status
     * 
     * @param int $attendance_id Attendance ID
     * @param string $status New status (present, late, absent, excused)
     * @param string $remarks Optional remarks
     * @return bool Success or failure
     */
    public function update_status($attendance_id, $status, $remarks = null)
    {
        $data = ['status' => $status];

        if ($remarks !== null) {
            $data['remarks'] = $remarks;
        }

        return $this->update($attendance_id, $data);
    }

    /**
     * Get attendance history
     * 
     * @param int $attendance_id Attendance ID
     * @return array History records
     */
    public function get_history($attendance_id)
    {
        $this->db->select('
            attendance_history.*,
            users.username as performed_by_username
        ');
        $this->db->from('attendance_history');
        $this->db->join('users', 'users.id = attendance_history.performed_by', 'left');
        $this->db->where('attendance_id', $attendance_id);
        $this->db->order_by('action_time', 'DESC');

        $query = $this->db->get();
        return $query->result();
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
            course_schedules.academic_year,
            course_schedules.semester,
            course_schedules.day_of_week,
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
            $this->db->where('attendance_records.attendance_time >=', $filters['date_from'] . ' 00:00:00');
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_records.attendance_time <=', $filters['date_to'] . ' 23:59:59');
        }

        if (!empty($filters['status'])) {
            $this->db->where('attendance_records.status', $filters['status']);
        }

        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        // Order by
        $this->db->order_by('attendance_records.attendance_time', 'DESC');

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
        // Use the new attendance_statistics_view for more accurate data
        $this->db->select('*');
        $this->db->from('attendance_statistics_view');
        $this->db->where('student_id', $student_id);

        // Apply filters
        if (!empty($filters['course_id'])) {
            $this->db->where('course_id', $filters['course_id']);
        }

        if (!empty($filters['academic_year'])) {
            $this->db->where('academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('semester', $filters['semester']);
        }

        $query = $this->db->get();
        return $query->result();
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

        // Get enrolled students count for this course and schedule period
        $this->db->select('COUNT(*) as total_enrolled');
        $this->db->from('course_enrolments');
        $this->db->where([
            'course_id' => $schedule->course_id,
            'academic_year' => $schedule->academic_year,
            'semester' => $schedule->semester,
            'status' => 'active',
            'is_approved' => 1
        ]);
        $total_query = $this->db->get();
        $total_enrolled = $total_query->row()->total_enrolled;

        // Get attended students count
        $this->db->select('COUNT(*) as attended_students');
        $this->db->from($this->table);
        $this->db->where('schedule_id', $schedule_id);
        $attended_query = $this->db->get();
        $attended_students = $attended_query->row()->attended_students;

        // Get attendance status breakdown
        $this->db->select('status, COUNT(*) as count');
        $this->db->from($this->table);
        $this->db->where('schedule_id', $schedule_id);
        $this->db->group_by('status');
        $status_query = $this->db->get();
        $status_result = $status_query->result();

        // Format status data
        $statuses = [
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'excused' => 0
        ];

        foreach ($status_result as $status) {
            $statuses[$status->status] = (int)$status->count;
        }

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
        $attendance_rate = ($total_enrolled > 0) ? ($attended_students / $total_enrolled) * 100 : 0;

        // Return summary
        return (object)[
            'schedule' => $schedule,
            'total_enrolled' => (int)$total_enrolled,
            'attended_students' => (int)$attended_students,
            'attendance_rate' => round($attendance_rate, 2),
            'by_status' => $statuses,
            'by_method' => $methods
        ];
    }
    public function get_attendance_method_counts($student_id)
    {
        $this->db->select('attendance_method, COUNT(*) as count');
        $this->db->from($this->table);
        $this->db->where('student_id', $student_id);
        $this->db->group_by('attendance_method');

        $query = $this->db->get();
        $results = $query->result();

        $methods = [];
        foreach ($results as $result) {
            $methods[$result->attendance_method] = $result->count;
        }

        return $methods;
    }
    public function count_student_records($student_id, $filters = [])
    {
        $this->db->where('student_id', $student_id);

        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->where('attendance_records.attendance_time >=', $filters['date_from'] . ' 00:00:00');
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_records.attendance_time <=', $filters['date_to'] . ' 23:59:59');
        }

        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');

        return $this->db->count_all_results($this->table);
    }
}
