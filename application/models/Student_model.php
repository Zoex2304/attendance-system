<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Student_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Student Model
 * Handles student-related database operations
 */
class Student_model extends MY_Model
{

    // Database table
    protected $table = 'students';

    // Fillable fields - FIXED to match your actual database schema
    protected $fillable = [
        'user_id',
        'full_name',
        'gender',
        'phone_number',
        'previous_school',
        'current_school',
        'enrollment_year',
        'program_id',
        'sequential_number',
        'nim' // Optional field
    ];

    // Validation rules - FIXED to match your database schema
    protected $rules = [
        'user_id' => 'required|numeric',
        'full_name' => 'required|min_length[3]|max_length[100]',
        'gender' => 'required|in_list[male,female,other]',
        'phone_number' => 'required|max_length[20]',
        'previous_school' => 'required|max_length[100]',
        'current_school' => 'required|max_length[100]',
        'enrollment_year' => 'required|numeric|exact_length[4]',
        'program_id' => 'required|numeric',
        'nim' => 'max_length[20]', // Optional field, no required rule
        'sequential_number' => 'numeric' // Optional field
    ];

    // Relationships
    protected $with = [
        'user' => [
            'model' => 'User_model',
            'type' => 'belongs_to',
            'foreign_key' => 'user_id'
        ],
        'program' => [
            'model' => 'Program_model',
            'type' => 'belongs_to',
            'foreign_key' => 'program_id'
        ],
        'enrollments' => [
            'model' => 'Course_enrolment_model',
            'type' => 'has_many',
            'foreign_key' => 'student_id'
        ],
        'attendance_records' => [
            'model' => 'Attendance_record_model',
            'type' => 'has_many',
            'foreign_key' => 'student_id'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load related models
        $this->load->model('User_model');
        $this->load->model('Program_model');
        $this->load->model('Course_enrolment_model');
    }

    public function get_students_dropdown()
    {
        $this->db->select('id, full_name, nim');
        $this->db->order_by('full_name', 'ASC');
        $query = $this->db->get('students');
        $options = [];
        foreach ($query->result() as $row) {
            $options[$row->id] = $row->full_name . ' (' . $row->nim . ')';
        }
        return $options;
    }
    public function get_student_with_user_details($student_id)
    {
        $this->db->select('
            students.*, 
            users.email
        ');
        $this->db->from('students');
        $this->db->join('users', 'users.id = students.user_id', 'left'); // LEFT JOIN for safety
        $this->db->where('students.id', $student_id);

        $query = $this->db->get();
        return $query->row(); // Returns a single result object
    }
    /**
     * Create a new student with debugging
     * 
     * @param array $data Student data
     * @return int|bool Student ID on success, false on failure
     */
    public function create_student($data)
    {
        log_message('debug', 'Creating student with data: ' . json_encode($data));

        try {
            // Verify user_id exists
            $user = $this->User_model->get($data['user_id']);
            if (!$user) {
                log_message('error', 'User ID does not exist: ' . $data['user_id']);
                return false;
            }

            // Check if user_id is already in use
            $existing = $this->get_by(['user_id' => $data['user_id']]);
            if ($existing) {
                log_message('error', 'User ID is already linked to a student profile: ' . $data['user_id']);
                return false;
            }

            // Generate NIM if not provided
            if (empty($data['nim'])) {
                $data['nim'] = $this->generate_nim($data['program_id'], $data['enrollment_year']);
                log_message('debug', 'Generated NIM: ' . $data['nim']);
            }

            // Generate sequential number if not provided
            if (empty($data['sequential_number'])) {
                $data['sequential_number'] = $this->get_next_sequential_number($data['program_id'], $data['enrollment_year']);
                log_message('debug', 'Generated sequential number: ' . $data['sequential_number']);
            }

            // Insert student
            log_message('debug', 'Attempting to insert student data');
            $student_id = parent::insert($data);

            if (!$student_id) {
                log_message('error', 'Failed to insert student: ' . $this->db->error()['message']);
                return false;
            }

            log_message('debug', 'Student created successfully with ID: ' . $student_id);
            return $student_id;
        } catch (Exception $e) {
            log_message('error', 'Exception in create_student: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate NIM for student
     * 
     * @param int $program_id Program ID
     * @param int $enrollment_year Enrollment year
     * @return string Generated NIM
     */
    private function generate_nim($program_id, $enrollment_year)
    {
        // Get program code (you might need to adjust this based on your programs table)
        $this->db->select('code');
        $this->db->from('programs');
        $this->db->where('id', $program_id);
        $program = $this->db->get()->row();

        $program_code = $program ? $program->code : '00';

        // Get next sequential number for this program and year
        $sequential = $this->get_next_sequential_number($program_id, $enrollment_year);

        // Format: YEAR.PROGRAM_CODE.SEQUENTIAL (e.g., 23.12.2790)
        $year_short = substr($enrollment_year, -2); // Last 2 digits of year
        $nim = $year_short . '.' . $program_code . '.' . str_pad($sequential, 4, '0', STR_PAD_LEFT);

        return $nim;
    }

    /**
     * Get next sequential number for program and year
     * 
     * @param int $program_id Program ID
     * @param int $enrollment_year Enrollment year
     * @return int Next sequential number
     */
    private function get_next_sequential_number($program_id, $enrollment_year)
    {
        $this->db->select('MAX(sequential_number) as max_seq');
        $this->db->from('students');
        $this->db->where('program_id', $program_id);
        $this->db->where('enrollment_year', $enrollment_year);

        $result = $this->db->get()->row();

        return ($result && $result->max_seq) ? $result->max_seq + 1 : 1;
    }

    /**
     * Get active students
     * 
     * @return array Active students
     */
    public function get_active()
    {
        // Note: Your current database doesn't have is_active field
        // Return all students for now
        return $this->get_all();
    }

    /**
     * Get students by program
     * 
     * @param int $program_id Program ID
     * @return array Students
     */
    public function get_by_program($program_id)
    {
        return $this->get_many_by(['program_id' => $program_id]);
    }

    /**
     * Get student by NIM
     * 
     * @param string $nim Student NIM
     * @return object|null Student or null if not found
     */
    public function get_by_nim($nim)
    {
        return $this->get_by(['nim' => $nim]);
    }

    /**
     * Get student by user_id
     * 
     * @param int $user_id User ID
     * @return object|null Student or null if not found
     */
    public function get_by_user_id($user_id)
    {
        return $this->get_by(['user_id' => $user_id]);
    }

    /**
     * Get student with details
     * 
     * @param int $student_id Student ID
     * @return object|null Student with details or null if not found
     */
    public function get_with_details($student_id)
    {
        return $this->get($student_id, ['with' => ['user', 'program']]);
    }

    /**
     * Get dropdown options of students
     * 
     * @param bool $include_empty Whether to include an empty option
     * @param bool $only_active Only include active students (not applicable with current schema)
     * @return array Dropdown options
     */
    public function get_dropdown_options($include_empty = true, $only_active = true)
    {
        $this->db->select('students.id, students.full_name, students.nim');
        $this->db->from('students');
        $this->db->order_by('students.full_name', 'ASC');

        $query = $this->db->get();
        $students = $query->result();

        $options = $include_empty ? ['' => '-- Select Student --'] : [];

        foreach ($students as $student) {
            $display_name = $student->full_name;
            if ($student->nim) {
                $display_name .= ' (' . $student->nim . ')';
            }
            $options[$student->id] = $display_name;
        }

        return $options;
    }

    /**
     * Get students with filters
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Students with pagination
     */
    public function get_students_with_filters($filters = [], $limit = 10, $offset = 0)
    {
        // Build query
        $this->db->select('
            students.*, 
            users.username, 
            users.email, 
            users.is_active as user_is_active,
            programs.name as program_name
        ');
        $this->db->from('students');
        $this->db->join('users', 'users.id = students.user_id');
        $this->db->join('programs', 'programs.id = students.program_id');

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('students.full_name', $filters['search']);
            $this->db->or_like('students.nim', $filters['search']);
            $this->db->or_like('users.email', $filters['search']);
            $this->db->group_end();
        }

        if (isset($filters['program_id']) && $filters['program_id']) {
            $this->db->where('students.program_id', $filters['program_id']);
        }

        if (isset($filters['gender']) && $filters['gender']) {
            $this->db->where('students.gender', $filters['gender']);
        }

        if (isset($filters['enrollment_year']) && $filters['enrollment_year']) {
            $this->db->where('students.enrollment_year', $filters['enrollment_year']);
        }

        // Count total before applying limit
        $total_records = $this->db->count_all_results('', FALSE);

        // Order by
        $this->db->order_by('students.id', 'DESC');

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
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
     * Get students by course enrollment
     * 
     * @param int $course_id Course ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @return array Students enrolled in the course
     */
    public function get_students_by_course($course_id, $academic_year, $semester)
    {
        $this->db->select('
            students.*,
            users.email,
            users.username,
            programs.name as program_name,
            course_enrolments.status as enrollment_status,
            course_enrolments.is_approved
        ');
        $this->db->from('students');
        $this->db->join('course_enrolments', 'course_enrolments.student_id = students.id');
        $this->db->join('users', 'users.id = students.user_id');
        $this->db->join('programs', 'programs.id = students.program_id');
        $this->db->where([
            'course_enrolments.course_id' => $course_id,
            'course_enrolments.academic_year' => $academic_year,
            'course_enrolments.semester' => $semester
        ]);

        // Order by name
        $this->db->order_by('students.full_name', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get student attendance statistics
     * 
     * @param int $student_id Student ID
     * @param array $filters Filters
     * @return object Attendance statistics
     */
    public function get_attendance_statistics($student_id, $filters = [])
    {
        // Default academic period if not provided
        if (empty($filters['academic_year']) || empty($filters['semester'])) {
            $current_year = date('Y');
            $current_month = date('n');

            if (empty($filters['academic_year'])) {
                if ($current_month >= 7) {
                    $filters['academic_year'] = $current_year . '/' . ($current_year + 1);
                } else {
                    $filters['academic_year'] = ($current_year - 1) . '/' . $current_year;
                }
            }

            if (empty($filters['semester'])) {
                if ($current_month >= 7 && $current_month <= 12) {
                    $filters['semester'] = '1';
                } elseif ($current_month >= 1 && $current_month <= 5) {
                    $filters['semester'] = '2';
                } else {
                    $filters['semester'] = 'summer';
                }
            }
        }

        // Get total attendance records
        $this->db->select('
            COUNT(*) as total_attendance,
            SUM(CASE WHEN attendance_records.status = "present" THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN attendance_records.status = "late" THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN attendance_records.status = "absent" THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN attendance_records.status = "excused" THEN 1 ELSE 0 END) as excused_count
        ');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->where('attendance_records.student_id', $student_id);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_schedules.course_id', $filters['course_id']);
        }

        $attendance_query = $this->db->get();
        $attendance_stats = $attendance_query->row();

        // Get attendance by course
        $this->db->select('
            courses.id as course_id,
            courses.name as course_name,
            courses.code as course_code,
            COUNT(attendance_records.id) as total_records,
            SUM(CASE WHEN attendance_records.status = "present" THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN attendance_records.status = "late" THEN 1 ELSE 0 END) as late_count,
            SUM(CASE WHEN attendance_records.status = "absent" THEN 1 ELSE 0 END) as absent_count,
            SUM(CASE WHEN attendance_records.status = "excused" THEN 1 ELSE 0 END) as excused_count
        ');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->where('attendance_records.student_id', $student_id);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        $this->db->group_by('courses.id');
        $this->db->order_by('courses.name', 'ASC');

        $by_course_query = $this->db->get();
        $by_course = $by_course_query->result();

        // Get attendance by method
        $this->db->select('
            attendance_records.attendance_method,
            COUNT(*) as count
        ');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->where('attendance_records.student_id', $student_id);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_schedules.course_id', $filters['course_id']);
        }

        $this->db->group_by('attendance_records.attendance_method');

        $by_method_query = $this->db->get();
        $by_method_results = $by_method_query->result();

        // Format method data
        $by_method = [
            'qr_code' => 0,
            'random_code' => 0,
            'manual' => 0,
            'nim_input' => 0
        ];

        foreach ($by_method_results as $result) {
            $by_method[$result->attendance_method] = (int)$result->count;
        }

        // Return compiled statistics
        return (object)[
            'total_attendance' => (int)$attendance_stats->total_attendance ?? 0,
            'present_count' => (int)$attendance_stats->present_count ?? 0,
            'late_count' => (int)$attendance_stats->late_count ?? 0,
            'absent_count' => (int)$attendance_stats->absent_count ?? 0,
            'excused_count' => (int)$attendance_stats->excused_count ?? 0,
            'by_course' => $by_course,
            'by_method' => $by_method,
            'academic_year' => $filters['academic_year'] ?? null,
            'semester' => $filters['semester'] ?? null
        ];
    }

    /**
     * Get student courses with schedules and attendance
     * 
     * @param int $student_id Student ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @return array Courses with schedules and attendance
     */
    public function get_student_courses_with_attendance($student_id, $academic_year, $semester)
    {
        // Get enrolled courses
        $this->db->select('
            courses.*,
            course_enrolments.status as enrollment_status,
            course_enrolments.is_approved
        ');
        $this->db->from('courses');
        $this->db->join('course_enrolments', 'course_enrolments.course_id = courses.id');
        $this->db->where([
            'course_enrolments.student_id' => $student_id,
            'course_enrolments.academic_year' => $academic_year,
            'course_enrolments.semester' => $semester,
            'course_enrolments.status' => 'active'
        ]);

        $query = $this->db->get();
        $courses = $query->result();

        // Get schedules and attendance for each course
        foreach ($courses as &$course) {
            // Get schedules
            $this->db->select('
                course_schedules.*,
                teachers.full_name as teacher_name
            ');
            $this->db->from('course_schedules');
            $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id', 'left');
            $this->db->where([
                'course_schedules.course_id' => $course->id,
                'course_schedules.academic_year' => $academic_year,
                'course_schedules.semester' => $semester
            ]);

            $schedules_query = $this->db->get();
            $course->schedules = $schedules_query->result();

            // Get attendance for each schedule
            foreach ($course->schedules as &$schedule) {
                $this->db->select('
                    attendance_records.*
                ');
                $this->db->from('attendance_records');
                $this->db->where([
                    'attendance_records.schedule_id' => $schedule->id,
                    'attendance_records.student_id' => $student_id
                ]);

                $attendance_query = $this->db->get();
                $schedule->attendance = $attendance_query->result();
            }

            // Get attendance summary for this course
            $this->db->select('
                COUNT(*) as total_records,
                SUM(CASE WHEN attendance_records.status = "present" THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN attendance_records.status = "late" THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN attendance_records.status = "absent" THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN attendance_records.status = "excused" THEN 1 ELSE 0 END) as excused_count
            ');
            $this->db->from('attendance_records');
            $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
            $this->db->where([
                'attendance_records.student_id' => $student_id,
                'course_schedules.course_id' => $course->id,
                'course_schedules.academic_year' => $academic_year,
                'course_schedules.semester' => $semester
            ]);

            $summary_query = $this->db->get();
            $course->attendance_summary = $summary_query->row();

            // Calculate attendance percentage
            $total_possible_attendance = count($course->schedules);
            $present_count = (int)$course->attendance_summary->present_count + (int)$course->attendance_summary->late_count;

            $course->attendance_percentage = $total_possible_attendance > 0 ?
                round(($present_count / $total_possible_attendance) * 100) : 0;
        }

        return $courses;
    }
}
