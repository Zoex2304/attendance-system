<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Program Model
 * Handles program-related database operations
 */
class Program_model extends MY_Model
{

    // Database table
    protected $table = 'programs';

    // Fillable fields
    protected $fillable = [
        'name',
        'code',
        'level',
        'duration_years',
        'description',
        'is_active'
    ];

    // Validation rules
    protected $rules = [
        'name' => 'required|max_length[100]',
        'code' => 'required|max_length[20]|is_unique[programs.code]',
        'level' => 'required',
        'duration_years' => 'required|numeric',
        'is_active' => 'in_list[0,1]'
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load needed models if required
        $this->load->model('Course_model');
        $this->load->model('Credit_definition_model');
    }

    /**
     * Get active programs
     * 
     * @return array Active programs
     */
    public function get_active()
    {
        return $this->get_many_by(['is_active' => 1]);
    }

    /**
     * Get dropdown options
     * 
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options($include_empty = false)
    {
        $programs = $this->get_active();
        $options = $include_empty ? ['' => '-- Select Program --'] : [];

        foreach ($programs as $program) {
            $options[$program->id] = $program->name . ' (' . $program->code . ')';
        }

        return $options;
    }

    /**
     * Get program by code
     * 
     * @param string $code Program code
     * @return object|null Program or null if not found
     */
    public function get_by_code($code)
    {
        return $this->get_by(['code' => $code]);
    }

