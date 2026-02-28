<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Student Dashboard Controller
 */
class Dashboard extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model([
            'Student_model',
            'Course_model',
            'Course_schedule_model',
            'Attendance_record_model',
            'Course_enrolment_model',
            'Program_model'
        ]);
    }

    public function index()
    {
        // Get student details with program information
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$student) {
            show_error('Student profile not found.');
        }

        // Get program information
        $program = $this->Program_model->get($student->program_id);
        if ($program) {
            $student->program = $program;
        }

        // Get current day and time
        $current_day = strtolower(date('l'));
        $current_time = date('H:i:s');

        // Get dashboard data
        $data = [
            'title' => 'Student Dashboard',
            'student' => $student,
            'stats' => $this->_get_dashboard_stats($student->id),
            'active_sessions' => $this->Course_schedule_model->get_active_schedules_for_student(
                $student->id,
                $current_day,
                $current_time
            ),
            'upcoming_sessions' => $this->Course_schedule_model->get_upcoming_schedules_for_student(
                $student->id,
                $current_day,
                $current_time
            ),
            'recent_attendance' => $this->_get_recent_attendance($student->id),
            'attendance_chart_data' => $this->_get_attendance_chart_data($student->id)
        ];
        // echo "<pre>";
        // print_r($data);
        // echo "</pre>";
        // die();
        $this->render('student/dashboard/index', $data);
    }

    private function _get_dashboard_stats($student_id)
    {
        // Get attendance statistics from view
        $this->db->select('
            SUM(total_sessions) as total_sessions,
            SUM(present_count + late_count + excused_count) as attended_sessions,
            AVG(attendance_percentage) as attendance_rate,
            SUM(present_count) as present_count,
            SUM(late_count) as late_count,
            SUM(absent_count) as absent_count,
            SUM(excused_count) as excused_count
        ');
        $this->db->from('attendance_statistics_view');
        $this->db->where('student_id', $student_id);

        $query = $this->db->get();
        $stats = $query->row();

        // Calculate monthly stats
        $month_start = date('Y-m-01');
        $month_end = date('Y-m-t');

        $this->db->select('
            SUM(total_sessions) as total_sessions,
            SUM(present_count + late_count + excused_count) as attended_sessions,
            AVG(attendance_percentage) as attendance_rate
        ');
        $this->db->from('attendance_statistics_view');
        $this->db->where('student_id', $student_id);
        $this->db->where('DATE(created_at) >=', $month_start);
        $this->db->where('DATE(created_at) <=', $month_end);

        $month_query = $this->db->get();
        $month_stats = $month_query->row();

        // Get attendance method counts
        $methods = $this->Attendance_record_model->get_attendance_method_counts($student_id);

        return [
            'total_sessions' => $stats->total_sessions ?? 0,
            'attended_sessions' => $stats->attended_sessions ?? 0,
            'attendance_rate' => $stats->attendance_rate ?? 0,
            'month_sessions' => $month_stats->total_sessions ?? 0,
            'month_attended' => $month_stats->attended_sessions ?? 0,
            'month_rate' => $month_stats->attendance_rate ?? 0,
            'present_count' => $stats->present_count ?? 0,
            'late_count' => $stats->late_count ?? 0,
            'absent_count' => $stats->absent_count ?? 0,
            'excused_count' => $stats->excused_count ?? 0,
            'qr_scans' => $methods['qr_code'] ?? 0,
            'code_entries' => $methods['random_code'] ?? 0,
            'manual_entries' => $methods['nim_input'] ?? 0
        ];
    }

    private function _get_recent_attendance($student_id, $limit = 5)
    {
        $this->db->select('
            ar.*,
            cs.day_of_week,
            cs.start_time,
            cs.end_time,
            c.name as course_name,
            c.code as course_code
        ');
        $this->db->from('attendance_records ar');
        $this->db->join('course_schedules cs', 'cs.id = ar.schedule_id');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->where('ar.student_id', $student_id);
        $this->db->order_by('ar.attendance_time', 'DESC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    private function _get_attendance_chart_data($student_id)
    {
        $this->db->select('
            c.name as course_name,
            c.code as course_code,
            COUNT(ar.id) as attendance_count,
            (
                SELECT COUNT(*) 
                FROM course_schedules cs2
                JOIN course_enrolments ce2 ON 
                    ce2.course_id = cs2.course_id AND 
                    ce2.academic_year = cs2.academic_year AND 
                    ce2.semester = cs2.semester
                WHERE cs2.course_id = c.id
                AND ce2.student_id = ' . $student_id . '
                AND ce2.status = "active"
            ) as total_sessions
        ');
        $this->db->from('attendance_records ar');
        $this->db->join('course_schedules cs', 'cs.id = ar.schedule_id');
        $this->db->join('courses c', 'c.id = cs.course_id');
        $this->db->join('course_enrolments ce', '
            ce.course_id = cs.course_id AND 
            ce.academic_year = cs.academic_year AND 
            ce.semester = cs.semester AND
            ce.student_id = ar.student_id
        ');
        $this->db->where('ar.student_id', $student_id);
        $this->db->where('ce.status', 'active');
        $this->db->group_by('c.id');
        $this->db->order_by('c.name', 'ASC');

        $query = $this->db->get();
        $results = $query->result();

        $data = [];
        foreach ($results as $result) {
            $percentage = ($result->total_sessions > 0)
                ? round(($result->attendance_count / $result->total_sessions) * 100, 2)
                : 0;

            $data[] = [
                'course' => $result->course_code,
                'attended' => (int)$result->attendance_count,
                'total' => (int)$result->total_sessions,
                'percentage' => $percentage
            ];
        }

        return $data;
    }
}
