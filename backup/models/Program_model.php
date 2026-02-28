<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Program_model.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Program Model
 * Handles program-related database operations
 */
class Program_model extends MY_Model {
    
    // Database table
    protected $table = 'programs';
    
    // Fillable fields
    protected $fillable = [
        'name', 'code', 'description', 'duration', 'is_active'
    ];
    
    // Validation rules
    protected $rules = [
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[10]|alpha_numeric|is_unique[programs.code]',
        'duration' => 'numeric',
        'is_active' => 'in_list[0,1]'
    ];
    
    // Relationships
    protected $with = [
        'courses' => [
            'model' => 'Course_model',
            'type' => 'has_many',
            'foreign_key' => 'program_id'
        ],
        'students' => [
            'model' => 'Student_model',
            'type' => 'has_many',
            'foreign_key' => 'program_id'
        ]
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Get active programs
     * 
     * @return array Active programs
     */
    public function get_active() {
        return $this->get_many_by(['is_active' => 1]);
    }
    
    /**
     * Get program by code
     * 
     * @param string $code Program code
     * @return object|null Program or null if not found
     */
    public function get_by_code($code) {
        return $this->get_by(['code' => $code]);
    }
    
    /**
     * Get dropdown options
     * 
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options($include_empty = false) {
        $programs = $this->get_active();
        $options = $include_empty ? ['' => '-- Select Program --'] : [];
        
        foreach ($programs as $program) {
            $options[$program->id] = $program->name . ' (' . $program->code . ')';
        }
        
        return $options;
    }
    
    /**
     * Get programs with student count
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Programs with student count
     */
    public function get_with_student_count($filters = [], $limit = 10, $offset = 0) {
        $this->db->select('
            programs.*,
            (
                SELECT COUNT(*) FROM students
                WHERE students.program_id = programs.id
            ) as student_count
        ');
        $this->db->from($this->table);
        
        // Apply filters
        if (!empty($filters['name'])) {
            $this->db->like('name', $filters['name']);
        }
        
        if (!empty($filters['code'])) {
            $this->db->like('code', $filters['code']);
        }
        
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('is_active', $filters['is_active']);
        }
        
        // Order by
        $this->db->order_by('name', 'ASC');
        
        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        // Execute query
        $query = $this->db->get();
        return $query->result();
    }
    
    /**
     * Get program stats
     * 
     * @param int $program_id Program ID
     * @return array Program statistics
     */
    public function get_stats($program_id) {
        // Get program
        $program = $this->get($program_id);
        
        if (!$program) {
            return null;
        }
        
        // Get student count
        $this->db->select('COUNT(*) as student_count');
        $this->db->from('students');
        $this->db->where('program_id', $program_id);
        $student_query = $this->db->get();
        $student_count = $student_query->row()->student_count;
        
        // Get course count
        $this->db->select('COUNT(*) as course_count');
        $this->db->from('courses');
        $this->db->where('program_id', $program_id);
        $course_query = $this->db->get();
        $course_count = $course_query->row()->course_count;
        
        // Get active course count
        $this->db->select('COUNT(*) as active_course_count');
        $this->db->from('courses');
        $this->db->where('program_id', $program_id);
        $this->db->where('is_active', 1);
        $active_course_query = $this->db->get();
        $active_course_count = $active_course_query->row()->active_course_count;
        
        // Get enrollment by year
        $this->db->select('enrollment_year, COUNT(*) as count');
        $this->db->from('students');
        $this->db->where('program_id', $program_id);
        $this->db->group_by('enrollment_year');
        $this->db->order_by('enrollment_year', 'DESC');
        $enrollment_query = $this->db->get();
        $enrollment_by_year = $enrollment_query->result();
        
        // Return stats
        return [
            'program' => $program,
            'student_count' => $student_count,
            'course_count' => $course_count,
            'active_course_count' => $active_course_count,
            'enrollment_by_year' => $enrollment_by_year
        ];
    }
}