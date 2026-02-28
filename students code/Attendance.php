<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Student Attendance Controller
 * Handles student attendance functionality
 */
class Attendance extends Student_Controller
{

    public function __construct()
    {
        parent::__construct();

        $this->load->model([
            'Student_model',
            'Course_model',
            'Attendance_record_model',
            'Qr_code_model',
            'Attendance_session_model'  // Added missing model
        ]);

        // Load libraries
        $this->load->library(['form_validation', 'Qrcode_library']);
    }

    /**
     * Attendance index
     */
    public function index()
    {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get active sessions
        $active_sessions = $this->_get_active_sessions($student->program_id);

        // Get recent attendance records
        $recent_records = $this->Attendance_record_model->get_student_report($student->id, ['limit' => 5]);

        // Get attendance statistics
        $statistics = $this->Attendance_record_model->get_student_statistics($student->id);

        // Set view data
        $data = [
            'title' => 'My Attendance',
            'student' => $student,
            'active_sessions' => $active_sessions,
            'recent_records' => $recent_records,
            'statistics' => $statistics
        ];

        // Render view
        $this->render('student/attendance/index', $data);
    }

    /**
     * Scan QR code
     */
    public function scan()
    {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Set view data
        $data = [
            'title' => 'Scan QR Code',
            'student' => $student
        ];

        // Render view
        $this->render('student/attendance/scan', $data);
    }

    /**
     * Enter attendance code
     */
    public function code()
    {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get active sessions
        $active_sessions = $this->_get_active_sessions($student->program_id);

        // Set view data
        $data = [
            'title' => 'Enter Attendance Code',
            'student' => $student,
            'active_sessions' => $active_sessions
        ];

        // Render view
        $this->render('student/attendance/code', $data);
    }

