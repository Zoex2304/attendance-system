<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\teacher\Schedules.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Schedules Controller
 * Handles course schedule management for teachers
 */
class Schedules extends Teacher_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Course_schedule_model',
            'Schedule_exception_model',
            'Course_model',
            'Teacher_model',
            'Attendance_session_model'
        ]);

        // Load libraries
        $this->load->library(['form_validation']);
    }

    /**
     * Schedule list
     */
    public function index()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get filters from query string
        $filters = [
            'academic_year' => $this->input->get('academic_year'),
            'semester' => $this->input->get('semester'),
            'is_active' => $this->input->get('is_active')
        ];

        // Get current academic year from Teacher_course_model
        $this->load->model('Teacher_course_model');
        $current_academic_year = $this->Teacher_course_model->get_current_academic_year();
        $current_semester = $this->Teacher_course_model->get_current_semester();

        // Set defaults if not specified
        if (empty($filters['academic_year'])) {
            $filters['academic_year'] = $current_academic_year;
        }

        if (empty($filters['semester'])) {
            $filters['semester'] = $current_semester;
        }

        if (!isset($filters['is_active'])) {
            $filters['is_active'] = 1; // Default to active schedules
        }

        // Get schedules for this teacher
        $schedules = $this->Course_schedule_model->get_teacher_schedules($teacher->id, $filters);

        // Get academic years for filter (current and past 3 years)
        $academic_years = [];
        $year_parts = explode('/', $current_academic_year);
        $start_year = (int)$year_parts[0];

        for ($i = 0; $i < 3; $i++) {
            $year = ($start_year - $i) . '/' . ($start_year - $i + 1);
            $academic_years[$year] = $year;
        }

        // Set view data
        $data = [
            'title' => 'My Teaching Schedule',
            'teacher' => $teacher,
            'schedules' => $schedules,
            'filters' => $filters,
            'academic_years' => $academic_years,
            'current_academic_year' => $current_academic_year,
            'current_semester' => $current_semester
        ];

        // Render view
        $this->render('teacher/schedules/index', $data);
    }

    /**
     * View schedule details
     * 
     * @param int $id Schedule ID
     */
    public function view($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('teacher/schedules');
        }

        // Check if this schedule belongs to this teacher
        if ($schedule->teacher_id != $teacher->id) {
            $this->session->set_flashdata('error', 'You do not have permission to view this schedule.');
            redirect('teacher/schedules');
        }

        // Get upcoming sessions for this schedule
        $upcoming_sessions = $this->db->where('schedule_id', $id)
            ->where('session_date >=', date('Y-m-d'))
            ->order_by('session_date', 'ASC')
            ->get('attendance_sessions')
            ->result();

        // Get past sessions for this schedule (limited to 10)
        $past_sessions = $this->db->where('schedule_id', $id)
            ->where('session_date <', date('Y-m-d'))
            ->order_by('session_date', 'DESC')
            ->limit(10)
            ->get('attendance_sessions')
            ->result();

        // Get exceptions for this schedule
        $exceptions = $this->Schedule_exception_model->get_schedule_exceptions($id);

        // Check if there is an active session for today
        $today = date('Y-m-d');
        $day_of_week = strtolower(date('l'));

        $active_session = null;

        if ($day_of_week == $schedule->day_of_week) {
            // Check for exception
            $exception = $this->Schedule_exception_model->has_exception($id, $today);

            if (!$exception || $exception->exception_type != 'cancel') {
                // Check for session on this day
                $todays_session = $this->db->where('schedule_id', $id)
                    ->where('session_date', $today)
                    ->get('attendance_sessions')
                    ->row();

                if ($todays_session) {
                    $active_session = $todays_session;
                }
            }
        }

        // Count active students in this course's program
        $course_id = $schedule->course_id;
        $this->db->join('courses', 'courses.id = ' . $course_id);
        $this->db->join('students', 'students.program_id = courses.program_id');
        $this->db->join('users', 'users.id = students.user_id');
        $this->db->where('users.is_active', 1);
        $student_count = $this->db->count_all_results('students');

        // Set view data
        $data = [
            'title' => 'Schedule Details',
            'teacher' => $teacher,
            'schedule' => $schedule,
            'upcoming_sessions' => $upcoming_sessions,
            'past_sessions' => $past_sessions,
            'exceptions' => $exceptions,
            'active_session' => $active_session,
            'student_count' => $student_count
        ];

        // Render view
        $this->render('teacher/schedules/view', $data);
    }

    /**
     * View weekly schedule calendar for teacher
     */
    public function calendar()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get filters from query string
        $filters = [
            'academic_year' => $this->input->get('academic_year'),
            'semester' => $this->input->get('semester'),
            'room_id' => $this->input->get('room_id'),
            'week' => $this->input->get('week')
        ];

        // Get current academic year and semester
        $this->load->model('Teacher_course_model');
        $current_academic_year = $this->Teacher_course_model->get_current_academic_year();
        $current_semester = $this->Teacher_course_model->get_current_semester();

        // Set defaults if not specified
        if (empty($filters['academic_year'])) {
            $filters['academic_year'] = $current_academic_year;
        }

        if (empty($filters['semester'])) {
            $filters['semester'] = $current_semester;
        }

        // Calculate current week dates if not specified
        if (empty($filters['week'])) {
            // Get current week's Monday and Sunday
            $monday = date('Y-m-d', strtotime('monday this week'));
            $sunday = date('Y-m-d', strtotime('sunday this week'));
            $filters['week'] = $monday . ',' . $sunday;
        } else {
            list($monday, $sunday) = explode(',', $filters['week']);
        }

        // Get academic years for filter
        $academic_years = [];
        $year_parts = explode('/', $current_academic_year);
        $start_year = (int)$year_parts[0];

        for ($i = 0; $i < 3; $i++) {
            $year = ($start_year - $i) . '/' . ($start_year - $i + 1);
            $academic_years[$year] = $year;
        }

        // Get rooms for filter
        $room_options = $this->Room_model->get_dropdown_options();

        // Get all active schedules for this teacher with room and building data
        $this->db->select('
        course_schedules.*,
        courses.name as course_name,
        courses.code as course_code,
        programs.name as program_name,
        rooms.name as room_name,
        rooms.room_number as room_number,
        buildings.name as building_name,
        (
            SELECT COUNT(*) FROM attendance_records
            WHERE attendance_records.schedule_id = course_schedules.id
        ) as attendance_count,
        (
            SELECT COUNT(*) FROM course_enrolments
            WHERE course_enrolments.course_id = course_schedules.course_id
            AND course_enrolments.academic_year = course_schedules.academic_year
            AND course_enrolments.semester = course_schedules.semester
            AND course_enrolments.status = "active"
            AND course_enrolments.is_approved = 1
        ) as enrolled_students
    ');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        $this->db->join('programs', 'programs.id = courses.program_id', 'left');
        $this->db->join('rooms', 'rooms.id = course_schedules.room_id', 'left');
        $this->db->join('buildings', 'buildings.id = rooms.building_id', 'left');
        $this->db->where('course_schedules.teacher_id', $teacher->id);

        // Apply additional filters
        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (!empty($filters['room_id'])) {
            $this->db->where('course_schedules.room_id', $filters['room_id']);
        }

        $this->db->where('course_schedules.is_active', 1);

        // Order by day and time
        $this->db->order_by('FIELD(course_schedules.day_of_week, "monday", "tuesday", "wednesday", "thursday", "friday", "saturday", "sunday")', '', FALSE);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $active_schedules = $this->db->get()->result();

        // Generate calendar data
        $calendar_data = $this->_generate_weekly_calendar($monday, $active_schedules);

        // Calculate previous and next week
        $prev_monday = date('Y-m-d', strtotime('-1 week', strtotime($monday)));
        $prev_sunday = date('Y-m-d', strtotime('-1 week', strtotime($sunday)));
        $prev_week = $prev_monday . ',' . $prev_sunday;

        $next_monday = date('Y-m-d', strtotime('+1 week', strtotime($monday)));
        $next_sunday = date('Y-m-d', strtotime('+1 week', strtotime($sunday)));
        $next_week = $next_monday . ',' . $next_sunday;

        // Set view data
        $data = [
            'title' => 'Weekly Teaching Schedule',
            'teacher' => $teacher,
            'filters' => $filters,
            'academic_years' => $academic_years,
            'room_options' => $room_options,
            'current_academic_year' => $current_academic_year,
            'current_semester' => $current_semester,
            'calendar_data' => $calendar_data,
            'monday' => $monday,
            'sunday' => $sunday,
            'prev_week' => $prev_week,
            'next_week' => $next_week
        ];

        // Render view
        $this->render('teacher/schedules/calendar', $data);
    }

    /**
     * Request schedule exception
     * 
     * @param int $id Schedule ID
     */
    public function request_exception($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('teacher/schedules');
        }

        // Check if this schedule belongs to this teacher
        if ($schedule->teacher_id != $teacher->id) {
            $this->session->set_flashdata('error', 'You do not have permission to modify this schedule.');
            redirect('teacher/schedules');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('exception_date', 'Exception Date', 'required|valid_date');
            $this->form_validation->set_rules('exception_type', 'Exception Type', 'required|in_list[cancel,reschedule]');
            $this->form_validation->set_rules('reason', 'Reason', 'required');

            // Additional validation for reschedule type
            if ($this->input->post('exception_type') == 'reschedule') {
                $this->form_validation->set_rules('replacement_date', 'Replacement Date', 'required|valid_date');
                $this->form_validation->set_rules('replacement_start_time', 'Replacement Start Time', 'required');
                $this->form_validation->set_rules('replacement_end_time', 'Replacement End Time', 'required');
            }

            if ($this->form_validation->run() === TRUE) {
                $exception_date = $this->input->post('exception_date');
                $exception_type = $this->input->post('exception_type');
                $reason = $this->input->post('reason');

                // Load exception model
                $this->load->model('Schedule_exception_model');

                if ($exception_type == 'cancel') {
                    // Create cancellation
                    $exception_id = $this->Schedule_exception_model->create_cancellation(
                        $id,
                        $exception_date,
                        $this->user->id,
                        $reason
                    );

                    $message = 'Class cancellation requested successfully.';
                } elseif ($exception_type == 'reschedule') {
                    // Get replacement details
                    $replacement_date = $this->input->post('replacement_date');
                    $replacement_start_time = $this->input->post('replacement_start_time');
                    $replacement_end_time = $this->input->post('replacement_end_time');
                    $replacement_room = $this->input->post('replacement_room');

                    // Create reschedule
                    $exception_id = $this->Schedule_exception_model->create_reschedule(
                        $id,
                        $exception_date,
                        $replacement_date,
                        $replacement_start_time,
                        $replacement_end_time,
                        $replacement_room,
                        $this->user->id,
                        $reason
                    );

                    $message = 'Class rescheduling requested successfully.';
                }

                if ($exception_id) {
                    // Check if we need to update/handle existing attendance session
                    $existing_session = $this->Attendance_session_model->get_by([
                        'schedule_id' => $id,
                        'session_date' => $exception_date
                    ]);

                    if ($existing_session) {
                        if ($exception_type == 'cancel') {
                            // Deactivate existing session
                            $this->Attendance_session_model->update($existing_session->id, [
                                'is_active' => 0
                            ]);
                        } elseif ($exception_type == 'reschedule') {
                            // Create new rescheduled session
                            $session_data = [
                                'course_id' => $schedule->course_id,
                                'schedule_id' => $id,
                                'created_by_teacher_id' => $schedule->teacher_id,
                                'session_name' => $schedule->course->name . ' - Rescheduled',
                                'session_date' => $replacement_date,
                                'start_time' => $replacement_start_time,
                                'end_time' => $replacement_end_time,
                                'location' => $replacement_room ?: ($schedule->room . ', ' . $schedule->building),
                                'is_active' => 1,
                                'is_rescheduled' => 1,
                                'parent_session_id' => $existing_session->id
                            ];

                            $this->Attendance_session_model->insert($session_data);

                            // Deactivate original session
                            $this->Attendance_session_model->update($existing_session->id, [
                                'is_active' => 0
                            ]);
                        }
                    } elseif ($exception_type == 'reschedule') {
                        // No existing session, but we need to create one for the rescheduled date
                        $session_data = [
                            'course_id' => $schedule->course_id,
                            'schedule_id' => $id,
                            'created_by_teacher_id' => $schedule->teacher_id,
                            'session_name' => $schedule->course->name . ' - Rescheduled',
                            'session_date' => $replacement_date,
                            'start_time' => $replacement_start_time,
                            'end_time' => $replacement_end_time,
                            'location' => $replacement_room ?: ($schedule->room . ', ' . $schedule->building),
                            'is_active' => 1,
                            'is_rescheduled' => 1
                        ];

                        $this->Attendance_session_model->insert($session_data);
                    }

                    $this->session->set_flashdata('success', $message);

                    // Log action
                    $this->log_library->info('Teacher created schedule exception', [
                        'teacher_id' => $teacher->id,
                        'schedule_id' => $id,
                        'exception_type' => $exception_type,
                        'exception_id' => $exception_id
                    ]);

                    redirect('teacher/schedules/view/' . $id);
                } else {
                    $this->session->set_flashdata('error', 'Failed to request exception. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Request Schedule Change',
            'teacher' => $teacher,
            'schedule' => $schedule
        ];

        // Render view
        $this->render('teacher/schedules/request_exception', $data);
    }

    /**
     * Generate weekly calendar data
     * 
     * @param string $monday Monday date in Y-m-d format
     * @param array $schedules Teacher's active schedules
     * @return array Calendar data for the week
     */
    private function _generate_weekly_calendar($monday, $schedules)
    {
        // Define days
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $day_dates = [];

        // Generate dates for each day of the week
        $current_date = new DateTime($monday);
        foreach ($days as $day) {
            $day_dates[$day] = $current_date->format('Y-m-d');
            $current_date->modify('+1 day');
        }

        // Prepare time slots (7am to 9pm, 30-minute intervals)
        $time_slots = [];
        $current_time = strtotime('07:00:00');
        $end_time = strtotime('21:00:00');

        while ($current_time <= $end_time) {
            $time_slots[] = date('H:i:s', $current_time);
            $current_time = strtotime('+30 minutes', $current_time);
        }

        // Prepare calendar grid
        $calendar = [];
        foreach ($time_slots as $time) {
            $calendar[$time] = [];
            foreach ($days as $day) {
                $calendar[$time][$day] = null;
            }
        }

        // Place schedules in calendar grid
        foreach ($schedules as $schedule) {
            $day = $schedule->day_of_week;

            // Check if the day is in our calendar
            if (!in_array($day, $days)) {
                continue;
            }

            // Get start and end times
            $start_time = $schedule->start_time;
            $end_time = $schedule->end_time;

            // Find time slots that this schedule covers
            foreach ($time_slots as $time) {
                if ($time >= $start_time && $time < $end_time) {
                    // Place schedule in this time slot
                    $calendar[$time][$day] = $schedule;
                }
            }

            // Check if there's an exception for this schedule on this day's date
            $date = $day_dates[$day];

            $exception = $this->Schedule_exception_model->has_exception($schedule->id, $date);
            if ($exception) {
                // Mark this schedule as having an exception
                foreach ($time_slots as $time) {
                    if ($time >= $start_time && $time < $end_time) {
                        // If there's a reschedule exception
                        if (
                            $exception->exception_type == 'reschedule' &&
                            $exception->replacement_date == $date
                        ) {
                            // This is a rescheduled session on this day
                            $calendar[$time][$day] = (object)[
                                'original' => $schedule,
                                'exception' => $exception,
                                'is_rescheduled' => true
                            ];
                        } else if (
                            $exception->exception_type == 'cancel' &&
                            $date == $exception->exception_date
                        ) {
                            // This is a cancelled session
                            $calendar[$time][$day] = (object)[
                                'original' => $schedule,
                                'exception' => $exception,
                                'is_cancelled' => true
                            ];
                        }
                    }
                }
            }

            // Check if there are any rescheduled sessions for this schedule
            $reschedules = $this->db->where('schedule_id', $schedule->id)
                ->where('exception_type', 'reschedule')
                ->where('replacement_date', $date)
                ->get('schedule_exceptions')
                ->result();

            foreach ($reschedules as $reschedule) {
                // Place rescheduled session in calendar
                foreach ($time_slots as $time) {
                    if (
                        $time >= $reschedule->replacement_start_time &&
                        $time < $reschedule->replacement_end_time
                    ) {
                        // This is a rescheduled session
                        $calendar[$time][$day] = (object)[
                            'original' => $schedule,
                            'exception' => $reschedule,
                            'is_rescheduled' => true
                        ];
                    }
                }
            }
        }

        return [
            'time_slots' => $time_slots,
            'days' => $days,
            'day_dates' => $day_dates,
            'calendar' => $calendar
        ];
    }
}
