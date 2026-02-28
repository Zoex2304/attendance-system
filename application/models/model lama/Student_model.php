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

    // Fillable fields
    protected $fillable = [
        'user_id',
        'full_name',
        'gender',
        'phone_number',
        'previous_school',
        'current_school',
        'enrollment_year',
        'program_id',
        'sequential_number'
    ];

    // FIXED validation rules - removed email/username which belong to User model
    protected $rules = [
        'user_id' => 'trim|required|numeric',  // Changed to numeric, we handle uniqueness separately
        'full_name' => 'trim|required|min_length[3]|max_length[100]',
        'gender' => 'trim|required|in_list[male,female,other]',
        'phone_number' => 'trim|required|min_length[10]|max_length[20]',
        'previous_school' => 'trim|required|max_length[100]',
        'current_school' => 'trim|required|max_length[100]',
        'enrollment_year' => 'trim|required|exact_length[4]|numeric',
        'program_id' => 'trim|required|numeric'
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
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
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
            // Verify program_id exists
            $this->load->model('Program_model');
            $program = $this->Program_model->get($data['program_id']);
            if (!$program) {
                log_message('error', 'Program ID does not exist: ' . $data['program_id']);
                return false;
            }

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
                log_message('error', 'User ID is already linked to a student profile: ' . $data['user_id']);
                return false;
            }

            // Get next sequential number for NIM generation
            if (!isset($data['sequential_number'])) {
                $data['sequential_number'] = $this->get_next_sequential_number($data['program_id'], $data['enrollment_year']);
                log_message('debug', 'Generated sequential number: ' . $data['sequential_number']);
            }

            // Ensure enrollment_year is a valid year
            if (isset($data['enrollment_year']) && strlen($data['enrollment_year']) === 4) {
                // Make sure it's treated as a valid year
                $data['enrollment_year'] = intval($data['enrollment_year']);
            }

            // Insert student
            log_message('debug', 'Attempting to insert student data: ' . json_encode($data));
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
     * Get next sequential number for NIM generation
     * 
     * @param int $program_id Program ID
     * @param int $enrollment_year Enrollment year
     * @return int Next sequential number
     */
    private function get_next_sequential_number($program_id, $enrollment_year)
    {
        try {
            // Get highest sequential number for program and year
            $this->db->select_max('sequential_number');
            $this->db->where('program_id', $program_id);
            $this->db->where('enrollment_year', $enrollment_year);
            $query = $this->db->get($this->table);
            $result = $query->row();

            // Return next sequential number
            if ($result && $result->sequential_number) {
                return $result->sequential_number + 1;
            }

            // Return 1 if no existing students
            return 1;
        } catch (Exception $e) {
            log_message('error', 'Exception in get_next_sequential_number: ' . $e->getMessage());
            return 1; // Return 1 as a fallback
        }
    }

    /**
     * Generate student NIM
     * 
     * @param int $student_id Student ID
     * @return bool Success or failure
     */
    public function generate_nim($student_id)
    {
        try {
            // Get student (without loading relationships)
            $student = $this->get($student_id);

            // Check if student exists
            if (!$student) {
                log_message('error', 'Student not found for ID: ' . $student_id);
                return false;
            }

            // Check if NIM already exists
            if ($student->nim) {
                return true;
            }

            // Load Program model explicitly to get program details
            $this->load->model('Program_model');
            $program = $this->Program_model->get($student->program_id);

            // Check if program exists
            if (!$program) {
                log_message('error', 'Program not found for ID: ' . $student->program_id);
                return false;
            }

            // Get program code
            $program_code = $program->code;

            // Get enrollment year (last 2 digits)
            $year = substr($student->enrollment_year, -2);

            // Get sequential number (padded to 4 digits)
            $seq_number = str_pad($student->sequential_number, 4, '0', STR_PAD_LEFT);

            // Generate NIM (YY.PP.NNNN)
            $nim = $year . '.' . $program_code . '.' . $seq_number;
            log_message('debug', 'Generated NIM: ' . $nim . ' for student ID: ' . $student_id);

            // Update student
            $updated = $this->update($student_id, ['nim' => $nim]);

            if (!$updated) {
                log_message('error', 'Failed to update student with NIM: ' . $this->db->error()['message']);
            }

            return $updated;
        } catch (Exception $e) {
            log_message('error', 'Exception in generate_nim: ' . $e->getMessage());
            return false;
        }
    }
    // Other methods remain the same
    /**
     * Get student by NIM
     * Handles formatted NIMs like 21.IT.0001
     * 
     * @param string $nim Student NIM
     * @return object|null Student object or null if not found
     */
    public function get_by_nim($nim)
    {
        // Exact match first
        $this->db->where('nim', $nim);
        $query = $this->db->get($this->table);

        if ($query->num_rows() > 0) {
            return $query->row();
        }

        // Check if NIM might be formatted differently (with or without dots)
        // Try matching by removing dots
        $nim_without_dots = str_replace('.', '', $nim);

       $this->db->where('REPLACE(nim, ".", "") =', $nim_without_dots);

        $query = $this->db->get($this->table);

        if ($query->num_rows() > 0) {
            return $query->row();
        }

        // If still no match, try case-insensitive comparison for the parts with letters
        $this->db->like('LOWER(REPLACE(nim, ".", ""))', strtolower($nim_without_dots));
        $query = $this->db->get($this->table);

        if ($query->num_rows() > 0) {
            return $query->row();
        }

        return null;
    }

    public function get_by_user_id($user_id)
    {
        return $this->get_by(['user_id' => $user_id]);
    }

    public function get_with_details($student_id)
    {
        return $this->get($student_id, ['with' => ['user', 'program']]);
    }

    public function get_students_with_filters($filters = [], $limit = 10, $offset = 0)
    {
        // Build query
        $this->db->select('students.*, users.username, users.email, users.is_active, programs.name as program_name');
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

        if (isset($filters['enrollment_year']) && $filters['enrollment_year']) {
            $this->db->where('students.enrollment_year', $filters['enrollment_year']);
        }

        if (isset($filters['gender']) && $filters['gender']) {
            $this->db->where('students.gender', $filters['gender']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('users.is_active', $filters['is_active']);
        }

        // Order by
        $this->db->order_by('students.id', 'DESC');

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $query = $this->db->get($this->table);

        // Return results
        return $query->result();
    }

    public function count_students_with_filters($filters = [])
    {
        // Build query
        $this->db->select('students.id');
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

        if (isset($filters['enrollment_year']) && $filters['enrollment_year']) {
            $this->db->where('students.enrollment_year', $filters['enrollment_year']);
        }

        if (isset($filters['gender']) && $filters['gender']) {
            $this->db->where('students.gender', $filters['gender']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('users.is_active', $filters['is_active']);
        }

        // Count results
        return $this->db->count_all_results($this->table);
    }
}
