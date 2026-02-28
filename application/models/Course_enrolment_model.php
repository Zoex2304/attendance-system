<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Course_enrolment_model.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course Enrolment Model
 * Handles course enrollment-related database operations
 */
class Course_enrolment_model extends MY_Model
{
    // Database table
    protected $table = 'course_enrolments';

    // Fillable fields
    protected $fillable = [
        'student_id',
        'course_id',
        'academic_year',
        'semester',
        'enrollment_date',
        'status',
        'grade',
        'is_approved',
        'approved_by',
        'approved_at'
    ];

    // Validation rules
    protected $rules = [
        'student_id' => 'required|numeric',
        'course_id' => 'required|numeric',
        'academic_year' => 'required|max_length[10]',
        'semester' => 'required|in_list[1,2,summer]',
        'status' => 'required|in_list[active,dropped,completed,failed]',
        'grade' => 'max_length[5]',
        'is_approved' => 'in_list[0,1]',
        'approved_by' => 'numeric'
    ];

    // Relationships
    protected $with = [
        'student' => [
            'model' => 'Student_model',
            'type' => 'belongs_to',
            'foreign_key' => 'student_id'
        ],
        'course' => [
            'model' => 'Course_model',
            'type' => 'belongs_to',
            'foreign_key' => 'course_id'
        ],
        'admin' => [
            'model' => 'Admin_model',
            'type' => 'belongs_to',
            'foreign_key' => 'approved_by'
        ]
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load needed models
        $this->load->model('Student_model');
        $this->load->model('Course_model');
        $this->load->model('Admin_model');
    }

    /**
     * Enroll student to course
     * 
     * @param array $data Enrollment data
     * @return int|bool Enrollment ID on success, false on failure
     */
    public function enroll_student($data)
    {
        // Check if enrollment already exists
        $existing = $this->get_by([
            'student_id' => $data['student_id'],
            'course_id' => $data['course_id'],
            'academic_year' => $data['academic_year'],
            'semester' => $data['semester']
        ]);

        if ($existing) {
            // Update existing enrollment
            $update_data = [
                'status' => $data['status'] ?? 'active',
                'is_approved' => $data['is_approved'] ?? 0
            ];

            // Add approval info if provided
            if (isset($data['approved_by'])) {
                $update_data['approved_by'] = $data['approved_by'];
                $update_data['approved_at'] = date('Y-m-d H:i:s');
            }

            return $this->update($existing->id, $update_data);
        } else {
            // Create new enrollment
            return $this->insert($data);
        }
    }

