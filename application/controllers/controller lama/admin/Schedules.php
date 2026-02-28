<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\admin\Schedules.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Schedules Controller
 * Handles course schedule management functionality for admins
 */
class Schedules extends Admin_Controller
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
            'Program_model',
            'Credit_definition_model',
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
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'teacher_id' => $this->input->get('teacher_id'),
            'course_id' => $this->input->get('course_id'),
            'academic_year' => $this->input->get('academic_year'),
            'semester' => $this->input->get('semester'),
            'day_of_week' => $this->input->get('day_of_week'),
            'is_active' => $this->input->get('is_active')
        ];

        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get schedules with filters
        $result = $this->Course_schedule_model->get_with_details($filters, $limit, $offset);
        $schedules = $result['records'];
        $total_schedules = $result['total'];

        // Get teacher options for filter
        $teacher_options = $this->Teacher_model->get_dropdown_options();

        // Get course options for filter
        $course_options = $this->Course_model->get_dropdown_options();

        // Get current academic year from Teacher_course_model
        $this->load->model('Teacher_course_model');
        $academic_year = $this->Teacher_course_model->get_current_academic_year();
        $semester = $this->Teacher_course_model->get_current_semester();

        // Get academic years for filter (current and past 3 years)
        $academic_years = [];
        $year_parts = explode('/', $academic_year);
        $start_year = (int)$year_parts[0];

        for ($i = 0; $i < 3; $i++) {
            $year = ($start_year - $i) . '/' . ($start_year - $i + 1);
            $academic_years[$year] = $year;
        }

        // Day of week options
        $day_options = [
            '' => '-- All Days --',
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday'
        ];

        // Set view data
        $data = [
            'title' => 'Course Schedules',
            'schedules' => $schedules,
            'filters' => $filters,
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
            'academic_years' => $academic_years,
            'current_academic_year' => $academic_year,
            'current_semester' => $semester,
            'day_options' => $day_options,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total_schedules / $limit),
                'total_records' => $total_schedules
            ]
        ];

        // Render view
        $this->render('admin/schedules/index', $data);
    }

    /**
     * Create new schedule
     */
    public function create()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('teacher_id', 'Teacher', 'required|numeric');
            $this->form_validation->set_rules('academic_year', 'Academic Year', 'required|max_length[10]');
            $this->form_validation->set_rules('semester', 'Semester', 'required|in_list[1,2,summer]');
            $this->form_validation->set_rules('day_of_week', 'Day of Week', 'required|in_list[monday,tuesday,wednesday,thursday,friday,saturday,sunday]');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required');
            $this->form_validation->set_rules('end_time', 'End Time', 'required|callback_check_time_range');
            $this->form_validation->set_rules('room', 'Room', 'max_length[50]');
            $this->form_validation->set_rules('building', 'Building', 'max_length[50]');
            $this->form_validation->set_rules('is_active', 'Status', 'in_list[0,1]');


            if ($this->form_validation->run() === TRUE) {
                // Prepare schedule data
                $schedule_data = [
                    'course_id' => $this->input->post('course_id'),
                    'teacher_id' => $this->input->post('teacher_id'),
                    'academic_year' => $this->input->post('academic_year'),
                    'semester' => $this->input->post('semester'),
                    'day_of_week' => $this->input->post('day_of_week'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'room' => $this->input->post('room'),
                    'building' => $this->input->post('building'),
                    'is_active' => $this->input->post('is_active'),
                    'created_by' => $this->user->admin->id,
                    'notes' => $this->input->post('notes')
                ];

                // Check for overlapping schedules
                if ($this->Course_schedule_model->has_overlapping_schedules($schedule_data)) {
                    $this->session->set_flashdata('error', 'This teacher already has a schedule at this time on this day.');
                    redirect('admin/schedules/create');
                }

                // Insert new schedule
                $schedule_id = $this->Course_schedule_model->insert($schedule_data);

                if ($schedule_id) {
                    // Check if we should auto-generate sessions
                    if ($this->input->post('auto_generate_sessions')) {
                        $start_date = $this->input->post('start_date');
                        $end_date = $this->input->post('end_date');

                        if ($start_date && $end_date) {
                            $generated = $this->Course_schedule_model->generate_sessions($schedule_id, $start_date, $end_date);

                            $this->session->set_flashdata('success', 'Schedule created successfully. Generated ' . $generated . ' attendance sessions.');
                        } else {
                            $this->session->set_flashdata('success', 'Schedule created successfully.');
                        }
                    } else {
                        $this->session->set_flashdata('success', 'Schedule created successfully.');
                    }

                    // Log action
                    $this->log_library->info('Admin created course schedule', [
                        'admin_id' => $this->user->id,
                        'schedule_id' => $schedule_id
                    ]);

                    // Redirect to schedule list
                    redirect('admin/schedules');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create schedule. Please try again.');
                }
            }
        }

        // Get course options
        $course_options = $this->Course_model->get_dropdown_options();

        // Get teacher options
        $teacher_options = $this->Teacher_model->get_dropdown_options();

        // Get current academic year from Teacher_course_model
        $this->load->model('Teacher_course_model');
        $academic_year = $this->Teacher_course_model->get_current_academic_year();
        $semester = $this->Teacher_course_model->get_current_semester();

        // Day of week options
        $day_options = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday'
        ];

        // Calculate date range for current semester
        $semester_dates = $this->_get_semester_dates($academic_year, $semester);

        // Set view data
        $data = [
            'title' => 'Create Course Schedule',
            'course_options' => $course_options,
            'teacher_options' => $teacher_options,
            'academic_year' => $academic_year,
            'semester' => $semester,
            'day_options' => $day_options,
            'semester_start' => $semester_dates['start'],
            'semester_end' => $semester_dates['end']
        ];

        // Render view
        $this->render('admin/schedules/create', $data);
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

        // Check if duration is reasonable (not more than 4 hours)
        $duration = ($end_timestamp - $start_timestamp) / 3600; // in hours
        if ($duration > 4) {
            $this->form_validation->set_message('check_time_range', 'The session duration exceeds 4 hours. Please check your times.');
            return FALSE;
        }

        return TRUE;
    }

    /**
     * Edit schedule
     * 
     * @param int $id Schedule ID
     */
    public function edit($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('teacher_id', 'Teacher', 'required|numeric');
            $this->form_validation->set_rules('academic_year', 'Academic Year', 'required|max_length[10]');
            $this->form_validation->set_rules('semester', 'Semester', 'required|in_list[1,2,summer]');
            $this->form_validation->set_rules('day_of_week', 'Day of Week', 'required|in_list[monday,tuesday,wednesday,thursday,friday,saturday,sunday]');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required');
            $this->form_validation->set_rules('end_time', 'End Time', 'required|callback_check_time_range');
            $this->form_validation->set_rules('room', 'Room', 'max_length[50]');
            $this->form_validation->set_rules('building', 'Building', 'max_length[50]');

            if ($this->form_validation->run() === TRUE) {
                // Prepare schedule data
                $schedule_data = [
                    'course_id' => $this->input->post('course_id'),
                    'teacher_id' => $this->input->post('teacher_id'),
                    'academic_year' => $this->input->post('academic_year'),
                    'semester' => $this->input->post('semester'),
                    'day_of_week' => $this->input->post('day_of_week'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'room' => $this->input->post('room'),
                    'building' => $this->input->post('building'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'notes' => $this->input->post('notes')
                ];

                // Check for overlapping schedules (excluding this one)
                if ($this->Course_schedule_model->has_overlapping_schedules($schedule_data, $id)) {
                    $this->session->set_flashdata('error', 'This teacher already has a schedule at this time on this day.');
                    redirect('admin/schedules/edit/' . $id);
                }

                // Update schedule
                $updated = $this->Course_schedule_model->update($id, $schedule_data);

                if ($updated) {
                    // Check if time or day changed - if so, we need to handle existing sessions
                    $time_changed = $schedule->start_time != $schedule_data['start_time'] ||
                        $schedule->end_time != $schedule_data['end_time'];
                    $day_changed = $schedule->day_of_week != $schedule_data['day_of_week'];

                    if ($time_changed || $day_changed) {
                        // Ask about updating future sessions
                        $this->session->set_flashdata('warning', 'Schedule updated successfully. Do you want to update future attendance sessions to match these changes?');
                        $this->session->set_flashdata('schedule_updated', $id);
                        redirect('admin/schedules/update_future_sessions/' . $id);
                    } else {
                        $this->session->set_flashdata('success', 'Schedule updated successfully.');
                    }

                    // Log action
                    $this->log_library->info('Admin updated course schedule', [
                        'admin_id' => $this->user->id,
                        'schedule_id' => $id
                    ]);

                    // Redirect to schedule list
                    redirect('admin/schedules');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update schedule. Please try again.');
                }
            }
        }

        // Get course options
        $course_options = $this->Course_model->get_dropdown_options();

        // Get teacher options
        $teacher_options = $this->Teacher_model->get_dropdown_options();

        // Day of week options
        $day_options = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday'
        ];

        // Get existing sessions for this schedule
        $upcoming_sessions = $this->db->where('schedule_id', $id)
            ->where('session_date >=', date('Y-m-d'))
            ->order_by('session_date', 'ASC')
            ->get('attendance_sessions')
            ->result();

        // Set view data
        $data = [
            'title' => 'Edit Course Schedule',
            'schedule' => $schedule,
            'course_options' => $course_options,
            'teacher_options' => $teacher_options,
            'day_options' => $day_options,
            'upcoming_sessions' => $upcoming_sessions
        ];

        // Render view
        $this->render('admin/schedules/edit', $data);
    }

    /**
     * View schedule details
     * 
     * @param int $id Schedule ID
     */
    public function view($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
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
        $this->load->model('Schedule_exception_model');
        $exceptions = $this->Schedule_exception_model->get_schedule_exceptions($id);

        // Set view data
        $data = [
            'title' => 'Schedule Details',
            'schedule' => $schedule,
            'upcoming_sessions' => $upcoming_sessions,
            'past_sessions' => $past_sessions,
            'exceptions' => $exceptions
        ];

        // Render view
        $this->render('admin/schedules/view', $data);
    }

    /**
     * Update future sessions to match schedule changes
     * 
     * @param int $id Schedule ID
     */
    public function update_future_sessions($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Check if user confirmed
        if ($this->input->post('confirm') == 'yes') {
            // Get future sessions
            $today = date('Y-m-d');
            $this->db->where('schedule_id', $id);
            $this->db->where('session_date >=', $today);
            $sessions = $this->db->get('attendance_sessions')->result();

            $updated_count = 0;

            foreach ($sessions as $session) {
                // Check if session falls on the correct day of week now
                $session_day = strtolower(date('l', strtotime($session->session_date)));

                if ($session_day == $schedule->day_of_week) {
                    // Update time only
                    $this->db->where('id', $session->id);
                    $this->db->update('attendance_sessions', [
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'location' => $schedule->room . ', ' . $schedule->building
                    ]);

                    $updated_count++;
                } else {
                    // Day changed - find the next correct day
                    $next_date = $this->_find_next_day_date($session->session_date, $schedule->day_of_week);

                    // Update both day and time
                    $this->db->where('id', $session->id);
                    $this->db->update('attendance_sessions', [
                        'session_date' => $next_date,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'location' => $schedule->room . ', ' . $schedule->building
                    ]);

                    $updated_count++;
                }
            }

            $this->session->set_flashdata('success', 'Schedule updated successfully. Updated ' . $updated_count . ' future sessions.');

            // Log action
            $this->log_library->info('Admin updated future sessions for schedule', [
                'admin_id' => $this->user->id,
                'schedule_id' => $id,
                'sessions_updated' => $updated_count
            ]);

            redirect('admin/schedules');
        } elseif ($this->input->post('confirm') == 'no') {
            $this->session->set_flashdata('info', 'Future sessions were not updated.');
            redirect('admin/schedules');
        }

        // Get future sessions to show in confirmation view
        $today = date('Y-m-d');
        $this->db->where('schedule_id', $id);
        $this->db->where('session_date >=', $today);
        $this->db->order_by('session_date', 'ASC');
        $sessions = $this->db->get('attendance_sessions')->result();

        // Set view data
        $data = [
            'title' => 'Update Future Sessions',
            'schedule' => $schedule,
            'sessions' => $sessions
        ];

        // Render view
        $this->render('admin/schedules/update_future_sessions', $data);
    }

    /**
     * Delete schedule
     * 
     * @param int $id Schedule ID
     */
    public function delete($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Check if there are attendance records for this schedule
        $this->db->select('COUNT(*) as count');
        $this->db->from('attendance_records');
        $this->db->join('attendance_sessions', 'attendance_sessions.id = attendance_records.session_id');
        $this->db->where('attendance_sessions.schedule_id', $id);
        $records_count = $this->db->get()->row()->count;

        if ($records_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete this schedule because it has attendance records. Deactivate it instead.');
            redirect('admin/schedules');
        }

        // Check if there are future sessions
        $this->db->where('schedule_id', $id);
        $this->db->where('session_date >=', date('Y-m-d'));
        $future_sessions = $this->db->count_all_results('attendance_sessions');

        // Delete schedule (this will cascade delete any sessions)
        $deleted = $this->Course_schedule_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Schedule deleted successfully. ' . $future_sessions . ' future sessions were also deleted.');

            // Log action
            $this->log_library->info('Admin deleted course schedule', [
                'admin_id' => $this->user->id,
                'schedule_id' => $id,
                'future_sessions_deleted' => $future_sessions
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete schedule. Please try again.');
        }

        // Redirect to schedule list
        redirect('admin/schedules');
    }

    /**
     * Generate sessions for a schedule
     * 
     * @param int $id Schedule ID
     */
    public function generate_sessions($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('start_date', 'Start Date', 'required|valid_date');
            $this->form_validation->set_rules('end_date', 'End Date', 'required|valid_date');

            if ($this->form_validation->run() === TRUE) {
                $start_date = $this->input->post('start_date');
                $end_date = $this->input->post('end_date');

                // Validate date range
                if (strtotime($end_date) < strtotime($start_date)) {
                    $this->session->set_flashdata('error', 'End date must be after start date.');
                    redirect('admin/schedules/generate_sessions/' . $id);
                }

                // Generate sessions
                $generated = $this->Course_schedule_model->generate_sessions($id, $start_date, $end_date);

                if ($generated > 0) {
                    $this->session->set_flashdata('success', 'Generated ' . $generated . ' attendance sessions successfully.');

                    // Log action
                    $this->log_library->info('Admin generated sessions for schedule', [
                        'admin_id' => $this->user->id,
                        'schedule_id' => $id,
                        'sessions_generated' => $generated
                    ]);

                    redirect('admin/schedules/view/' . $id);
                } else {
                    $this->session->set_flashdata('info', 'No new sessions were generated. Check if sessions already exist for these dates.');
                    redirect('admin/schedules/generate_sessions/' . $id);
                }
            }
        }

        // Calculate suggested date range (next 4 weeks)
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime('+4 weeks'));

        // Set view data
        $data = [
            'title' => 'Generate Attendance Sessions',
            'schedule' => $schedule,
            'suggested_start' => $start_date,
            'suggested_end' => $end_date
        ];

        // Render view
        $this->render('admin/schedules/generate_sessions', $data);
    }

    /**
     * Manage schedule exceptions
     * 
     * @param int $id Schedule ID
     */
    public function exceptions($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Get exceptions for this schedule
        $this->load->model('Schedule_exception_model');
        $exceptions = $this->Schedule_exception_model->get_schedule_exceptions($id);

        // Set view data
        $data = [
            'title' => 'Schedule Exceptions',
            'schedule' => $schedule,
            'exceptions' => $exceptions
        ];

        // Render view
        $this->render('admin/schedules/exceptions', $data);
    }

    /**
     * Add schedule exception
     * 
     * @param int $id Schedule ID
     */
    public function add_exception($id)
    {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('exception_date', 'Exception Date', 'required|valid_date');
            $this->form_validation->set_rules('exception_type', 'Exception Type', 'required|in_list[cancel,reschedule,special_session]');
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

                    $message = 'Cancellation exception added successfully.';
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

                    $message = 'Reschedule exception added successfully.';
                } else {
                    // Create special session
                    $exception_id = $this->Schedule_exception_model->create_special_session(
                        $id,
                        $exception_date,
                        $this->user->id,
                        $reason
                    );

                    $message = 'Special session exception added successfully.';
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
                    $this->log_library->info('Admin added schedule exception', [
                        'admin_id' => $this->user->id,
                        'schedule_id' => $id,
                        'exception_type' => $exception_type,
                        'exception_id' => $exception_id
                    ]);

                    redirect('admin/schedules/exceptions/' . $id);
                } else {
                    $this->session->set_flashdata('error', 'Failed to add exception. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Add Schedule Exception',
            'schedule' => $schedule
        ];

        // Render view
        $this->render('admin/schedules/add_exception', $data);
    }

    /**
     * Delete schedule exception
     * 
     * @param int $exception_id Exception ID
     */
    public function delete_exception($exception_id)
    {
        // Get exception details
        $this->load->model('Schedule_exception_model');
        $exception = $this->Schedule_exception_model->get($exception_id, ['with' => ['schedule']]);

        if (!$exception) {
            $this->session->set_flashdata('error', 'Exception not found.');
            redirect('admin/schedules');
        }

        $schedule_id = $exception->schedule_id;

        // Delete exception
        $deleted = $this->Schedule_exception_model->delete($exception_id);

        if ($deleted) {
            // If there's a session for this exception date, restore its active status
            if ($exception->exception_type == 'cancel') {
                $session = $this->Attendance_session_model->get_by([
                    'schedule_id' => $schedule_id,
                    'session_date' => $exception->exception_date
                ]);

                if ($session) {
                    $this->Attendance_session_model->update($session->id, [
                        'is_active' => 1
                    ]);
                }
            } elseif ($exception->exception_type == 'reschedule') {
                // Find and delete any rescheduled sessions
                $rescheduled_session = $this->Attendance_session_model->get_by([
                    'schedule_id' => $schedule_id,
                    'session_date' => $exception->replacement_date,
                    'is_rescheduled' => 1
                ]);

                if ($rescheduled_session) {
                    $this->Attendance_session_model->delete($rescheduled_session->id);
                }

                // Restore original session if it exists
                $original_session = $this->Attendance_session_model->get_by([
                    'schedule_id' => $schedule_id,
                    'session_date' => $exception->exception_date
                ]);

                if ($original_session) {
                    $this->Attendance_session_model->update($original_session->id, [
                        'is_active' => 1
                    ]);
                }
            }

            $this->session->set_flashdata('success', 'Exception deleted successfully.');

            // Log action
            $this->log_library->info('Admin deleted schedule exception', [
                'admin_id' => $this->user->id,
                'schedule_id' => $schedule_id,
                'exception_id' => $exception_id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete exception. Please try again.');
        }

        // Redirect back to exceptions page
        redirect('admin/schedules/exceptions/' . $schedule_id);
    }

    /**
     * Get semester date range based on academic year and semester
     * 
     * @param string $academic_year Academic year (e.g., 2023/2024)
     * @param string $semester Semester (1, 2, or summer)
     * @return array Start and end dates
     */
    private function _get_semester_dates($academic_year, $semester)
    {
        $year_parts = explode('/', $academic_year);
        $start_year = (int)$year_parts[0];
        $end_year = (int)$year_parts[1];

        if ($semester == '1') {
            // First semester typically runs September to January
            return [
                'start' => $start_year . '-09-01',
                'end' => $end_year . '-01-31'
            ];
        } elseif ($semester == '2') {
            // Second semester typically runs February to June
            return [
                'start' => $end_year . '-02-01',
                'end' => $end_year . '-06-30'
            ];
        } else {
            // Summer semester typically runs July to August
            return [
                'start' => $end_year . '-07-01',
                'end' => $end_year . '-08-31'
            ];
        }
    }

    /**
     * Find the next date for a specific day of week
     * 
     * @param string $from_date Starting date (Y-m-d format)
     * @param string $day_of_week Target day of week (monday, tuesday, etc.)
     * @return string Next date (Y-m-d format)
     */
    private function _find_next_day_date($from_date, $day_of_week)
    {
        $start = new DateTime($from_date);
        $day_map = [
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6,
            'sunday' => 0,
        ];

        $target_day = $day_map[$day_of_week];
        $current_day = (int)$start->format('w'); // 0 (Sunday) to 6 (Saturday)

        // Calculate days to add
        if ($current_day == $target_day) {
            // Same day, no need to add days
            return $from_date;
        } elseif ($current_day < $target_day) {
            // Target day is later this week
            $days_to_add = $target_day - $current_day;
        } else {
            // Target day is next week
            $days_to_add = 7 - ($current_day - $target_day);
        }

        // Add days to get to the next occurrence
        $next_date = $start->modify('+' . $days_to_add . ' days');
        return $next_date->format('Y-m-d');
    }

    /**
     * Weekly schedule view
     */
    public function weekly_view()
    {
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'teacher_id' => $this->input->get('teacher_id'),
            'course_id' => $this->input->get('course_id'),
            'academic_year' => $this->input->get('academic_year'),
            'semester' => $this->input->get('semester'),
            'day_of_week' => $this->input->get('day_of_week'),
            'is_active' => $this->input->get('is_active'),
            'room' => $this->input->get('room'),
            'building' => $this->input->get('building')
        ];

        // Get week parameter or use current week
        $week = $this->input->get('week');

        // If no week parameter, use current week (Monday to Sunday)
        if (empty($week)) {
            $week_start = date('Y-m-d', strtotime('monday this week'));
            $week_end = date('Y-m-d', strtotime('sunday this week'));
        } else {
            list($week_start, $week_end) = explode(',', $week);
        }

        // Calculate previous and next week
        $prev_week = date('Y-m-d', strtotime('-1 week', strtotime($week_start))) . ',' .
            date('Y-m-d', strtotime('-1 week', strtotime($week_end)));

        $next_week = date('Y-m-d', strtotime('+1 week', strtotime($week_start))) . ',' .
            date('Y-m-d', strtotime('+1 week', strtotime($week_end)));

        // Get teacher options for filter
        $teacher_options = $this->Teacher_model->get_dropdown_options(true, true);

        // Get course options for filter
        $course_options = $this->Course_model->get_dropdown_options(true);

        // Get academic years for filter
        $this->load->model('Teacher_course_model');
        $current_year = $this->Teacher_course_model->get_current_academic_year();
        $years = [];

        $year_parts = explode('/', $current_year);
        $start_year = (int)$year_parts[0];

        for ($i = 0; $i < 3; $i++) {
            $year = ($start_year - $i) . '/' . ($start_year - $i + 1);
            $years[$year] = $year;
        }

        $academic_years = $years;

        // Get all schedules for the week
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $day_dates = [];

        // Map each day to its date in the selected week
        $current_date = new DateTime($week_start);
        foreach ($days as $day) {
            $day_dates[$day] = $current_date->format('Y-m-d');
            $current_date->modify('+1 day');
        }

        // Get all active schedules with filters
        $active_filters = array_merge($filters, ['is_active' => 1]);
        $result = $this->Course_schedule_model->get_with_details($active_filters, 0, 0);
        $schedules = $result['records'];

        // Prepare time slots (7am to 9pm, 30-minute intervals)
        $time_slots = [];
        $current_time = strtotime('07:00:00');
        $end_time = strtotime('21:00:00');

        while ($current_time <= $end_time) {
            $time_slots[] = date('H:i:s', $current_time);
            $current_time = strtotime('+30 minutes', $current_time);
        }

        // Prepare schedule grid
        $schedule_grid = [];
        foreach ($time_slots as $time) {
            $schedule_grid[$time] = [];
            foreach ($days as $day) {
                $schedule_grid[$time][$day] = null;
            }
        }

        // Place schedules in grid
        foreach ($schedules as $schedule) {
            $day = $schedule->day_of_week;

            // Skip if day is not in our grid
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
                    $schedule_grid[$time][$day] = $schedule;
                }
            }
        }

        // Get exceptions for this week
        $this->load->model('Schedule_exception_model');
        $exceptions_grid = [];

        // Initialize exceptions grid for each day
        foreach ($days as $day) {
            $exceptions_grid[$day_dates[$day]] = [];
        }

        // Get all exceptions for the week
        $week_exceptions = $this->Schedule_exception_model->get_for_week($week_start, $week_end);

        // Place exceptions in grid
        foreach ($week_exceptions as $exception) {
            // Skip if not relevant to this week
            if (!isset($exceptions_grid[$exception->exception_date])) {
                continue;
            }

            // If reschedule, place in grid at replacement time
            if ($exception->exception_type == 'reschedule' && in_array($exception->replacement_date, $day_dates)) {
                $day = array_search($exception->replacement_date, $day_dates);

                if ($day !== false) {
                    // Get replacement times
                    $start_time = $exception->replacement_start_time;
                    $end_time = $exception->replacement_end_time;

                    // Find time slots for this exception
                    foreach ($time_slots as $time) {
                        if ($time >= $start_time && $time < $end_time) {
                            // Place exception in grid
                            $exceptions_grid[$exception->replacement_date][$time] = $exception;
                        }
                    }
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Weekly Schedule View',
            'filters' => $filters,
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
            'academic_years' => $academic_years,
            'days' => $days,
            'day_dates' => $day_dates,
            'time_slots' => $time_slots,
            'schedule_grid' => $schedule_grid,
            'exceptions_grid' => $exceptions_grid,
            'week_start' => $week_start,
            'week_end' => $week_end,
            'prev_week' => $prev_week,
            'next_week' => $next_week
        ];

        // Render view
        $this->render('admin/schedules/weekly_view', $data);
    }
}
