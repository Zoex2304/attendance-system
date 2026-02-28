<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Socket.IO Library for CodeIgniter
 * 
 * Handles emitting events to Socket.IO server
 */
class Socket_io
{
    /**
     * CodeIgniter instance
     * @var object
     */
    protected $CI;

    /**
     * Socket.IO configuration
     * @var array
     */
    protected $config;

    /**
     * Debug mode
     * @var boolean
     */
    protected $debug;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Get CI instance
        $this->CI = &get_instance();

        // Load config
        $this->CI->config->load('socket_io', TRUE);
        $this->config = $this->CI->config->item('socket_io');

        // Set debug mode
        $this->debug = isset($this->config['socket_debug']) ? $this->config['socket_debug'] : FALSE;

        // Log initialization
        $this->log_message('info', 'Socket.IO library initialized');
    }

    /**
     * Emit an attendance recorded event
     * Modified to ensure proper event propagation for manual entries
     * 
     * @param int $session_id Session ID
     * @param int $student_id Student ID
     * @param string $method Attendance method
     * @return bool Success status
     */
    public function emit_attendance_recorded($session_id, $student_id, $method = 'unknown')
    {
        // Validate inputs
        if (!$session_id || !$student_id) {
            $this->log_message('error', 'Invalid attendance data: missing session_id or student_id');
            return FALSE;
        }

        // Check if Socket.IO is enabled
        if (!$this->is_enabled()) {
            $this->log_message('debug', 'Socket.IO is disabled, skipping emit');
            return FALSE;
        }

        // Load required models
        $this->CI->load->model('Student_model');

        // Get student details
        $student = $this->CI->Student_model->get($student_id);

        if (!$student) {
            $this->log_message('error', "Student not found for ID: {$student_id}");
            return FALSE;
        }

        // Prepare attendance data
        $attendance_data = [
            'session_id' => $session_id,
            'student_id' => $student_id,
            'nim' => $student->nim,
            'full_name' => $student->full_name,
            'attendance_time' => date('Y-m-d H:i:s'),
            'attendance_method' => $method
        ];

        // IMPORTANT: Emit both event types to ensure all clients receive updates
        $success1 = $this->emit('attendance-recorded', $attendance_data);
        $success2 = $this->emit('new-attendance', $attendance_data);

        // Log the emit action
        $this->log_message('info', "Emitted attendance events for student {$student->full_name} ({$student->nim}) using method {$method}");

        return $success1 && $success2;
    }

    /**
     * Emit a session ended event
     * 
     * @param int $session_id Session ID
     * @param string $reason Reason for session ending
     * @return bool Success status
     */
    public function emit_session_ended($session_id, $reason = 'Session time completed')
    {
        // Validate input
        if (!$session_id) {
            $this->log_message('error', 'Invalid session data: missing session_id');
            return FALSE;
        }

        // Check if Socket.IO is enabled
        if (!$this->is_enabled()) {
            $this->log_message('debug', 'Socket.IO is disabled, skipping emit');
            return FALSE;
        }

        // Prepare session data
        $session_data = [
            'session_id' => $session_id,
            'reason' => $reason,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // Emit event
        return $this->emit('session-ended', $session_data);
    }

    /**
     * Emit a session status change event
     * 
     * @param int $session_id Session ID
     * @param string $status New status
     * @param string $message Optional message
     * @return bool Success status
     */
    public function emit_session_status_changed($session_id, $status, $message = '')
    {
        // Validate inputs
        if (!$session_id || !$status) {
            $this->log_message('error', 'Invalid session data: missing session_id or status');
            return FALSE;
        }

        // Check if Socket.IO is enabled
        if (!$this->is_enabled()) {
            $this->log_message('debug', 'Socket.IO is disabled, skipping emit');
            return FALSE;
        }

        // Prepare session data
        $session_data = [
            'session_id' => $session_id,
            'status' => $status,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // Emit event
        $result = $this->emit('session-status-changed', $session_data);

        // If status is "deactivated" or "deleted", also emit session-ended event
        if ($result && ($status === 'deactivated' || $status === 'deleted')) {
            $this->emit_session_ended($session_id, "Session {$status} by teacher");
        }

        return $result;
    }

    /**
     * Emit an event to the Socket.IO server
     * 
     * @param string $event Event name
     * @param array $data Event data
     * @return bool Success status
     */
    /**
     * Emit an event to the Socket.IO server
     * 
     * @param string $event Event name
     * @param array $data Event data
     * @return bool Success status
     */
    public function emit($event, $data)
    {
        // Check if Socket.IO is enabled
        if (!$this->is_enabled()) {
            $this->log_message('debug', 'Socket.IO is disabled, skipping emit');
            return FALSE;
        }

        // Get server config
        $server = isset($this->config['socket_server']) ? $this->config['socket_server'] : [];
        $host = isset($server['host']) ? $server['host'] : 'localhost';
        $port = isset($server['port']) ? $server['port'] : 3000;
        $path = isset($server['path']) ? $server['path'] : '/socket.io';
        $endpoint = "/api/emit";

        // Prepare request URL
        $url = "http://{$host}:{$port}{$endpoint}";

        // Prepare request data
        $request_data = [
            'event' => $event,
            'data' => $data
        ];

        // Log the emit request
        $this->log_message('debug', "Emitting event to Socket.IO server: {$event}");

        // Use cURL to send request
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-API-Key: ' . $this->get_api_key()
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 seconds timeout

        // jika menggunakan self-signed certificate, tambahkan ini:
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        // Execute cURL request
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Handle errors
        if ($error) {
            $this->log_message('error', "Socket.IO emit failed: {$error}");
            return FALSE;
        }

        // Check response
        if ($http_code !== 200) {
            $this->log_message('error', "Socket.IO emit failed with HTTP code {$http_code}: {$response}");
            return FALSE;
        }

        // Parse response
        $response_data = json_decode($response, TRUE);

        // Check if emit was successful
        if (!isset($response_data['success']) || $response_data['success'] !== TRUE) {
            $error_message = isset($response_data['message']) ? $response_data['message'] : 'Unknown error';
            $this->log_message('error', "Socket.IO emit failed: {$error_message}");
            return FALSE;
        }

        $this->log_message('info', "Socket.IO emit successful: {$event}");
        return TRUE;
    }

    /**
     * Check if Socket.IO is enabled
     * 
     * @return bool Whether Socket.IO is enabled
     */
    public function is_enabled()
    {
        return isset($this->config['socket_enabled']) && $this->config['socket_enabled'] === TRUE;
    }

    /**
     * Get API key for Socket.IO server
     * 
     * @return string API key
     */
    protected function get_api_key()
    {
        // Use configured API key or generate a simple one
        return isset($this->config['api_key']) ? $this->config['api_key'] : md5('attendance_system_socket_io');
    }

    /**
     * Log a message
     * 
     * @param string $level Log level
     * @param string $message Message
     */
    protected function log_message($level, $message)
    {
        if ($this->debug || $level === 'error') {
            log_message($level, "Socket.IO: {$message}");
        }
    }
}
