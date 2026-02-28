<?php
defined('BASEPATH') or exit('No direct script access allowed');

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
            'Course_schedule_model'
        ]);

        $this->load->library(['form_validation', 'Qrcode_library', 'Socket_io']);
        $this->config->load('socket_io', TRUE);
    }

    public function index()
    {
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get program information
        $program = $this->Program_model->get($student->program_id);
        if ($program) {
            $student->program = $program;
        }

        $active_schedules = $this->_get_active_schedules($student->program_id);
        $recent_records = $this->_get_recent_attendance($student->id, 5);

        // Get statistics using the same method as dashboard
        $statistics = $this->_get_dashboard_stats($student->id);

        $data = [
            'title' => 'My Attendance',
            'student' => $student,
            'active_schedules' => $active_schedules,
            'recent_records' => $recent_records,
            'statistics' => $statistics
        ];

        $this->render('student/attendance/index', $data);
    }

    /**
     * Get dashboard statistics - same method as Dashboard controller
     */
    private function _get_dashboard_stats($student_id)
    {
        // Get attendance statistics from view
        $this->db->select('
            SUM(total_sessions) as total_sessions,
            SUM(present_count + late_count + excused_count) as attended_sessions,
            AVG(attendance_percentage) as attendance_rate,
            SUM(present_count) as present_count,
            SUM(late_count) as late_count,
            SUM(absent_count) as absent_count,
            SUM(excused_count) as excused_count
        ');
        $this->db->from('attendance_statistics_view');
        $this->db->where('student_id', $student_id);

        $query = $this->db->get();
        $stats = $query->row();

        // Calculate monthly stats
        $month_start = date('Y-m-01');
        $month_end = date('Y-m-t');

        $this->db->select('
            SUM(total_sessions) as total_sessions,
            SUM(present_count + late_count + excused_count) as attended_sessions,
            AVG(attendance_percentage) as attendance_rate
        ');
        $this->db->from('attendance_statistics_view');
        $this->db->where('student_id', $student_id);
        $this->db->where('DATE(created_at) >=', $month_start);
        $this->db->where('DATE(created_at) <=', $month_end);

        $month_query = $this->db->get();
        $month_stats = $month_query->row();

        // Get attendance method counts
        $methods = $this->Attendance_record_model->get_attendance_method_counts($student_id);

        return [
            'total_sessions' => $stats->total_sessions ?? 0,
            'attended_sessions' => $stats->attended_sessions ?? 0,
            'attendance_rate' => $stats->attendance_rate ?? 0,
            'month_sessions' => $month_stats->total_sessions ?? 0,
            'month_attended' => $month_stats->attended_sessions ?? 0,
            'month_rate' => $month_stats->attendance_rate ?? 0,
            'present_count' => $stats->present_count ?? 0,
            'late_count' => $stats->late_count ?? 0,
            'absent_count' => $stats->absent_count ?? 0,
            'excused_count' => $stats->excused_count ?? 0,
            'qr_scans' => $methods['qr_code'] ?? 0,
            'code_entries' => $methods['random_code'] ?? 0,
            'manual_entries' => $methods['nim_input'] ?? 0
        ];
    }

    /**
     * Get recent attendance records
     */
    private function _get_recent_attendance($student_id, $limit = 5)
    {
        $this->db->select('
            ar.*,
            cs.day_of_week,
            cs.start_time,
            cs.end_time,
            c.name as course_name,
            c.code as course_code
        ');
        $this->db->from('attendance_records ar');
        $this->db->join('course_schedules cs', 'cs.id = ar.schedule_id');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->where('ar.student_id', $student_id);
        $this->db->order_by('ar.attendance_time', 'DESC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get active schedules for a program
     */
    private function _get_active_schedules($program_id)
    {
        $day_of_week = strtolower(date('l'));
        $current_time = date('H:i:s');

        $this->db->select('
            cs.*,
            c.name as course_name,
            c.code as course_code
        ');
        $this->db->from('course_schedules cs');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->where('cs.day_of_week', $day_of_week);
        $this->db->where('cs.is_active', 1);
        $this->db->where('c.program_id', $program_id);

        // Check if current time is within schedule time
        $this->db->where("'$current_time' >= cs.start_time", NULL, FALSE);
        $this->db->where("'$current_time' <= cs.end_time", NULL, FALSE);

        $this->db->order_by('cs.start_time', 'ASC');
        $query = $this->db->get();
        return $query->result();
    }

    // ... [Keep all your existing methods like scan(), code(), submit_code(), submit_qr(), history(), etc.] ...


    /**
     * Get student statistics with proper structure and error handling
     */
    private function _get_student_statistics($student_id)
    {
        // Initialize default statistics structure
        $default_stats = [
            'attendance_rate' => 0.0,
            'attended_sessions' => 0,
            'total_sessions' => 0,
            'by_method' => [
                'qr_code' => 0,
                'random_code' => 0,
                'nim_input' => 0
            ]
        ];

        try {
            // Check if the method exists in the model
            if (method_exists($this->Attendance_record_model, 'get_student_statistics')) {
                $stats = $this->Attendance_record_model->get_student_statistics($student_id);

                // If stats is null or empty, return defaults
                if (!$stats || !is_array($stats)) {
                    return $default_stats;
                }

                // Merge with defaults to ensure all keys exist
                $stats = array_merge($default_stats, $stats);

                // Ensure by_method is properly structured
                if (!isset($stats['by_method']) || !is_array($stats['by_method'])) {
                    $stats['by_method'] = $default_stats['by_method'];
                } else {
                    $stats['by_method'] = array_merge($default_stats['by_method'], $stats['by_method']);
                }

                // Ensure numeric values
                $stats['attendance_rate'] = (float) ($stats['attendance_rate'] ?? 0);
                $stats['attended_sessions'] = (int) ($stats['attended_sessions'] ?? 0);
                $stats['total_sessions'] = (int) ($stats['total_sessions'] ?? 0);

                return $stats;
            } else {
                // If method doesn't exist, calculate manually
                return $this->_calculate_student_statistics($student_id);
            }
        } catch (Exception $e) {
            log_message('error', 'Error getting student statistics: ' . $e->getMessage());
            return $default_stats;
        }
    }

    /**
     * Calculate student statistics manually if model method doesn't exist
     */
    private function _calculate_student_statistics($student_id)
    {
        try {
            // Get total attendance records for student
            $this->db->select('
                COUNT(*) as attended_sessions,
                attendance_method
            ');
            $this->db->from('attendance_records');
            $this->db->where('student_id', $student_id);
            $this->db->group_by('attendance_method');
            $records_query = $this->db->get();

            $by_method = [
                'qr_code' => 0,
                'random_code' => 0,
                'nim_input' => 0
            ];

            $total_attended = 0;
            foreach ($records_query->result() as $record) {
                $method = $record->attendance_method ?? 'unknown';
                if (isset($by_method[$method])) {
                    $by_method[$method] = (int) $record->attended_sessions;
                }
                $total_attended += (int) $record->attended_sessions;
            }

            // Get total possible sessions (this would need to be calculated based on your business logic)
            // For now, we'll use a simple approach
            $this->db->select('COUNT(DISTINCT cs.id) as total_sessions');
            $this->db->from('course_schedules cs');
            $this->db->join('courses c', 'c.id = cs.course_id');
            $this->db->join('students s', 's.program_id = c.program_id');
            $this->db->where('s.id', $student_id);
            $this->db->where('cs.is_active', 1);
            $total_query = $this->db->get();
            $total_sessions = $total_query->row()->total_sessions ?? 0;

            $attendance_rate = $total_sessions > 0 ? ($total_attended / $total_sessions) * 100 : 0;

            return [
                'attendance_rate' => round($attendance_rate, 1),
                'attended_sessions' => $total_attended,
                'total_sessions' => (int) $total_sessions,
                'by_method' => $by_method
            ];
        } catch (Exception $e) {
            log_message('error', 'Error calculating student statistics: ' . $e->getMessage());
            return [
                'attendance_rate' => 0.0,
                'attended_sessions' => 0,
                'total_sessions' => 0,
                'by_method' => [
                    'qr_code' => 0,
                    'random_code' => 0,
                    'nim_input' => 0
                ]
            ];
        }
    }

    public function scan()
    {
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$student) {
            show_error('Student profile not found.');
        }

        $active_schedules = $this->_get_active_schedules($student->program_id);

        $data = [
            'title' => 'Enter Attendance Code',
            'student' => $student,
            'active_schedules' => $active_schedules
        ];

        $this->render('student/attendance/scan', $data);
    }

    public function code()
    {
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$student) {
            show_error('Student profile not found.');
        }

        $active_schedules = $this->_get_active_schedules($student->program_id);

        $data = [
            'title' => 'Enter Attendance Code',
            'student' => $student,
            'active_schedules' => $active_schedules
        ];

        $this->render('student/attendance/code', $data);
    }

    public function submit_code()
    {
        try {
            if ($this->input->is_ajax_request() && $this->input->method() === 'post') {
                $code = trim(strtoupper($this->input->post('code')));
                log_message('debug', 'Code submission received: ' . $code);

                if (empty($code)) {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'Attendance code is required.'
                    ]);
                }

                $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
                if (!$student) {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'Student profile not found.'
                    ]);
                }

                // Updated query to use course_schedules instead of attendance_sessions
                $this->db->select('qr.*, cs.id as schedule_id, cs.day_of_week, cs.start_time, cs.end_time, 
                            cs.course_id, cs.is_active as schedule_active, c.name as course_name, c.code as course_code');
                $this->db->from('qr_codes qr');
                $this->db->join('course_schedules cs', 'cs.id = qr.schedule_id');
                $this->db->join('courses c', 'c.id = cs.course_id');
                $this->db->where('qr.random_code', $code);

                $query = $this->db->get();
                if ($query->num_rows() == 0) {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'Invalid attendance code. Code not found.'
                    ]);
                }

                $qr_code = $query->row();
                log_message('debug', 'QR Code found: ' . print_r($qr_code, true));

                if (!$qr_code->is_active) {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'This code is no longer active.'
                    ]);
                }

                if (!$qr_code->schedule_active) {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'Schedule for this code is not active.'
                    ]);
                }

                if (strtotime($qr_code->expires_at) < time()) {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'This code has expired. Please request a new code.'
                    ]);
                }

                $schedule_id = $qr_code->schedule_id;

                if ($this->Attendance_record_model->has_attended($schedule_id, $student->id)) {
                    return $this->_send_json_response([
                        'status' => 'warning',
                        'message' => 'You have already attended this session.'
                    ]);
                }

                $attendance_data = [
                    'schedule_id' => $schedule_id,
                    'student_id' => $student->id,
                    'qr_code_id' => $qr_code->id,
                    'attendance_method' => 'random_code',
                    'attendance_time' => date('Y-m-d H:i:s')
                ];

                $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

                if ($record_id) {
                    if (method_exists($this, 'log_library') && $this->log_library) {
                        $this->log_library->info('Student recorded attendance by code', [
                            'schedule_id' => $schedule_id,
                            'student_id' => $student->id,
                            'record_id' => $record_id
                        ]);
                    }

                    if (method_exists($this->socket_io, 'emit_attendance_recorded')) {
                        $this->socket_io->emit_attendance_recorded($schedule_id, $student->id, 'random_code');
                    }

                    return $this->_send_json_response([
                        'status' => 'success',
                        'message' => 'Attendance recorded successfully.',
                        'schedule' => [
                            'id' => $schedule_id,
                            'name' => 'Class on ' . ucfirst($qr_code->day_of_week),
                            'course' => $qr_code->course_name,
                            'date' => date('d F Y'),
                            'time' => date('H:i', strtotime($qr_code->start_time)) . ' - ' . date('H:i', strtotime($qr_code->end_time))
                        ],
                        'student_id' => $student->id,
                        'full_name' => $student->full_name,
                        'nim' => $student->nim
                    ]);
                } else {
                    return $this->_send_json_response([
                        'status' => 'error',
                        'message' => 'Failed to record attendance.'
                    ]);
                }
            }
            return $this->_send_json_response([
                'status' => 'error',
                'message' => 'Invalid request method.'
            ]);
        } catch (Exception $e) {
            log_message('error', 'Exception in submit_code: ' . $e->getMessage());
            return $this->_send_json_response([
                'status' => 'error',
                'message' => 'Server error. Please try again later.',
                'debug' => ENVIRONMENT === 'development' ? $e->getMessage() : null
            ], 500);
        }
    }

    public function submit_qr()
    {
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed.');
        }

        $this->load->model('Course_model');
        $qr_data = $this->input->post('qr_data');
        log_message('debug', 'QR submission received: ' . $qr_data);

        $response = ['status' => 'error', 'message' => 'Unknown error occurred.'];

        try {
            if (empty($qr_data)) {
                $response['message'] = 'QR code data is required.';
                return $this->_send_json_response($response);
            }

            $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
            if (!$student) {
                $response['message'] = 'Student profile not found.';
                return $this->_send_json_response($response);
            }

            $verified = $this->Qr_code_model->verify_qr_value($qr_data);
            if (!$verified) {
                $response['message'] = 'Invalid or expired QR code.';
                return $this->_send_json_response($response);
            }

            $schedule_id = $verified['schedule_id'];
            $qr_code_id = $verified['qr_code_id'];

            // Check if schedule is active
            $schedule = $this->Course_schedule_model->get($schedule_id);
            if (!$schedule || !$schedule->is_active) {
                $response['message'] = 'Schedule is not active.';
                return $this->_send_json_response($response);
            }

            // Check if current time is within schedule time
            $current_time = date('H:i:s');
            if ($current_time < $schedule->start_time || $current_time > $schedule->end_time) {
                $response['message'] = 'Schedule is outside time range.';
                return $this->_send_json_response($response);
            }

            if ($this->Attendance_record_model->has_attended($schedule_id, $student->id)) {
                $response = [
                    'status' => 'warning',
                    'message' => 'You have already attended this session.'
                ];
                return $this->_send_json_response($response);
            }

            $attendance_data = [
                'schedule_id' => $schedule_id,
                'student_id' => $student->id,
                'qr_code_id' => $qr_code_id,
                'attendance_method' => 'qr_code',
                'attendance_time' => date('Y-m-d H:i:s')
            ];

            $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

            if ($record_id) {
                $course = $this->Course_model->get($schedule->course_id);

                if (method_exists($this->socket_io, 'emit_attendance_recorded')) {
                    $this->socket_io->emit_attendance_recorded($schedule_id, $student->id, 'qr_code');
                }

                $response = [
                    'status' => 'success',
                    'message' => 'Attendance recorded successfully.',
                    'schedule' => [
                        'name' => 'Class on ' . ucfirst($schedule->day_of_week),
                        'course' => $course ? $course->name : 'Unknown Course',
                        'date' => date('d F Y'),
                        'time' => date('H:i', strtotime($schedule->start_time)) . ' - ' . date('H:i', strtotime($schedule->end_time)),
                        'id' => $schedule_id
                    ],
                    'student_id' => $student->id,
                    'full_name' => $student->full_name,
                    'nim' => $student->nim
                ];

                if (method_exists($this, 'log_library') && $this->log_library) {
                    $this->log_library->info('Student recorded attendance by QR code', [
                        'schedule_id' => $schedule_id,
                        'student_id' => $student->id,
                        'record_id' => $record_id
                    ]);
                }
            } else {
                $response['message'] = 'Failed to record attendance.';
            }
        } catch (Exception $e) {
            log_message('error', 'Exception in submit_qr: ' . $e->getMessage());
            $response['message'] = 'An error occurred while processing your request: ' . $e->getMessage();
        }

        return $this->_send_json_response($response);
    }

    /**
     * Get active schedules for a program
     */

    private function _send_json_response($data, $status_code = 200)
    {
        if (ENVIRONMENT === 'production' && isset($data['debug'])) {
            unset($data['debug']);
        }

        $this->output->set_status_header($status_code)
            ->set_content_type('application/json')
            ->set_output(json_encode($data));
    }

    public function history()
    {
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$student) {
            show_error('Student profile not found.');
        }

        // Set default date range (current month)
        $today = new DateTime();
        $firstDay = $today->format('Y-m-01');
        $lastDay = $today->format('Y-m-t');

        // Setup filters with default values
        $filters = [
            'course_id' => $this->input->get('course_id') ?: '',
            'date_from' => $this->input->get('date_from') ?: $firstDay,
            'date_to' => $this->input->get('date_to') ?: $lastDay,
            'page' => $this->input->get('page') ?: 1,
            'limit' => 10
        ];

        // Get courses for dropdown
        $courses = $this->Course_model->get_student_courses($student->id);
        $course_options = ['' => 'All Courses'];
        foreach ($courses as $course) {
            $course_options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        // Get attendance records
        $records = $this->Attendance_record_model->get_student_report($student->id, $filters);
        $total = $this->Attendance_record_model->count_student_records($student->id, $filters);

        $data = [
            'title' => 'Attendance History',
            'student' => $student,
            'records' => $records,
            'course_options' => $course_options,
            'filters' => $filters,
            'total' => $total,
            'pagination' => [
                'page' => $filters['page'],
                'limit' => $filters['limit'],
                'total_pages' => ceil($total / $filters['limit'])
            ]
        ];

        $this->render('student/attendance/history', $data);
    }
}
