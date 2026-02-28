<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Schedules Controller
 * Handles course schedules management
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
            'Course_model',
            'Teacher_model'
        ]);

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
            'is_active' => $this->input->get('is_active')
        ];

        // Set up pagination
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;

        // Get schedules with attendance data
        $schedule_data = $this->Course_schedule_model->get_with_attendance_data($filters, $limit, $offset);

        // Get options for filters
        $teacher_options = $this->Teacher_model->get_dropdown_options();
        $course_options = $this->Course_model->get_dropdown_options();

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
            'schedules' => $schedule_data['records'],
            'filters' => $filters,
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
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

    /**
     * Create new schedule
     */
    public function create()
    {
        // Get current academic year and semester for defaults
        $academic_year = $this->_get_current_academic_year();
        $semester = $this->_get_current_semester();

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Form validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('teacher_id', 'Teacher', 'required|numeric');
            $this->form_validation->set_rules('academic_year', 'Academic Year', 'required');
            $this->form_validation->set_rules('semester', 'Semester', 'required');
            $this->form_validation->set_rules('day_of_week', 'Day of Week', 'required');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required');
            $this->form_validation->set_rules('end_time', 'End Time', 'required');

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
                    'notes' => $this->input->post('notes'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $this->user->id
                ];

                // Insert schedule
                $schedule_id = $this->Course_schedule_model->insert($schedule_data);

                if ($schedule_id) {
                    $this->session->set_flashdata('success', 'Course schedule created successfully.');
                    redirect('admin/schedules');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create course schedule. Please try again.');
                }
            }
        }

        // Get options for dropdowns
        $course_options = $this->Course_model->get_dropdown_options(['is_active' => 1]);
        $teacher_options = $this->Teacher_model->get_dropdown_options(['is_active' => 1]);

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
            'title' => 'Create Course Schedule',
            'course_options' => $course_options,
            'teacher_options' => $teacher_options,
            'day_options' => $day_options,
            'academic_year' => $academic_year,
            'semester' => $semester
        ];

        // Render view
        $this->render('admin/schedules/create', $data);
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
            $this->form_validation->set_rules('end_time', 'End Time', 'required');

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
                    'room' => $this->input->post('room'),
                    'building' => $this->input->post('building'),
                    'notes' => $this->input->post('notes'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $this->user->id
                ];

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
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($id);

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
            $this->form_validation->set_rules('end_time', 'End Time', 'required');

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
                    'notes' => $this->input->post('notes'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $this->user->id
                ];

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
        $schedule = $this->Course_schedule_model->get($id, ['with' => ['course', 'teacher']]);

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
     * Weekly schedule view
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
            'room' => $this->input->get('room'),
            'building' => $this->input->get('building')
        ];

        // Get week range
        $week = $this->input->get('week');

        if ($week) {
            list($week_start, $week_end) = explode(',', $week);
        } else {
            // Default to current week (Monday to Sunday)
            $current_day = date('N'); // 1 (Monday) to 7 (Sunday)
            $days_from_monday = $current_day - 1;
            $week_start = date('Y-m-d', strtotime('-' . $days_from_monday . ' days'));
            $week_end = date('Y-m-d', strtotime('+' . (6 - $days_from_monday) . ' days'));
        }

        // Previous and next week
        $prev_week_start = date('Y-m-d', strtotime($week_start . ' -7 days'));
        $prev_week_end = date('Y-m-d', strtotime($week_end . ' -7 days'));
        $next_week_start = date('Y-m-d', strtotime($week_start . ' +7 days'));
        $next_week_end = date('Y-m-d', strtotime($week_end . ' +7 days'));

        $prev_week = $prev_week_start . ',' . $prev_week_end;
        $next_week = $next_week_start . ',' . $next_week_end;

        // Days of the week
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        // Generate dates for each day
        $day_dates = [];
        $current = strtotime($week_start);

        foreach ($days as $index => $day) {
            $day_dates[$day] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }

        // Get schedules for the week
        $schedules = $this->Course_schedule_model->get_weekly_schedules(
            $week_start,
            $week_end,
            $filters
        );

        // Time slots (30-minute intervals from 07:00 to 22:00)
        $time_slots = [];
        $current_time = strtotime('07:00:00');
        $end_time = strtotime('22:00:00');

        while ($current_time <= $end_time) {
            $time_slots[] = date('H:i:s', $current_time);
            $current_time = strtotime('+30 minutes', $current_time);
        }

        // Create a grid of schedules by time slot and day
        $schedule_grid = [];
        foreach ($time_slots as $time) {
            $schedule_grid[$time] = [];

            foreach ($days as $day) {
                $schedule_grid[$time][$day] = null;
            }
        }

        // Fill the grid with schedules
        foreach ($schedules as $schedule) {
            $day = $schedule->day_of_week;
            $start_time = date('H:i:s', strtotime($schedule->start_time));
            $end_time = date('H:i:s', strtotime($schedule->end_time));

            // Find time slots between start and end
            $current = strtotime($start_time);
            $end = strtotime($end_time);

            while ($current < $end) {
                $slot = date('H:i:s', $current);

                if (isset($schedule_grid[$slot][$day])) {
                    $schedule_grid[$slot][$day] = $schedule;
                }

                $current = strtotime('+30 minutes', $current);
            }
        }

        // Get options for filters
        $teacher_options = $this->Teacher_model->get_dropdown_options();
        $course_options = $this->Course_model->get_dropdown_options();

        // Get unique academic years from schedules
        $this->db->select('DISTINCT(academic_year)');
        $this->db->from('course_schedules');
        $this->db->order_by('academic_year', 'DESC');
        $academic_years_query = $this->db->get();

        $academic_years = [];
        foreach ($academic_years_query->result() as $row) {
            $academic_years[$row->academic_year] = $row->academic_year;
        }

        // Set view data
        $data = [
            'title' => 'Weekly Schedule View',
            'filters' => $filters,
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
            'academic_years' => $academic_years,
            'week_start' => $week_start,
            'week_end' => $week_end,
            'prev_week' => $prev_week,
            'next_week' => $next_week,
            'days' => $days,
            'day_dates' => $day_dates,
            'time_slots' => $time_slots,
            'schedule_grid' => $schedule_grid,
            'day_options' => [
                'monday' => 'Monday',
                'tuesday' => 'Tuesday',
                'wednesday' => 'Wednesday',
                'thursday' => 'Thursday',
                'friday' => 'Friday',
                'saturday' => 'Saturday',
                'sunday' => 'Sunday'
            ]
        ];

        // Render view
        $this->render('admin/schedules/weekly_view', $data);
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
}
