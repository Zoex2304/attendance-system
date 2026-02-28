<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Course Controller
 * Handles course-related functionality for teachers
 */
class Course extends Teacher_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Course_model',
            'Course_schedule_model',
            'Course_enrolment_model',
            'Teacher_model',
            'Attendance_record_model'
        ]);
    }

    /**
     * Course list
     */
    public function index()
    {
        // Get current academic year and semester
        $current_year = $this->_get_current_academic_year();
        $current_semester = $this->_get_current_semester();

        // Get teacher ID
        $teacher_id = $this->user->teacher->id;

        // Get courses for teacher with stats
        $courses = $this->Teacher_model->get_courses_with_stats(
            $teacher_id,
            [
                'academic_year' => $current_year,
                'semester' => $current_semester,
                'is_active' => 1
            ]
        );

        // Set view data
        $data = [
            'title' => 'My Courses',
            'courses' => $courses,
            'current_year' => $current_year,
            'current_semester' => $current_semester
        ];

        // Render view
        $this->render('teacher/course/index', $data);
    }

    /**
     * View course details
     * 
     * @param int $course_id Course ID
     */
    public function view($course_id)
    {
        // Get current academic year and semester
        $current_year = $this->_get_current_academic_year();
        $current_semester = $this->_get_current_semester();

        // Verify teacher is assigned to this course
        $this->db->where('course_id', $course_id);
        $this->db->where('teacher_id', $this->user->teacher->id);
        $this->db->where('academic_year', $current_year);
        $this->db->where('semester', $current_semester);
        $this->db->where('is_active', 1);
        $schedule = $this->db->get('course_schedules')->row();

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Course not found or you are not assigned to it.');
            redirect('teacher/course');
        }

        // Get course details
        $course = $this->Course_model->get($course_id, ['with' => ['program', 'credit_definition']]);

        // Get course schedules
        $schedules = $this->Course_schedule_model->get_teacher_schedules(
            $this->user->teacher->id,
            [
                'course_id' => $course_id,
                'academic_year' => $current_year,
                'semester' => $current_semester,
                'is_active' => 1
            ]
        );

        // Get enrolled students
        $enrolled_students = $this->db->select('
            students.*,
            users.email,
            users.username,
            programs.name as program_name
        ')
            ->from('course_enrolments')
            ->join('students', 'students.id = course_enrolments.student_id')
            ->join('users', 'users.id = students.user_id')
            ->join('programs', 'programs.id = students.program_id')
            ->where([
                'course_enrolments.course_id' => $course_id,
                'course_enrolments.academic_year' => $current_year,
                'course_enrolments.semester' => $current_semester,
                'course_enrolments.status' => 'active',
                'course_enrolments.is_approved' => 1
            ])
            ->order_by('students.full_name', 'ASC')
            ->get()
            ->result();

        // Get attendance summary for each student
        $attendance_summary = [];
        foreach ($enrolled_students as $student) {
            // Get the student's attendance records for this course
            $this->db->select('
                attendance_records.id,
                attendance_records.schedule_id,
                attendance_records.status,
                attendance_records.attendance_time
            ');
            $this->db->from('attendance_records');
            $this->db->join('course_schedules', 'course_schedules.id = attendance_records.schedule_id');
            $this->db->where('attendance_records.student_id', $student->id);
            $this->db->where('course_schedules.course_id', $course_id);
            $this->db->where('course_schedules.academic_year', $current_year);
            $this->db->where('course_schedules.semester', $current_semester);
            $records = $this->db->get()->result();

            // Calculate summary
            $summary = [
                'total' => count($records),
                'present' => 0,
                'late' => 0,
                'absent' => 0,
                'excused' => 0
            ];

            foreach ($records as $record) {
                if (isset($summary[$record->status])) {
                    $summary[$record->status]++;
                }
            }

            // Calculate attendance percentage
            $total_classes = count($schedules); // Total possible attendance
            $present_count = $summary['present'] + $summary['late'];
            $attendance_percentage = $total_classes > 0 ? round(($present_count / $total_classes) * 100) : 0;

            $summary['percentage'] = $attendance_percentage;
            $attendance_summary[$student->id] = $summary;
        }

        // Set view data
        $data = [
            'title' => 'Course: ' . $course->name,
            'course' => $course,
            'schedules' => $schedules,
            'enrolled_students' => $enrolled_students,
            'attendance_summary' => $attendance_summary,
            'current_year' => $current_year,
            'current_semester' => $current_semester
        ];

        // Render view
        $this->render('teacher/course/view', $data);
    }

    /**
     * View student attendance details
     * 
     * @param int $course_id Course ID
     * @param int $student_id Student ID
     */
    public function student_attendance($course_id, $student_id)
    {
        // Get current academic year and semester
        $current_year = $this->_get_current_academic_year();
        $current_semester = $this->_get_current_semester();

        // Verify teacher is assigned to this course
        $this->db->where('course_id', $course_id);
        $this->db->where('teacher_id', $this->user->teacher->id);
        $this->db->where('academic_year', $current_year);
        $this->db->where('semester', $current_semester);
        $this->db->where('is_active', 1);
        $schedule = $this->db->get('course_schedules')->row();

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Course not found or you are not assigned to it.');
            redirect('teacher/course');
        }

        // Get course details
        $course = $this->Course_model->get($course_id);

        // Get student details
        $student = $this->db->select('
            students.*,
            users.email,
            users.username,
            programs.name as program_name
        ')
            ->from('students')
            ->join('users', 'users.id = students.user_id')
            ->join('programs', 'programs.id = students.program_id')
            ->where('students.id', $student_id)
            ->get()
            ->row();

        if (!$student) {
            $this->session->set_flashdata('error', 'Student not found.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Verify student is enrolled in this course
        $is_enrolled = $this->Course_enrolment_model->is_enrolled(
            $student_id,
            $course_id,
            $current_year,
            $current_semester,
            true,
            true
        );

        if (!$is_enrolled) {
            $this->session->set_flashdata('error', 'Student is not enrolled in this course.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Get course schedules with attendance status
        $this->db->select('
            course_schedules.*,
            attendance_records.id as attendance_id,
            attendance_records.status,
            attendance_records.attendance_time,
            attendance_records.attendance_method,
            attendance_records.remarks
        ');
        $this->db->from('course_schedules');
        $this->db->where('course_schedules.course_id', $course_id);
        $this->db->where('course_schedules.academic_year', $current_year);
        $this->db->where('course_schedules.semester', $current_semester);
        $this->db->where('course_schedules.is_active', 1);
        $this->db->order_by('FIELD(course_schedules.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        // Join with attendance records as a left join
        $this->db->join('attendance_records', 'attendance_records.schedule_id = course_schedules.id AND attendance_records.student_id = ' . $student_id, 'left');

        $schedules_with_attendance = $this->db->get()->result();

        // Set view data
        $data = [
            'title' => 'Student Attendance Details',
            'course' => $course,
            'student' => $student,
            'schedules' => $schedules_with_attendance,
            'current_year' => $current_year,
            'current_semester' => $current_semester
        ];

        // Render view
        $this->render('teacher/course/student_attendance', $data);
    }

    /**
     * Update student attendance
     * 
     * @param int $course_id Course ID
     * @param int $student_id Student ID
     * @param int $schedule_id Schedule ID
     */
    public function update_attendance($course_id, $student_id, $schedule_id)
    {
        // Get current academic year and semester
        $current_year = $this->_get_current_academic_year();
        $current_semester = $this->_get_current_semester();

        // Verify teacher is assigned to this course and schedule
        $this->db->where('id', $schedule_id);
        $this->db->where('course_id', $course_id);
        $this->db->where('teacher_id', $this->user->teacher->id);
        $schedule = $this->db->get('course_schedules')->row();

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found or you are not assigned to it.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Check if student is enrolled in this course
        $is_enrolled = $this->Course_enrolment_model->is_enrolled(
            $student_id,
            $course_id,
            $schedule->academic_year,
            $schedule->semester,
            true,
            true
        );

        if (!$is_enrolled) {
            $this->session->set_flashdata('error', 'Student is not enrolled in this course.');
            redirect('teacher/course/student_attendance/' . $course_id . '/' . $student_id);
        }

        // Get current attendance record if exists
        $this->db->where('schedule_id', $schedule_id);
        $this->db->where('student_id', $student_id);
        $attendance = $this->db->get('attendance_records')->row();

        // Handle form submission
        if ($this->input->method() === 'post') {
            $status = $this->input->post('status');
            $remarks = $this->input->post('remarks');

            // Validate status
            if (!in_array($status, ['present', 'late', 'absent', 'excused'])) {
                $this->session->set_flashdata('error', 'Invalid attendance status.');
                redirect('teacher/course/update_attendance/' . $course_id . '/' . $student_id . '/' . $schedule_id);
            }

            if ($attendance) {
                // Update existing record
                $this->db->where('id', $attendance->id);
                $this->db->update('attendance_records', [
                    'status' => $status,
                    'remarks' => $remarks,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

                // Log history
                $this->load->model('Attendance_history_model');
                $this->Attendance_history_model->log_history([
                    'student_id' => $student_id,
                    'schedule_id' => $schedule_id,
                    'attendance_id' => $attendance->id,
                    'action' => 'status_update',
                    'performed_by' => $this->user->id,
                    'notes' => 'Status updated from ' . $attendance->status . ' to ' . $status . ' by teacher'
                ]);

                $this->session->set_flashdata('success', 'Attendance record updated successfully.');
            } else {
                // Create new record
                $attendance_data = [
                    'student_id' => $student_id,
                    'schedule_id' => $schedule_id,
                    'attendance_time' => date('Y-m-d H:i:s'),
                    'attendance_method' => 'manual',
                    'status' => $status,
                    'remarks' => $remarks,
                    'is_valid' => 1
                ];

                $this->db->insert('attendance_records', $attendance_data);
                $attendance_id = $this->db->insert_id();

                // Log history
                $this->load->model('Attendance_history_model');
                $this->Attendance_history_model->log_history([
                    'student_id' => $student_id,
                    'schedule_id' => $schedule_id,
                    'attendance_id' => $attendance_id,
                    'action' => 'created',
                    'performed_by' => $this->user->id,
                    'notes' => 'Attendance manually created by teacher with status: ' . $status
                ]);

                $this->session->set_flashdata('success', 'Attendance record created successfully.');
            }

            redirect('teacher/course/student_attendance/' . $course_id . '/' . $student_id);
        }

        // Get student details
        $student = $this->db->select('
            students.*,
            users.username,
            programs.name as program_name
        ')
            ->from('students')
            ->join('users', 'users.id = students.user_id')
            ->join('programs', 'programs.id = students.program_id')
            ->where('students.id', $student_id)
            ->get()
            ->row();

        // Get course details
        $course = $this->Course_model->get($course_id);

        // Set view data
        $data = [
            'title' => 'Update Attendance',
            'student' => $student,
            'course' => $course,
            'schedule' => $schedule,
            'attendance' => $attendance,
            'status_options' => [
                'present' => 'Present',
                'late' => 'Late',
                'absent' => 'Absent',
                'excused' => 'Excused'
            ]
        ];

        // Render view
        $this->render('teacher/course/update_attendance', $data);
    }

    /**
     * Bulk update attendance for a schedule
     * 
     * @param int $course_id Course ID
     * @param int $schedule_id Schedule ID
     */
    public function bulk_attendance($course_id, $schedule_id)
    {
        // Verify teacher is assigned to this course and schedule
        $this->db->where('id', $schedule_id);
        $this->db->where('course_id', $course_id);
        $this->db->where('teacher_id', $this->user->teacher->id);
        $schedule = $this->db->get('course_schedules')->row();

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found or you are not assigned to it.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Get enrolled students
        $enrolled_students = $this->Course_schedule_model->get_enrolled_students($schedule_id);

        // Handle form submission
        if ($this->input->method() === 'post') {
            $student_status = $this->input->post('student_status');
            $student_remarks = $this->input->post('student_remarks');
            $this->load->model('Attendance_history_model');

            foreach ($enrolled_students as $student) {
                if (isset($student_status[$student->id])) {
                    $status = $student_status[$student->id];
                    $remarks = isset($student_remarks[$student->id]) ? $student_remarks[$student->id] : '';

                    // Check if attendance record already exists
                    $this->db->where('schedule_id', $schedule_id);
                    $this->db->where('student_id', $student->id);
                    $existing = $this->db->get('attendance_records')->row();

                    if ($existing) {
                        // Update existing record
                        $this->db->where('id', $existing->id);
                        $this->db->update('attendance_records', [
                            'status' => $status,
                            'remarks' => $remarks,
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);

                        // Log history
                        $this->Attendance_history_model->log_history([
                            'student_id' => $student->id,
                            'schedule_id' => $schedule_id,
                            'attendance_id' => $existing->id,
                            'action' => 'status_update',
                            'performed_by' => $this->user->id,
                            'notes' => 'Status updated from ' . $existing->status . ' to ' . $status . ' by teacher (bulk update)'
                        ]);
                    } else {
                        // Create new record
                        $attendance_data = [
                            'student_id' => $student->id,
                            'schedule_id' => $schedule_id,
                            'attendance_time' => date('Y-m-d H:i:s'),
                            'attendance_method' => 'manual',
                            'status' => $status,
                            'remarks' => $remarks,
                            'is_valid' => 1
                        ];

                        $this->db->insert('attendance_records', $attendance_data);
                        $attendance_id = $this->db->insert_id();

                        // Log history
                        $this->Attendance_history_model->log_history([
                            'student_id' => $student->id,
                            'schedule_id' => $schedule_id,
                            'attendance_id' => $attendance_id,
                            'action' => 'created',
                            'performed_by' => $this->user->id,
                            'notes' => 'Attendance manually created by teacher with status: ' . $status . ' (bulk update)'
                        ]);
                    }
                }
            }

            $this->session->set_flashdata('success', 'Attendance records updated successfully.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Get course details
        $course = $this->Course_model->get($course_id);

        // Get existing attendance records
        $attendance_records = [];
        foreach ($enrolled_students as $student) {
            $this->db->where('schedule_id', $schedule_id);
            $this->db->where('student_id', $student->id);
            $record = $this->db->get('attendance_records')->row();

            if ($record) {
                $attendance_records[$student->id] = $record;
            }
        }

        // Set view data
        $data = [
            'title' => 'Bulk Attendance Update',
            'course' => $course,
            'schedule' => $schedule,
            'enrolled_students' => $enrolled_students,
            'attendance_records' => $attendance_records,
            'status_options' => [
                'present' => 'Present',
                'late' => 'Late',
                'absent' => 'Absent',
                'excused' => 'Excused'
            ]
        ];

        // Render view
        $this->render('teacher/course/bulk_attendance', $data);
    }

    /**
     * Generate QR code for attendance
     * 
     * @param int $course_id Course ID
     * @param int $schedule_id Schedule ID
     */
    public function generate_qr($course_id, $schedule_id)
    {
        // Verify teacher is assigned to this course and schedule
        $this->db->where('id', $schedule_id);
        $this->db->where('course_id', $course_id);
        $this->db->where('teacher_id', $this->user->teacher->id);
        $schedule = $this->db->get('course_schedules')->row();

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found or you are not assigned to it.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Load QR code model
        $this->load->model('Qr_code_model');

        // Generate QR code
        $qr_data = $this->Qr_code_model->generate_attendance_qr($schedule_id, [
            'expiry_minutes' => 5,
            'include_course_info' => true,
            'include_enrolled_students' => true
        ]);

        if (!$qr_data) {
            $this->session->set_flashdata('error', 'Failed to generate QR code. Please try again.');
            redirect('teacher/course/view/' . $course_id);
        }

        // Get course details
        $course = $this->Course_model->get($course_id);

        // Set view data
        $data = [
            'title' => 'QR Code for ' . $course->name,
            'course' => $course,
            'schedule' => $schedule,
            'qr_code' => $qr_data['qr_code'],
            'json_data' => $qr_data['json_data'],
            'expires_in_seconds' => $qr_data['expires_in_seconds'],
            'enrolled_students' => $qr_data['enrolled_students'],
            'enrolled_count' => $qr_data['enrolled_count'],
            'attended_count' => $qr_data['attended_count']
        ];

        // Render view
        $this->render('teacher/course/generate_qr', $data);
    }

    /**
     * Get current academic year
     * 
     * @return string Current academic year in format YYYY/YYYY
     */
    private function _get_current_academic_year()
    {
        $current_year = date('Y');
        $current_month = date('n');

        // If month is between January and June, academic year is previous/current
        // Otherwise it's current/next
        if ($current_month >= 1 && $current_month <= 6) {
            return ($current_year - 1) . '/' . $current_year;
        } else {
            return $current_year . '/' . ($current_year + 1);
        }
    }

    /**
     * Get current semester
     * 
     * @return string Current semester (1, 2, or summer)
     */
    private function _get_current_semester()
    {
        $current_month = date('n');

        // First semester: July-December
        if ($current_month >= 7 && $current_month <= 12) {
            return '1';
        }
        // Second semester: January-May
        else if ($current_month >= 1 && $current_month <= 5) {
            return '2';
        }
        // Summer semester: June
        else {
            return 'summer';
        }
    }
}
