<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Course_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course Model
 * Handles course-related database operations
 */
class Course_model extends MY_Model
{

    // Database table
    protected $table = 'courses';

    // Fillable fields
    protected $fillable = [
        'program_id',
        'name',
        'code',
        'description',
        'credits',
        'credit_definition_id', // Added credit_definition_id
        'is_active'
    ];

    // Validation rules
    protected $rules = [
        'program_id' => 'required|numeric',
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[20]|is_unique[courses.code]',
        'credits' => 'numeric',
        'credit_definition_id' => 'numeric', // Added validation rule
        'is_active' => 'required|in_list[0,1]' // Fixed: added 'required' and accepts both string and numeric values
    ];

    // Relationships
    protected $with = [
        'program' => [
            'model' => 'Program_model',
            'type' => 'belongs_to',
            'foreign_key' => 'program_id'
        ],
        'credit_definition' => [  // Added relationship
            'model' => 'Credit_definition_model',
            'type' => 'belongs_to',
            'foreign_key' => 'credit_definition_id'
        ],
        'schedules' => [
            'model' => 'Course_schedule_model',
            'type' => 'has_many',
            'foreign_key' => 'course_id'
        ],
        'enrollments' => [  // Added relationship
            'model' => 'Course_enrolment_model',
            'type' => 'has_many',
            'foreign_key' => 'course_id'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load needed models
        $this->load->model('Program_model');
        $this->load->model('Credit_definition_model');
        $this->load->model('Course_enrolment_model');
    }

    /**
     * Override the insert method to ensure is_active is properly converted
     */
    public function insert($data, $skip_validation = FALSE)
    {
        // Convert is_active to integer if present
        if (isset($data['is_active'])) {
            $data['is_active'] = (int) $data['is_active'];
        }

        return parent::insert($data, $skip_validation);
    }

    /**
     * Override the update method to ensure is_active is properly converted
     */
    public function update($primary_value, $data, $skip_validation = FALSE)
    {
        // Convert is_active to integer if present
        if (isset($data['is_active'])) {
            $data['is_active'] = (int) $data['is_active'];
        }

        return parent::update($primary_value, $data, $skip_validation);
    }

    /**
     * Get active courses
     * 
     * @return array Active courses
     */
    public function get_active()
    {
        return $this->get_many_by(['is_active' => 1]);
    }

    /**
     * Get courses by program
     * 
     * @param int $program_id Program ID
     * @return array Courses
     */
    public function get_by_program($program_id)
    {
        return $this->get_many_by(['program_id' => $program_id]);
    }

    /**
     * Get active courses by program
     * 
     * @param int $program_id Program ID
     * @return array Active courses
     */
    public function get_active_by_program($program_id)
    {
        return $this->get_many_by([
            'program_id' => $program_id,
            'is_active' => 1
        ]);
    }

    /**
     * Get course by code
     * 
     * @param string $code Course code
     * @return object|null Course or null if not found
     */
    public function get_by_code($code)
    {
        return $this->get_by(['code' => $code]);
    }

    /**
     * Get dropdown options
     * 
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options($include_empty = false)
    {
        $courses = $this->get_active();
        $options = $include_empty ? ['' => '-- Select Course --'] : [];

        foreach ($courses as $course) {
            $options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        return $options;
    }

    /**
     * Get dropdown options by program
     * 
     * @param int $program_id Program ID
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options_by_program($program_id, $include_empty = false)
    {
        $courses = $this->get_active_by_program($program_id);
        $options = $include_empty ? ['' => '-- Select Course --'] : [];

        foreach ($courses as $course) {
            $options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        return $options;
    }

    /**
     * Get courses with attendance statistics and credit definitions
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Courses with statistics
     */
    public function get_with_stats($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            courses.*,
            programs.name as program_name,
            credit_definitions.name as credit_definition_name,
            credit_definitions.minutes_per_credit,
            (
                SELECT COUNT(*) FROM course_schedules
                WHERE course_schedules.course_id = courses.id
            ) as schedule_count,
            (
                SELECT COUNT(DISTINCT student_id) FROM course_enrolments
                WHERE course_enrolments.course_id = courses.id
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students_count
        ');
        $this->db->from($this->table);
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->join('credit_definitions', 'credit_definitions.id = courses.credit_definition_id', 'left');

        // Apply filters
        if (!empty($filters['name'])) {
            $this->db->like('courses.name', $filters['name']);
        }

        if (!empty($filters['code'])) {
            $this->db->like('courses.code', $filters['code']);
        }

        if (!empty($filters['program_id'])) {
            $this->db->where('courses.program_id', $filters['program_id']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('courses.is_active', $filters['is_active']);
        }

        if (!empty($filters['credit_definition_id'])) {
            $this->db->where('courses.credit_definition_id', $filters['credit_definition_id']);
        }

        // Order by
        $this->db->order_by('courses.name', 'ASC');

        // Count total before applying limit
        $total_records = $this->db->count_all_results('', FALSE);

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $query = $this->db->get();

        return [
            'records' => $query->result(),
            'total' => $total_records,
            'limit' => $limit,
            'offset' => $offset
        ];
    }

    /**
     * Get course enrollments
     * 
     * @param int $course_id Course ID
     * @param array $filters Filters
     * @return array Enrollments
     */
    public function get_enrollments($course_id, $filters = [])
    {
        $this->load->model('Course_enrolment_model');
        return $this->Course_enrolment_model->get_course_enrollments($course_id, $filters);
    }

    /**
     * Get enrollment statistics for a course
     * 
     * @param int $course_id Course ID
     * @param array $filters Filters
     * @return object Statistics
     */
    public function get_enrollment_statistics($course_id, $filters = [])
    {
        $filters['course_id'] = $course_id;
        $this->load->model('Course_enrolment_model');
        return $this->Course_enrolment_model->get_enrollment_statistics($filters);
    }

    /**
     * Get course with full details including schedules and enrollments
     * 
     * @param int $course_id Course ID
     * @param array $filters Filters for related models
     * @return object|null Course with details or null if not found
     */
    public function get_with_full_details($course_id, $filters = [])
    {
        $course = $this->get($course_id, [
            'with' => ['program', 'credit_definition']
        ]);

        if (!$course) {
            return null;
        }

        // Get schedules
        $this->load->model('Course_schedule_model');
        $schedule_filters = [];

        if (!empty($filters['academic_year'])) {
            $schedule_filters['academic_year'] = $filters['academic_year'];
        }

        if (!empty($filters['semester'])) {
            $schedule_filters['semester'] = $filters['semester'];
        }

        $course->schedules = $this->Course_schedule_model->get_many_by(
            array_merge(['course_id' => $course_id], $schedule_filters)
        );

        // Get enrollments
        $this->load->model('Course_enrolment_model');
        $enrollment_filters = [];

        if (!empty($filters['academic_year'])) {
            $enrollment_filters['academic_year'] = $filters['academic_year'];
        }

        if (!empty($filters['semester'])) {
            $enrollment_filters['semester'] = $filters['semester'];
        }

        if (!empty($filters['enrollment_status'])) {
            $enrollment_filters['status'] = $filters['enrollment_status'];
        }

        $course->enrollments = $this->get_enrollments($course_id, $enrollment_filters);

        // Get enrollment statistics
        $course->enrollment_stats = $this->get_enrollment_statistics($course_id, $enrollment_filters);

        return $course;
    }
    /**
     * Get courses that a student is enrolled in
     * 
     * @param int $student_id Student ID
     * @param array $filters Additional filters
     * @return array Courses with enrollment info
     */
    public function get_student_courses($student_id, $filters = [])
    {
        $this->db->select('
        courses.*,
        course_enrolments.academic_year,
        course_enrolments.semester,
        course_enrolments.status as enrollment_status,
        course_enrolments.is_approved,
        programs.name as program_name
    ');
        $this->db->from('courses');
        $this->db->join('course_enrolments', 'course_enrolments.course_id = courses.id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('course_enrolments.student_id', $student_id);

        // Only active enrollments by default
        if (!isset($filters['status'])) {
            $this->db->where('course_enrolments.status', 'active');
        }

        // Apply additional filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_enrolments.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_enrolments.semester', $filters['semester']);
        }

        if (!empty($filters['is_approved'])) {
            $this->db->where('course_enrolments.is_approved', $filters['is_approved']);
        }

        if (!empty($filters['status'])) {
            $this->db->where('course_enrolments.status', $filters['status']);
        }

        // Order by academic year and semester
        $this->db->order_by('course_enrolments.academic_year', 'DESC');
        $this->db->order_by('course_enrolments.semester', 'ASC');
        $this->db->order_by('courses.name', 'ASC');

        return $this->db->get()->result();
    }
    /**
     * Get attendance statistics for a course
     * 
     * @param int $course_id Course ID
     * @param array $filters Filters
     * @return array Attendance statistics
     */
    public function get_attendance_statistics($course_id, $filters = [])
    {
        // Use the attendance_statistics_view for better performance
        $this->db->select('*');
        $this->db->from('attendance_statistics_view');
        $this->db->where('course_id', $course_id);

        // Apply filters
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
     * Get course schedules with attendance data
     * 
     * @param int $course_id Course ID
     * @param array $filters Filters
     * @return array Schedules with attendance data
     */
    public function get_schedules_with_attendance($course_id, $filters = [])
    {
        $this->db->select('
            course_schedules.*,
            teachers.full_name as teacher_name,
            COUNT(DISTINCT attendance_records.id) as attendance_count,
            (
                SELECT COUNT(*) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students
        ');
        $this->db->from('course_schedules');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id', 'left');
        $this->db->join('attendance_records', 'attendance_records.schedule_id = course_schedules.id', 'left');
        $this->db->where('course_schedules.course_id', $course_id);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (!empty($filters['day_of_week'])) {
            $this->db->where('course_schedules.day_of_week', $filters['day_of_week']);
        }

        // Group by schedule
        $this->db->group_by('course_schedules.id');

        // Order by day and time
        $this->db->order_by('FIELD(course_schedules.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }
}