    /**
     * Use stored procedure to enroll student
     * 
     * @param int $student_id Student ID
     * @param int $course_id Course ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @param int $admin_id Admin ID
     * @return bool Success or failure
     */
    public function enroll_student_procedure($student_id, $course_id, $academic_year, $semester, $admin_id)
    {
        try {
            $this->db->query(
                "CALL enroll_student_to_course(?, ?, ?, ?, ?)",
                [$student_id, $course_id, $academic_year, $semester, $admin_id]
            );

            return true;
        } catch (Exception $e) {
            log_message('error', 'Error in enroll_student_procedure: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Unenroll student from course
     * 
     * @param int $student_id Student ID
     * @param int $course_id Course ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @param int $admin_id Admin ID
     * @return bool Success or failure
     */
    public function unenroll_student($student_id, $course_id, $academic_year, $semester, $admin_id)
    {
        try {
            $this->db->query(
                "CALL unenroll_student_from_course(?, ?, ?, ?, ?)",
                [$student_id, $course_id, $academic_year, $semester, $admin_id]
            );

            return true;
        } catch (Exception $e) {
            log_message('error', 'Error in unenroll_student: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Assign grade to student enrollment
     * 
     * @param int $student_id Student ID
     * @param int $course_id Course ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @param string $grade Grade
     * @param int $admin_id Admin ID
     * @return bool Success or failure
     */
    public function assign_grade($student_id, $course_id, $academic_year, $semester, $grade, $admin_id)
    {
        try {
            $this->db->query(
                "CALL grade_student(?, ?, ?, ?, ?, ?)",
                [$student_id, $course_id, $academic_year, $semester, $grade, $admin_id]
            );

            return true;
        } catch (Exception $e) {
            log_message('error', 'Error in assign_grade: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Approve course enrollment
     * 
     * @param int $enrollment_id Enrollment ID
     * @param int $admin_id Admin ID
     * @return bool Success or failure
     */
    public function approve_enrollment($enrollment_id, $admin_id)
    {
        return $this->update($enrollment_id, [
            'is_approved' => 1,
            'approved_by' => $admin_id,
            'approved_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get student enrollments with course details
     * 
     * @param int $student_id Student ID
     * @param array $filters Filters
     * @return array Enrollments
     */
    public function get_student_enrollments($student_id, $filters = [])
    {
        $this->db->select('
            course_enrolments.*,
            courses.name as course_name,
            courses.code as course_code,
            programs.name as program_name,
            admins.full_name as approved_by_name
        ');
        $this->db->from($this->table);
        $this->db->join('courses', 'courses.id = course_enrolments.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id', 'left');
        $this->db->join('admins', 'admins.id = course_enrolments.approved_by', 'left');
        $this->db->where('course_enrolments.student_id', $student_id);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_enrolments.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_enrolments.semester', $filters['semester']);
        }

        if (!empty($filters['status'])) {
            $this->db->where('course_enrolments.status', $filters['status']);
        }

        if (isset($filters['is_approved']) && $filters['is_approved'] !== '') {
            $this->db->where('course_enrolments.is_approved', $filters['is_approved']);
        }

        // Order by
        $this->db->order_by('course_enrolments.academic_year', 'DESC');
        $this->db->order_by('course_enrolments.semester', 'ASC');
        $this->db->order_by('courses.name', 'ASC');

        // Execute query
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get course enrollments
     * 
     * @param int $course_id Course ID
     * @param array $filters Filters
     * @return array Enrollments
     */
    public function get_course_enrollments($course_id, $filters = [])
    {
        $this->db->select('
            course_enrolments.*,
            students.full_name as student_name,
            students.nim,
            programs.name as program_name,
            admins.full_name as approved_by_name
        ');
        $this->db->from($this->table);
        $this->db->join('students', 'students.id = course_enrolments.student_id');
        $this->db->join('programs', 'programs.id = students.program_id', 'left');
        $this->db->join('admins', 'admins.id = course_enrolments.approved_by', 'left');
        $this->db->where('course_enrolments.course_id', $course_id);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_enrolments.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_enrolments.semester', $filters['semester']);
        }

        if (!empty($filters['status'])) {
            $this->db->where('course_enrolments.status', $filters['status']);
        }

        if (isset($filters['is_approved']) && $filters['is_approved'] !== '') {
            $this->db->where('course_enrolments.is_approved', $filters['is_approved']);
        }

        // Order by
        $this->db->order_by('students.nim', 'ASC');

        // Execute query
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Check if student is enrolled in a course
     * 
     * @param int $student_id Student ID
     * @param int $course_id Course ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @param bool $check_active Only check active enrollments
     * @param bool $check_approved Only check approved enrollments
     * @return bool True if enrolled, false otherwise
     */
    public function is_enrolled($student_id, $course_id, $academic_year, $semester, $check_active = true, $check_approved = true)
    {
        $this->db->where([
            'student_id' => $student_id,
            'course_id' => $course_id,
            'academic_year' => $academic_year,
            'semester' => $semester
        ]);

        if ($check_active) {
            $this->db->where('status', 'active');
        }

        if ($check_approved) {
            $this->db->where('is_approved', 1);
        }

        return $this->db->count_all_results($this->table) > 0;
    }

    /**
     * Get enrollment statistics
     * 
     * @param array $filters Filters
     * @return object Statistics
     */

    /**
     * Auto-enroll student to all courses in a program
     * 
     * @param int $student_id Student ID
     * @param int $program_id Program ID
     * @param string $academic_year Academic year (format: 2024/2025)
     * @param string $semester Semester ('1', '2', 'summer')
     * @return array Result with success/failure details
     */
    public function auto_enroll_to_program($student_id, $program_id, $academic_year, $semester = '1')
    {
        try {
            // Load Course model to get program courses
            $this->load->model('Course_model');

            // Get all active courses for the program
            $courses = $this->Course_model->get_active_by_program($program_id);

            $results = [
                'total_courses' => count($courses),
                'successful_enrollments' => 0,
                'failed_enrollments' => 0,
                'enrolled_courses' => [],
                'failed_courses' => [],
                'errors' => []
            ];

            if (empty($courses)) {
                $results['errors'][] = 'No active courses found for program ID: ' . $program_id;
                return $results;
            }

            foreach ($courses as $course) {
                // Check if already enrolled
                $existing_enrollment = $this->get_by([
                    'student_id' => $student_id,
                    'course_id' => $course->id,
                    'academic_year' => $academic_year,
                    'semester' => $semester
                ]);

                if ($existing_enrollment) {
                    // Skip if already enrolled
                    $results['enrolled_courses'][] = [
                        'course_id' => $course->id,
                        'course_name' => $course->name,
                        'course_code' => $course->code,
                        'status' => 'already_enrolled'
                    ];
                    continue;
                }

                // Prepare enrollment data
                $enrollment_data = [
                    'student_id' => $student_id,
                    'course_id' => $course->id,
                    'academic_year' => $academic_year,
                    'semester' => $semester,
                    'enrollment_date' => date('Y-m-d H:i:s'),
                    'status' => 'active',
                    'grade' => null,
                    'is_approved' => 0, // Pending approval
                    'approved_by' => null,
                    'approved_at' => null
                ];

                // Attempt enrollment
                $enrollment_id = $this->insert($enrollment_data);

                if ($enrollment_id) {
                    $results['successful_enrollments']++;
                    $results['enrolled_courses'][] = [
                        'enrollment_id' => $enrollment_id,
                        'course_id' => $course->id,
                        'course_name' => $course->name,
                        'course_code' => $course->code,
                        'status' => 'newly_enrolled'
                    ];

                    log_message('debug', "Successfully enrolled student {$student_id} to course {$course->id} ({$course->name})");
                } else {
                    $results['failed_enrollments']++;
                    $results['failed_courses'][] = [
                        'course_id' => $course->id,
                        'course_name' => $course->name,
                        'course_code' => $course->code,
                        'error' => 'Database insertion failed'
                    ];

                    log_message('error', "Failed to enroll student {$student_id} to course {$course->id} ({$course->name})");
                }
            }

            return $results;
        } catch (Exception $e) {
            log_message('error', 'Exception in auto_enroll_to_program: ' . $e->getMessage());
            return [
                'total_courses' => 0,
                'successful_enrollments' => 0,
                'failed_enrollments' => 0,
                'enrolled_courses' => [],
                'failed_courses' => [],
                'errors' => [$e->getMessage()]
            ];
        }
    }

    /**
     * Bulk approve enrollments for a student
     * 
     * @param int $student_id Student ID
     * @param int $admin_id Admin ID who approves
     * @param array $filters Optional filters (academic_year, semester, course_id)
     * @return int Number of approved enrollments
     */
    public function bulk_approve_student_enrollments($student_id, $admin_id, $filters = [])
    {
        try {
            // Build where condition
            $where = [
                'student_id' => $student_id,
                'is_approved' => 0 // Only approve pending enrollments
            ];

            // Apply filters
            if (!empty($filters['academic_year'])) {
                $where['academic_year'] = $filters['academic_year'];
            }

            if (!empty($filters['semester'])) {
                $where['semester'] = $filters['semester'];
            }

            if (!empty($filters['course_id'])) {
                $where['course_id'] = $filters['course_id'];
            }

            // Update data
            $update_data = [
                'is_approved' => 1,
                'approved_by' => $admin_id,
                'approved_at' => date('Y-m-d H:i:s')
            ];

            // Perform bulk update
            $this->db->where($where);
            $this->db->update($this->table, $update_data);

            $affected_rows = $this->db->affected_rows();

            log_message('info', "Bulk approved {$affected_rows} enrollments for student {$student_id} by admin {$admin_id}");

            return $affected_rows;
        } catch (Exception $e) {
            log_message('error', 'Exception in bulk_approve_student_enrollments: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get student's enrollment summary
     * 
     * @param int $student_id Student ID
     * @param string $academic_year Academic year
     * @param string $semester Semester
     * @return object Enrollment summary
     */
    public function get_student_enrollment_summary($student_id, $academic_year = null, $semester = null)
    {
        try {
            // Base query
            $this->db->select('
            COUNT(*) as total_enrollments,
            COUNT(CASE WHEN is_approved = 1 THEN 1 END) as approved_enrollments,
            COUNT(CASE WHEN is_approved = 0 THEN 1 END) as pending_enrollments,
            COUNT(CASE WHEN status = "active" THEN 1 END) as active_enrollments,
            COUNT(CASE WHEN status = "completed" THEN 1 END) as completed_enrollments,
            COUNT(CASE WHEN status = "dropped" THEN 1 END) as dropped_enrollments,
            COUNT(CASE WHEN status = "failed" THEN 1 END) as failed_enrollments,
            COUNT(CASE WHEN grade IS NOT NULL THEN 1 END) as graded_enrollments
        ');

            $this->db->from($this->table);
            $this->db->where('student_id', $student_id);

            // Apply filters if provided
            if ($academic_year) {
                $this->db->where('academic_year', $academic_year);
            }

            if ($semester) {
                $this->db->where('semester', $semester);
            }

            $query = $this->db->get();
            $result = $query->row();

            // Calculate additional metrics
            if ($result && $result->total_enrollments > 0) {
                $result->approval_rate = round(($result->approved_enrollments / $result->total_enrollments) * 100, 2);
                $result->completion_rate = round(($result->completed_enrollments / $result->total_enrollments) * 100, 2);
            } else {
                $result->approval_rate = 0;
                $result->completion_rate = 0;
            }

            return $result;
        } catch (Exception $e) {
            log_message('error', 'Exception in get_student_enrollment_summary: ' . $e->getMessage());
            return (object)[
                'total_enrollments' => 0,
                'approved_enrollments' => 0,
                'pending_enrollments' => 0,
                'active_enrollments' => 0,
                'completed_enrollments' => 0,
                'dropped_enrollments' => 0,
                'failed_enrollments' => 0,
                'graded_enrollments' => 0,
                'approval_rate' => 0,
                'completion_rate' => 0
            ];
        }
    }

    /**
     * Get pending enrollments for admin approval
     * 
     * @param array $filters Filters (program_id, academic_year, semester, course_id)
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Pending enrollments with student and course details
     */
    public function get_pending_enrollments_for_approval($filters = [], $limit = 50, $offset = 0)
    {
        $this->db->select('
        course_enrolments.*,
        students.full_name as student_name,
        students.nim as student_nim,
        courses.name as course_name,
        courses.code as course_code,
        programs.name as program_name
    ');

        $this->db->from($this->table);
        $this->db->join('students', 'students.id = course_enrolments.student_id');
        $this->db->join('courses', 'courses.id = course_enrolments.course_id');
        $this->db->join('programs', 'programs.id = courses.program_id', 'left');

        // Only pending enrollments
        $this->db->where('course_enrolments.is_approved', 0);

        // Apply filters
        if (!empty($filters['program_id'])) {
            $this->db->where('courses.program_id', $filters['program_id']);
        }

        if (!empty($filters['academic_year'])) {
            $this->db->where('course_enrolments.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_enrolments.semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_enrolments.course_id', $filters['course_id']);
        }

        if (!empty($filters['student_name'])) {
            $this->db->like('students.full_name', $filters['student_name']);
        }

        // Count total before applying limit
        $total_records = $this->db->count_all_results('', FALSE);

        // Apply limit and offset
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        // Order by enrollment date (newest first)
        $this->db->order_by('course_enrolments.enrollment_date', 'DESC');

        $query = $this->db->get();

        return [
            'records' => $query->result(),
            'total' => $total_records,
            'limit' => $limit,
            'offset' => $offset
        ];
    }
    public function get_enrollment_statistics($filters = [])
    {
        // Get total enrollments
        $this->db->select('COUNT(*) as total_enrollments');
        $this->db->from($this->table);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_id', $filters['course_id']);
        }

        $total_query = $this->db->get();
        $total_enrollments = $total_query->row()->total_enrollments;

        // Get breakdown by status
        $this->db->select('status, COUNT(*) as count');
        $this->db->from($this->table);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_id', $filters['course_id']);
        }

        $this->db->group_by('status');
        $status_query = $this->db->get();
        $status_result = $status_query->result();

        // Format status data
        $by_status = [
            'active' => 0,
            'dropped' => 0,
            'completed' => 0,
            'failed' => 0
        ];

        foreach ($status_result as $status) {
            $by_status[$status->status] = (int)$status->count;
        }

        // Get breakdown by approval status
        $this->db->select('is_approved, COUNT(*) as count');
        $this->db->from($this->table);

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_id', $filters['course_id']);
        }

        $this->db->group_by('is_approved');
        $approval_query = $this->db->get();
        $approval_result = $approval_query->result();

        // Format approval data
        $by_approval = [
            'approved' => 0,
            'pending' => 0
        ];

        foreach ($approval_result as $approval) {
            if ($approval->is_approved == 1) {
                $by_approval['approved'] = (int)$approval->count;
            } else {
                $by_approval['pending'] = (int)$approval->count;
            }
        }

        // Get grade distribution
        $this->db->select('grade, COUNT(*) as count');
        $this->db->from($this->table);
        $this->db->where('grade IS NOT NULL');

        // Apply filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('semester', $filters['semester']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_id', $filters['course_id']);
        }

        $this->db->group_by('grade');
        $grade_query = $this->db->get();
        $grade_result = $grade_query->result();

        // Format grade data
        $by_grade = [];

        foreach ($grade_result as $grade) {
            $by_grade[$grade->grade] = (int)$grade->count;
        }

        // Return statistics
        return (object)[
            'total_enrollments' => (int)$total_enrollments,
            'by_status' => $by_status,
            'by_approval' => $by_approval,
            'by_grade' => $by_grade
        ];
    }
}
