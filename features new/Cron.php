<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Cron.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Cron Controller
 * Handles scheduled tasks like generating attendance sessions
 * This should be called by a cron job or scheduled task
 */
class Cron extends CI_Controller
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
            'Attendance_session_model'
        ]);

        // Load libraries
        $this->load->library('log_library');

        // Only allow access from CLI or with a secret key
        if (!$this->input->is_cli_request() && $this->input->get('key') !== $this->config->item('cron_secret_key')) {
            show_error('Direct access to this resource is not allowed.', 403);
        }
    }

    /**
     * Generate attendance sessions
     * This will generate sessions for the next week for all active schedules
     */
    public function generate_sessions()
    {
        $this->log_message('info', 'Starting automatic session generation');

        // Get all active schedules
        $this->db->where('is_active', 1);
        $schedules = $this->db->get('course_schedules')->result();

        $sessions_created = 0;

        // Calculate date range - from tomorrow to next week
        $start_date = date('Y-m-d', strtotime('+1 day'));
        $end_date = date('Y-m-d', strtotime('+8 days')); // One week + 1 day to ensure the whole week is covered

        foreach ($schedules as $schedule) {
            // For each schedule, generate sessions for the next week
            $generated = $this->Course_schedule_model->generate_sessions(
                $schedule->id,
                $start_date,
                $end_date
            );

            $sessions_created += $generated;

            if ($generated > 0) {
                $this->log_message('debug', "Generated $generated sessions for schedule $schedule->id");
            }
        }

        $this->log_message('info', "Session generation complete. Created $sessions_created sessions");

        if ($this->input->is_cli_request()) {
            echo "Session generation complete. Created $sessions_created sessions\n";
        } else {
            echo json_encode([
                'status' => 'success',
                'message' => "Created $sessions_created sessions"
            ]);
        }
    }

    /**
     * Activate today's sessions
     * This will activate all sessions for today
     */
    public function activate_today()
    {
        $this->log_message('info', 'Activating today\'s attendance sessions');

        $today = date('Y-m-d');

        // First, check for any inactive sessions for today that should be active
        $this->db->where('session_date', $today);
        $this->db->where('is_active', 0);
        $inactive_sessions = $this->db->get('attendance_sessions')->result();

        // Check each inactive session to see if it should be activated
        $activated = 0;

        foreach ($inactive_sessions as $session) {
            // Check if there's an exception for this schedule today
            $exception = $this->Schedule_exception_model->has_exception($session->schedule_id, $today);

            if (!$exception || $exception->exception_type != 'cancel') {
                // No exception, or not a cancellation - activate the session
                $this->db->where('id', $session->id);
                $this->db->update('attendance_sessions', ['is_active' => 1]);
                $activated++;
            }
        }

        $this->log_message('info', "Session activation complete. Activated $activated sessions");

        if ($this->input->is_cli_request()) {
            echo "Session activation complete. Activated $activated sessions\n";
        } else {
            echo json_encode([
                'status' => 'success',
                'message' => "Activated $activated sessions"
            ]);
        }
    }

    /**
     * Cleanup old sessions
     * This will deactivate sessions from previous days
     */
    public function cleanup_sessions()
    {
        $this->log_message('info', 'Cleaning up old attendance sessions');

        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // Deactivate any sessions from before today
        $this->db->where('session_date <', date('Y-m-d'));
        $this->db->where('is_active', 1);
        $this->db->update('attendance_sessions', ['is_active' => 0]);

        $deactivated = $this->db->affected_rows();

        $this->log_message('info', "Session cleanup complete. Deactivated $deactivated old sessions");

        if ($this->input->is_cli_request()) {
            echo "Session cleanup complete. Deactivated $deactivated old sessions\n";
        } else {
            echo json_encode([
                'status' => 'success',
                'message' => "Deactivated $deactivated old sessions"
            ]);
        }
    }

    /**
     * Log a message to the application logs
     * 
     * @param string $level Log level
     * @param string $message Message to log
     */
    private function log_message($level, $message)
    {
        // System log
        log_message($level, 'CRON: ' . $message);

        // Application log
        $this->log_library->log($level, 'CRON: ' . $message);
    }

    /**
     * Main method to run all tasks
     * This will run all scheduled tasks in sequence
     */
    public function run_all()
    {
        $this->log_message('info', 'Running all scheduled tasks');

        // Run all tasks
        $this->cleanup_sessions();
        $this->activate_today();
        $this->generate_sessions();

        $this->log_message('info', 'All scheduled tasks completed');

        if ($this->input->is_cli_request()) {
            echo "All scheduled tasks completed\n";
        } else {
            echo json_encode([
                'status' => 'success',
                'message' => "All scheduled tasks completed"
            ]);
        }
    }
}
