<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\core\Teacher_Controller.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Controller - Modified with Schedule Support
 * Handles shared functionality for teachers
 */
class Teacher_Controller extends MY_Controller
{

    protected $teacher;
    protected $active_schedule;
    protected $active_session;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Check if user is logged in
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }

        // Check if user is a teacher
        if ($this->session->userdata('role') !== 'teacher') {
            redirect('auth/unauthorized');
        }

        // Load required models
        $this->load->model([
            'Teacher_model',
            'Teacher_course_model',
            'Course_schedule_model',
            'Schedule_exception_model',
            'Attendance_session_model'
        ]);

        // Get teacher details
        $user_id = $this->session->userdata('user_id');
        $this->teacher = $this->Teacher_model->get_by_user_id($user_id);

        if (!$this->teacher) {
            redirect('auth/complete_profile');
        }

        // Check for active schedule and session
        $this->_check_active_schedule();

        // Share teacher data with views
        $this->data['user_role'] = 'teacher';
        $this->data['teacher'] = $this->teacher;
        $this->data['active_schedule'] = $this->active_schedule;
        $this->data['active_session'] = $this->active_session;
    }

    /**
     * Check for active schedule and session based on current time
     */
    private function _check_active_schedule()
    {
        // Get current day and time
        $day_of_week = strtolower(date('l')); // e.g., 'monday', 'tuesday', etc.
        $current_time = date('H:i:s');
        $today = date('Y-m-d');

        // First check if there's an active session from a recurring schedule
        $active_schedules = $this->Course_schedule_model->get_currently_active(15); // 15 minutes buffer

        if (!empty($active_schedules)) {
            // Get the first active schedule
            $this->active_schedule = $active_schedules[0];

            // Check if there's a session for today
            $session = $this->Attendance_session_model->get_by([
                'schedule_id' => $this->active_schedule->id,
                'session_date' => $today,
                'is_active' => 1
            ]);

            if ($session) {
                $this->active_session = $session;
            } else {
                // No session found, try to generate one automatically
                $session_data = [
                    'course_id' => $this->active_schedule->course_id,
                    'schedule_id' => $this->active_schedule->id,
                    'created_by_teacher_id' => $this->teacher->id,
                    'session_name' => $this->active_schedule->course_name . ' - ' . ucfirst($day_of_week),
                    'session_date' => $today,
                    'start_time' => $this->active_schedule->start_time,
                    'end_time' => $this->active_schedule->end_time,
                    'location' => $this->active_schedule->room . ', ' . $this->active_schedule->building,
                    'is_active' => 1
                ];

                $session_id = $this->Attendance_session_model->insert($session_data);

                if ($session_id) {
                    $this->active_session = $this->Attendance_session_model->get($session_id);
                }
            }
        } else {
            // Check if there's an active session not tied to a schedule
            $manual_sessions = $this->db->select('attendance_sessions.*, courses.name as course_name')
                ->from('attendance_sessions')
                ->join('courses', 'courses.id = attendance_sessions.course_id')
                ->where('attendance_sessions.created_by_teacher_id', $this->teacher->id)
                ->where('attendance_sessions.session_date', $today)
                ->where('attendance_sessions.is_active', 1)
                ->where("TIME_TO_SEC(attendance_sessions.start_time) - 900 <= TIME_TO_SEC('$current_time')", NULL, FALSE)
                ->where("TIME_TO_SEC('$current_time') <= TIME_TO_SEC(attendance_sessions.end_time) + 900", NULL, FALSE)
                ->get()
                ->result();

            if (!empty($manual_sessions)) {
                // There's a manually created active session
                $this->active_session = $manual_sessions[0];
            }
        }
    }
}
