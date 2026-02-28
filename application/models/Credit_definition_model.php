<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Credit_definition_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Credit Definition Model
 * Handles credit hour definitions for programs
 */
class Credit_definition_model extends MY_Model
{

    // Database table
    protected $table = 'credit_definitions';

    // Fillable fields
    protected $fillable = [
        'program_id',
        'name',
        'credit_hours',
        'minutes_per_credit',
        'description'
    ];

    // Validation rules
    protected $rules = [
        'program_id' => 'required|numeric',
        'name' => 'required|max_length[50]',
        'credit_hours' => 'required|numeric',
        'minutes_per_credit' => 'required|numeric'
    ];

    // Relationships
    protected $with = [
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

        // Load models
        $this->load->model('Program_model', 'program_model');
    }

    /**
     * Get credit definitions for a program
     * 
     * @param int $program_id Program ID
     * @return array Credit definitions
     */
    public function get_by_program($program_id)
    {
        $this->db->where('program_id', $program_id);
        $this->db->order_by('credit_hours', 'ASC');
        return $this->db->get($this->table)->result();
    }

    /**
     * Get courses using this credit definition
     * 
     * @param int $credit_id Credit definition ID
     * @return array Courses using this definition
     */
    public function get_courses_using_definition($credit_id)
    {
        $this->db->select('courses.id, courses.name, courses.code, courses.credits');
        $this->db->from('courses');
        $this->db->where('courses.credit_definition_id', $credit_id);
        $this->db->order_by('courses.name', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Count courses using this credit definition
     * 
     * @param int $credit_id Credit definition ID
     * @return int Number of courses using this definition
     */
    public function count_courses_using_definition($credit_id)
    {
        $this->db->where('credit_definition_id', $credit_id);
        return $this->db->count_all_results('courses');
    }

    /**
     * Get active credit definitions for all programs
     * 
     * @return array Credit definitions
     */
    public function get_all_with_program()
    {
        $this->db->select('
            credit_definitions.*,
            programs.name as program_name,
            programs.code as program_code
        ');
        $this->db->from($this->table);
        $this->db->join('programs', 'programs.id = credit_definitions.program_id');
        $this->db->order_by('programs.name', 'ASC');
        $this->db->order_by('credit_definitions.credit_hours', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Get dropdown options for credit definitions
     * 
     * @param int $program_id Program ID to filter by (optional)
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options($program_id = null, $include_empty = true)
    {
        $this->db->select('
        credit_definitions.id,
        credit_definitions.name,
        credit_definitions.credit_hours,
        credit_definitions.minutes_per_credit,
        programs.name as program_name
    ');
        $this->db->from($this->table);
        $this->db->join('programs', 'programs.id = credit_definitions.program_id');

        if ($program_id) {
            $this->db->where('credit_definitions.program_id', $program_id);
        }

        $this->db->order_by('programs.name', 'ASC');
        $this->db->order_by('credit_definitions.credit_hours', 'ASC');

        $query = $this->db->get();
        $results = $query->result();

        $options = $include_empty ? ['' => '-- Select Credit Definition --'] : [];

        foreach ($results as $result) {
            $options[$result->id] = $result->program_name . ' - ' . $result->name . ' (' . $result->credit_hours . ' credits)';
        }

        return $options;
    }

    // Tambahkan method baru untuk mendapatkan data detail
    public function get_all_data_for_dropdown($program_id = null)
    {
        $this->db->select('
        credit_definitions.id,
        credit_definitions.name,
        credit_definitions.credit_hours,
        credit_definitions.minutes_per_credit,
        programs.name as program_name
    ');
        $this->db->from($this->table);
        $this->db->join('programs', 'programs.id = credit_definitions.program_id');

        if ($program_id) {
            $this->db->where('credit_definitions.program_id', $program_id);
        }

        $this->db->order_by('programs.name', 'ASC');
        $this->db->order_by('credit_definitions.credit_hours', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Calculate session duration in minutes based on credit hours
     * 
     * @param int $definition_id Credit definition ID
     * @param int $session_count Number of sessions per week
     * @return int Duration in minutes
     */
    public function calculate_session_duration($definition_id, $session_count = 1)
    {
        $definition = $this->get($definition_id);

        if (!$definition) {
            return 0;
        }

        // Calculate total minutes per week
        $total_minutes = $definition->credit_hours * $definition->minutes_per_credit;

        // Divide by number of sessions per week
        return ceil($total_minutes / $session_count);
    }
}
