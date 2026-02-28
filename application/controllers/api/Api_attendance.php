<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * API Attendance Controller
 * Handles API requests for attendance functionality
 */
class Api_attendance extends CI_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load required models
        $this->load->model([
            'Teacher_model',
            'Course_model',
            'Teacher_course_model',
            'Course_schedule_model',
            'Attendance_record_model',
            'Qr_code_model',
            'Student_model'
        ]);

        // Load required libraries
        $this->load->library([
            'form_validation',
            'Qrcode_library',
            'Socket_io'
        ]);

        // Check AJAX request
        if (!$this->input->is_ajax_request()) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Invalid request method'
            ]));
            return;
        }
    }
    public function check_teacher_schedule()
    {
        // Get teacher ID from post or session
        $teacher_id = $this->input->post('teacher_id');
        if (!$teacher_id) {
            $teacher_id = $this->session->userdata('teacher_id');
        }

        if (!$teacher_id) {
            // Try to get from user ID in session
            $user_id = $this->session->userdata('user_id');
            if ($user_id) {
                $teacher = $this->Teacher_model->get_by_user_id($user_id);
                if ($teacher) {
                    $teacher_id = $teacher->id;
                }
            }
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
        $active_schedules = $this->Course_schedule_model->get_active_schedules_for_teacher($teacher_id, $current_day, $current_time);

        // Get upcoming schedules for today
        $upcoming_schedules = $this->Course_schedule_model->get_upcoming_schedules_for_teacher($teacher_id, $current_day, $current_time);

        // Get completed schedules for today
        $completed_schedules = $this->Course_schedule_model->get_completed_schedules_for_teacher($teacher_id, $current_day, $current_time);

        // Prepare response
        $response = [
            'success' => true,
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->full_name,
                'nig' => $teacher->nig
            ],
            'current_date' => $current_date,
            'current_time' => $current_time,
            'current_day' => $current_day,
            'schedules' => array_merge($active_schedules, $upcoming_schedules), // Ini tetap menggunakan array_merge
            'active_schedules' => $active_schedules,
            'upcoming_schedules' => $upcoming_schedules,
            'completed_schedules' => $completed_schedules,
            'next_schedule' => null
        ];

        // Set next schedule
        if (!empty($upcoming_schedules)) {
            $response['next_schedule'] = $upcoming_schedules[0];
        } else {
            $response['next_schedule'] = null; // Secara eksplisit menetapkan null jika tidak ada jadwal mendatang
        }

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }

    /**
     * Generate QR code for attendance
     */
    public function generate_qr_code()
    {
        // Get teacher details from session
        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'User not authenticated'
            ]));
            return;
        }

        $teacher = $this->Teacher_model->get_by_user_id($user_id);
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Teacher profile not found'
            ]));
            return;
        }

        // Get schedule ID from post
        $schedule_id = $this->input->post('schedule_id');

        if (!$schedule_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule ID is required'
            ]));
            return;
        }

        // Get schedule details
        $schedule = $this->Course_schedule_model->get($schedule_id);
        if (!$schedule) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule not found'
            ]));
            return;
        }

        // Check if schedule belongs to this teacher
        if ($schedule->teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to manage this schedule'
            ]));
            return;
        }

        // Check if schedule is active
        if (!$schedule->is_active) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule is not active'
            ]));
            return;
        }

        // Check if schedule day matches current day
        $schedule_day = $schedule->day_of_week;
        $current_day = strtolower(date('l'));

        if ($schedule_day != $current_day) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule is not for today. QR code generation is only available on ' . ucfirst($schedule_day) . '.',
                'schedule_invalid_day' => true
            ]));
            return;
        }

        // Check if schedule has ended based on end time
        $current_time = strtotime(date('H:i:s'));
        $end_time = strtotime($schedule->end_time);

        if ($current_time > $end_time) {
            // Schedule has ended
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule has ended. QR code generation is no longer available.',
                'schedule_ended' => true
            ]));
            return;
        }

        // Check if schedule has started (with grace period)
        $start_time = strtotime($schedule->start_time);
        $grace_period = 15 * 60; // 15 minutes before start time

        if ($current_time < ($start_time - $grace_period)) {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule has not started yet. QR codes will be available 15 minutes before the start time.',
                'schedule_not_started' => true
            ]));
            return;
        }

        // Generate QR code for schedule
        $qr_code = $this->Qr_code_model->generate_for_schedule($schedule_id);

        if (!$qr_code) {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Failed to generate QR code'
            ]));
            return;
        }

        // Generate QR code image
        $qr_image = $this->qrcode_library->generate($qr_code->qr_value);

        // Get course details
        $course = $this->Course_model->get($schedule->course_id);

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
            'schedule' => [
                'id' => $schedule->id,
                'name' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'date' => date('d F Y'),
                'time' => date('H:i', strtotime($schedule->start_time)) . ' - ' . date('H:i', strtotime($schedule->end_time)),
                'course' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'end_time' => date('H:i', strtotime($schedule->end_time)),
                'remaining_time' => max(0, $end_time - $current_time)
            ]
        ]));
    }

    /**
     * Get attendance data for a schedule
     */
    public function get_attendance_data()
    {
        // Get teacher details
        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'User not authenticated'
            ]));
            return;
        }

        $teacher = $this->Teacher_model->get_by_user_id($user_id);
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Teacher profile not found'
            ]));
            return;
        }

        // Get schedule ID from post
        $schedule_id = $this->input->post('schedule_id');

        if (!$schedule_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule ID is required'
            ]));
            return;
        }

        // Get schedule
        $schedule = $this->Course_schedule_model->get($schedule_id);
        if (!$schedule) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule not found'
            ]));
            return;
        }

        // Check if schedule belongs to this teacher
        if ($schedule->teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to view this schedule'
            ]));
            return;
        }

        // Get course details
        $course = $this->Course_model->get($schedule->course_id);
        if (!$course) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Course not found'
            ]));
            return;
        }

        // Get all attendance records for this schedule
        $this->db->select('attendance_records.*, students.nim, students.full_name');
        $this->db->from('attendance_records');
        $this->db->join('students', 'students.id = attendance_records.student_id');
        $this->db->where('attendance_records.schedule_id', $schedule_id);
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

        // Return success response
        $response = [
            'status' => 'success',
            'message' => 'Attendance data loaded successfully',
            'attendance' => $attendance_data,
            'schedule' => [
                'id' => $schedule->id,
                'name' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'date' => date('Y-m-d'),
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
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

    public function check_student_schedule()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Authentication failed. Please log in again.']));
        }

        $student = $this->Student_model->get_by_user_id($user_id);
        if (!$student) {
            return $this->output->set_status_header(404)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Student profile not found.']));
        }

        $current_day = strtolower(date('l'));
        $current_time = date('H:i:s');

        $active_schedules = $this->Course_schedule_model->get_active_schedules_for_student($student->id, $current_day, $current_time);

        if (!empty($active_schedules)) {
            // Ada jadwal aktif sekarang
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'success',
                'has_active_schedule' => true,
                'active_schedule' => $active_schedules[0]
            ]));
        } else {
            // Tidak ada jadwal aktif, cari jadwal berikutnya hari ini
            $upcoming_schedules = $this->Course_schedule_model->get_upcoming_schedules_for_student($student->id, $current_day, $current_time, 1);
            if (!empty($upcoming_schedules)) {
                $next = $upcoming_schedules[0];
                $message = "No active class right now. Your next class is '{$next->course_name}' at " . date('H:i', strtotime($next->start_time)) . ".";
                return $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'info',
                    'has_active_schedule' => false,
                    'message' => $message,
                    'next_schedule' => $next
                ]));
            } else {
                // Tidak ada jadwal aktif dan tidak ada jadwal lagi hari ini
                return $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'info',
                    'has_active_schedule' => false,
                    'message' => 'You have no more classes scheduled for today.',
                    'next_schedule' => null
                ]));
            }
        }
    }
    private function _handle_successful_attendance($student_id, $schedule_id, $attendance_method)
    {
        // 1. Ambil data lengkap mahasiswa (termasuk email) dan jadwal
        $student  = $this->Student_model->get_student_with_user_details($student_id);
        $schedule = $this->Course_schedule_model->get($schedule_id);
        $course   = $this->Course_model->get($schedule->course_id);

        if (!$student || !$schedule) {
            return $this->output->set_status_header(500)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Failed to retrieve final details.']));
        }

        // 2. Siapkan payload yang konsisten untuk Socket.IO (untuk notifikasi email)
        $socket_payload = [
            'schedule_id'       => (string) $schedule_id,
            'student_id'        => (int) $student_id,
            'nim'               => $student->nim,
            'full_name'         => $student->full_name,
            'email'             => $student->email,
            'attendance_method' => $attendance_method,
            'attendance_time'   => date('Y-m-d H:i:s'),
            'timestamp'         => date('Y-m-d H:i:s')
        ];

        // 3. Emit event ke server Node.js
        $this->socket_io->emit('attendance-recorded', $socket_payload);

        // 4. [DIMODIFIKASI] Siapkan response JSON untuk dikirim kembali ke frontend sesuai format yang diminta
        $response_data = [
            'status'      => 'success',
            'message'     => 'Attendance recorded successfully',
            'student_id'  => (string) $student->id,
            'full_name'   => $student->full_name,
            'email'       => $student->email,
            'nim'         => $student->nim,
            'schedule'    => [
                'id'     => (string) $schedule->id,
                'name'   => strtolower($schedule->day_of_week) . ' - ' . date('H:i', strtotime($schedule->start_time)),
                'course' => $course ? $course->name : 'Unknown Course',
                'date'   => date('d F Y'),
                'time'   => date('H:i', strtotime($schedule->start_time)) . ' - ' . date('H:i', strtotime($schedule->end_time))
            ]
        ];
        log_message("DEBUG","DATA YANG DIKIRIM KE FRONTEND" . print_r($response_data, true));
        // 5. Kirim response
        return $this->output->set_content_type('application/json')->set_output(json_encode($response_data));
    }
    
    public function submit_qr()
    {
        $this->load->library('session');
        $qr_data = $this->input->post('qr_data');

        if (!$qr_data) {
            return $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'QR data is required']));
        }

        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'User not authenticated. Please log in again.']));
        }

        $student = $this->Student_model->get_by_user_id($user_id);
        if (!$student) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Student profile not found for this user.']));
        }
        $student_id = $student->id;

        // 1. Verifikasi QR code dulu untuk mendapatkan schedule_id
        $qr_result = $this->Qr_code_model->verify_qr_value($qr_data);
        if (!$qr_result) {
            return $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Invalid or expired QR code.']));
        }

        $schedule_id = $qr_result['schedule_id'];

        // 2. Cek apakah mahasiswa terdaftar di mata kuliah ini
        if (!$this->Attendance_record_model->is_student_enrolled($student_id, $schedule_id)) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'You are not enrolled in this course schedule.']));
        }

        // 3. Cek apakah sudah pernah absen (setelah memastikan QR valid dan student enrolled)
        if ($this->Attendance_record_model->has_attended($schedule_id, $student_id)) {
            return $this->output->set_status_header(200)->set_content_type('application/json')->set_output(json_encode(['status' => 'warning', 'message' => 'You have already recorded attendance for this schedule.']));
        }

        // 4. Jika semua lolos, baru rekam absensi
        $attendance_data = [
            'schedule_id' => $schedule_id,
            'student_id' => $student_id,
            'qr_code_id' => $qr_result['qr_code_id'],
            'attendance_method' => 'qr_code',
            'attendance_time' => date('Y-m-d H:i:s')
        ];

        $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

        if ($record_id) {
            return $this->_handle_successful_attendance($student_id, $schedule_id, 'qr_code');
        } else {
            return $this->output->set_status_header(500)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance. Please try again.']));
        }
    }

    public function submit_code()
    {
        $this->load->library('session');
        $schedule_id = $this->input->post('schedule_id');
        $random_code = $this->input->post('attendance_code');

        if (!$schedule_id || !$random_code) {
            return $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Schedule ID and attendance code are required.']));
        }

        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'User not authenticated. Please log in again.']));
        }

        $student = $this->Student_model->get_by_user_id($user_id);
        if (!$student) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Student profile not found for this user.']));
        }
        $student_id = $student->id;

        // 1. Cek apakah mahasiswa terdaftar di mata kuliah ini
        if (!$this->Attendance_record_model->is_student_enrolled($student_id, $schedule_id)) {
            return $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'You are not enrolled in this course schedule.']));
        }

        // 2. Verifikasi kode attendance
        $qr_code_record = $this->Qr_code_model->verify_random_code($random_code, $schedule_id);
        if (!$qr_code_record) {
            return $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Invalid or expired attendance code.']));
        }

        // 3. Cek apakah sudah pernah absen (setelah memastikan kode valid dan student enrolled)
        if ($this->Attendance_record_model->has_attended($schedule_id, $student_id)) {
            return $this->output->set_status_header(200)->set_content_type('application/json')->set_output(json_encode(['status' => 'warning', 'message' => 'You have already recorded attendance for this schedule.']));
        }

        // 4. Jika semua lolos, baru rekam absensi
        $attendance_data = [
            'schedule_id' => $schedule_id,
            'student_id' => $student_id,
            'qr_code_id' => $qr_code_record->id,
            'attendance_method' => 'random_code',
            'attendance_time' => date('Y-m-d H:i:s')
        ];

        $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

        if ($record_id) {
            return $this->_handle_successful_attendance($student_id, $schedule_id, 'random_code');
        } else {
            return $this->output->set_status_header(500)->set_content_type('application/json')->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance. Please try again.']));
        }
    }

    public function record_manual_attendance()
    {
        // Get teacher details
        $user_id = $this->session->userdata('user_id');

        if (!$user_id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'User not authenticated'
            ]));
            return;
        }

        $teacher = $this->Teacher_model->get_by_user_id($user_id);
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Teacher profile not found'
            ]));
            return;
        }

        // Get form data
        $schedule_id = $this->input->post('schedule_id');
        $student_nim = $this->input->post('student_nim');

        // Validate input
        if (empty($schedule_id) || empty($student_nim)) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule ID and Student NIM are required'
            ]));
            return;
        }

        // Get schedule
        $schedule = $this->Course_schedule_model->get($schedule_id);
        if (!$schedule) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Schedule not found'
            ]));
            return;
        }

        // Check if schedule belongs to this teacher
        if ($schedule->teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'You do not have permission to record attendance for this schedule'
            ]));
            return;
        }

        // Get student by NIM
        $student = $this->Student_model->get_by_nim($student_nim);
        if (!$student) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Student with NIM ' . $student_nim . ' not found'
            ]));
            return;
        }

        // Check if student has already attended
        if ($this->Attendance_record_model->has_attended($schedule_id, $student->id)) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Student has already attended this schedule'
            ]));
            return;
        }

        // Record attendance
        $attendance_data = [
            'schedule_id' => $schedule_id,
            'student_id' => $student->id,
            'attendance_method' => 'nim_input',
            'attendance_time' => date('Y-m-d H:i:s')
        ];

        $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

        if ($record_id) {
            return $this->_handle_successful_attendance($student->id, $schedule_id, 'nim_input');
        } else {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Failed to record attendance'
            ]));
        }
    }

    public function get_weekly_schedule()
    {
        // Get teacher ID from post or session
        $teacher_id = $this->input->post('teacher_id');
        if (!$teacher_id) {
            $teacher_id = $this->session->userdata('teacher_id');
        }

        if (!$teacher_id) {
            // Try to get from user ID in session
            $user_id = $this->session->userdata('user_id');
            if ($user_id) {
                $teacher = $this->Teacher_model->get_by_user_id($user_id);
                if ($teacher) {
                    $teacher_id = $teacher->id;
                }
            }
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

        // Get all schedules for this teacher across the week
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $weekly_schedules = [];

        foreach ($days as $day) {
            // Get schedules for this day
            $schedules = $this->Course_schedule_model->get_schedules_for_teacher_by_day($teacher_id, $day);

            // Add attendance count to each schedule if it's the current day
            if ($day == $current_day) {
                foreach ($schedules as &$schedule) {
                    // Get attendance count if schedule has ended
                    $end_time = strtotime($schedule->end_time);
                    $current_time_stamp = strtotime($current_time);

                    if ($current_time_stamp > $end_time) {
                        $attendance_count = $this->Attendance_record_model->get_attendance_count($schedule->id);
                        $schedule->attendance_count = $attendance_count;
                    } else {
                        $schedule->attendance_count = 0;
                    }
                }
                unset($schedule); // Unset reference after foreach
            }

            // Add to weekly schedules
            $weekly_schedules[$day] = $schedules;
        }

        // Prepare response
        $response = [
            'success' => true,
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->full_name,
                'nig' => $teacher->nig
            ],
            'current_date' => $current_date,
            'current_time' => $current_time,
            'current_day' => $current_day,
            'weekly_schedules' => $weekly_schedules
        ];

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }

    /**
     * Check if there's an active schedule for the teacher
     */
    public function check_active_schedule()
    {
        // Get user ID from session
        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'User not authenticated'
            ]));
            return;
        }

        // Get teacher from user ID
        $teacher = $this->Teacher_model->get_by_user_id($user_id);
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Teacher profile not found'
            ]));
            return;
        }

        // Get current time and day
        $current_time = date('H:i:s');
        $current_day = strtolower(date('l'));

        // Get active schedules for teacher
        $active_schedules = $this->Course_schedule_model->get_active_schedules_for_teacher(
            $teacher->id,
            $current_day,
            $current_time
        );

        // Get next upcoming schedule if no active schedule
        $next_schedule = null;
        if (empty($active_schedules)) {
            $upcoming_schedules = $this->Course_schedule_model->get_upcoming_schedules_for_teacher(
                $teacher->id,
                $current_day,
                $current_time,
                1
            );
            if (!empty($upcoming_schedules)) {
                $next_schedule = $upcoming_schedules[0];
            }
        }

        // Prepare response
        $response = [
            'success' => true,
            'has_active_schedule' => !empty($active_schedules),
            'current_time' => date('H:i:s')
        ];

        if (!empty($active_schedules)) {
            $active_schedule = $active_schedules[0];
            // Get course details
            $course = $this->Course_model->get($active_schedule->course_id);

            $response['active_schedule'] = [
                'id' => $active_schedule->id,
                'name' => $active_schedule->course_name . ' - ' . ucfirst($active_schedule->day_of_week),
                'course' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'course_id' => $active_schedule->course_id,
                'course_name' => $course ? $course->name : 'Unknown Course',
                'course_code' => $course ? $course->code : '',
                'date' => date('d F Y'),
                'session_date' => date('Y-m-d'),
                'start_time' => $active_schedule->start_time,
                'end_time' => $active_schedule->end_time,
                'room' => $active_schedule->room,
                'building' => $active_schedule->building,
                'remaining_seconds' => max(0, strtotime($active_schedule->end_time) - time()),
                'newly_activated' => false
            ];
        } else if ($next_schedule) {
            // If no active schedule, provide info about next schedule
            $course = $this->Course_model->get($next_schedule->course_id);

            $response['next_schedule'] = [
                'id' => $next_schedule->id,
                'course_id' => $next_schedule->course_id,
                'course' => $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course',
                'course_name' => $course ? $course->name : 'Unknown Course',
                'course_code' => $course ? $course->code : '',
                'start_time' => $next_schedule->start_time,
                'end_time' => $next_schedule->end_time,
                'room' => $next_schedule->room,
                'building' => $next_schedule->building,
                'seconds_until_start' => max(0, strtotime($next_schedule->start_time) - time())
            ];
        }

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode($response));
    }

    /**
     * Activate a schedule
     */
    public function activate_schedule()
    {
        // Get teacher details
        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'User not authenticated'
            ]));
            return;
        }

        $teacher = $this->Teacher_model->get_by_user_id($user_id);
        if (!$teacher) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Teacher profile not found'
            ]));
            return;
        }

        // Get schedule ID from post
        $schedule_id = $this->input->post('schedule_id');

        if (!$schedule_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Schedule ID is required'
            ]));
            return;
        }

        // Get schedule details
        $schedule = $this->Course_schedule_model->get($schedule_id);
        if (!$schedule) {
            $this->output->set_status_header(404);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Schedule not found'
            ]));
            return;
        }

        // Check if schedule belongs to this teacher
        if ($schedule->teacher_id != $teacher->id) {
            $this->output->set_status_header(403);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'You do not have permission to manage this schedule'
            ]));
            return;
        }

        // Force activate the schedule by updating the is_active flag
        $activated = $this->Course_schedule_model->activate_schedule($schedule_id);

        if ($activated) {
            // Emit socket event if available
            if (method_exists($this->socket_io, 'emit_schedule_activated')) {
                $this->socket_io->emit_schedule_activated($schedule_id);
            }

            // Return success
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => true,
                'message' => 'Schedule activated successfully'
            ]));
        } else {
            $this->output->set_status_header(500);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'success' => false,
                'message' => 'Failed to activate schedule'
            ]));
        }
    }
}
