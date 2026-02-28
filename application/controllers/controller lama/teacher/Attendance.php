<?php
// Path: application/controllers/teacher/Attendance.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Attendance Controller
 * Handles teacher attendance functionality
 */
class Attendance extends Teacher_Controller
{

    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Teacher_model',
            'Course_model',
            'Teacher_course_model',
            'Attendance_session_model',
            'Attendance_record_model',
            'Qr_code_model',
            'Student_model',
            'Course_schedule_model' // Added course schedule model
        ]);

        // Load libraries
        $this->load->library(['form_validation', 'Qrcode_library', 'Socket_io', 'Active_session_service']);
        $this->load->model('Course_model', 'course_model');

        // Load Socket.IO config
        $this->config->load('socket_io', TRUE);
    }

    /**
     * Attendance index
     */
    public function index()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);

        // Get active course
        $active_course = $this->Teacher_course_model->get_active_course($teacher->id);

        // Get active session based on the current schedule
        $active_session = $this->active_session_service->get_current_active_session($teacher->id);

        // If there's an active session, set it in session data
        if ($active_session) {
            $this->session->set_userdata('active_session_id', $active_session->id);
        }

        // Get recent sessions
        $recent_sessions = $this->_get_recent_sessions($teacher->id, 5);

        // Get today's sessions
        $todays_sessions = $this->active_session_service->get_todays_sessions($teacher->id);

        // Set view data
        $data = [
            'title' => 'Manage Attendance',
            'teacher' => $teacher,
            'assigned_courses' => $assigned_courses,
            'active_course' => $active_course,
            'active_session' => $active_session,
            'recent_sessions' => $recent_sessions,
            'todays_sessions' => $todays_sessions
        ];

        // Render view
        $this->render('teacher/attendance/index', $data);
    }

    /**
     * Create new attendance session
     */
    public function create_session()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Check if a session is requested from a schedule
        $schedule_id = $this->input->get('schedule_id');
        $pre_filled_data = [];

        if ($schedule_id) {
            // Get schedule details
            $schedule = $this->Course_schedule_model->get($schedule_id);

            if ($schedule && $schedule->teacher_id == $teacher->id) {
                // Get course details
                $course = $this->Course_model->get($schedule->course_id);

                if ($course) {
                    // Pre-fill session data from schedule
                    $pre_filled_data = [
                        'course_id' => $schedule->course_id,
                        'session_name' => $course->name . ' - ' . date('d M Y'),
                        'session_date' => date('Y-m-d'),
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'is_active' => 1
                    ];
                }
            }
        }

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);

        // Prepare course options
        $course_options = ['' => '-- Select Course --'];
        foreach ($assigned_courses as $course) {
            $course_options[$course->course_id] = $course->course_name . ' (' . $course->course_code . ')';
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('session_name', 'Session Name', 'required|max_length[100]');
            $this->form_validation->set_rules('session_date', 'Session Date', 'required|callback_check_date');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required');
            $this->form_validation->set_rules('end_time', 'End Time', 'required|callback_check_time_range');
            $this->form_validation->set_rules('is_active', 'Active Status', 'in_list[0,1]');

            if ($this->form_validation->run() === TRUE) {
                // Prepare session data
                $session_data = [
                    'course_id' => $this->input->post('course_id'),
                    'created_by_teacher_id' => $teacher->id,
                    'session_name' => $this->input->post('session_name'),
                    'session_date' => $this->input->post('session_date'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'interval_minutes' => 10 // Default interval for refreshing QR code
                ];

                // Check if this is based on a schedule
                if ($this->input->post('schedule_id')) {
                    $session_data['schedule_id'] = $this->input->post('schedule_id');

                    // Get schedule details for room/building
                    $schedule = $this->Course_schedule_model->get($session_data['schedule_id']);
                    if ($schedule) {
                        $session_data['location'] = $schedule->room . ', ' . $schedule->building;
                    }
                }

                // Create session
                $session_id = $this->Attendance_session_model->insert($session_data);

                if ($session_id) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Attendance session created successfully.');

                    // Log action
                    $this->log_library->info('Teacher created attendance session', [
                        'teacher_id' => $teacher->id,
                        'session_id' => $session_id
                    ]);

                    // Set this session as active in the session data
                    $this->session->set_userdata('active_session_id', $session_id);

                    // Redirect to QR code generation page
                    redirect('teacher/attendance/generate_qr_code');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create attendance session.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Create Attendance Session',
            'teacher' => $teacher,
            'course_options' => $course_options,
            'pre_filled' => $pre_filled_data,
            'schedule_id' => $schedule_id
        ];

        // Render view
        $this->render('teacher/attendance/create_session', $data);
    }

    /**
     * Check if date is valid and not in the past
     * 
     * @param string $date Date to check
     * @return bool True if valid, false otherwise
     */
    public function check_date($date)
    {
        // Check if date is valid
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->form_validation->set_message('check_date', 'The {field} field must be a valid date in the format YYYY-MM-DD.');
            return FALSE;
        }

        // Check if date is not in the past
        $session_date = strtotime($date);
        $today = strtotime(date('Y-m-d'));

        if ($session_date < $today) {
            $this->form_validation->set_message('check_date', 'The {field} cannot be in the past.');
            return FALSE;
        }

        return TRUE;
    }

    /**
     * Check if time range is valid
     * 
     * @param string $end_time End time to check
     * @return bool True if valid, false otherwise
     */
    public function check_time_range($end_time)
    {
        $start_time = $this->input->post('start_time');

        if (empty($start_time)) {
            return TRUE; // Start time field will be validated separately
        }

        // Convert times to timestamps for comparison
        $start_timestamp = strtotime($start_time);
        $end_timestamp = strtotime($end_time);

        // Check if end time is after start time
        if ($end_timestamp <= $start_timestamp) {
            $this->form_validation->set_message('check_time_range', 'The End Time must be after the Start Time.');
            return FALSE;
        }

        return TRUE;
    }
    /**
     * Generate QR code for attendance
     */
    public function generate_qr_code()
    {
        log_message('info', "User accessed generate_qr_code page");

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            log_message('error', "Teacher profile not found for user_id: " . $this->session->userdata('user_id'));
            show_error('Teacher profile not found.');
        }

        log_message('debug', "Teacher found: ID={$teacher->id}, Name={$teacher->full_name}");

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);
        log_message('debug', "Found " . count($assigned_courses) . " assigned courses for teacher");

        // Get active course
        $active_course = $this->Teacher_course_model->get_active_course($teacher->id);
        log_message('debug', "Active course: " . ($active_course ? "ID={$active_course->course_id}, Name={$active_course->course_name}" : "None"));

        // Get active session
        $active_session = NULL;
        $active_session_id = $this->session->userdata('active_session_id');
        // var_dump($active_session_id);ex
        log_message('debug', "Active session ID from session data: " . ($active_session_id ?: "None"));

        // Try to get the active session from user session data first
        if ($active_session_id) {
            $active_session = $this->Attendance_session_model->get($active_session_id);
            log_message('debug', "Attempting to retrieve session with ID: $active_session_id - Result: " . ($active_session ? "Found" : "Not found"));

            // If session exists and belongs to this teacher, fetch course details

            if ($active_session && $active_session->created_by_teacher_id == $teacher->id) {
                $course = $this->Course_model->get($active_session->course_id);
                if ($course) {
                    $active_session->course_name = $course->name;
                    $active_session->course_code = $course->code;
                    log_message('debug', "Session belongs to teacher and course details added");
                }
            } else {
                // If session doesn't exist or doesn't belong to this teacher, clear it
                log_message('debug', "Session doesn't exist or doesn't belong to this teacher - clearing from session data");
                $this->session->unset_userdata('active_session_id');
                $active_session = NULL;
            }
        }

        // If no active session found in session data, check for an active session from schedule
        if (!$active_session) {
            log_message('debug', "No active session from session data, checking for scheduled session");

            // THIS IS THE KEY ISSUE - create_if_none is set to TRUE but might not be working correctly
            $scheduled_session = $this->active_session_service->get_current_active_session($teacher->id);

            if ($scheduled_session) {
                log_message('debug', "Found active session from schedule: ID={$scheduled_session->id}");
                $active_session = $scheduled_session;
                $this->session->set_userdata('active_session_id', $active_session->id);
            } else {
                log_message('debug', "No active session found from schedule");
            }
        }

        log_message('debug', "Final active session: " . ($active_session ? "ID={$active_session->id}, Name={$active_session->session_name}" : "None"));

        // Set auto-refresh for the QR code
        $auto_refresh = true;
        $refresh_interval = 20; // 20 seconds refresh

        // Set view data
        $data = [
            'title' => 'Generate QR Code',
            'teacher' => $teacher,
            'assigned_courses' => $assigned_courses,
            'active_course' => $active_course,
            'active_session' => $active_session,
            'auto_refresh' => $auto_refresh,
            'refresh_interval' => $refresh_interval,
            'use_realtime' => true, // Enable Socket.IO for this page
            'session_id' => $active_session ? $active_session->id : null, // Pass session ID for Socket.IO
        ];

        log_message('debug', "Rendering generate_qr view with active_session: " . ($active_session ? "ID={$active_session->id}" : "NULL"));

        // Render view
        $this->render('teacher/attendance/generate_qr', $data);
    }

    /**
     * List all attendance sessions
     */
    public function sessions()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get filters from query string
        $filters = [
            'course_id' => $this->input->get('course_id'),
            'date_from' => $this->input->get('date_from') ?: date('Y-m-01'),
            'date_to' => $this->input->get('date_to') ?: date('Y-m-t'),
            'is_active' => $this->input->get('is_active')
        ];

        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get assigned courses for filter
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);

        // Prepare course options for filter
        $course_options = ['' => '-- All Courses --'];
        foreach ($assigned_courses as $course) {
            $course_options[$course->course_id] = $course->course_name . ' (' . $course->course_code . ')';
        }

        // Get attendance sessions with attendance count
        $sessions = $this->_get_sessions_with_details($teacher->id, $filters, $limit, $offset);

        // Count total sessions for pagination
        $total_sessions = $this->_count_sessions($teacher->id, $filters);

        // Set view data
        $data = [
            'title' => 'Attendance Sessions',
            'teacher' => $teacher,
            'sessions' => $sessions,
            'filters' => $filters,
            'course_options' => $course_options,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total_sessions / $limit),
                'total_records' => $total_sessions
            ]
        ];

        // Render view
        $this->render('teacher/attendance/sessions', $data);
    }

    /**
     * View attendance session details
     * 
     * @param int $session_id Session ID
     */
    public function session_details($session_id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get session details
        $session = $this->Attendance_session_model->get_session_with_details($session_id);

        if (!$session) {
            show_error('Attendance session not found.', 404);
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            show_error('You do not have permission to view this session.', 403);
        }

        // Get attendance records for this session
        $attendance_records = $this->_get_session_attendance_records($session_id);

        // Get summary statistics
        $summary = $this->Attendance_record_model->get_session_summary($session_id);

        // Load PDF library
        $this->load->library('pdf');

        // Initialize PDF document
        $pdf = $this->pdf->load();

        // Set document information
        $pdf->SetAuthor($teacher->full_name);
        $pdf->SetTitle('Attendance Report - ' . $session->session_name);
        $pdf->SetSubject('Attendance Report');

        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Header
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'Attendance Report', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, 'Course: ' . $session->course->name . ' (' . $session->course->code . ')', 0, 1, 'C');
        $pdf->Cell(0, 5, 'Session: ' . $session->session_name, 0, 1, 'C');
        $pdf->Cell(0, 5, 'Date: ' . date('d F Y', strtotime($session->session_date)), 0, 1, 'C');
        $pdf->Cell(0, 5, 'Time: ' . date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time)), 0, 1, 'C');
        $pdf->Ln(10);

        // Summary
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Summary', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(60, 6, 'Total Students: ', 0, 0);
        $pdf->Cell(0, 6, $summary->total_students, 0, 1);
        $pdf->Cell(60, 6, 'Students Attended: ', 0, 0);
        $pdf->Cell(0, 6, $summary->attended_students, 0, 1);
        $pdf->Cell(60, 6, 'Attendance Rate: ', 0, 0);
        $pdf->Cell(0, 6, $summary->attendance_rate . '%', 0, 1);
        $pdf->Ln(5);

        // Attendance Method Breakdown
        $pdf->Cell(60, 6, 'QR Code Scans: ', 0, 0);
        $pdf->Cell(0, 6, $summary->by_method['qr_code'], 0, 1);
        $pdf->Cell(60, 6, 'Code Entries: ', 0, 0);
        $pdf->Cell(0, 6, $summary->by_method['random_code'], 0, 1);
        $pdf->Cell(60, 6, 'Manual Entries: ', 0, 0);
        $pdf->Cell(0, 6, $summary->by_method['nim_input'], 0, 1);
        $pdf->Ln(10);

        // Attendance Records
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Attendance Records', 0, 1);

        // Table Header
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(10, 7, 'No', 1, 0, 'C');
        $pdf->Cell(30, 7, 'NIM', 1, 0, 'C');
        $pdf->Cell(60, 7, 'Name', 1, 0, 'C');
        $pdf->Cell(20, 7, 'Gender', 1, 0, 'C');
        $pdf->Cell(40, 7, 'Time', 1, 0, 'C');
        $pdf->Cell(30, 7, 'Status', 1, 1, 'C');

        // Table Content
        $pdf->SetFont('helvetica', '', 10);
        $i = 1;
        foreach ($attendance_records as $record) {
            // Determine attendance status
            $attendance_time = strtotime($record->attendance_time);
            $start_time = strtotime($session->start_time);
            $end_time = strtotime($session->end_time);
            $grace_period = 15 * 60; // 15 minutes grace period

            if ($attendance_time <= ($start_time + $grace_period)) {
                $status = 'On Time';
            } elseif ($attendance_time <= $end_time) {
                $status = 'Late';
            } else {
                $status = 'After Class';
            }

            // Add row to table
            $pdf->Cell(10, 6, $i, 1, 0, 'C');
            $pdf->Cell(30, 6, $record->nim, 1, 0, 'C');
            $pdf->Cell(60, 6, $record->full_name, 1, 0, 'L');
            $pdf->Cell(20, 6, ucfirst($record->gender), 1, 0, 'C');
            $pdf->Cell(40, 6, date('H:i:s', strtotime($record->attendance_time)), 1, 0, 'C');
            $pdf->Cell(30, 6, $status, 1, 1, 'C');

            $i++;
        }

        // Footer
        $pdf->SetY(-15);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->Cell(0, 10, 'Generated on ' . date('d F Y H:i:s'), 0, 0, 'C');

        // Output PDF
        $pdf->Output('attendance_report_' . $session->session_date . '.pdf', 'D');
    }

    /**
     * Download QR code image
     * 
     * @param int $session_id Session ID
     */
    public function download_qr($session_id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get session details
        $session = $this->Attendance_session_model->get($session_id);

        if (!$session) {
            show_error('Attendance session not found.', 404);
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            show_error('You do not have permission to download QR code for this session.', 403);
        }

        // Get active QR code for session
        $qr_code = $this->Qr_code_model->get_active_for_session($session_id);

        if (!$qr_code) {
            // Generate new QR code
            $qr_code = $this->Qr_code_model->generate_for_session($session_id);

            if (!$qr_code) {
                show_error('Failed to generate QR code for this session.');
            }
        }

        // Create QR code image file
        $qr_image_data = $this->Qrcode_library->generate($qr_code->qr_value, [
            'size' => 500,
            'margin' => 10
        ]);

        // Extract base64 image data
        $image_parts = explode(';base64,', $qr_image_data);
        $image_data = base64_decode($image_parts[1]);

        // Set filename
        $filename = 'qrcode_' . $session->session_date . '_' . str_replace(' ', '_', $session->session_name) . '.png';

        // Set headers for download
        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($image_data));

        // Output image data
        echo $image_data;
    }

    /**
     * Ajax endpoint to get active sessions for a course
     */
    public function get_sessions_for_course()
    {
        if (!$this->input->is_ajax_request()) {
            redirect('teacher/attendance');
        }

        $course_id = $this->input->post('course_id');

        if (!$course_id) {
            echo json_encode([]);
            return;
        }

        // Get sessions for course
        $this->db->select('id, session_name, session_date');
        $this->db->from('attendance_sessions');
        $this->db->where('course_id', $course_id);
        $this->db->where('is_active', 1);
        $this->db->order_by('session_date', 'DESC');
        $this->db->order_by('start_time', 'DESC');
        $query = $this->db->get();
        $sessions = $query->result();

        $session_options = [];

        foreach ($sessions as $session) {
            $session_options[] = [
                'id' => $session->id,
                'text' => $session->session_name . ' (' . date('d M Y', strtotime($session->session_date)) . ')'
            ];
        }

        // Get current active session from schedule
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if ($teacher) {
            $active_session = $this->active_session_service->get_current_active_session($teacher->id);

            if ($active_session && $active_session->course_id == $course_id) {
                // Add a 'selected' flag to the active session
                foreach ($session_options as &$option) {
                    if ($option['id'] == $active_session->id) {
                        $option['selected'] = true;
                        break;
                    }
                }
            }
        }

        echo json_encode($session_options);
    }



    /**
     * Toggle session active status
     * 
     * @param int $session_id Session ID
     */
    public function toggle_session_status($session_id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get session
        $session = $this->Attendance_session_model->get($session_id);

        if (!$session) {
            $this->session->set_flashdata('error', 'Attendance session not found.');
            redirect('teacher/attendance/sessions');
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            $this->session->set_flashdata('error', 'You do not have permission to modify this session.');
            redirect('teacher/attendance/sessions');
        }

        // Toggle status
        $new_status = $session->is_active ? 0 : 1;

        // Update session
        $updated = $this->Attendance_session_model->update($session_id, ['is_active' => $new_status]);

        if ($updated) {
            $status_text = $new_status ? 'activated' : 'deactivated';
            $this->session->set_flashdata('success', 'Attendance session ' . $status_text . ' successfully.');

            // If activated, set this as the active session
            if ($new_status) {
                $this->session->set_userdata('active_session_id', $session_id);
            } else if ($this->session->userdata('active_session_id') == $session_id) {
                // If deactivated and this was the active session, clear it
                $this->session->unset_userdata('active_session_id');
            }

            // Log action
            $this->log_library->info('Teacher ' . $status_text . ' attendance session', [
                'teacher_id' => $teacher->id,
                'session_id' => $session_id
            ]);

            // If enabling a session and it's for current time, notify connected clients
            if ($new_status) {
                $this->socket_io->emit_session_status_changed($session_id, 'activated', 'Session has been activated');
            } else {
                $this->socket_io->emit_session_status_changed($session_id, 'deactivated', 'Session has been deactivated');
            }
        } else {
            $this->session->set_flashdata('error', 'Failed to update attendance session status.');
        }

        // Redirect back
        redirect($this->agent->referrer() ?: 'teacher/attendance/sessions');
    }

    /**
     * Improved function for terminating/deactivating sessions
     */
    public function terminate_session($session_id, $action = 'deactivate')
    {
        // Add error logging
        log_message('debug', "Attempting to {$action} session ID: {$session_id}");

        // Verify session ID
        if (!$session_id) {
            $this->session->set_flashdata('error', 'Session ID is required.');
            redirect('teacher/attendance/sessions');
            return;
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher profile not found.');
            redirect('teacher/dashboard');
            return;
        }

        // Get session with direct query to avoid model issues
        $this->db->select('*');
        $this->db->from('attendance_sessions');
        $this->db->where('id', $session_id);
        $query = $this->db->get();
        $session = $query->row();

        if (!$session) {
            $this->session->set_flashdata('error', 'Attendance session not found.');
            redirect('teacher/attendance/sessions');
            return;
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            $this->session->set_flashdata('error', 'You do not have permission to terminate this session.');
            redirect('teacher/attendance/sessions');
            return;
        }

        // Get course info for the notification
        $course = $this->Course_model->get($session->course_id);
        $course_info = $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course';

        if ($action === 'delete') {
            // First, deactivate all QR codes for this session
            $this->Qr_code_model->deactivate_all_for_session($session_id);

            // Delete the session with direct query
            $this->db->where('id', $session_id);
            $deleted = $this->db->delete('attendance_sessions');

            log_message('debug', "Delete session result: " . ($deleted ? 'Success' : 'Failed') .
                " - Affected rows: " . $this->db->affected_rows());

            if ($deleted && $this->db->affected_rows() > 0) {
                // Emit deletion event
                $this->socket_io->emit_session_status_changed($session_id, 'deleted', 'Session has been deleted');

                // Log
                $this->log_library->info('Teacher deleted attendance session', [
                    'teacher_id' => $teacher->id,
                    'session_id' => $session_id,
                    'session_name' => $session->session_name,
                    'course' => $course_info
                ]);

                $this->session->set_flashdata('success', 'Attendance session deleted successfully.');

                if ($this->session->userdata('active_session_id') == $session_id) {
                    $this->session->unset_userdata('active_session_id');
                }
            } else {
                $this->session->set_flashdata('error', 'Failed to delete attendance session.');
                log_message('error', 'Failed to delete attendance session ID: ' . $session_id);
            }
        } else {
            // Deactivate the session with direct query
            $this->db->where('id', $session_id);
            $updated = $this->db->update('attendance_sessions', ['is_active' => 0]);

            log_message('debug', "Deactivate session result: " . ($updated ? 'Success' : 'Failed') .
                " - Affected rows: " . $this->db->affected_rows());

            // Deactivate QR codes
            $this->Qr_code_model->deactivate_all_for_session($session_id);

            if ($updated && $this->db->affected_rows() > 0) {
                // Emit deactivation event
                $this->socket_io->emit_session_status_changed($session_id, 'deactivated', 'Session has been deactivated');

                // Log
                $this->log_library->info('Teacher deactivated attendance session', [
                    'teacher_id' => $teacher->id,
                    'session_id' => $session_id,
                    'session_name' => $session->session_name,
                    'course' => $course_info
                ]);

                $this->session->set_flashdata('success', 'Attendance session deactivated successfully.');

                if ($this->session->userdata('active_session_id') == $session_id) {
                    $this->session->unset_userdata('active_session_id');
                }
            } else {
                $this->session->set_flashdata('error', 'Failed to deactivate attendance session.');
                log_message('error', 'Failed to deactivate attendance session ID: ' . $session_id);
            }
        }

        // Redirect based on origin
        $redirect_url = $this->input->get('redirect');
        if ($redirect_url && in_array($redirect_url, ['sessions', 'dashboard', 'generate_qr_code'])) {
            redirect('teacher/attendance/' . $redirect_url);
        } else {
            redirect('teacher/attendance/sessions');
        }
    }

    /**
     * Manual attendance entry
     */
    public function manual_entry()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($teacher->id);

        // Prepare course options
        $course_options = ['' => '-- Select Course --'];
        foreach ($assigned_courses as $course) {
            $course_options[$course->course_id] = $course->course_name . ' (' . $course->course_code . ')';
        }

        // Get active sessions for selected course or from current schedule
        $active_sessions = [];
        $selected_course = $this->input->post('course_id') ?: $this->input->get('course_id');

        // First check if we have an active session from schedule
        $active_session = $this->active_session_service->get_current_active_session($teacher->id);

        if ($active_session) {
            // Use this as our primary active session
            $active_sessions[] = $active_session;
            $selected_course = $active_session->course_id;
        }

        // If a specific course is selected, get its active sessions
        if ($selected_course) {
            $course_active_sessions = $this->Attendance_session_model->get_active_by_course($selected_course);

            // Merge sessions, avoiding duplicates
            foreach ($course_active_sessions as $session) {
                $duplicate = false;
                foreach ($active_sessions as $existing) {
                    if ($existing->id == $session->id) {
                        $duplicate = true;
                        break;
                    }
                }

                if (!$duplicate) {
                    $active_sessions[] = $session;
                }
            }
        }

        // Prepare session options
        $session_options = ['' => '-- Select Session --'];
        foreach ($active_sessions as $session) {
            $session_options[$session->id] = $session->session_name . ' (' . date('d M Y', strtotime($session->session_date)) . ')';
        }

        // Handle form submission
        if ($this->input->method() === 'post' && $this->input->post('step') === '2') {
            // Set validation rules
            $this->form_validation->set_rules('session_id', 'Session', 'required|numeric');
            $this->form_validation->set_rules('student_nim', 'Student NIM', 'required|callback_check_student_nim');

            if ($this->form_validation->run() === TRUE) {
                $session_id = $this->input->post('session_id');
                $student_nim = $this->input->post('student_nim');

                // Get student by NIM
                $student = $this->Student_model->get_by_nim($student_nim);

                // Check if student has already attended this session
                if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                    $this->session->set_flashdata('error', 'This student has already attended this session.');
                    redirect('teacher/attendance/manual_entry?course_id=' . $selected_course);
                }

                // Record attendance
                $attendance_data = [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'attendance_method' => 'nim_input',
                    'attendance_time' => date('Y-m-d H:i:s')
                ];

                $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

                if ($record_id) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Attendance recorded successfully for ' . $student->full_name . ' (' . $student->nim . ').');

                    // Log action
                    $this->log_library->info('Teacher recorded manual attendance', [
                        'teacher_id' => $teacher->id,
                        'session_id' => $session_id,
                        'student_id' => $student->id
                    ]);

                    // Emit socket event for real-time updates
                    $this->socket_io->emit_attendance_recorded($session_id, $student->id, 'nim_input');

                    // Redirect to same page to allow more entries
                    redirect('teacher/attendance/manual_entry?course_id=' . $selected_course);
                } else {
                    $this->session->set_flashdata('error', 'Failed to record attendance.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Manual Attendance Entry',
            'teacher' => $teacher,
            'course_options' => $course_options,
            'session_options' => $session_options,
            'selected_course' => $selected_course,
            'active_session' => $active_session
        ];

        // Render view
        $this->render('teacher/attendance/manual_entry', $data);
    }

    /**
     * Check if student NIM exists
     * 
     * @param string $nim Student NIM
     * @return bool True if valid, false otherwise
     */
    public function check_student_nim($nim)
    {
        // Get student by NIM
        $student = $this->Student_model->get_by_nim($nim);

        if (!$student) {
            $this->form_validation->set_message('check_student_nim', 'The Student NIM does not exist.');
            return FALSE;
        }

        return TRUE;
    }

    /**
     * Get recent attendance sessions
     * 
     * @param int $teacher_id Teacher ID
     * @param int $limit Limit
     * @return array Sessions
     */
    private function _get_recent_sessions($teacher_id, $limit = 5)
    {
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code,
            (
                SELECT COUNT(*) FROM attendance_records 
                WHERE attendance_records.session_id = attendance_sessions.id
            ) as attendance_count
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);
        $this->db->order_by('attendance_sessions.session_date', 'DESC');
        $this->db->order_by('attendance_sessions.start_time', 'DESC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Get sessions with details and filters
     * 
     * @param int $teacher_id Teacher ID
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Sessions
     */
    private function _get_sessions_with_details($teacher_id, $filters, $limit, $offset)
    {
        $this->db->select('
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code,
            (
                SELECT COUNT(*) FROM attendance_records 
                WHERE attendance_records.session_id = attendance_sessions.id
            ) as attendance_count
        ');
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);

        // Apply filters
        if (!empty($filters['course_id'])) {
            $this->db->where('attendance_sessions.course_id', $filters['course_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('attendance_sessions.is_active', $filters['is_active']);
        }

        // Order by
        $this->db->order_by('attendance_sessions.session_date', 'DESC');
        $this->db->order_by('attendance_sessions.start_time', 'DESC');

        // Apply limit and offset
        $this->db->limit($limit, $offset);

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Count sessions with filters
     * 
     * @param int $teacher_id Teacher ID
     * @param array $filters Filters
     * @return int Count
     */
    private function _count_sessions($teacher_id, $filters)
    {
        $this->db->from('attendance_sessions');
        $this->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);

        // Apply filters
        if (!empty($filters['course_id'])) {
            $this->db->where('attendance_sessions.course_id', $filters['course_id']);
        }

        if (!empty($filters['date_from'])) {
            $this->db->where('attendance_sessions.session_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('attendance_sessions.session_date <=', $filters['date_to']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('attendance_sessions.is_active', $filters['is_active']);
        }

        return $this->db->count_all_results();
    }

    /**
     * Get attendance records for a session
     * 
     * @param int $session_id Session ID
     * @return array Attendance records
     */
    private function _get_session_attendance_records($session_id)
    {
        $this->db->select('
            attendance_records.*,
            students.nim,
            students.full_name,
            students.gender
        ');
        $this->db->from('attendance_records');
        $this->db->join('students', 'students.id = attendance_records.student_id');
        $this->db->where('attendance_records.session_id', $session_id);
        $this->db->order_by('attendance_records.attendance_time', 'ASC');

        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Generate new QR code for attendance
     */
    public function ajax_generate_qr()
    {
        // Check if request is AJAX
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Unauthorized access.']));
            return;
        }

        // Get session ID from post
        $session_id = $this->input->post('session_id');

        if (!$session_id) {
            // Try to get active session from the schedule
            $active_session = $this->active_session_service->get_current_active_session($teacher->id);

            if ($active_session) {
                $session_id = $active_session->id;

                // Update session data
                $this->session->set_userdata('active_session_id', $session_id);
            } else {
                $this->output->set_status_header(400);
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'No active session found for current schedule.']));
                return;
            }
        }

        // Get session
        $session = $this->Attendance_session_model->get($session_id);

        if (!$session) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session not found.']));
            return;
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'You do not have permission to manage this session.']));
            return;
        }

        // Check if session is active
        if (!$session->is_active) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Session is not active. Please activate it first.'
            ]));
            return;
        }

        // Check if session date is today
        $session_date = new DateTime($session->session_date);
        $today = new DateTime(date('Y-m-d'));

        if ($session_date < $today) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Session is in the past. QR code generation is not available.',
                'session_ended' => true
            ]));
            return;
        }

        if ($session_date > $today) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Session is in the future. QR code generation is not available yet.',
                'session_future' => true
            ]));
            return;
        }

        // Check if session has ended
        $current_time = strtotime(date('H:i:s'));
        $end_time = strtotime($session->end_time);

        if ($current_time > $end_time) {
            // Session has ended, automatically deactivate it
            $this->Attendance_session_model->update($session_id, ['is_active' => 0]);

            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Session has ended. QR code generation is no longer available.',
                'session_ended' => true
            ]));
            return;
        }

        // Check if session has started
        $start_time = strtotime($session->start_time);
        $grace_period = 15 * 60; // 15 minutes before start time

        if ($current_time < ($start_time - $grace_period)) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Session has not started yet. QR codes will be available 15 minutes before the start time.',
                'session_not_started' => true
            ]));
            return;
        }

        // Generate QR code for session
        $qr_code = $this->Qr_code_model->generate_for_session($session_id);

        if (!$qr_code) {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Failed to generate QR code.']));
            return;
        }

        // Generate QR code image
        $qr_image = $this->qrcode_library->generate($qr_code->qr_value);

        // Get course details
        $course = $this->Course_model->get($session->course_id);

        // Return QR code data
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'qr_code' => [
                'id' => $qr_code->id,
                'qr_image' => $qr_image,
                'random_code' => $qr_code->random_code,
                'expires_at' => $qr_code->expires_at,
                'expiry_time' => strtotime($qr_code->expires_at) - time()
            ],
            'session' => [
                'id' => $session->id,
                'name' => $session->session_name,
                'date' => date('d F Y', strtotime($session->session_date)),
                'time' => date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time)),
                'course' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'end_time' => date('H:i', strtotime($session->end_time)),
                'remaining_time' => max(0, $end_time - $current_time)
            ]
        ]));
    }
    /**
     * AJAX endpoint to check teacher schedule for the day
     * Used by SessionScheduleManager
     */
    public function check_teacher_schedule()
    {
        // Check if request is AJAX
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get teacher ID from post or session
        $teacher_id = $this->input->post('teacher_id');
        if (!$teacher_id) {
            $teacher_id = $this->session->userdata('teacher_id');
        }

        if (!$teacher_id) {
            // Return error response if no teacher ID
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Teacher ID is required'
            ]));
            return;
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get($teacher_id);
        if (!$teacher) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Teacher not found'
            ]));
            return;
        }

        // Get current date and time
        $current_date = date('Y-m-d');
        $current_time = date('H:i:s');
        $current_day = strtolower(date('l')); // monday, tuesday, etc.

        // Get active schedules for teacher (already happening)
        $active_schedules = $this->active_session_service->get_active_schedules_for_current_time(
            $teacher_id,
            $current_day,
            $current_time
        );

        // Get upcoming schedules for today
        $upcoming_schedules = $this->active_session_service->get_upcoming_schedules_for_today($teacher_id);

        // Get all sessions for today
        $todays_sessions = $this->active_session_service->get_todays_sessions($teacher_id);

        // Prepare response
        $response = [
            'success' => true,
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->full_name
            ],
            'current_date' => $current_date,
            'current_time' => $current_time,
            'current_day' => $current_day,
            'schedules' => array_merge($active_schedules, $upcoming_schedules),
            'active_schedules' => $active_schedules,
            'upcoming_schedules' => $upcoming_schedules,
            'completed_schedules' => $todays_sessions['past'],
            'active_session' => null,
            'next_schedule' => null
        ];

        // Check if there's an active session
        if (!empty($todays_sessions['active'])) {
            $response['active_session'] = $todays_sessions['active'][0];
        } else if (!empty($active_schedules)) {
            // Get or create active session
            $active_session = $this->active_session_service->get_current_active_session($teacher_id, true);
            if ($active_session) {
                $response['active_session'] = $active_session;
            }
        }

        // Set next schedule
        $next_schedule = $this->active_session_service->get_next_upcoming_schedule($teacher_id);
        if ($next_schedule) {
            $response['next_schedule'] = $next_schedule;
        }

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }
    /**
     * AJAX endpoint to check for active sessions based on schedule
     * Improved for better reliability and feedback
     */
    public function check_active_session()
    {
        log_message('info', "AJAX request to check_active_session");

        // Check if request is AJAX
        if (!$this->input->is_ajax_request()) {
            log_message('error', "Non-AJAX request to check_active_session");
            show_404();
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            log_message('error', "Teacher profile not found for user_id: " . $this->session->userdata('user_id'));
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['success' => false, 'message' => 'Unauthorized access.']));
            return;
        }

        log_message('debug', "Teacher found: ID={$teacher->id}, Name={$teacher->full_name}");

        // Try to get/create active session - force_create=true to ensure inactive sessions get activated
        $active_session = $this->active_session_service->get_current_active_session($teacher->id, true, true);
        log_message('debug', "Result from get_current_active_session: " . ($active_session ? "Found session ID={$active_session->id}" : "No session found"));

        // Prepare response
        $response = [
            'success' => true,
            'has_active_session' => !empty($active_session),
            'current_time' => date('H:i:s')
        ];

        log_message('debug', "Response has_active_session: " . ($response['has_active_session'] ? "true" : "false"));

        if ($active_session) {
            // Update session data
            $this->session->set_userdata('active_session_id', $active_session->id);
            log_message('debug', "Updated session data with active_session_id={$active_session->id}");

            // Get course details
            $course = $this->Course_model->get($active_session->course_id);

            $response['active_session'] = [
                'id' => $active_session->id,
                'name' => $active_session->session_name,
                'course' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'date' => date('d F Y', strtotime($active_session->session_date)),
                'start_time' => date('H:i', strtotime($active_session->start_time)),
                'end_time' => date('H:i', strtotime($active_session->end_time)),
                'remaining_seconds' => max(0, strtotime($active_session->end_time) - time()),
                'newly_created' => isset($active_session->_newly_created) && $active_session->_newly_created,
                'newly_activated' => isset($active_session->_newly_activated) && $active_session->_newly_activated
            ];
        } else {
            log_message('debug', "No active session found, checking for next scheduled session");

            // If no active session, check for next scheduled session
            $next_schedule = $this->active_session_service->get_next_upcoming_schedule($teacher->id);

            if ($next_schedule) {
                log_message('debug', "Found next upcoming schedule ID={$next_schedule->id}");
                $course = $this->Course_model->get($next_schedule->course_id);

                $response['next_schedule'] = [
                    'id' => $next_schedule->id,
                    'course' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                    'start_time' => date('H:i', strtotime($next_schedule->start_time)),
                    'end_time' => date('H:i', strtotime($next_schedule->end_time)),
                    'seconds_until_start' => max(0, strtotime($next_schedule->start_time) - time())
                ];
            } else {
                log_message('debug', "No upcoming schedule found");
            }
        }

        // Return response
        log_message('debug', "Returning JSON response: " . json_encode($response));
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }

    /**
     * Get attendance data for a session
     */
    public function get_attendance_data()
    {
        // Check if request is AJAX
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed.');
        }

        // Initialize response
        $response = [
            'status' => 'error',
            'message' => 'Failed to load attendance data.',
            'attendance' => []
        ];

        // Get session ID from post
        $session_id = $this->input->post('session_id');

        if (!$session_id) {
            // Try to get active session from service
            $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

            if ($teacher) {
                $active_session = $this->active_session_service->get_current_active_session($teacher->id);

                if ($active_session) {
                    $session_id = $active_session->id;
                }
            }

            if (!$session_id) {
                $this->output->set_status_header(400);
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Session ID is required.'
                ]));
                return;
            }
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Teacher profile not found.'
            ]));
            return;
        }

        // Get session
        $session = $this->Attendance_session_model->get($session_id);

        if (!$session) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Session not found.'
            ]));
            return;
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to view this session.'
            ]));
            return;
        }

        // Get course
        $course = $this->Course_model->get($session->course_id);

        if (!$course) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Course not found.'
            ]));
            return;
        }

        // Get all attendance records for this session first
        $this->db->select('attendance_records.*, students.nim, students.full_name');
        $this->db->from('attendance_records');
        $this->db->join('students', 'students.id = attendance_records.student_id');
        $this->db->where('attendance_records.session_id', $session_id);
        $this->db->order_by('attendance_records.attendance_time', 'ASC');
        $attendance_query = $this->db->get();
        $attendance_records = $attendance_query->result();

        // Create a map of student_id to attendance record for quick lookup
        $attendance_map = [];
        $attendance_data = [];

        // First add all students who have already attended
        foreach ($attendance_records as $record) {
            $attendance_map[$record->student_id] = $record;

            // Add this student to the attendance data
            $attendance_data[] = [
                'student_id' => $record->student_id,
                'nim' => $record->nim,
                'full_name' => $record->full_name,
                'attendance_time' => $record->attendance_time,
                'attendance_method' => $record->attendance_method
            ];
        }

        // Get all students in the program (who haven't already been added)
        $this->db->select('students.id as student_id, students.nim, students.full_name');
        $this->db->from('students');
        $this->db->where('students.program_id', $course->program_id);

        // Skip students already in the attendance map
        if (!empty($attendance_map)) {
            $this->db->where_not_in('students.id', array_keys($attendance_map));
        }

        $this->db->order_by('students.nim', 'ASC');
        $students_query = $this->db->get();
        $students = $students_query->result();

        // Add students from the program who haven't attended
        foreach ($students as $student) {
            $attendance_data[] = [
                'student_id' => $student->student_id,
                'nim' => $student->nim,
                'full_name' => $student->full_name,
                'attendance_time' => null,
                'attendance_method' => null
            ];
        }

        // Sort: first show students who attended, sorted by time, then unattended students
        usort($attendance_data, function ($a, $b) {
            // If both have attended or both haven't, sort by time (attended) or NIM (unattended)
            if (($a['attendance_time'] !== null) === ($b['attendance_time'] !== null)) {
                if ($a['attendance_time'] !== null) {
                    return strtotime($a['attendance_time']) - strtotime($b['attendance_time']);
                } else {
                    return strcmp($a['nim'] ?? '', $b['nim'] ?? '');
                }
            }

            // Attended students come first
            return ($a['attendance_time'] === null) ? 1 : -1;
        });

        // Return success response
        $response = [
            'status' => 'success',
            'message' => 'Attendance data loaded successfully.',
            'attendance' => $attendance_data,
            'session' => [
                'id' => $session->id,
                'name' => $session->session_name,
                'date' => date('Y-m-d', strtotime($session->session_date)),
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'course' => [
                    'id' => $course->id,
                    'name' => $course->name,
                    'code' => $course->code
                ]
            ],
            'timestamp' => date('Y-m-d H:i:s'),
            'socket_enabled' => $this->config->item('socket_enabled', 'socket_io')
        ];

        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }

    /**
     * Record manual attendance via AJAX
     * Modified to properly handle formatted NIMs like 21.IT.0001
     */
    public function record_manual_attendance()
    {
        // Check if request is AJAX
        if (!$this->input->is_ajax_request()) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid request method.']));
            return;
        }

        // Get form data
        $session_id = $this->input->post('session_id');
        $student_nim = $this->input->post('student_nim');

        // Validate input
        if (empty($session_id) || empty($student_nim)) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session ID and Student NIM are required.']));
            return;
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Teacher profile not found.']));
            return;
        }

        // Get session
        $session = $this->Attendance_session_model->get($session_id);
        if (!$session) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Attendance session not found.']));
            return;
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'You do not have permission to record attendance for this session.']));
            return;
        }

        // Get student by NIM - this supports the format like 21.IT.0001 now
        $student = $this->Student_model->get_by_nim($student_nim);
        if (!$student) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Student with NIM ' . $student_nim . ' not found.']));
            return;
        }

        // Check if student has already attended
        if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Student has already attended this session.']));
            return;
        }

        // Record attendance
        $attendance_data = [
            'session_id' => $session_id,
            'student_id' => $student->id,
            'attendance_method' => 'nim_input',
            'attendance_time' => date('Y-m-d H:i:s')
        ];

        $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

        if ($record_id) {
            log_message('debug', 'ternyata ada record id nya : ' . $record_id);
            // Emit socket event for real-time updates
            $this->socket_io->emit_attendance_recorded($session_id, $student->id, 'nim_input');

            // Get Course for response
            $course = $this->Course_model->get($session->course_id);

            // Success response
            // In record_manual_attendance:
            // Change the success response to match the structure from submit_qr
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'success',
                'message' => 'Attendance recorded successfully.',
                'student' => [
                    'id' => $student->id,
                    'nim' => $student->nim,
                    'full_name' => $student->full_name
                ],
                'session' => [
                    'id' => $session->id,
                    'name' => $session->session_name,
                    'course' => $course ? $course->name : 'Unknown Course'
                ],
                // Add these critical top-level properties to match the QR response
                'student_id' => $student->id,
                'full_name' => $student->full_name,
                'nim' => $student->nim,
                'timestamp' => date('Y-m-d H:i:s')
            ]));
        } else {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance.']));
        }
    }

    /**
     * Export attendance records to CSV
     * 
     * @param int $session_id Session ID
     */
    public function export_csv($session_id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get session details
        $session = $this->Attendance_session_model->get_session_with_details($session_id);

        if (!$session) {
            show_error('Attendance session not found.', 404);
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            show_error('You do not have permission to export data from this session.', 403);
        }

        // Get attendance records for this session
        $attendance_records = $this->_get_session_attendance_records($session_id);

        // Prepare CSV data
        $csv_data = [];

        // Add header row
        $csv_data[] = ['No', 'NIM', 'Name', 'Time', 'Status', 'Method'];

        // Add records
        $i = 1;
        foreach ($attendance_records as $record) {
            // Determine attendance status
            $attendance_time = strtotime($record->attendance_time);
            $start_time = strtotime($session->start_time);
            $end_time = strtotime($session->end_time);
            $grace_period = 15 * 60; // 15 minutes grace period

            if ($attendance_time <= ($start_time + $grace_period)) {
                $status = 'On Time';
            } elseif ($attendance_time <= $end_time) {
                $status = 'Late';
            } else {
                $status = 'After Class';
            }

            // Format method
            $method = '';
            switch ($record->attendance_method) {
                case 'qr_code':
                    $method = 'QR Code';
                    break;
                case 'random_code':
                    $method = 'Code Entry';
                    break;
                case 'nim_input':
                    $method = 'Manual Entry';
                    break;
                default:
                    $method = ucfirst($record->attendance_method);
                    break;
            }

            // Add record to CSV data
            $csv_data[] = [
                $i,
                $record->nim,
                $record->full_name,
                date('d M Y H:i:s', strtotime($record->attendance_time)),
                $status,
                $method
            ];

            $i++;
        }

        // Set filename
        $filename = 'attendance_' . $session->session_date . '_' . str_replace(' ', '_', $session->session_name) . '.csv';

        // Set headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        // Create a file pointer connected to the output stream
        $output = fopen('php://output', 'w');

        // Output each row of the data
        foreach ($csv_data as $row) {
            fputcsv($output, $row);
        }

        // Close the file pointer
        fclose($output);
        exit;
    }

    /**
     * Export attendance data to PDF
     * 
     * @param int $session_id Session ID
     */
    public function export_pdf($session_id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get session details
        $session = $this->Attendance_session_model->get_session_with_details($session_id);

        if (!$session) {
            show_error('Attendance session not found.', 404);
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            show_error('You do not have permission to export data from this session.', 403);
        }

        // Get attendance records for this session
        $attendance_records = $this->_get_session_attendance_records($session_id);

        // Get summary statistics
        $summary = $this->Attendance_record_model->get_session_summary($session_id);

        // Load PDF library
        $this->load->library('pdf');

        // Initialize PDF document
        $pdf = $this->pdf->load();

        // Set document information
        $pdf->SetAuthor($teacher->full_name);
        $pdf->SetTitle('Attendance Report - ' . $session->session_name);
        $pdf->SetSubject('Attendance Report');

        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Header
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'Attendance Report', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, 'Course: ' . $session->course->name . ' (' . $session->course->code . ')', 0, 1, 'C');
        $pdf->Cell(0, 5, 'Session: ' . $session->session_name, 0, 1, 'C');
        $pdf->Cell(0, 5, 'Date: ' . date('d F Y', strtotime($session->session_date)), 0, 1, 'C');
        $pdf->Cell(0, 5, 'Time: ' . date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time)), 0, 1, 'C');
        $pdf->Ln(10);

        // Summary
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Summary', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(60, 6, 'Total Students: ', 0, 0);
        $pdf->Cell(0, 6, $summary->total_students, 0, 1);
        $pdf->Cell(60, 6, 'Students Attended: ', 0, 0);
        $pdf->Cell(0, 6, $summary->attended_students, 0, 1);
        $pdf->Cell(60, 6, 'Attendance Rate: ', 0, 0);
        $pdf->Cell(0, 6, $summary->attendance_rate . '%', 0, 1);
        $pdf->Ln(5);

        // Attendance Method Breakdown
        $pdf->Cell(60, 6, 'QR Code Scans: ', 0, 0);
        $pdf->Cell(0, 6, $summary->by_method['qr_code'], 0, 1);
        $pdf->Cell(60, 6, 'Code Entries: ', 0, 0);
        $pdf->Cell(0, 6, $summary->by_method['random_code'], 0, 1);
        $pdf->Cell(60, 6, 'Manual Entries: ', 0, 0);
        $pdf->Cell(0, 6, $summary->by_method['nim_input'], 0, 1);
        $pdf->Ln(10);

        // Attendance Records
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Attendance Records', 0, 1);

        // Table Header
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(10, 7, 'No', 1, 0, 'C');
        $pdf->Cell(30, 7, 'NIM', 1, 0, 'C');
        $pdf->Cell(60, 7, 'Name', 1, 0, 'C');
        $pdf->Cell(20, 7, 'Gender', 1, 0, 'C');
        $pdf->Cell(40, 7, 'Time', 1, 0, 'C');
        $pdf->Cell(30, 7, 'Status', 1, 1, 'C');

        // Table Content
        $pdf->SetFont('helvetica', '', 10);
        $i = 1;
        foreach ($attendance_records as $record) {
            // Determine attendance status
            $attendance_time = strtotime($record->attendance_time);
            $start_time = strtotime($session->start_time);
            $end_time = strtotime($session->end_time);
            $grace_period = 15 * 60; // 15 minutes grace period

            if ($attendance_time <= ($start_time + $grace_period)) {
                $status = 'On Time';
            } elseif ($attendance_time <= $end_time) {
                $status = 'Late';
            } else {
                $status = 'After Class';
            }

            // Add row to table
            $pdf->Cell(10, 6, $i, 1, 0, 'C');
            $pdf->Cell(30, 6, $record->nim, 1, 0, 'C');
            $pdf->Cell(60, 6, $record->full_name, 1, 0, 'L');
            $pdf->Cell(20, 6, ucfirst($record->gender), 1, 0, 'C');
            $pdf->Cell(40, 6, date('H:i:s', strtotime($record->attendance_time)), 1, 0, 'C');
            $pdf->Cell(30, 6, $status, 1, 1, 'C');

            $i++;
        }

        // Footer
        $pdf->SetY(-15);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->Cell(0, 10, 'Generated on ' . date('d F Y H:i:s'), 0, 0, 'C');

        // Output PDF
        $pdf->Output('attendance_report_' . $session->session_date . '.pdf', 'D');
    }
}