    /**
     * Get programs with associated statistics
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Programs with statistics
     */
    public function get_with_stats($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            programs.*,
            (
                SELECT COUNT(*) FROM courses
                WHERE courses.program_id = programs.id
            ) as courses_count,
            (
                SELECT COUNT(*) FROM credit_definitions
                WHERE credit_definitions.program_id = programs.id
            ) as credit_definitions_count,
            (
                SELECT COUNT(DISTINCT cs.id) FROM course_schedules cs
                JOIN courses c ON c.id = cs.course_id
                WHERE c.program_id = programs.id
            ) as schedules_count,
            (
                SELECT COUNT(DISTINCT ce.student_id) FROM course_enrolments ce
                JOIN courses c ON c.id = ce.course_id
                WHERE c.program_id = programs.id
                AND ce.status = "active"
                AND ce.is_approved = 1
            ) as students_count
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

        // Count total before applying limit
        $total_records = $this->db->count_all_results('', FALSE);

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Order by
        $this->db->order_by('name', 'ASC');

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
     * Get program with detailed information
     * 
     * @param int $program_id Program ID
     * @return object|null Program with details or null if not found
     */
    public function get_with_details($program_id)
    {
        $program = $this->get($program_id);

        if (!$program) {
            return null;
        }

        // Get courses count
        $this->db->where('program_id', $program_id);
        $program->courses_count = $this->db->count_all_results('courses');

        // Get credit definitions count
        $this->db->where('program_id', $program_id);
        $program->credit_definitions_count = $this->db->count_all_results('credit_definitions');

        // Get active courses count
        $this->db->where(['program_id' => $program_id, 'is_active' => 1]);
        $program->active_courses_count = $this->db->count_all_results('courses');

        // Get schedules count
        $this->db->select('COUNT(DISTINCT cs.id) as count');
        $this->db->from('course_schedules cs');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->where('c.program_id', $program_id);
        $result = $this->db->get()->row();
        $program->schedules_count = $result ? $result->count : 0;

        // Get enrolled students count
        $this->db->select('COUNT(DISTINCT ce.student_id) as count');
        $this->db->from('course_enrolments ce');
        $this->db->join('courses c', 'c.id = ce.course_id');
        $this->db->where('c.program_id', $program_id);
        $this->db->where('ce.status', 'active');
        $this->db->where('ce.is_approved', 1);
        $result = $this->db->get()->row();
        $program->students_count = $result ? $result->count : 0;

        return $program;
    }
    public function get_courses_for_auto_enrollment($program_id, $filters = [])
    {
        $this->db->select('
        courses.*,
        credit_definitions.name as credit_definition_name,
        credit_definitions.minutes_per_credit
    ');

        $this->db->from('courses');
        $this->db->join('credit_definitions', 'credit_definitions.id = courses.credit_definition_id', 'left');
        $this->db->where('courses.program_id', $program_id);
        $this->db->where('courses.is_active', 1);

        // Apply additional filters if provided
        if (!empty($filters['credits_min'])) {
            $this->db->where('courses.credits >=', $filters['credits_min']);
        }

        if (!empty($filters['credits_max'])) {
            $this->db->where('courses.credits <=', $filters['credits_max']);
        }

        // Order by course name
        $this->db->order_by('courses.name', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Auto-enroll all students in a program to new courses
     * 
     * @param int $program_id Program ID
     * @param array $course_ids Array of course IDs to enroll students to
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @return array Results summary
     */
    public function auto_enroll_program_students_to_courses($program_id, $course_ids, $academic_year, $semester)
    {
        try {
            // Load required models
            $this->load->model('Student_model');
            $this->load->model('Course_enrolment_model');

            // Get all active students in the program
            $students = $this->Student_model->get_by_program($program_id, ['is_active' => 1]);

            $results = [
                'total_students' => count($students),
                'total_courses' => count($course_ids),
                'successful_enrollments' => 0,
                'failed_enrollments' => 0,
                'enrollment_details' => []
            ];

            if (empty($students)) {
                $results['errors'][] = 'No active students found in program ID: ' . $program_id;
                return $results;
            }

            if (empty($course_ids)) {
                $results['errors'][] = 'No courses specified for enrollment';
                return $results;
            }

            // Loop through each student
            foreach ($students as $student) {
                $student_enrollments = [
                    'student_id' => $student->id,
                    'student_name' => $student->full_name,
                    'enrolled_courses' => 0,
                    'failed_courses' => 0
                ];

                // Loop through each course
                foreach ($course_ids as $course_id) {
                    // Check if already enrolled
                    $existing = $this->Course_enrolment_model->get_by([
                        'student_id' => $student->id,
                        'course_id' => $course_id,
                        'academic_year' => $academic_year,
                        'semester' => $semester
                    ]);

                    if ($existing) {
                        // Skip if already enrolled
                        continue;
                    }

                    // Prepare enrollment data
                    $enrollment_data = [
                        'student_id' => $student->id,
                        'course_id' => $course_id,
                        'academic_year' => $academic_year,
                        'semester' => $semester,
                        'enrollment_date' => date('Y-m-d H:i:s'),
                        'status' => 'active',
                        'is_approved' => 0 // Pending approval
                    ];

                    // Attempt enrollment
                    $enrollment_id = $this->Course_enrolment_model->insert($enrollment_data);

                    if ($enrollment_id) {
                        $student_enrollments['enrolled_courses']++;
                        $results['successful_enrollments']++;
                    } else {
                        $student_enrollments['failed_courses']++;
                        $results['failed_enrollments']++;
                    }
                }

                $results['enrollment_details'][] = $student_enrollments;
            }

            log_message('info', "Auto-enrolled {$results['total_students']} students to {$results['total_courses']} courses in program {$program_id}. Success: {$results['successful_enrollments']}, Failed: {$results['failed_enrollments']}");

            return $results;
        } catch (Exception $e) {
            log_message('error', 'Exception in auto_enroll_program_students_to_courses: ' . $e->getMessage());
            return [
                'total_students' => 0,
                'total_courses' => 0,
                'successful_enrollments' => 0,
                'failed_enrollments' => 0,
                'enrollment_details' => [],
                'errors' => [$e->getMessage()]
            ];
        }
    }
    /**
     * Get program statistics
     * 
     * @param int $program_id Program ID
     * @return object Statistics
     */
    public function get_statistics($program_id)
    {
        // Get courses by level
        $this->db->select('COUNT(*) as count');
        $this->db->from('courses');
        $this->db->where('program_id', $program_id);
        $courses_result = $this->db->get();
        $total_courses = $courses_result->row()->count;

        // Get active courses
        $this->db->select('COUNT(*) as count');
        $this->db->from('courses');
        $this->db->where(['program_id' => $program_id, 'is_active' => 1]);
        $active_courses_result = $this->db->get();
        $active_courses = $active_courses_result->row()->count;

        // Get credit definitions
        $this->db->select('COUNT(*) as count');
        $this->db->from('credit_definitions');
        $this->db->where('program_id', $program_id);
        $credit_definitions_result = $this->db->get();
        $credit_definitions = $credit_definitions_result->row()->count;

        // Return statistics
        return (object)[
            'total_courses' => $total_courses,
            'active_courses' => $active_courses,
            'credit_definitions' => $credit_definitions
        ];
    }
}
