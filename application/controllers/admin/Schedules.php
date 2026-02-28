<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Schedules extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Course_schedule_model',
            'Course_model',
            'Teacher_model',
            'Building_model',
            'Room_model',
            'Course_enrolment_model',
            'Credit_definition_model'
        ]);
        $this->credit_definition_model = $this->Credit_definition_model;
        // Load libraries
        $this->load->library(['form_validation']);
    }
    /**
     * Schedules list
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
            'is_active' => $this->input->get('is_active'),
            'room_id' => $this->input->get('room_id'),
            'building_id' => $this->input->get('building_id')
        ];

        // Set up pagination
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;

        // Get schedules with attendance data
        $schedule_data = $this->Course_schedule_model->get_with_attendance_data($filters, $limit, $offset);
        $schedules = $schedule_data['records'];

        // Get schedule IDs to use for room data lookup
        $schedule_ids = [];
        foreach ($schedules as $schedule) {
            $schedule_ids[] = $schedule->id;
        }

        // Get room data for these schedules
        $room_data = [];
        if (!empty($schedule_ids)) {
            $room_data = $this->Course_schedule_model->get_room_data_for_schedules($schedule_ids);

            // Apply building filter if needed (since we removed it from the main query)
            if (!empty($filters['building_id'])) {
                foreach ($schedules as $key => $schedule) {
                    if (
                        isset($room_data[$schedule->id]) &&
                        $room_data[$schedule->id]->building_id != $filters['building_id']
                    ) {
                        unset($schedules[$key]);
                    }
                }
                // Reindex array
                $schedules = array_values($schedules);
            }
        }

        // Get options for filters
        $teacher_options = $this->Teacher_model->get_dropdown_options();
        $course_options = $this->Course_model->get_dropdown_options();
        $room_options = $this->Room_model->get_dropdown_options();
        $building_options = $this->Building_model->get_dropdown_options();

        // Get unique academic years from schedules
        $this->db->select('DISTINCT(academic_year)');
        $this->db->from('course_schedules');
        $this->db->order_by('academic_year', 'DESC');
        $academic_years_query = $this->db->get();

        $academic_years = [];
        foreach ($academic_years_query->result() as $row) {
            $academic_years[$row->academic_year] = $row->academic_year;
        }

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
        // Set view data
        $data = [
            'title' => 'Course Schedules',
            'schedules' => $schedules,
            'room_data' => $room_data,
            'filters' => $filters,
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
            'room_options' => $room_options,
            'building_options' => $building_options,
            'academic_years' => $academic_years,
            'day_options' => $day_options,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $schedule_data['total'],
                'total_pages' => ceil($schedule_data['total'] / $limit)
            ]
        ];

        // Render view
        $this->render('admin/schedules/index', $data);
    }

    public function create()
    {
        // Get current academic year and semester for defaults
        $academic_year = $this->_get_current_academic_year();
        $semester = $this->_get_current_semester();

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
            $this->form_validation->set_rules('room_id', 'Room', 'numeric');

            // Status val comes from checkbox - don't validate is_active here, handle it separately

            if ($this->form_validation->run() === TRUE) {
                // Handle is_active field - use the value from the checkbox or the unchecked value
                $is_active = $this->input->post('is_active');

                // If is_active not set from checkbox, use the unchecked value
                if ($is_active === NULL) {
                    $is_active = $this->input->post('is_active_unchecked');
                }

                // Get the posted room_id
                $selected_room_id = $this->input->post('room_id');

                // Prepare schedule data
                $schedule_data = [
                    'course_id' => $this->input->post('course_id'),
                    'teacher_id' => $this->input->post('teacher_id'),
                    'academic_year' => $this->input->post('academic_year'),
                    'semester' => $this->input->post('semester'),
                    'day_of_week' => $this->input->post('day_of_week'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'room_id' => !empty($selected_room_id) ? $selected_room_id : NULL,
                    'is_active' => $is_active, // Use the value we determined above
                    'created_by' => $this->user->admin->id,
                    'notes' => $this->input->post('notes')
                ];

                // Check for overlapping schedules
                if ($this->Course_schedule_model->has_overlapping_schedules($schedule_data)) {
                    $this->session->set_flashdata('error', 'This teacher already has a schedule at this time on this day.');
                    redirect('admin/schedules/create');
                }

                // Check for room conflicts if a room is selected
                if (
                    $schedule_data['room_id'] && method_exists($this->Course_schedule_model, 'has_room_conflicts') &&
                    $this->Course_schedule_model->has_room_conflicts($schedule_data)
                ) {
                    $this->session->set_flashdata('error', 'The selected room is already booked at this time on this day.');
                    redirect('admin/schedules/create');
                }
                // Insert new schedule
                $schedule_id = $this->Course_schedule_model->insert($schedule_data);



                if ($schedule_id) {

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

        // Get room options
        $room_options = $this->Room_model->get_dropdown_options(null, true);

        // Get course credit definitions - to be used for dynamically setting duration
        $course_credit_definitions = [];
        $courses = $this->Course_model->get_all(['with' => ['credit_definition']]);
        foreach ($courses as $course) {
            if (isset($course->credit_definition_id)) {
                $course_credit_definitions[$course->id] = $course->credit_definition_id;
            }
        }

        // Get current academic year and semester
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
            'room_options' => $room_options,
            'course_credit_definitions' => $course_credit_definitions,
            'academic_year' => $academic_year,
            'semester' => $semester,
            'day_options' => $day_options,
            'semester_start' => $semester_dates['start'],
            'semester_end' => $semester_dates['end']
        ];

        // Render view
        $this->render('admin/schedules/create', $data);
    }

    // /**
    //  * Validate that end time is after start time
    //  * 
    //  * @param string $end_time End time value
    //  * @return bool True if valid, false otherwise
    //  */
    // public function check_time_range($end_time)
    // {
    //     $start_time = $this->input->post('start_time');

    //     // If start time is not set, we can't validate
    //     if (!$start_time) {
    //         return TRUE;
    //     }

    //     // Convert times to timestamps for comparison
    //     $start_timestamp = strtotime("2000-01-01 $start_time");
    //     $end_timestamp = strtotime("2000-01-01 $end_time");

    //     // Check if end time is after start time
    //     if ($end_timestamp <= $start_timestamp) {
    //         $this->form_validation->set_message('check_time_range', 'The End Time must be after the Start Time.');
    //         return FALSE;
    //     }

    //     // Check minimum duration (optional, e.g. 30 minutes)
    //     $min_duration = 30 * 60; // 30 minutes in seconds
    //     if (($end_timestamp - $start_timestamp) < $min_duration) {
    //         $this->form_validation->set_message('check_time_range', 'The session must be at least 30 minutes long.');
    //         return FALSE;
    //     }

    //     // Check maximum duration (optional, e.g. 4 hours)
    //     $max_duration = 4 * 60 * 60; // 4 hours in seconds
    //     if (($end_timestamp - $start_timestamp) > $max_duration) {
    //         $this->form_validation->set_message('check_time_range', 'The session cannot be longer than 4 hours.');
    //         return FALSE;
    //     }

    //     return TRUE;
    // }

    public function check_time_range($end_time)
    {
        $start_time = $this->input->post('start_time');

        // If start time is not set, we can't validate
        if (!$start_time) {
            return TRUE;
        }

        // Convert times to timestamps for comparison
        $start_timestamp = strtotime("2000-01-01 $start_time");
        $end_timestamp = strtotime("2000-01-01 $end_time");

        // Check if end time is after start time
        if ($end_timestamp <= $start_timestamp) {
            $this->form_validation->set_message('check_time_range', 'The End Time must be after the Start Time.');
            return FALSE;
        }

        // Check minimum duration (5 seconds)
        $min_duration = 5; // 5 seconds
        if (($end_timestamp - $start_timestamp) < $min_duration) {
            $this->form_validation->set_message('check_time_range', 'The difference must be at least 5 seconds.');
            return FALSE;
        }

        // Check maximum duration (optional, e.g. 4 hours)
        $max_duration = 4 * 60 * 60; // 4 hours in seconds
        if (($end_timestamp - $start_timestamp) > $max_duration) {
            $this->form_validation->set_message('check_time_range', 'The session cannot be longer than 4 hours.');
            return FALSE;
        }

        return TRUE;
    }

    /**
     * Create schedule for a specific course
     * 
     * @param int $course_id Course ID
     */
    public function create_for_course($course_id)
    {
        // Get course details
        $course = $this->Course_model->get($course_id);

        if (!$course) {
            $this->session->set_flashdata('error', 'Course not found.');
            redirect('admin/courses');
        }

        // Get current academic year and semester for defaults
        $academic_year = $this->_get_current_academic_year();
        $semester = $this->_get_current_semester();

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Form validation rules
            $this->form_validation->set_rules('teacher_id', 'Teacher', 'required|numeric');
            $this->form_validation->set_rules('academic_year', 'Academic Year', 'required');
            $this->form_validation->set_rules('semester', 'Semester', 'required');
            $this->form_validation->set_rules('day_of_week', 'Day of Week', 'required');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required');
            $this->form_validation->set_rules('end_time', 'End Time', 'required|callback_check_time_range');
            $this->form_validation->set_rules('room_id', 'Room', 'numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare schedule data
                $schedule_data = [
                    'course_id' => $course_id,
                    'teacher_id' => $this->input->post('teacher_id'),
                    'academic_year' => $this->input->post('academic_year'),
                    'semester' => $this->input->post('semester'),
                    'day_of_week' => $this->input->post('day_of_week'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'room_id' => $this->input->post('room_id') ? $this->input->post('room_id') : NULL,
                    'notes' => $this->input->post('notes'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $this->user->id
                ];

                // Check for overlapping schedules
                if ($this->Course_schedule_model->has_overlapping_schedules($schedule_data)) {
                    $this->session->set_flashdata('error', 'This teacher already has a schedule at this time on this day.');
                    redirect('admin/schedules/create_for_course/' . $course_id);
                }

                // Check for room conflicts if a room is selected
                if ($schedule_data['room_id'] && $this->Course_schedule_model->has_room_conflicts($schedule_data)) {
                    $this->session->set_flashdata('error', 'The selected room is already booked at this time on this day.');
                    redirect('admin/schedules/create_for_course/' . $course_id);
                }

                // Insert schedule
                $schedule_id = $this->Course_schedule_model->insert($schedule_data);

                if ($schedule_id) {
                    $this->session->set_flashdata('success', 'Course schedule created successfully.');

                    // Redirect based on form selection
                    if ($this->input->post('add_another')) {
                        redirect('admin/schedules/create_for_course/' . $course_id);
                    } else {
                        redirect('admin/courses/view/' . $course_id);
                    }
                } else {
                    $this->session->set_flashdata('error', 'Failed to create course schedule. Please try again.');
                }
            }
        }

        // Get teacher options
        $teacher_options = $this->Teacher_model->get_dropdown_options(['is_active' => 1]);

        // Get building options
        $building_options = $this->Building_model->get_dropdown_options(true);

        // Get room options
        $room_options = $this->Room_model->get_dropdown_options(null, true);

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

        // Set view data
        $data = [
            'title' => 'Create Schedule for ' . $course->name,
            'course' => $course,
            'teacher_options' => $teacher_options,
            'building_options' => $building_options,
            'room_options' => $room_options,
            'day_options' => $day_options,
            'academic_year' => $academic_year,
            'semester' => $semester
        ];

        // Render view
        $this->render('admin/schedules/create_for_course', $data);
    }

    /**
     * Edit schedule
     * 
     * @param int $id Schedule ID
     */
    public function edit($id)
    {
        $this->db->select('
    course_schedules.*,
    rooms.name as room_name,
    rooms.room_number as room_number,
    buildings.name as building_name,
    buildings.id as building_id
');
        $this->db->from('course_schedules');
        $this->db->join('rooms', 'rooms.id = course_schedules.room_id', 'left');
        $this->db->join('buildings', 'buildings.id = rooms.building_id', 'left');
        $this->db->where('course_schedules.id', $id);
        $query = $this->db->get();
        $schedule = $query->row();

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Form validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('teacher_id', 'Teacher', 'required|numeric');
            $this->form_validation->set_rules('academic_year', 'Academic Year', 'required');
            $this->form_validation->set_rules('semester', 'Semester', 'required');
            $this->form_validation->set_rules('day_of_week', 'Day of Week', 'required');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required');
            $this->form_validation->set_rules('end_time', 'End Time', 'required|callback_check_time_range');

            // Only validate room_id if it's not empty
            if (!empty($this->input->post('room_id'))) {
                $this->form_validation->set_rules('room_id', 'Room', 'numeric');
            }

            if ($this->form_validation->run() === TRUE) {
                // Handle is_active field - use the value from the checkbox or the unchecked value
                $is_active = $this->input->post('is_active');

                // If is_active not set from checkbox, use the unchecked value
                if ($is_active === NULL) {
                    $is_active = $this->input->post('is_active_unchecked');
                }

                // Process room_id - ensure it's handled correctly
                $room_id = $this->input->post('room_id');
                if (empty($room_id)) {
                    $room_id = NULL;
                }

                // Prepare schedule data
                $schedule_data = [
                    'course_id' => (int)$this->input->post('course_id'),
                    'teacher_id' => (int)$this->input->post('teacher_id'),
                    'academic_year' => $this->input->post('academic_year'),
                    'semester' => $this->input->post('semester'),
                    'day_of_week' => $this->input->post('day_of_week'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'room_id' => $room_id,
                    'notes' => $this->input->post('notes'),
                    'is_active' => $is_active,
                    'updated_at' => date('Y-m-d H:i:s')
                    // No need to include 'created_by' since we're updating an existing record
                ];

                // Check for overlapping schedules, excluding this schedule
                if ($this->Course_schedule_model->has_overlapping_schedules($schedule_data, $id)) {
                    $this->session->set_flashdata('error', 'This teacher already has a schedule at this time on this day.');
                    redirect('admin/schedules/edit/' . $id);
                }

                // Check for room conflicts if a room is selected, excluding this schedule
                if ($schedule_data['room_id'] && $this->Course_schedule_model->has_room_conflicts($schedule_data, $id)) {
                    $this->session->set_flashdata('error', 'The selected room is already booked at this time on this day.');
                    redirect('admin/schedules/edit/' . $id);
                }

                // Update schedule
                $updated = $this->Course_schedule_model->update($id, $schedule_data);

                if ($updated) {
                    $this->session->set_flashdata('success', 'Course schedule updated successfully.');
                    redirect('admin/schedules');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update course schedule. Please try again.');
                }
            }
        }

        // Get options for dropdowns
        $course_options = $this->Course_model->get_dropdown_options();
        $teacher_options = $this->Teacher_model->get_dropdown_options();
        $room_options = $this->Room_model->get_dropdown_options();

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

        // Get schedule stats
        $stats = $this->_get_schedule_stats($id);

        // Set view data
        $data = [
            'title' => 'Edit Course Schedule',
            'schedule' => $schedule,
            'course_options' => $course_options,
            'teacher_options' => $teacher_options,
            'room_options' => $room_options,
            'day_options' => $day_options,
            'stats' => $stats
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
        // Get schedule details with relations
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher', 'room']]);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Get schedule stats
        $stats = $this->_get_schedule_stats($id);

        // Set view data
        $data = [
            'title' => 'Schedule Details',
            'schedule' => $schedule,
            'stats' => $stats
        ];

        // Render view
        $this->render('admin/schedules/view', $data);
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

        // Check if there are any attendance records associated with this schedule
        $this->db->where('schedule_id', $id);
        $attendance_count = $this->db->count_all_results('attendance_records');

        if ($attendance_count > 0) {
            // Delete associated attendance records
            $this->db->where('schedule_id', $id);
            $this->db->delete('attendance_records');
        }

        // Delete the schedule
        $deleted = $this->Course_schedule_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Course schedule and all associated data deleted successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to delete course schedule. Please try again.');
        }

        redirect('admin/schedules');
    }

    /**
     * View weekly schedule calendar for admin
     */
    public function weekly_view()
    {
        // Get filters from query string
        $filters = [
            'teacher_id' => $this->input->get('teacher_id'),
            'course_id' => $this->input->get('course_id'),
            'academic_year' => $this->input->get('academic_year'),
            'semester' => $this->input->get('semester'),
            'is_active' => $this->input->get('is_active'),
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

        // Get options for filters
        $teacher_options = $this->Teacher_model->get_dropdown_options();
        $course_options = $this->Course_model->get_dropdown_options();
        $room_options = $this->Room_model->get_dropdown_options();

        // Get academic years for filter
        $this->db->select('DISTINCT(academic_year)');
        $this->db->from('course_schedules');
        $this->db->order_by('academic_year', 'DESC');
        $academic_years_query = $this->db->get();

        $academic_years = [];
        foreach ($academic_years_query->result() as $row) {
            $academic_years[$row->academic_year] = $row->academic_year;
        }

        // Day of week options for view
        $day_options = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday'
        ];

        // Get all schedules based on filters
        $this->db->select('
        course_schedules.*,
        courses.name as course_name,
        courses.code as course_code,
        teachers.full_name as teacher_name,
        teachers.nig as teacher_nig,
        rooms.name as room_name,
        rooms.room_number as room_number,
        buildings.name as building_name
    ');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id', 'left');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id', 'left');
        $this->db->join('rooms', 'rooms.id = course_schedules.room_id', 'left');
        $this->db->join('buildings', 'buildings.id = rooms.building_id', 'left');

        // Apply filters
        if (!empty($filters['teacher_id'])) {
            $this->db->where('course_schedules.teacher_id', $filters['teacher_id']);
        }

        if (!empty($filters['course_id'])) {
            $this->db->where('course_schedules.course_id', $filters['course_id']);
        }

        if (!empty($filters['academic_year'])) {
            $this->db->where('course_schedules.academic_year', $filters['academic_year']);
        }

        if (!empty($filters['semester'])) {
            $this->db->where('course_schedules.semester', $filters['semester']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('course_schedules.is_active', $filters['is_active']);
        }

        if (!empty($filters['room_id'])) {
            $this->db->where('course_schedules.room_id', $filters['room_id']);
        }

        // Get schedules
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
            'title' => 'Weekly Schedule View',
            'filters' => $filters,
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
            'room_options' => $room_options,
            'academic_years' => $academic_years,
            'day_options' => $day_options,
            'calendar_data' => $calendar_data,
            'week_start' => $monday,
            'week_end' => $sunday,
            'prev_week' => $prev_week,
            'next_week' => $next_week
        ];

        // Render view
        $this->render('admin/schedules/weekly_view', $data);
    }

    /**
     * Toggle schedule status (active/inactive)
     * 
     * @param int $id Schedule ID
     */
    public function toggle_status($id)
    {
        // Get schedule
        $schedule = $this->Course_schedule_model->get($id);

        if (!$schedule) {
            $this->session->set_flashdata('error', 'Schedule not found.');
            redirect('admin/schedules');
        }

        // Toggle status
        $new_status = $schedule->is_active ? 0 : 1;
        $updated = $this->Course_schedule_model->update($id, ['is_active' => $new_status]);

        if ($updated) {
            $status_text = $new_status ? 'activated' : 'deactivated';
            $this->session->set_flashdata('success', 'Schedule has been ' . $status_text . ' successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to update schedule status. Please try again.');
        }

        // Redirect back to previous page
        redirect($this->agent->referrer() ?: 'admin/schedules');
    }

    /**
     * Get schedule room availability
     * AJAX endpoint
     */
    public function check_room_availability()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $day_of_week = $this->input->post('day_of_week');
        $start_time = $this->input->post('start_time');
        $end_time = $this->input->post('end_time');
        $room_id = $this->input->post('room_id');
        $schedule_id = $this->input->post('schedule_id'); // Optional, for edit mode

        if (!$day_of_week || !$start_time || !$end_time || !$room_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Missing required parameters']));
            return;
        }

        // Check if room is available
        $is_available = $this->Course_schedule_model->is_room_available(
            $room_id,
            $day_of_week,
            $start_time,
            $end_time,
            $schedule_id
        );

        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => $is_available ? 'success' : 'error',
            'message' => $is_available ? 'Room is available' : 'Room is already booked at this time'
        ]));
    }

    /* Helper methods */

    /**
     * Generate weekly calendar data
     * 
     * @param string $monday Monday date in Y-m-d format
     * @param array $schedules Array of schedule objects
     * @return array Calendar data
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
            // Skip if no day_of_week
            if (!isset($schedule->day_of_week)) {
                continue;
            }

            $day = strtolower($schedule->day_of_week);

            // Skip if day not in our days array
            if (!in_array($day, $days)) {
                continue;
            }

            // Convert times
            $start_time = date('H:i:s', strtotime($schedule->start_time));
            $end_time = date('H:i:s', strtotime($schedule->end_time));

            // Find time slots between start and end
            $current = strtotime($start_time);
            $end = strtotime($end_time);

            while ($current < $end) {
                $slot = date('H:i:s', $current);

                if (in_array($slot, $time_slots)) {
                    $calendar[$slot][$day] = $schedule;
                }

                $current = strtotime('+30 minutes', $current);
            }
        }

        return [
            'days' => $days,
            'day_dates' => $day_dates,
            'time_slots' => $time_slots,
            'calendar' => $calendar
        ];
    }

    /**
     * Get statistics for a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @return object Statistics
     */
    private function _get_schedule_stats($schedule_id)
    {
        // Get total sessions
        $this->db->where('schedule_id', $schedule_id);
        $total_sessions = $this->db->count_all_results('attendance_records');

        // Get active sessions
        $this->db->where([
            'schedule_id' => $schedule_id,
            'status' => 'present'
        ]);
        $active_sessions = $this->db->count_all_results('attendance_records');

        // Get teacher assignments
        $this->db->select('teacher_id');
        $this->db->from('course_schedules');
        $this->db->where('id', $schedule_id);
        $schedule = $this->db->get()->row();

        $teacher_assignments = 0;
        if ($schedule) {
            $this->db->where('teacher_id', $schedule->teacher_id);
            $teacher_assignments = $this->db->count_all_results('course_schedules');
        }

        return (object) [
            'total_sessions' => $total_sessions,
            'active_sessions' => $active_sessions,
            'teacher_assignments' => $teacher_assignments
        ];
    }

    /**
     * Get current academic year
     * 
     * @return string Current academic year
     */
    private function _get_current_academic_year()
    {
        $current_year = date('Y');
        $current_month = date('n');

        // If we're in second half of year, academic year is current/next
        // Otherwise it's previous/current
        if ($current_month >= 7) {
            return $current_year . '/' . ($current_year + 1);
        } else {
            return ($current_year - 1) . '/' . $current_year;
        }
    }

    /**
     * Get current semester
     * 
     * @return string Current semester
     */
    private function _get_current_semester()
    {
        $current_month = date('n');

        // First semester: July-December (7-12)
        // Second semester: January-May (1-5)
        // Summer semester: June (6)
        if ($current_month >= 7 && $current_month <= 12) {
            return '1';
        } elseif ($current_month >= 1 && $current_month <= 5) {
            return '2';
        } else {
            return 'summer';
        }
    }

    /**
     * Get date range for a semester
     * 
     * @param string $academic_year Academic year in format YYYY/YYYY
     * @param string $semester Semester (1, 2, or summer)
     * @return array Start and end dates for the semester
     */
    private function _get_semester_dates($academic_year, $semester)
    {
        // Split academic year (e.g., "2024/2025" -> [2024, 2025])
        $years = explode('/', $academic_year);

        if (count($years) !== 2) {
            // Default to current year if format is incorrect
            $year1 = date('Y');
            $year2 = $year1 + 1;
        } else {
            $year1 = (int)$years[0]; // First year
            $year2 = (int)$years[1]; // Second year
        }

        // Define semester date ranges
        switch ($semester) {
            case '1': // First semester (typically July/August - December)
                $start_date = $year1 . '-07-15'; // July 15th of first year
                $end_date = $year1 . '-12-31';   // December 31st of first year
                break;

            case '2': // Second semester (typically January - May/June)
                $start_date = $year2 . '-01-01'; // January 1st of second year
                $end_date = $year2 . '-05-31';   // May 31st of second year
                break;

            case 'summer': // Summer semester (typically June - July)
                $start_date = $year2 . '-06-01'; // June 1st of second year
                $end_date = $year2 . '-07-14';   // July 14th of second year
                break;

            default: // Default to current date and 3 months ahead
                $start_date = date('Y-m-d');
                $end_date = date('Y-m-d', strtotime('+3 months'));
        }

        // Make sure dates are valid - use current date if they're in the past
        $current_date = date('Y-m-d');
        if (strtotime($start_date) < strtotime($current_date)) {
            $start_date = $current_date;
        }

        return [
            'start' => $start_date,
            'end' => $end_date
        ];
    }
    /**
     * Get room availability for a specific day and time
     * 
     * @param int $room_id Room ID
     * @param string $day_of_week Day of week
     * @param string $start_time Start time
     * @param string $end_time End time
     * @param int|null $exclude_id Schedule ID to exclude (for edit mode)
     * @return array Available and booked times
     */
    public function get_room_availability()
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $room_id = $this->input->post('room_id');
        $day_of_week = $this->input->post('day_of_week');
        $date = $this->input->post('date'); // Optional specific date

        if (!$room_id || !$day_of_week) {
            $this->output->set_status_header(400);
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Missing required parameters']));
            return;
        }

        // Get room details
        $room = $this->Room_model->get($room_id, ['with' => ['building']]);
        if (!$room) {
            $this->output->set_status_header(404);
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Room not found']));
            return;
        }

        // Get schedules for this room on this day
        $this->db->select('
            course_schedules.*,
            courses.name as course_name, 
            courses.code as course_code,
            teachers.full_name as teacher_name
        ');
        $this->db->from('course_schedules');
        $this->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->db->join('teachers', 'teachers.id = course_schedules.teacher_id');
        $this->db->where('course_schedules.room_id', $room_id);
        $this->db->where('course_schedules.day_of_week', $day_of_week);
        $this->db->where('course_schedules.is_active', 1);
        $this->db->order_by('course_schedules.start_time', 'ASC');

        $schedules = $this->db->get()->result();

        // Prepare time slots (from 7 AM to 9 PM in 30-minute intervals)
        $slots = [];
        $current = strtotime('07:00:00');
        $end = strtotime('21:00:00');

        while ($current <= $end) {
            $time = date('H:i:s', $current);
            $slots[$time] = [
                'time' => date('H:i', $current),
                'available' => true,
                'schedule' => null
            ];

            $current = strtotime('+30 minutes', $current);
        }

        // Mark booked slots
        foreach ($schedules as $schedule) {
            $start = strtotime($schedule->start_time);
            $end = strtotime($schedule->end_time);

            $current = $start;
            while ($current < $end) {
                $time = date('H:i:s', $current);

                if (isset($slots[$time])) {
                    $slots[$time]['available'] = false;
                    $slots[$time]['schedule'] = [
                        'id' => $schedule->id,
                        'course' => $schedule->course_name . ' (' . $schedule->course_code . ')',
                        'teacher' => $schedule->teacher_name,
                        'time' => date('H:i', strtotime($schedule->start_time)) . ' - ' . date('H:i', strtotime($schedule->end_time))
                    ];
                }

                $current = strtotime('+30 minutes', $current);
            }
        }

        // Return response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'room' => [
                'id' => $room->id,
                'name' => $room->name,
                'number' => $room->room_number,
                'building' => $room->building->name,
                'capacity' => $room->capacity
            ],
            'day' => ucfirst($day_of_week),
            'slots' => array_values($slots) // Convert to indexed array
        ]));
    }
}
