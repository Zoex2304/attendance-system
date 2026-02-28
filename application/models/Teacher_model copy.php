<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Teacher_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Model
 * Handles teacher-related database operations
 */
class Teacher_model extends MY_Model
{

    // Database table
    protected $table = 'teachers';

    // Fillable fields
    protected $fillable = [
        'user_id',
        'full_name',
        'gender',
        'phone_number',
        'qualification',
        'experience_years',
        'specialization',
        'sequential_number'
    ];

    // Validation rules
    protected $rules = [
        'user_id' => 'trim|required|numeric',
        'full_name' => 'trim|required|min_length[3]|max_length[100]',
        'gender' => 'trim|required|in_list[male,female,other]',
        'phone_number' => 'trim|required|min_length[10]|max_length[20]',
        'qualification' => 'trim|required|max_length[100]',
        'experience_years' => 'trim|required|numeric',
        'specialization' => 'trim|required|max_length[100]'
    ];

    // Relationships
    protected $with = [
        'user' => [
            'model' => 'User_model',
            'type' => 'belongs_to',
            'foreign_key' => 'user_id'
        ],
        'schedules' => [
            'model' => 'Course_schedule_model',
            'type' => 'has_many',
            'foreign_key' => 'teacher_id'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model', 'user_model');
        $this->load->model('Course_schedule_model', 'schedule_model');
    }
    
    /**
     * Get dropdown options of teachers
     * 
     * @param bool $include_empty Whether to include an empty option
     * @param bool $only_active Only include active teachers
     * @return array Dropdown options
     */
    public function get_dropdown_options($include_empty = true, $only_active = true)
    {
        $this->db->select('teachers.id, teachers.full_name, teachers.nig');
        $this->db->from('teachers');
        $this->db->join('users', 'users.id = teachers.user_id');
        
        if ($only_active) {
            $this->db->where('users.is_active', 1);
        }
        
        $this->db->order_by('teachers.full_name', 'ASC');
        $query = $this->db->get();
        $teachers = $query->result();
        
        $options = $include_empty ? ['' => '-- Select Teacher --'] : [];
        
        foreach ($teachers as $teacher) {
            $options[$teacher->id] = $teacher->full_name . ' (' . $teacher->nig . ')';
        }
        
        return $options;
    }
    
    /**
     * Create a new teacher with debugging
     * 
     * @param array $data Teacher data
     * @return int|bool Teacher ID on success, false on failure
     */
    public function create_teacher($data)
    {
        log_message('debug', 'Creating teacher with data: ' . json_encode($data));

        try {
            // Verify user_id exists
            $this->load->model('User_model');
            $user = $this->User_model->get($data['user_id']);
            if (!$user) {
                log_message('error', 'User ID does not exist: ' . $data['user_id']);
                return false;
            }

            // Check if user_id is already in use
            $existing = $this->get_by(['user_id' => $data['user_id']]);
            if ($existing) {
                log_message('error', 'User ID is already linked to a teacher profile: ' . $data['user_id']);
                return false;
            }

            // Get next sequential number for NIG generation
            if (!isset($data['sequential_number'])) {
                $data['sequential_number'] = $this->get_next_sequential_number();
                log_message('debug', 'Generated sequential number: ' . $data['sequential_number']);
            }

            // Insert teacher
            log_message('debug', 'Attempting to insert teacher data: ' . json_encode($data));
            $teacher_id = parent::insert($data);

            if (!$teacher_id) {
                log_message('error', 'Failed to insert teacher: ' . $this->db->error()['message']);
                return false;
            }

            // Generate NIG immediately after teacher creation
            $year = date('Y');
            $seq_number = str_pad($data['sequential_number'], 4, '0', STR_PAD_LEFT);
            $nig = 'TCH-' . $year . $seq_number;

            // Update teacher with NIG
            $this->db->where('id', $teacher_id);
            $this->db->update($this->table, ['nig' => $nig]);
            log_message('debug', 'Generated and set NIG: ' . $nig . ' during teacher creation');

            log_message('debug', 'Teacher created successfully with ID: ' . $teacher_id);
            return $teacher_id;
        } catch (Exception $e) {
            log_message('error', 'Exception in create_teacher: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get teacher's course schedules for the current semester
     * 
     * @param int $teacher_id Teacher ID
     * @param string $academic_year Academic year (defaults to current)
     * @param string $semester Semester (defaults to current)
     * @return array Course schedules
     */
    public function get_current_schedules($teacher_id, $academic_year = null, $semester = null)
    {
        // Determine current academic year and semester if not provided
        if (!$academic_year) {
            $current_year = date('Y');
            $academic_year = $current_year . '/' . ($current_year + 1);
        }
        
        if (!$semester) {
            // Simple logic to determine current semester (adjust as needed)
            $current_month = date('n');
            if ($current_month >= 1 && $current_month <= 6) {
                $semester = '2'; // Second semester (January-June)
            } else {
                $semester = '1'; // First semester (July-December)
            }
        }
        
        $this->load->model('Course_schedule_model');
        return $this->Course_schedule_model->get_teacher_schedules($teacher_id, [
            'academic_year' => $academic_year,
            'semester' => $semester,
            'is_active' => 1
        ]);
    }

    /**
     * Get teacher's courses with enrollment and attendance stats
     * 
     * @param int $teacher_id Teacher ID
     * @param array $filters Additional filters
     * @return array Courses with stats
     */
    public function get_courses_with_stats($teacher_id, $filters = [])
    {
        $this->db->select('
            course_schedules.course_id,
            course_schedules.academic_year,
            course_schedules.semester,
            courses.name as course_name,
            courses.code as course_code,
            programs.name as program_name,
            COUNT(DISTINCT course_schedules.id) as schedule_count,
            (
                SELECT COUNT(DISTINCT student_id) FROM course_enrolments
                WHERE course_enrolments.course_id = course_schedules.course_id
                AND course_enrolments.academic_year = course_schedules.academic_year
                AND course_enrolments.semester = course_schedules.semester
                AND course_enrolments.status = "active"
                AND course_enrolments.is_approved = 1
            ) as enrolled_students,
            (
                SELECT COUNT(DISTINCT attendance_records.id) FROM attendance_records
                JOIN course_schedules cs ON cs.id = attendance_records.schedule_id
                WHERE cs.course_id = course_schedules.course_id
                AND cs.academic_year = course_schedules.academic_year
                AND cs.semester = course_schedules.semester
                AND cs.teacher_id = ' . $teacher_id . '
            ) as attendance_records_count
        ');
        
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('course_schedules.teacher_id', $teacher_id);
        
        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }
        
        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }
        
        if (isset($filters['is_active'])) {
            $this->db->where('course_schedules.is_active', $filters['is_active']);
        }
        
        // Group to avoid duplicates
        $this->db->group_by('course_schedules.course_id, course_schedules.academic_year, course_schedules.semester');
        
        // Order by
        $this->db->order_by('course_schedules.academic_year', 'DESC');
        $this->db->order_by('course_schedules.semester', 'ASC');
        $this->db->order_by('courses.name', 'ASC');
        
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get next sequential number for NIG generation
     * 
     * @return int Next sequential number
     */
    private function get_next_sequential_number()
    {
        try {
            // Get highest sequential number
            $this->db->select_max('sequential_number');
            $query = $this->db->get($this->table);
            $result = $query->row();

            // Return next sequential number
            if ($result && $result->sequential_number) {
                return $result->sequential_number + 1;
            }

            // Return 1 if no existing teachers
            return 1;
        } catch (Exception $e) {
            log_message('error', 'Exception in get_next_sequential_number: ' . $e->getMessage());
            return 1; // Return 1 as a fallback
        }
    }

    /**
     * Generate teacher NIG
     * 
     * @param int $teacher_id Teacher ID
     * @return bool Success or failure
     */
    public function generate_nig($teacher_id)
    {
        try {
            // Get teacher with direct query for more reliable results
            $this->db->where('id', $teacher_id);
            $query = $this->db->get($this->table);
            if ($query->num_rows() === 0) {
                log_message('error', 'Teacher not found for ID: ' . $teacher_id);
                return false;
            }

            $teacher = $query->row();
            log_message('debug', 'Generating NIG for teacher: ' . json_encode($teacher));

            // Check if NIG already exists
            if (!empty($teacher->nig)) {
                log_message('debug', 'Teacher already has NIG: ' . $teacher->nig);
                return true;
            }

            // Make sure sequential_number is valid
            if (empty($teacher->sequential_number) || !is_numeric($teacher->sequential_number)) {
                // Set a default sequential number if it's invalid
                $this->db->select_max('sequential_number');
                $seq_query = $this->db->get($this->table);
                $seq_result = $seq_query->row();
                $sequential_number = ($seq_result && $seq_result->sequential_number) ? $seq_result->sequential_number + 1 : 1;

                // Update teacher with valid sequential_number
                $this->db->where('id', $teacher_id);
                $this->db->update($this->table, ['sequential_number' => $sequential_number]);

                log_message('debug', 'Updated teacher with valid sequential_number: ' . $sequential_number);
            } else {
                $sequential_number = (int)$teacher->sequential_number;
            }

            // Generate NIG format: TCH-YYYYSSSS
            $year = date('Y');
            $seq_number = str_pad($sequential_number, 4, '0', STR_PAD_LEFT);

            $nig = 'TCH-' . $year . $seq_number;
            log_message('debug', 'Generated NIG: ' . $nig . ' for teacher ID: ' . $teacher_id);

            // Update teacher using direct query for more reliability
            $this->db->where('id', $teacher_id);
            $result = $this->db->update($this->table, ['nig' => $nig]);

            if (!$result) {
                log_message('error', 'DB Error updating NIG: ' . $this->db->error()['message']);
                return false;
            }

            log_message('debug', 'Successfully updated teacher with NIG: ' . $nig);
            return true;
        } catch (Exception $e) {
            log_message('error', 'Exception in generate_nig: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get teacher by NIG
     * 
     * @param string $nig Teacher NIG
     * @return object|null Teacher or null if not found
     */
    public function get_by_nig($nig)
    {
        return $this->get_by(['nig' => $nig]);
    }

    /**
     * Get teacher by user_id
     * 
     * @param int $user_id User ID
     * @return object|null Teacher or null if not found
     */
    public function get_by_user_id($user_id)
    {
        return $this->get_by(['user_id' => $user_id]);
    }

    /**
     * Get teacher with details
     * 
     * @param int $teacher_id Teacher ID
     * @return object|null Teacher with details or null if not found
     */
    public function get_with_details($teacher_id)
    {
        return $this->get($teacher_id, ['with' => ['user']]);
    }

    /**
     * Get teachers with filters
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Teachers
     */
    public function get_teachers_with_filters($filters = [], $limit = 10, $offset = 0)
    {
        // Build query
        $this->db->select('
            teachers.*, 
            users.username, 
            users.email, 
            users.is_active,
            (
                SELECT COUNT(DISTINCT course_schedules.id) 
                FROM course_schedules 
                WHERE course_schedules.teacher_id = teachers.id
                AND course_schedules.is_active = 1
            ) as active_schedules_count
        ');
        $this->db->join('users', 'users.id = teachers.user_id');

        // Apply filters
        if (isset($filters['search']) && $filters['search']) {
            $this->db->group_start();
            $this->db->like('teachers.full_name', $filters['search']);
            $this->db->or_like('teachers.nig', $filters['search']);
            $this->db->or_like('users.email', $filters['search']);
            $this->db->group_end();
        }

        if (isset($filters['specialization']) && $filters['specialization']) {
            $this->db->where('teachers.specialization', $filters['specialization']);
        }

        if (isset($filters['gender']) && $filters['gender']) {
            $this->db->where('teachers.gender', $filters['gender']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('users.is_active', $filters['is_active']);
        }

        // Order by
        $this->db->order_by('teachers.id', 'DESC');

        // Count total before applying limit
        $total_records = $this->db->count_all_results($this->table, FALSE);

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $query = $this->db->get($this->table);

        // Return results with pagination data
        return [
            'records' => $query->result(),
            'total' => $total_records,
            'limit' => $limit,
            'offset' => $offset
        ];
    }

    /**
     * Get teacher dashboard statistics
     * 
     * @param int $teacher_id Teacher ID
     * @param array $filters Filters
     * @return object Statistics
     */
    public function get_dashboard_statistics($teacher_id, $filters = [])
    {
        // Determine academic year and semester if not provided
        if (empty($filters['academic_year'])) {
            $current_year = date('Y');
            $filters['academic_year'] = $current_year . '/' . ($current_year + 1);
        }
        
        if (empty($filters['semester'])) {
            // Simple logic to determine current semester (adjust as needed)
            $current_month = date('n');
            if ($current_month >= 1 && $current_month <= 6) {
                $filters['semester'] = '2'; // Second semester (January-June)
            } else {
                $filters['semester'] = '1'; // First semester (July-December)
            }
        }
        
        // Get course count
        $this->db->select('COUNT(DISTINCT course_id) as course_count');
        $this->db->from('course_schedules');
        $this->db->where('teacher_id', $teacher_id);
        $this->db->where('academic_year', $filters['academic_year']);
        $this->db->where('semester', $filters['semester']);
        $this->db->where('is_active', 1);
        $course_query = $this->db->get();
        $course_count = $course_query->row()->course_count;
        
        // Get schedule count
        $this->db->select('COUNT(*) as schedule_count');
        $this->db->from('course_schedules');
        $this->db->where('teacher_id', $teacher_id);
        $this->db->where('academic_year', $filters['academic_year']);
        $this->db->where('semester', $filters['semester']);
        $this->db->where('is_active', 1);
        $schedule_query = $this->db->get();
        $schedule_count = $schedule_query->row()->schedule_count;
        
        // Get student count (unique students enrolled in teacher's courses)
        $this->db->select('COUNT(DISTINCT course_enrolments.student_id) as student_count');
        $this->db->from('course_enrolments');
        $this->db->join('course_schedules', 'course_schedules.course_id = course_enrolments.course_id AND 
                                           course_schedules.academic_year = course_enrolments.academic_year AND 
                                           course_schedules.semester = course_enrolments.semester');
        $this->db->where('course_schedules.teacher_id', $teacher_id);
        $this->db->where('course_enrolments.academic_year', $filters['academic_year']);
        $this->db->where('course_enrolments.semester', $filters['semester']);
        $this->db->where('course_enrolments.status', 'active');
        $this->db->where('course_enrolments.is_approved', 1);
        $student_query = $this->db->get();
        $student_count = $student_query->row()->student_count;
        
        // Get attendance count
        $this->db->select('COUNT(*) as attendance_count');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->where('course_schedules.teacher_id', $teacher_id);
        $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        $this->db->where('course_schedules.semester', $filters['semester']);
        $attendance_query = $this->db->get();
        $attendance_count = $attendance_query->row()->attendance_count;
        
        // Get attendance by method
        $this->db->select('attendance_method, COUNT(*) as count');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->where('course_schedules.teacher_id', $teacher_id);
        $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        $this->db->where('course_schedules.semester', $filters['semester']);
        $this->db->group_by('attendance_method');
        $method_query = $this->db->get();
        $methods = [
            'qr_code' => 0,
            'random_code' => 0,
            'nim_input' => 0
        ];
        foreach ($method_query->result() as $row) {
            $methods[$row->attendance_method] = (int)$row->count;
        }
        
        // Get attendance by status
        $this->db->select('attendance_records.status, COUNT(*) as count');
        $this->db->from('attendance_records');
        $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
        $this->db->where('course_schedules.teacher_id', $teacher_id);
        $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        $this->db->where('course_schedules.semester', $filters['semester']);
        $this->db->group_by('attendance_records.status');
        $status_query = $this->db->get();
        $statuses = [
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'excused' => 0
        ];
        foreach ($status_query->result() as $row) {
            $statuses[$row->status] = (int)$row->count;
        }
        
        // Return statistics
        return (object)[
            'course_count' => (int)$course_count,
            'schedule_count' => (int)$schedule_count,
            'student_count' => (int)$student_count,
            'attendance_count' => (int)$attendance_count,
            'attendance_by_method' => $methods,
            'attendance_by_status' => $statuses,
            'academic_year' => $filters['academic_year'],
            'semester' => $filters['semester']
        ];
    }
}