    /**
     * Submit attendance by code
     */
    public function submit_code()
    {
        // Check if form is submitted via AJAX
        if ($this->input->is_ajax_request() && $this->input->method() === 'post') {
            // Get form data
            $code = $this->input->post('code');

            // Log the received data for debugging
            log_message('debug', 'Code submission received - Code: ' . $code);

            // Validate input
            if (empty($code)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Attendance code is required.']));
                return;
            }

            // Get student details
            $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

            if (!$student) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Student profile not found.']));
                return;
            }

            try {
                // Find active session that has this code
                $active_session_and_qr = $this->find_active_session_by_code($code);

                if (!$active_session_and_qr) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid or expired code. Please check the code and try again.']));
                    return;
                }

                $session_id = $active_session_and_qr['session_id'];
                $qr_code = $active_session_and_qr['qr_code'];

                // Check if student has already attended this session
                if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                    // Get session details for response
                    $session = $this->Attendance_session_model->get_session_with_details($session_id);

                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'success',
                        'message' => 'You have already attended this session.',
                        'session' => [
                            'name' => $session->session_name,
                            'course' => $session->course->name,
                            'date' => date('d F Y', strtotime($session->session_date)),
                            'time' => date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time))
                        ]
                    ]));
                    return;
                }

                // Record attendance
                $attendance_data = [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'qr_code_id' => $qr_code->id,
                    'attendance_method' => 'random_code',
                    'attendance_time' => date('Y-m-d H:i:s')
                ];

                $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

                if ($record_id) {
                    // Get session details for response
                    $session = $this->Attendance_session_model->get_session_with_details($session_id);

                    // Log action
                    $this->log_library->info('Student recorded attendance by code', [
                        'session_id' => $session_id,
                        'student_id' => $student->id,
                        'record_id' => $record_id
                    ]);

                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'success',
                        'message' => 'Attendance recorded successfully.',
                        'session' => [
                            'name' => $session->session_name,
                            'course' => $session->course->name,
                            'date' => date('d F Y', strtotime($session->session_date)),
                            'time' => date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time))
                        ]
                    ]));
                } else {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance. Please try again.']));
                }
            } catch (Exception $e) {
                log_message('error', 'Exception in submit_code: ' . $e->getMessage());
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'An error occurred while processing your attendance. Please try again.']));
            }
        } else {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid request method.']));
        }
    }

    /**
     * Find active session by random code
     * 
     * @param string $code Random code
     * @return array|bool Array with session_id and qr_code or false if not found
     */
    private function find_active_session_by_code($code)
    {
        // Get active sessions for today
        $today = date('Y-m-d');
        $now = date('H:i:s');

        // Get active QR codes that match this random code
        $this->db->select('qr_codes.*, attendance_sessions.id as session_id, attendance_sessions.course_id, attendance_sessions.session_name');
        $this->db->from('qr_codes');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = qr_codes.session_id');
        $this->db->where('qr_codes.random_code', $code);
        $this->db->where('qr_codes.is_active', 1);
        $this->db->where('qr_codes.expires_at >=', date('Y-m-d H:i:s'));
        $this->db->where('attendance_sessions.is_active', 1);
        $this->db->where('attendance_sessions.session_date', $today);

        // Only include sessions that are in progress or not yet started
        $this->db->where('attendance_sessions.end_time >=', $now);

        $query = $this->db->get();

        if ($query->num_rows() > 0) {
            $qr_code = $query->row();
            return [
                'session_id' => $qr_code->session_id,
                'qr_code' => $qr_code
            ];
        }

        return false;
    }

    /**
     * Submit attendance by QR code
     */
    public function submit_qr()
    {
        // Check if form is submitted via AJAX
        if ($this->input->is_ajax_request() && $this->input->method() === 'post') {
            // Get QR code data from request
            $qr_data = $this->input->post('qr_data');

            // Validate input
            if (empty($qr_data)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'QR code data is required.']));
                return;
            }

            // Get student details
            $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

            if (!$student) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Student profile not found.']));
                return;
            }

            // Verify QR code
            $verified = $this->Qr_code_model->verify_qr_value($qr_data);

            if (!$verified) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid or expired QR code.']));
                return;
            }

            $session_id = $verified['session_id'];
            $qr_code_id = $verified['qr_code_id'];

            // Check if session is active
            if (!$this->Attendance_session_model->is_session_active($session_id)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session is not active.']));
                return;
            }

            // Check if session is in time range
            if (!$this->Attendance_session_model->is_session_in_time_range($session_id)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session is outside time range.']));
                return;
            }

            // Check if student has already attended this session
            if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'You have already attended this session.']));
                return;
            }

            // Record attendance
            $attendance_data = [
                'session_id' => $session_id,
                'student_id' => $student->id,
                'qr_code_id' => $qr_code_id,
                'attendance_method' => 'qr_code',
                'attendance_time' => date('Y-m-d H:i:s')
            ];

            $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

            if ($record_id) {
                // Get session details for response
                $session = $this->Attendance_session_model->get_session_with_details($session_id);

                // Log action
                $this->log_library->info('Student recorded attendance by QR code', [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'record_id' => $record_id
                ]);

                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Attendance recorded successfully.',
                    'session' => [
                        'name' => $session->session_name,
                        'course' => $session->course->name,
                        'date' => date('d F Y', strtotime($session->session_date)),
                        'time' => date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time))
                    ]
                ]));
            } else {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance.']));
            }
        } else {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid request method.']));
        }
    }

    /**
     * View attendance history
     */
    public function history()
    {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get filters from query string
        $filters = [
            'course_id' => $this->input->get('course_id'),
            'date_from' => $this->input->get('date_from'),
            'date_to' => $this->input->get('date_to')
        ];

        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Add pagination to filters
        $filters['limit'] = $limit;
        $filters['offset'] = $offset;

        // Get attendance records
        $records = $this->Attendance_record_model->get_student_report($student->id, $filters);

        // Get total records count
        $this->db->select('COUNT(*) as total');
        $this->db->from('attendance_records');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_records.student_id', $student->id);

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

        $total_query = $this->db->get();
        $total = $total_query->row()->total;

        // Get course options for filter
        $this->db->select('DISTINCT(courses.id), courses.name, courses.code');
        $this->db->from('attendance_records');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_records.student_id', $student->id);
        $this->db->order_by('courses.name', 'ASC');
        $course_query = $this->db->get();
        $courses = $course_query->result();

        $course_options = ['' => '-- All Courses --'];
        foreach ($courses as $course) {
            $course_options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        // Set view data
        $data = [
            'title' => 'Attendance History',
            'student' => $student,
            'records' => $records,
            'total' => $total,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ],
            'course_options' => $course_options
        ];

        // Render view
        $this->render('student/attendance/history', $data);
    }

    /**
     * View attendance statistics
     */
    public function statistics()
    {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get filters from query string
        $filters = [
            'course_id' => $this->input->get('course_id'),
            'date_from' => $this->input->get('date_from') ?: date('Y-m-01'),
            'date_to' => $this->input->get('date_to') ?: date('Y-m-t')
        ];

        // Get attendance statistics
        $statistics = $this->Attendance_record_model->get_student_statistics($student->id, $filters);

        // Get course-based attendance statistics
        $this->db->select('
            courses.id, courses.name, courses.code,
            COUNT(attendance_records.id) as attended_count,
            (
                SELECT COUNT(*) FROM attendance_sessions
                WHERE attendance_sessions.course_id = courses.id
                AND attendance_sessions.session_date BETWEEN ? AND ?
            ) as total_sessions
        ', false);
        $this->db->from('courses');
        $this->db->join('attendance_sessions', 'attendance_sessions.course_id = courses.id', 'left');
        $this->db->join('attendance_records', 'attendance_records.session_id = attendance_sessions.id AND attendance_records.student_id = ' . $student->id, 'left');
        $this->db->where('courses.program_id', $student->program_id);

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $this->db->where('attendance_sessions.session_date BETWEEN "' . $filters['date_from'] . '" AND "' . $filters['date_to'] . '"');
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('courses.id', $filters['course_id']);
        }

        $this->db->group_by('courses.id');
        $this->db->having('total_sessions > 0');
        $this->db->order_by('courses.name', 'ASC');

        $query = $this->db->get();
        $course_stats = $query->result();

        // Calculate percentage for each course
        foreach ($course_stats as &$stat) {
            $stat->percentage = ($stat->total_sessions > 0) ? round(($stat->attended_count / $stat->total_sessions) * 100, 2) : 0;
        }

        // Get course options for filter
        $this->db->select('id, name, code');
        $this->db->from('courses');
        $this->db->where('program_id', $student->program_id);
        $this->db->order_by('name', 'ASC');
        $course_query = $this->db->get();
        $courses = $course_query->result();

        $course_options = ['' => '-- All Courses --'];
        foreach ($courses as $course) {
            $course_options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        // Set view data
        $data = [
            'title' => 'Attendance Statistics',
            'student' => $student,
            'statistics' => $statistics,
            'course_stats' => $course_stats,
            'filters' => $filters,
            'course_options' => $course_options
        ];

        // Render view
        $this->render('student/attendance/statistics', $data);
    }

    /**
     * Get active attendance sessions for a program
     * 
     * @param int $program_id Program ID
     * @return array Active sessions
     */
    private function _get_active_sessions($program_id)
    {
        // Get active sessions for student's program
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.is_active', 1);
        $this->db->where('attendance_sessions.session_date', date('Y-m-d'));
        $this->db->where('courses.program_id', $program_id);
        $this->db->order_by('attendance_sessions.start_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }
}
