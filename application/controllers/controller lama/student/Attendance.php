<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\student\Attendance.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Student Attendance Controller
 * Handles student attendance functionality
 */
class Attendance extends Student_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        $this->load->model([
            'Student_model',
            'Course_model',
            'Attendance_record_model',
            'Qr_code_model',
            'Attendance_session_model'
        ]);

        // Load libraries
        $this->load->library(['form_validation', 'Qrcode_library']);

        // Tambahkan ini untuk memuat Socket.IO library
        $this->load->library('Socket_io');

        // Load config untuk Socket.IO (jika belum)
        $this->config->load('socket_io', TRUE);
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

    public function submit_code()
    {
        try {
            // Check if form is submitted via AJAX
            if ($this->input->is_ajax_request() && $this->input->method() === 'post') {
                // Get form data
                $code = trim(strtoupper($this->input->post('code'))); // Standarisasi kode

                // Log untuk debugging
                log_message('debug', 'Code submission received: ' . $code);

                // Validasi input
                if (empty($code)) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'Attendance code is required.'
                    ]));
                    return;
                }

                // Get student details
                $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

                if (!$student) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'Student profile not found.'
                    ]));
                    return;
                }

                // Cari sesi aktif dengan kode ini - QUERY LANGSUNG DARIPADA MODEL
                $this->db->select('qr.*, s.id as session_id, s.session_name, s.session_date, s.start_time, s.end_time, 
                            s.course_id, s.is_active as session_active, c.name as course_name, c.code as course_code');
                $this->db->from('qr_codes qr');
                $this->db->join('attendance_sessions s', 's.id = qr.session_id');
                $this->db->join('courses c', 'c.id = s.course_id');
                $this->db->where('qr.random_code', $code);

                // Debug query
                log_message('debug', 'QR Query: ' . $this->db->get_compiled_select('', false));

                $query = $this->db->get();
                log_message('debug', 'QR Query result rows: ' . $query->num_rows());

                if ($query->num_rows() == 0) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'Invalid attendance code. Code not found.'
                    ]));
                    return;
                }

                $qr_code = $query->row();
                log_message('debug', 'QR Code found: ' . print_r($qr_code, true));

                // Periksa kode aktif
                if (!$qr_code->is_active) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'This code is no longer active.'
                    ]));
                    return;
                }

                // Periksa session aktif
                if (!$qr_code->session_active) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'Session for this code is not active.'
                    ]));
                    return;
                }

                // Pengecekan waktu expire kode
                if (strtotime($qr_code->expires_at) < time()) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'This code has expired. Please request a new code.'
                    ]));
                    return;
                }

                $session_id = $qr_code->session_id;

                // Check if student has already attended this session
                if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'warning',
                        'message' => 'You have already attended this session.'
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
                    // Log action
                    $this->log_library->info('Student recorded attendance by code', [
                        'session_id' => $session_id,
                        'student_id' => $student->id,
                        'record_id' => $record_id
                    ]);

                    // Emit socket event for real-time updates
                    $this->socket_io->emit_attendance_recorded($session_id, $student->id, 'random_code');

                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'success',
                        'message' => 'Attendance recorded successfully.',
                        'session' => [
                            'id' => $session_id,
                            'name' => $qr_code->session_name,
                            'course' => $qr_code->course_name,
                            'date' => date('d F Y', strtotime($qr_code->session_date)),
                            'time' => date('H:i', strtotime($qr_code->start_time)) . ' - ' . date('H:i', strtotime($qr_code->end_time))
                        ],
                        'student_id' => $student->id,
                        'full_name' => $student->full_name,
                        'nim' => $student->nim
                    ]));
                } else {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'Failed to record attendance.'
                    ]));
                }
            } else {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Invalid request method.'
                ]));
            }
        } catch (Exception $e) {
            // Log exception
            log_message('error', 'Exception in submit_code: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            log_message('error', 'Exception trace: ' . $e->getTraceAsString());

            // Return error response
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Server error. Please try again later.',
                'debug' => ENVIRONMENT === 'development' ? $e->getMessage() : null
            ]));
        }
    }


    public function submit_qr()
    {
        // Check if request is AJAX
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed.');
        }

        // Load required models
        $this->load->model('Course_model'); // Make sure Course_model is loaded

        // Get QR code data from request
        $qr_data = $this->input->post('qr_data');

        // Log for debugging
        log_message('debug', 'QR submission received');
        log_message('debug', 'POST data: ' . print_r($this->input->post(), true));

        // Initialize response
        $response = [
            'status' => 'error',
            'message' => 'Unknown error occurred.'
        ];

        try {
            // Validate input
            if (empty($qr_data)) {
                $response['message'] = 'QR code data is required.';
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode($response));
                return;
            }

            // Get student details
            $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

            if (!$student) {
                $response['message'] = 'Student profile not found.';
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode($response));
                return;
            }

            // Verify QR code - first try the model method
            $verified = $this->Qr_code_model->verify_qr_value($qr_data);

            if (!$verified) {
                $response['message'] = 'Invalid or expired QR code.';
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode($response));
                return;
            }

            $session_id = $verified['session_id'];
            $qr_code_id = $verified['qr_code_id'];

            // Check if session is active
            if (!$this->Attendance_session_model->is_session_active($session_id)) {
                $response['message'] = 'Session is not active.';
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode($response));
                return;
            }

            // Check if session is in time range
            if (!$this->Attendance_session_model->is_session_in_time_range($session_id)) {
                $response['message'] = 'Session is outside time range.';
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode($response));
                return;
            }

            // Check if student has already attended this session
            if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                $response = [
                    'status' => 'warning',
                    'message' => 'You have already attended this session.'
                ];
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode($response));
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

            log_message('debug', 'Attempting to insert into attendance_records: ' . json_encode($attendance_data));
            $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

            if ($record_id) {
                $session = $this->Attendance_session_model->get($session_id);
                $course = null;

                if ($session) {
                    $course = $this->Course_model->get($session->course_id);
                }

                // Emit socket event for real-time updates
                $this->socket_io->emit_attendance_recorded($session_id, $student->id, 'qr_code');

                // Manual construction of the response
                $response = [
                    'status' => 'success',
                    'message' => 'Attendance recorded successfully.',
                    'session' => [
                        'name' => $session ? $session->session_name : 'Unknown Session',
                        'course' => $course ? $course->name : 'Unknown Course',
                        'date' => $session ? date('d F Y', strtotime($session->session_date)) : date('d F Y'),
                        'time' => $session ? date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time)) : '',
                        'id' => $session_id // ⬅️ tambahkan ini
                    ],
                    'student_id' => $student->id, // ⬅️ dan ini
                    'full_name' => $student->full_name, // opsional
                    'nim' => $student->nim // opsional
                ];


                // Log action
                $this->log_library->info('Student recorded attendance by QR code', [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'record_id' => $record_id
                ]);
            } else {
                $response['message'] = 'Failed to record attendance.';
            }
        } catch (Exception $e) {
            log_message('error', 'Exception in submit_qr: ' . $e->getMessage());
            $response['message'] = 'An error occurred while processing your request: ' . $e->getMessage();
        }

        // Send response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }
    /**
     * Send JSON response with proper headers
     * 
     * @param array $data Response data
     * @param int $status_code HTTP status code
     */
    private function _send_json_response($data, $status_code = 200)
    {
        // Remove debug info in production
        if (ENVIRONMENT === 'production' && isset($data['debug'])) {
            unset($data['debug']);
        }

        $this->output->set_status_header($status_code);
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($data));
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
