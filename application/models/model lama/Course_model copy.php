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
        'is_active'
    ];

    // Validation rules
    protected $rules = [
        'program_id' => 'required|numeric',
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[20]|is_unique[courses.code]',
        'credits' => 'numeric',
        'is_active' => 'in_list[0,1]'
    ];

    // Relationships
    protected $with = [
        'program' => [
            'model' => 'Program_model',
            'type' => 'belongs_to',
            'foreign_key' => 'program_id'
        ],
        'attendance_sessions' => [
            'model' => 'Attendance_session_model',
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
    /**
 * Get courses with attendance statistics and credit definitions
 * 
 * @param array $filters Filters
 * @param int $limit Limit
 * @param int $offset Offset
 * @return array Courses with statistics
 */
public function get_with_stats($filters = [], $limit = 10, $offset = 0) {
    $this->db->select('
        courses.*,
        programs.name as program_name,
        credit_definitions.name as credit_definition_name,
        credit_definitions.minutes_per_credit,
        (
            SELECT COUNT(*) FROM attendance_sessions
            WHERE attendance_sessions.course_id = courses.id
        ) as session_count
    ');
    $this->db->from($this->table);
    $this->db->join('programs', 'programs.id = courses.program_id');
    // Fix: using left join instead of left_join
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
    
    // Order by
    $this->db->order_by('courses.name', 'ASC');
    
    // Apply limit and offset
    if ($limit) {
        $this->db->limit($limit, $offset);
    }
    
    // Execute query
    $query = $this->db->get();
    return $query->result();
}
}
