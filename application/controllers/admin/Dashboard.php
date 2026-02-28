<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Dashboard Controller
 * Handles admin dashboard functionality by leveraging various summary views.
 */
class Dashboard extends Admin_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load necessary models
        $this->load->model([
            'Student_model',
            'Program_model',
            'Course_model',
            'Attendance_record_model',
            'Course_enrolment_model',
            'Course_schedule_model',
            'Teacher_model'
        ]);
    }

    /**
     * Dashboard index: Gathers all data and renders the view.
     */
    public function index()
    {
        // Prepare data for the view
        $this->data['title'] = 'Admin Dashboard';
        $this->data['stats'] = $this->_get_dashboard_stats();
        $this->data['todays_classes'] = $this->_get_todays_classes();
        $this->data['problematic_students'] = $this->_get_problematic_students(5);
        $this->data['course_performance'] = $this->_get_course_performance_data(5);
        $this->data['attendance_chart_data'] = $this->_get_attendance_chart_data(7);
        // echo "<pre>";
        // print_r($this->data);
        // echo "</pre>";
        // die();
        // Render the main dashboard view with all the data
        $this->render('admin/dashboard/index', $this->data);
    }

    /**
     * Gathers all the main statistics for the top cards.
     * @return array An array of statistics.
     */
    private function _get_dashboard_stats()
    {
        // [FIXED] Get summary for today's attendance using a more robust query
        $today_summary = $this->db->select('
                SUM(total_attendance_records) as total_records, 
                AVG(daily_attendance_rate) as avg_rate
            ')
            ->from('v_daily_attendance_report')
            ->where('attendance_date', date('Y-m-d'))
            ->get()->row();

        // [FIXED] Get count of classes today reliably
        $classes_today_count = $this->db->from('v_daily_attendance_report')
            ->where('attendance_date', date('Y-m-d'))
            ->count_all_results();

        $active_sessions_now = $this->Course_schedule_model->get_currently_active();

        return [
            'total_students' => $this->db->count_all('students'),
            'total_teachers' => $this->db->count_all('teachers'),
            'total_courses' => $this->db->count_all('courses'),
            'classes_today' => $classes_today_count,
            'attendance_today' => $today_summary ? (int)$today_summary->total_records : 0,
            'attendance_rate_today' => $today_summary ? round((float)$today_summary->avg_rate, 1) : 0,
            'problematic_students_count' => $this->db->count_all_results('v_problematic_attendance'),
            'active_sessions_now' => $active_sessions_now,
            'active_sessions_now_count' => count($active_sessions_now),
        ];
    }

    /**
     * Fetches today's class schedule from the daily report view.
     */
    private function _get_todays_classes($limit = 5)
    {
        $this->db->from('v_daily_attendance_report');
        $this->db->where('attendance_date', date('Y-m-d'));
        $this->db->order_by('start_time', 'ASC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    /**
     * Fetches students with the most critical attendance issues.
     */
    private function _get_problematic_students($limit = 5)
    {
        $this->db->from('v_problematic_attendance');
        $this->db->order_by('problem_level', 'ASC');
        $this->db->order_by('attendance_rate', 'ASC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    /**
     * Fetches top and bottom performing courses based on attendance rate.
     */
    private function _get_course_performance_data($limit = 5)
    {
        $top_courses = $this->db->from('v_attendance_summary_course')
            ->order_by('class_attendance_rate', 'DESC')
            ->limit($limit)
            ->get()->result();

        $bottom_courses = $this->db->from('v_attendance_summary_course')
            ->where('class_attendance_rate IS NOT NULL')
            ->order_by('class_attendance_rate', 'ASC')
            ->limit($limit)
            ->get()->result();

        return ['top' => $top_courses, 'bottom' => $bottom_courses];
    }

    /**
     * Gathers attendance data for charting, bypassing the faulty view.
     */
    private function _get_attendance_chart_data($days = 7)
    {
        // [FIXED] Rewrote the query to avoid using the problematic 'v_attendance_trends' view
        $start_date = date('Y-m-d', strtotime("-{$days} days +1 day"));

        $this->db->select("
            DATE(attendance_time) as attendance_date,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as daily_present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as daily_late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as daily_absent,
            SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as daily_excused
        ");
        $this->db->from('attendance_records');
        $this->db->where('DATE(attendance_time) >=', $start_date);
        $this->db->group_by('DATE(attendance_time)');
        $this->db->order_by('attendance_date', 'ASC');
        $results = $this->db->get()->result_array();

        $results_by_date = array_column($results, null, 'attendance_date');
        $chart_data = [];

        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $date_key = date('D, M j', strtotime($date));

            if (isset($results_by_date[$date])) {
                $row = $results_by_date[$date];
                $chart_data[$date_key] = [
                    'present' => (int)$row['daily_present'],
                    'late'    => (int)$row['daily_late'],
                    'absent'  => (int)$row['daily_absent'],
                    'excused' => (int)$row['daily_excused'],
                ];
            } else {
                $chart_data[$date_key] = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
            }
        }

        return array_reverse($chart_data, true);
    }
}
