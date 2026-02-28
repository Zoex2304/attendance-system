<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Attendance_record_model.php
    defined('BASEPATH') or exit('No direct script access allowed');

    /**
     * Attendance Record Model
     * Handles attendance record-related database operations
     */
    class Attendance_record_model extends MY_Model
    {

        // Database table
        protected $table = 'attendance_records';

        // Fillable fields
        protected $fillable = [
            'session_id',
            'student_id',
            'qr_code_id',
            'attendance_time',
            'attendance_method',
            'is_valid',
            'remarks'
        ];

        // Validation rules
        protected $rules = [
            'session_id' => 'required|numeric',
            'student_id' => 'required|numeric',
            'attendance_time' => 'required',
            'attendance_method' => 'required|in_list[qr_code,random_code,nim_input]'
        ];

        // Relationships
        protected $with = [
            'session' => [
                'model' => 'Attendance_session_model',
                'type' => 'belongs_to',
                'foreign_key' => 'session_id'
            ],
            'student' => [
                'model' => 'Student_model',
                'type' => 'belongs_to',
                'foreign_key' => 'student_id'
            ],
            'qr_code' => [
                'model' => 'Qr_code_model',
                'type' => 'belongs_to',
                'foreign_key' => 'qr_code_id'
            ]
        ];

        /**
         * Constructor
         */
        public function __construct()
        {
            parent::__construct();

            // Load needed models
            $this->load->model('Attendance_session_model');
            $this->load->model('Student_model');
        }

        /**
         * Record attendance
         * 
         * @param array $data Attendance data
         * @return int|bool Record ID on success, false on failure
         */
        public function record_attendance($data)
        {
            // Check if student has already attended this session
            if ($this->has_attended($data['session_id'], $data['student_id'])) {
                return false;
            }

            // Insert record
            return $this->insert($data);
        }

        /**
         * Check if student has attended a session
         * 
         * @param int $session_id Session ID
         * @param int $student_id Student ID
         * @return bool True if attended, false otherwise
         */
        public function has_attended($session_id, $student_id)
        {
            return $this->db->where([
                'session_id' => $session_id,
                'student_id' => $student_id
            ])->count_all_results($this->table) > 0;
        }

        /**
         * Get student attendance report
         * 
         * @param int $student_id Student ID
         * @param array $filters Filters
         * @return array Attendance records
         */
        public function get_student_report($student_id, $filters = [])
        {
            $this->db->select('
                attendance_records.*,
                attendance_sessions.session_name,
                attendance_sessions.session_date,
                attendance_sessions.start_time,
                attendance_sessions.end_time,
                courses.name as course_name,
                courses.code as course_code
            ');
            $this->db->from($this->table);
            $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
            $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
            $this->db->where('attendance_records.student_id', $student_id);

            // Apply filters
            if (!empty($filters['course_id'])) {
                $this->db->where('courses.id', $filters['course_id']);
            }

            if (!empty($filters['date_from'])) {
                $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
            }

            // Order by
            $this->db->order_by('attendance_sessions.session_date', 'DESC');
            $this->db->order_by('attendance_sessions.start_time', 'DESC');

            // Apply limit and offset
            if (isset($filters['limit'])) {
                $offset = isset($filters['offset']) ? $filters['offset'] : 0;
                $this->db->limit($filters['limit'], $offset);
            }

            // Execute query
            $query = $this->db->get();
            return $query->result();
        }

        /**
         * Get student attendance statistics
         * 
         * @param int $student_id Student ID
         * @param array $filters Filters
         * @return array Statistics
         */
        public function get_student_statistics($student_id, $filters = [])
        {
            // Build query for total sessions
            $this->db->select('COUNT(DISTINCT attendance_sessions.id) as total_sessions');
            $this->db->from('attendance_sessions');
            $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
            $this->db->join('students', 'students.program_id = courses.program_id');
            $this->db->where('students.id', $student_id);

            // Apply date filters
            if (!empty($filters['date_from'])) {
                $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
            }

            // Apply course filter
            if (!empty($filters['course_id'])) {
                $this->db->where('courses.id', $filters['course_id']);
            }

            $total_query = $this->db->get();
            $total_result = $total_query->row();
            $total_sessions = $total_result ? $total_result->total_sessions : 0;

            // Build query for attended sessions
            $this->db->select('COUNT(DISTINCT attendance_records.session_id) as attended_sessions');
            $this->db->from('attendance_records');
            $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
            $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
            $this->db->where('attendance_records.student_id', $student_id);

            // Apply date filters
            if (!empty($filters['date_from'])) {
                $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
            }

            // Apply course filter
            if (!empty($filters['course_id'])) {
                $this->db->where('courses.id', $filters['course_id']);
            }

            $attended_query = $this->db->get();
            $attended_result = $attended_query->row();
            $attended_sessions = $attended_result ? $attended_result->attended_sessions : 0;

            // Calculate attendance rate
            $attendance_rate = ($total_sessions > 0) ? ($attended_sessions / $total_sessions) * 100 : 0;

            // Get attendance methods breakdown
            $this->db->select('attendance_method, COUNT(*) as count');
            $this->db->from($this->table);
            $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
            $this->db->where('attendance_records.student_id', $student_id);

            // Apply date filters
            if (!empty($filters['date_from'])) {
                $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
            }

            // Apply course filter
            if (!empty($filters['course_id'])) {
                $this->db->where('courses.id', $filters['course_id']);
            }

            $this->db->group_by('attendance_method');
            $methods_query = $this->db->get();
            $methods_result = $methods_query->result();

            // Format methods data
            $methods = [
                'qr_code' => 0,
                'random_code' => 0,
                'nim_input' => 0
            ];

            foreach ($methods_result as $method) {
                $methods[$method->attendance_method] = (int)$method->count;
            }

            // Return statistics
            return [
                'total_sessions' => (int)$total_sessions,
                'attended_sessions' => (int)$attended_sessions,
                'attendance_rate' => round($attendance_rate, 2),
                'by_method' => $methods
            ];
        }

        /**
         * Get sessions attendance summary
         * 
         * @param int $session_id Session ID
         * @return object Summary data
         */
        public function get_session_summary($session_id)
        {
            // Get session first to get course info
            $this->load->model('Attendance_session_model');
            $session = $this->Attendance_session_model->get($session_id, ['with' => ['course']]);

            if (!$session) {
                return null;
            }

            // Get total students in program
            $this->db->select('COUNT(*) as total_students');
            $this->db->from('students');
            $this->db->where('program_id', $session->course->program_id);
            $total_query = $this->db->get();
            $total_students = $total_query->row()->total_students;

            // Get attended students count
            $this->db->select('COUNT(*) as attended_students');
            $this->db->from($this->table);
            $this->db->where('session_id', $session_id);
            $attended_query = $this->db->get();
            $attended_students = $attended_query->row()->attended_students;

            // Get attendance methods breakdown
            $this->db->select('attendance_method, COUNT(*) as count');
            $this->db->from($this->table);
            $this->db->where('session_id', $session_id);
            $this->db->group_by('attendance_method');
            $methods_query = $this->db->get();
            $methods_result = $methods_query->result();

            // Format methods data
            $methods = [
                'qr_code' => 0,
                'random_code' => 0,
                'nim_input' => 0
            ];

            foreach ($methods_result as $method) {
                $methods[$method->attendance_method] = (int)$method->count;
            }

            // Calculate attendance rate
            $attendance_rate = ($total_students > 0) ? ($attended_students / $total_students) * 100 : 0;

            // Return summary
            return (object)[
                'session' => $session,
                'total_students' => (int)$total_students,
                'attended_students' => (int)$attended_students,
                'attendance_rate' => round($attendance_rate, 2),
                'by_method' => $methods
            ];
        }
    }