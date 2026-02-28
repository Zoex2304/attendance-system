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

    public function submit_qr()
    {
        $qr_data = $this->input->post('qr_data');

        if (!$qr_data) {
            return $this->output
                ->set_status_header(400)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'QR data is required'
                ]));
        }

        $student_id = $this->session->userdata('student_id');
        $user_id = $this->session->userdata('user_id');

        if (!$student_id && $user_id) {
            $student = $this->Student_model->get_by_user_id($user_id);
            if ($student) {
                $student_id = $student->id;
            }
        }

        if (!$student_id) {
            return $this->output
                ->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Student not authenticated'
                ]));
        }

        $qr_result = $this->Qr_code_model->verify_qr_value($qr_data);

        if (!$qr_result) {
            return $this->output
                ->set_status_header(400)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Invalid or expired QR code'
                ]));
        }

        $qr_code = $this->Qr_code_model->get($qr_result['qr_code_id']);
        if (!$qr_code || strtotime($qr_code->expires_at) < time()) {
            return $this->output
                ->set_status_header(400)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'QR code has expired'
                ]));
        }

        $student = $this->Student_model->get($student_id);
        if (!$student) {
            return $this->output
                ->set_status_header(404)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Student not found'
                ]));
        }

        // Duplikasi dicegah di level aplikasi dan DB
        if ($this->Attendance_record_model->has_attended($qr_result['schedule_id'], $student_id)) {
            return $this->output
                ->set_status_header(200)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'warning',
                    'message' => 'You have already recorded attendance for this schedule'
                ]));
        }

        $attendance_data = [
            'schedule_id' => $qr_result['schedule_id'],
            'student_id' => $student_id,
            'qr_code_id' => $qr_result['qr_code_id'],
            'attendance_method' => 'qr_code',
            'attendance_time' => date('Y-m-d H:i:s')
        ];

        $record_id = $this->Attendance_record_model->record_attendance($attendance_data);

        if ($record_id) {
            $schedule = $this->Course_schedule_model->get($qr_result['schedule_id']);
            $course = $this->Course_model->get($schedule->course_id);

            $this->socket_io->emit_attendance_recorded($schedule->id, $student_id, 'qr_code');

            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Attendance recorded successfully',
                    'student_id' => $student_id,
                    'nim' => $student->nim,
                    'full_name' => $student->full_name,
                    'schedule' => [
                        'id' => $schedule->id,
                        'name' => $schedule->day_of_week . ' - ' . date('H:i', strtotime($schedule->start_time)),
                        'course' => $course ? $course->name : 'Unknown Course',
                        'date' => date('d F Y'),
                        'time' => date('H:i', strtotime($schedule->start_time)) . ' - ' . date('H:i', strtotime($schedule->end_time))
                    ]
                ]));
        } else {
            return $this->output
                ->set_status_header(500)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Failed to record attendance or attendance already exists'
                ]));
        }
    }


    /**
     * Record manual attendance
     */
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
            // Emit socket event for real-time updates
            $this->socket_io->emit_attendance_recorded($schedule_id, $student->id, 'nim_input');

            // Get Course for response
            $course = $this->Course_model->get($schedule->course_id);

            // Success response
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'success',
                'message' => 'Attendance recorded successfully',
                'student' => [
                    'id' => $student->id,
                    'nim' => $student->nim,
                    'full_name' => $student->full_name
                ],
                'schedule' => [
                    'id' => $schedule->id,
                    'name' => $course ? $course->name : 'Unknown Course',
                    'course' => $course ? $course->name : 'Unknown Course'
                ],
                // Add these critical top-level properties to match the QR response
                'student_id' => $student->id,
                'full_name' => $student->full_name,
                'nim' => $student->nim,
                'schedule_id' => $schedule->id,
                'attendance_method' => 'nim_input',
                'attendance_time' => date('Y-m-d H:i:s'),
                'timestamp' => date('Y-m-d H:i:s')
            ]));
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
