<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Model
 * Handles teacher-related database operations
 */
class Teacher_model extends MY_Model
{
    protected $table = 'teachers';
    protected $primary_key = 'id';
    protected $fillable = [
        'user_id', 'full_name', 'gender', 'phone_number', 'qualification',
        'experience_years', 'specialization', 'sequential_number', 'nig'
    ];
    protected $rules = [
        'user_id' => 'trim|required|numeric|is_unique[teachers.user_id]',
        'full_name' => 'trim|required|min_length[3]|max_length[100]',
        'gender' => 'trim|required|in_list[male,female,other]',
        'phone_number' => 'trim|required|min_length[10]|max_length[20]',
        'qualification' => 'trim|required|max_length[100]',
        'experience_years' => 'trim|required|numeric',
        'specialization' => 'trim|required|max_length[100]'
    ];
    protected $with = [
        'user' => ['model' => 'User_model', 'type' => 'belongs_to', 'foreign_key' => 'user_id'],
        'courses' => ['model' => 'Course_model', 'type' => 'has_many', 'foreign_key' => 'teacher_id']
    ];

    // --- DataTables Properties ---
    var $column_order = array(null, 'teachers.nig', 'teachers.full_name', 'users.email', 'teachers.specialization', null, 'users.is_active', null);
    var $column_search = array('teachers.nig', 'teachers.full_name', 'users.email', 'teachers.specialization');
    var $order = array('teachers.full_name' => 'asc');

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model', 'user_model');
    }

    // --- DataTables Methods ---
    private function _get_datatables_query() {
        $this->db->select('
            teachers.*, 
            users.email, 
            users.is_active, 
            (SELECT COUNT(*) FROM teacher_courses WHERE teacher_courses.teacher_id = teachers.id AND teacher_courses.status = "active") as courses_count
        ');
        $this->db->from($this->table);
        $this->db->join('users', 'users.id = teachers.user_id', 'left');

        $i = 0;
        foreach ($this->column_search as $item) {
            if ($this->input->post('search')['value']) {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $this->input->post('search')['value']);
                } else {
                    $this->db->or_like($item, $this->input->post('search')['value']);
                }
                if (count($this->column_search) - 1 == $i)
                    $this->db->group_end();
            }
            $i++;
        }

        if ($this->input->post('order')) {
            $this->db->order_by($this->column_order[$this->input->post('order')['0']['column']], $this->input->post('order')['0']['dir']);
        } else if (isset($this->order)) {
            $order = $this->order;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }

    function get_datatables() {
        $this->_get_datatables_query();
        if ($this->input->post('length') != -1)
            $this->db->limit($this->input->post('length'), $this->input->post('start'));
        $query = $this->db->get();
        return $query->result();
    }

    function count_filtered() {
        $this->_get_datatables_query();
        $query = $this->db->get();
        return $query->num_rows();
    }

    public function count_all() {
        $this->db->from($this->table);
        return $this->db->count_all_results();
    }
    // --- End DataTables Methods ---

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
     * Enhanced get_assigned_courses with additional filters
     * 
     * @param int $teacher_id Teacher ID
     * @param string|null $status Status filter (active, inactive, or null for all)
     * @param array $additional_filters Additional filters (academic_year, semester)
     * @return array Assigned courses
     */
    public function get_assigned_courses_with_filters($teacher_id, $status = 'active', $additional_filters = [])
    {
        $this->db->select('
        teacher_courses.*,
        courses.id as course_id,
        courses.name as course_name,
        courses.code as course_code,
        programs.name as program_name
    ');
        $this->db->from('teacher_courses');
        $this->db->join('courses', 'courses.id = teacher_courses.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('teacher_courses.teacher_id', $teacher_id);

        // Apply status filter
        if ($status !== null) {
            $this->db->where('teacher_courses.status', $status);
        }

        // Apply additional filters
        if (!empty($additional_filters['academic_year'])) {
            $this->db->where('teacher_courses.academic_year', $additional_filters['academic_year']);
        }

        if (!empty($additional_filters['semester'])) {
            $this->db->where('teacher_courses.semester', $additional_filters['semester']);
        }

        // Order the results
        $this->db->order_by('teacher_courses.academic_year', 'DESC');
        $this->db->order_by('teacher_courses.semester', 'ASC');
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
        $this->db->select('teachers.*, users.username, users.email, users.is_active');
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

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Execute query
        $query = $this->db->get($this->table);

        // Return results
        return $query->result();
    }

    /**
     * Count teachers with filters
     * 
     * @param array $filters Filters
     * @return int Count
     */
    public function count_teachers_with_filters($filters = [])
    {
        // Build query
        $this->db->select('teachers.id');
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

        // Count results
        return $this->db->count_all_results($this->table);
    }

    /**
     * Get courses assigned to a teacher
     * 
     * @param int $teacher_id Teacher ID
     * @param string $status Status (active, inactive, or null for all)
     * @return array Courses
     */
    public function get_assigned_courses($teacher_id, $status = 'active')
    {
        $this->db->select('
            teacher_courses.*,
            courses.name as course_name,
            courses.code as course_code,
            programs.name as program_name
        ');
        $this->db->from('teacher_courses');
        $this->db->join('courses', 'courses.id = teacher_courses.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('teacher_courses.teacher_id', $teacher_id);

        if ($status !== null) {
            $this->db->where('teacher_courses.status', $status);
        }

        $this->db->order_by('teacher_courses.academic_year', 'DESC');
        $this->db->order_by('teacher_courses.semester', 'ASC');
        $this->db->order_by('courses.name', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Assign course to teacher
     * 
     * @param array $data Assignment data
     * @return int|bool ID on success, false on failure
     */
    public function assign_course($data)
    {
        $this->db->insert('teacher_courses', $data);

        if ($this->db->affected_rows() > 0) {
            return $this->db->insert_id();
        }

        return false;
    }

    /**
     * Unassign course from teacher
     * 
     * @param int $assignment_id Teacher course assignment ID
     * @return bool Success or failure
     */
    public function unassign_course($assignment_id)
    {
        $this->db->where('id', $assignment_id);
        $this->db->update('teacher_courses', ['status' => 'inactive']);

        return ($this->db->affected_rows() > 0);
    }
}