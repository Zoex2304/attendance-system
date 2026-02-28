<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Teacher Course Model
 * Handles teacher course assignments
 */
class Teacher_course_model extends MY_Model {
    
    // Database table
    protected $table = 'teacher_courses';
    
    // Fillable fields (removed 'assigned_by')
    protected $fillable = [
        'teacher_id', 'course_id', 'academic_year', 
        'semester', 'status'
    ];
    
    // Validation rules (removed rule for 'assigned_by')
    protected $rules = [
        'teacher_id' => 'required|numeric',
        'course_id' => 'required|numeric',
        'academic_year' => 'required',
        'semester' => 'required|in_list[1,2,summer]',
        'status' => 'in_list[active,inactive]'
    ];
    
    // Relationships (removed 'admin' relationship)
    protected $with = [
        'teacher' => [
            'model' => 'Teacher_model',
            'type' => 'belongs_to',
            'foreign_key' => 'teacher_id'
        ],
        'course' => [
            'model' => 'Course_model',
            'type' => 'belongs_to',
            'foreign_key' => 'course_id'
        ]
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load needed models
        $this->load->model('Teacher_model');
        $this->load->model('Course_model');
    }
    
    /**
     * [OVERRIDDEN METHOD] Update a record.
     * If only 'status' is being updated, skip the validation.
     * Otherwise, use the parent's validation logic.
     */
    public function update($id, $data, $skip_validation = FALSE)
    {
        // Jika kita hanya mengupdate status (atau skip_validation di-set TRUE),
        // maka kita lewati validasi dari parent.
        if ($skip_validation || (isset($data['status']) && count($data) === 1)) {
            $data = $this->filter_data($data);
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where($this->primary_key, $id);
            $this->db->update($this->table, $data);
            return ($this->db->affected_rows() >= 0);
        }

        // Untuk kasus update lainnya, gunakan metode parent yang memiliki validasi lengkap.
        return parent::update($id, $data);
    }
    
    /**
     * Get assignments with details
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Assignments
     */
    public function get_assignments_with_details($filters = [], $limit = 10, $offset = 0) {
        $this->db->select('
            teacher_courses.*,
            teachers.full_name as teacher_name,
            teachers.nig as teacher_nig,
            courses.name as course_name,
            courses.code as course_code,
            programs.name as program_name
        ');
        $this->db->from($this->table);
        $this->db->join('teachers', 'teachers.id = teacher_courses.teacher_id');
        $this->db->join('courses', 'courses.id = teacher_courses.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        
        // Apply filters
        if (!empty($filters['teacher_id'])) {
            $this->db->where('teacher_courses.teacher_id', $filters['teacher_id']);
        }
        
        if (!empty($filters['course_id'])) {
            $this->db->where('teacher_courses.course_id', $filters['course_id']);
        }
        
        if (!empty($filters['academic_year'])) {
            $this->db->where('teacher_courses.academic_year', $filters['academic_year']);
        }
        
        if (!empty($filters['semester'])) {
            $this->db->where('teacher_courses.semester', $filters['semester']);
        }
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $this->db->where('teacher_courses.status', $filters['status']);
        }
        
        // Order by
        $this->db->order_by('teacher_courses.academic_year', 'DESC');
        $this->db->order_by('teacher_courses.semester', 'ASC');
        
        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        // Execute query
        $query = $this->db->get();
        
        // Return results
        return $query->result();
    }
    
    /**
     * Count assignments with filters
     * 
     * @param array $filters Filters
     * @return int Count
     */
    public function count_assignments_with_filters($filters = []) {
        $this->db->from($this->table);
        $this->db->join('teachers', 'teachers.id = teacher_courses.teacher_id');
        $this->db->join('courses', 'courses.id = teacher_courses.course_id');
        
        // Apply filters
        if (!empty($filters['teacher_id'])) {
            $this->db->where('teacher_courses.teacher_id', $filters['teacher_id']);
        }
        
        if (!empty($filters['course_id'])) {
            $this->db->where('teacher_courses.course_id', $filters['course_id']);
        }
        
        if (!empty($filters['academic_year'])) {
            $this->db->where('teacher_courses.academic_year', $filters['academic_year']);
        }
        
        if (!empty($filters['semester'])) {
            $this->db->where('teacher_courses.semester', $filters['semester']);
        }
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $this->db->where('teacher_courses.status', $filters['status']);
        }
        
        // Count results
        return $this->db->count_all_results();
    }
    
    /**
     * Get active course for a teacher
     * 
     * @param int $teacher_id Teacher ID
     * @return object|null Course or null if not found
     */
    public function get_active_course($teacher_id) {
        $this->db->select('
            teacher_courses.*,
            courses.name as course_name,
            courses.code as course_code,
            programs.name as program_name
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = teacher_courses.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id');
        $this->db->where('teacher_courses.teacher_id', $teacher_id);
        $this->db->where('teacher_courses.status', 'active');
        
        // Get only the latest accessed course
        $this->db->order_by('teacher_courses.updated_at', 'DESC');
        $this->db->limit(1);
        
        $query = $this->db->get();
        return $query->row();
    }
    
    /**
     * Set active course for a teacher
     * 
     * @param int $teacher_id Teacher ID
     * @param int $assignment_id Assignment ID
     * @return bool Success or failure
     */
    public function set_active_course($teacher_id, $assignment_id) {
        // Update the timestamp to mark this as the most recently used course
        $this->db->where('id', $assignment_id);
        $this->db->where('teacher_id', $teacher_id);
        $this->db->update($this->table, ['updated_at' => date('Y-m-d H:i:s')]);
        
        return ($this->db->affected_rows() > 0);
    }
    
    /**
     * Check if a course is already assigned to a teacher
     * 
     * @param int $teacher_id Teacher ID
     * @param int $course_id Course ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @return bool True if assigned, false otherwise
     */
    public function is_course_assigned($teacher_id, $course_id, $academic_year, $semester) {
        $this->db->where('teacher_id', $teacher_id);
        $this->db->where('course_id', $course_id);
        $this->db->where('academic_year', $academic_year);
        $this->db->where('semester', $semester);
        $this->db->where('status', 'active');
        
        return ($this->db->count_all_results($this->table) > 0);
    }
    
    /**
     * Get academic years from assignments
     * 
     * @return array Academic years
     */
    public function get_academic_years() {
        $this->db->distinct();
        $this->db->select('academic_year');
        $this->db->from($this->table);
        $this->db->order_by('academic_year', 'DESC');
        
        $query = $this->db->get();
        $results = $query->result();
        
        $years = [];
        foreach ($results as $row) {
            $years[] = $row->academic_year;
        }
        
        return $years;
    }
    
    /**
     * Get current academic year
     * 
     * @return string Current academic year
     */
    public function get_current_academic_year() {
        $current_month = date('n');
        $current_year = date('Y');
        
        // Academic year typically starts in September
        if ($current_month >= 9) {
            return $current_year . '/' . ($current_year + 1);
        } else {
            return ($current_year - 1) . '/' . $current_year;
        }
    }
    
    /**
     * Get current semester
     * 
     * @return string Current semester
     */
    public function get_current_semester() {
        $current_month = date('n');
        
        // Typical semester periods
        if ($current_month >= 9 && $current_month <= 12) {
            return '1'; // First semester (Sep-Dec)
        } elseif ($current_month >= 1 && $current_month <= 5) {
            return '2'; // Second semester (Jan-May)
        } else {
            return 'summer'; // Summer semester (Jun-Aug)
        }
    }
}