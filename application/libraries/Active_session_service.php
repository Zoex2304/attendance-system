<?php
// Path: application/libraries/Active_session_service.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Active Session Service
 * 
 * This service handles finding and managing active sessions based on the teacher's schedule
 * Enhanced with improved real-time support, better error handling, and automatic session transitions
 */
class Active_session_service
{
    protected $CI;
    protected $debug = true;
    protected $cache = [];
    protected $cache_ttl = 60; // Cache lifetime in seconds

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->CI = &get_instance();

        // Load required models
        $this->CI->load->model([
            'Course_schedule_model',
            'Attendance_session_model',
            'Teacher_model',
            'Course_model',
            'Schedule_exception_model'
        ]);
    }

    /**
     * Get the current active session for a teacher based on schedule
     * Enhanced with more reliable session creation and better caching
     * 
     * @param int $teacher_id Teacher ID
     * @param bool $create_if_none Whether to create a session if none exists
     * @param bool $force_create Force creation even if session exists but is inactive
     * @return object|null Active session or null if none found
     */
    public function get_current_active_session($teacher_id, $create_if_none = true, $force_create = false)
    {
        // Check cache first to reduce database load
        $cache_key = "active_session_{$teacher_id}";
        if (!$force_create && isset($this->cache[$cache_key]) && $this->cache[$cache_key]['expires'] > time()) {
            $this->log_debug("Returning cached active session for teacher ID {$teacher_id}");
            return $this->cache[$cache_key]['data'];
        }

        $this->log_debug("Getting current active session for teacher ID {$teacher_id}");

        // Get current day and time
        $current_day = strtolower(date('l')); // Returns lowercase day (monday, tuesday, etc.)
        $current_time = date('H:i:s');
        $current_date = date('Y-m-d');

        // Get active schedules for this teacher, day and time
        $schedules = $this->get_active_schedules_for_current_time($teacher_id, $current_day, $current_time);

        if (empty($schedules)) {
            $this->log_debug("No active schedules found for teacher ID {$teacher_id}");

            // Store null result in cache
            $this->cache[$cache_key] = [
                'data' => null,
                'expires' => time() + $this->cache_ttl
            ];

            return null;
        }

        $this->log_debug("Found " . count($schedules) . " active schedules for teacher");

        // For now, just take the first schedule
        $active_schedule = $schedules[0];

        // Check for any exceptions
        $exception = $this->CI->Schedule_exception_model->has_exception($active_schedule->id, $current_date);

        if ($exception && $exception->exception_type == 'cancel') {
            $this->log_debug("Schedule ID {$active_schedule->id} is cancelled for today");

            // Store null result in cache
            $this->cache[$cache_key] = [
                'data' => null,
                'expires' => time() + $this->cache_ttl
            ];

            return null;
        }

        // Check if there's already an attendance session for this schedule today
        $existing_session = $this->CI->Attendance_session_model->get_by([
            'schedule_id' => $active_schedule->id,
            'session_date' => $current_date
        ]);

        if ($existing_session) {
            // If session exists but is inactive, we might need to activate it
            if ($existing_session->is_active == 0 && $force_create) {
                $this->log_debug("Force activating existing session ID {$existing_session->id}");

                // Update session to be active
                $this->CI->Attendance_session_model->update($existing_session->id, ['is_active' => 1]);

                // Make sure we get the updated session
                $existing_session = $this->CI->Attendance_session_model->get($existing_session->id);

                // Add a flag indicating the session was just activated
                $existing_session->_newly_activated = true;

                // Notify via WebSocket if available
                if (isset($this->CI->socket_io)) {
                    $this->CI->socket_io->emit_session_status_changed(
                        $existing_session->id,
                        'activated',
                        'Session automatically activated based on schedule'
                    );
                }
            }

            if ($existing_session->is_active == 1) {
                // Get additional details (course, etc.)
                $session_with_details = $this->CI->Attendance_session_model->get_session_with_details($existing_session->id);

                // Pass through the newly activated flag if it exists
                if (isset($existing_session->_newly_activated)) {
                    $session_with_details->_newly_activated = true;
                }

                $this->log_debug("Returning existing active session ID {$existing_session->id}");

                // Store in cache
                $this->cache[$cache_key] = [
                    'data' => $session_with_details,
                    'expires' => time() + $this->cache_ttl
                ];

                return $session_with_details;
            } else {
                $this->log_debug("Existing session ID {$existing_session->id} is inactive");

                // If we're not creating and the existing session is inactive, return null
                if (!$create_if_none) {
                    return null;
                }
            }
        }

        // No existing active session, create one automatically if requested
        if ($create_if_none) {
            $this->log_debug("Creating new session for schedule ID {$active_schedule->id}");
            $course = $this->CI->Course_model->get($active_schedule->course_id);

            if (!$course) {
                $this->log_debug("Course not found for ID {$active_schedule->course_id}");
                return null;
            }

            $session_data = [
                'course_id' => $active_schedule->course_id,
                'schedule_id' => $active_schedule->id,
                'created_by_teacher_id' => $teacher_id,
                'session_name' => $course->name . ' - ' . date('d M Y'),
                'session_date' => $current_date,
                'start_time' => $active_schedule->start_time,
                'end_time' => $active_schedule->end_time,
                'location' => $active_schedule->room . ', ' . $active_schedule->building,
                'is_active' => 1,
                'interval_minutes' => 10, // Default interval
                'created_at' => date('Y-m-d H:i:s')
            ];

            // If we have an existing but inactive session, update it instead of creating a new one
            if (isset($existing_session) && $existing_session) {
                $this->log_debug("Updating existing inactive session ID {$existing_session->id}");
                $this->CI->Attendance_session_model->update($existing_session->id, ['is_active' => 1]);
                $session_id = $existing_session->id;
                $was_updated = true;
            } else {
                $this->log_debug("Inserting new session");
                $session_id = $this->CI->Attendance_session_model->insert($session_data);
                $was_updated = false;
            }

            if ($session_id) {
                // Log auto-creation if log_library is available
                if (isset($this->CI->log_library)) {
                    $this->CI->log_library->info('Auto-created attendance session from schedule', [
                        'teacher_id' => $teacher_id,
                        'schedule_id' => $active_schedule->id,
                        'session_id' => $session_id
                    ]);
                }

                // Notify via WebSocket if available
                if (isset($this->CI->socket_io)) {
                    $this->CI->socket_io->emit_session_status_changed(
                        $session_id,
                        'activated',
                        'Session automatically ' . ($was_updated ? 'updated' : 'created') . ' based on schedule'
                    );
                }

                // Get the created session with details
                $session_with_details = $this->CI->Attendance_session_model->get_session_with_details($session_id);

                // Add a flag indicating the session was just created
                $session_with_details->_newly_created = !$was_updated;
                $session_with_details->_newly_activated = $was_updated;

                $this->log_debug("Successfully " . ($was_updated ? "updated" : "created") . " session ID {$session_id}");

                // Store in cache
                $this->cache[$cache_key] = [
                    'data' => $session_with_details,
                    'expires' => time() + $this->cache_ttl
                ];

                return $session_with_details;
            } else {
                $this->log_debug("Failed to create session");
            }
        }

        return null;
    }

    /**
     * Get active schedules for the current time
     * Enhanced with better filtering options
     * 
     * @param int $teacher_id Teacher ID
     * @param string $current_day Current day of week
     * @param string $current_time Current time
     * @param bool $include_grace_period Whether to include a grace period (15 min before start)
     * @return array Active schedules
     */
    public function get_active_schedules_for_current_time($teacher_id, $current_day, $current_time, $include_grace_period = false)
    {
        // Load necessary model
        $this->CI->load->model('Teacher_course_model');

        // Get current academic year and semester
        $current_academic_year = $this->CI->Teacher_course_model->get_current_academic_year();
        $current_semester = $this->CI->Teacher_course_model->get_current_semester();

        // Build the query with necessary joins and selects
        $this->CI->db->select('
        course_schedules.*,
        courses.name AS course_name,
        courses.code AS course_code,
        rooms.name AS room,
        buildings.name AS building
    ');
        $this->CI->db->from('course_schedules');
        $this->CI->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->CI->db->join('rooms', 'rooms.id = course_schedules.room_id', 'left');
        $this->CI->db->join('buildings', 'buildings.id = rooms.building_id', 'left');
        $this->CI->db->where('course_schedules.teacher_id', $teacher_id);
        $this->CI->db->where('course_schedules.is_active', 1);
        $this->CI->db->where('course_schedules.day_of_week', $current_day);
        $this->CI->db->where('course_schedules.academic_year', $current_academic_year);
        $this->CI->db->where('course_schedules.semester', $current_semester);

        // Apply time condition (with or without grace period)
        if ($include_grace_period) {
            $grace_time = date('H:i:s', strtotime($current_time) + 15 * 60);
            $this->CI->db->where('course_schedules.start_time <=', $grace_time);
        } else {
            $this->CI->db->where('course_schedules.start_time <=', $current_time);
        }

        $this->CI->db->where('course_schedules.end_time >', $current_time);
        $this->CI->db->order_by('course_schedules.start_time', 'ASC');

        // Execute query and return results
        $query = $this->CI->db->get();
        return $query->result();
    }


    /**
     * Log debug message if debug is enabled
     * 
     * @param string $message Debug message
     */
    private function log_debug($message)
    {
        if ($this->debug) {
            log_message('debug', "[ActiveSessionService] {$message}");
        }
    }

    /**
     * Get upcoming schedules for today
     * Enhanced with more detailed schedule information
     * 
     * @param int $teacher_id Teacher ID
     * @param bool $include_exceptions Whether to include schedules with exceptions
     * @return array Upcoming schedules
     */
    public function get_upcoming_schedules_for_today($teacher_id, $include_exceptions = true)
    {
        // Get current day and time
        $current_day = strtolower(date('l'));
        $current_time = date('H:i:s');
        $current_date = date('Y-m-d');

        // Get current academic year and semester
        $this->CI->load->model('Teacher_course_model');
        $current_academic_year = $this->CI->Teacher_course_model->get_current_academic_year();
        $current_semester = $this->CI->Teacher_course_model->get_current_semester();

        // Query the database for upcoming schedules
        $this->CI->db->select('course_schedules.*, courses.name as course_name, courses.code as course_code');
        $this->CI->db->from('course_schedules');
        $this->CI->db->join('courses', 'courses.id = course_schedules.course_id');
        $this->CI->db->where('course_schedules.teacher_id', $teacher_id);
        $this->CI->db->where('course_schedules.is_active', 1);
        $this->CI->db->where('course_schedules.day_of_week', $current_day);
        $this->CI->db->where('course_schedules.academic_year', $current_academic_year);
        $this->CI->db->where('course_schedules.semester', $current_semester);
        $this->CI->db->where('course_schedules.start_time >', $current_time);
        $this->CI->db->order_by('course_schedules.start_time', 'ASC');
        $this->CI->db->limit(5); // Only the next 5 schedules

        $query = $this->CI->db->get();
        $schedules = $query->result();

        // Check for exceptions (cancellations) for each schedule
        foreach ($schedules as &$schedule) {
            $exception = $this->CI->Schedule_exception_model->has_exception($schedule->id, $current_date);
            $schedule->has_exception = ($exception && $exception->exception_type == 'cancel');
            $schedule->exception = $exception;

            // Check if a session already exists for this schedule
            $existing_session = $this->CI->Attendance_session_model->get_by([
                'schedule_id' => $schedule->id,
                'session_date' => $current_date
            ]);

            $schedule->has_session = !empty($existing_session);
            $schedule->session_id = $existing_session ? $existing_session->id : null;
            $schedule->is_active = $existing_session ? (bool)$existing_session->is_active : false;

            // Add timestamps for easier client-side processing
            $schedule->start_timestamp = strtotime($current_date . ' ' . $schedule->start_time);
            $schedule->end_timestamp = strtotime($current_date . ' ' . $schedule->end_time);
        }

        // Filter out schedules with exceptions if needed
        if (!$include_exceptions) {
            $schedules = array_filter($schedules, function ($schedule) {
                return !$schedule->has_exception;
            });

            // Re-index array
            $schedules = array_values($schedules);
        }

        return $schedules;
    }

    /**
     * Get the next upcoming schedule
     * Enhanced with better filtering and caching
     * 
     * @param int $teacher_id Teacher ID
     * @param bool $ignore_exceptions Whether to ignore schedules with exceptions
     * @return object|null Next schedule or null if none found
     */
    public function get_next_upcoming_schedule($teacher_id, $ignore_exceptions = true)
    {
        // Check cache
        $cache_key = "next_schedule_{$teacher_id}";
        if (isset($this->cache[$cache_key]) && $this->cache[$cache_key]['expires'] > time()) {
            return $this->cache[$cache_key]['data'];
        }

        $upcoming_schedules = $this->get_upcoming_schedules_for_today($teacher_id);

        if (!empty($upcoming_schedules)) {
            // Filter out schedules with exceptions if needed
            if ($ignore_exceptions) {
                foreach ($upcoming_schedules as $schedule) {
                    if (!$schedule->has_exception) {
                        // Store in cache
                        $this->cache[$cache_key] = [
                            'data' => $schedule,
                            'expires' => time() + $this->cache_ttl
                        ];

                        return $schedule;
                    }
                }
            } else {
                // Return the first upcoming schedule regardless of exceptions
                $schedule = $upcoming_schedules[0];

                // Store in cache
                $this->cache[$cache_key] = [
                    'data' => $schedule,
                    'expires' => time() + $this->cache_ttl
                ];

                return $schedule;
            }
        }

        // Store null result in cache
        $this->cache[$cache_key] = [
            'data' => null,
            'expires' => time() + $this->cache_ttl
        ];

        return null;
    }

    /**
     * Get all sessions for today (active, upcoming, and past)
     * Enhanced with more detailed information and better structure
     * 
     * @param int $teacher_id Teacher ID
     * @return array Sessions grouped by status with additional metadata
     */
    public function get_todays_sessions($teacher_id)
    {
        $current_date = date('Y-m-d');
        $current_time = date('H:i:s');
        $current_timestamp = time();

        // Get all sessions for today
        $this->CI->db->select('
            DISTINCT(attendance_sessions.id),
            attendance_sessions.*,
            courses.name as course_name,
            courses.code as course_code,
            course_schedules.room,
            course_schedules.building,
            (SELECT COUNT(*) FROM attendance_records WHERE attendance_records.session_id = attendance_sessions.id) as attendance_count
        ');
        $this->CI->db->from('attendance_sessions');
        $this->CI->db->join('courses', 'courses.id = attendance_sessions.course_id');
        $this->CI->db->join('course_schedules', 'course_schedules.id = attendance_sessions.schedule_id', 'left');
        $this->CI->db->where('attendance_sessions.created_by_teacher_id', $teacher_id);
        $this->CI->db->where('attendance_sessions.session_date', $current_date);
        $this->CI->db->order_by('attendance_sessions.start_time', 'ASC');

        $query = $this->CI->db->get();
        $all_sessions = $query->result();

        $active_sessions = [];
        $upcoming_sessions = [];
        $past_sessions = [];

        foreach ($all_sessions as $session) {
            // Add timestamps for easier client-side processing
            $session->start_timestamp = strtotime($current_date . ' ' . $session->start_time);
            $session->end_timestamp = strtotime($current_date . ' ' . $session->end_time);
            $session->time_remaining = max(0, $session->end_timestamp - $current_timestamp);

            // Determine session status
            if ($session->start_time <= $current_time && $session->end_time > $current_time) {
                if ($session->is_active) {
                    $active_sessions[] = $session;
                } else {
                    // This should be active based on time, but is manually deactivated
                    $past_sessions[] = $session;
                }
            } elseif ($session->start_time > $current_time) {
                $upcoming_sessions[] = $session;
            } else {
                $past_sessions[] = $session;
            }
        }

        // Also get schedules that don't have sessions yet
        $upcoming_schedules = $this->get_upcoming_schedules_for_today($teacher_id);
        $scheduled_sessions = [];

        foreach ($upcoming_schedules as $schedule) {
            if (!$schedule->has_session && !$schedule->has_exception) {
                $schedule->status = 'scheduled';
                $scheduled_sessions[] = $schedule;
            }
        }

        // Prepare response with additional metadata
        return [
            'active' => $active_sessions,
            'upcoming' => $upcoming_sessions,
            'past' => $past_sessions,
            'scheduled' => $scheduled_sessions,
            'current_time' => $current_time,
            'current_timestamp' => $current_timestamp,
            'day_complete' => (empty($active_sessions) && empty($upcoming_sessions) && empty($scheduled_sessions) && !empty($past_sessions)),
            'has_active_session' => !empty($active_sessions)
        ];
    }

    /**
     * Create a session for the next schedule if needed
     * This helps prepare for upcoming sessions
     *
     * @param int $teacher_id Teacher ID
     * @return object|null Created session or null
     */
    public function prepare_next_session($teacher_id)
    {
        $next_schedule = $this->get_next_upcoming_schedule($teacher_id);

        if (!$next_schedule || $next_schedule->has_session) {
            return null; // No next schedule or already has a session
        }

        // Get course details
        $course = $this->CI->Course_model->get($next_schedule->course_id);
        if (!$course) {
            return null;
        }

        // Prepare session data
        $current_date = date('Y-m-d');
        $session_data = [
            'course_id' => $next_schedule->course_id,
            'schedule_id' => $next_schedule->id,
            'created_by_teacher_id' => $teacher_id,
            'session_name' => $course->name . ' - ' . date('d M Y'),
            'session_date' => $current_date,
            'start_time' => $next_schedule->start_time,
            'end_time' => $next_schedule->end_time,
            'location' => $next_schedule->room . ', ' . $next_schedule->building,
            'is_active' => 0, // Create as inactive initially
            'interval_minutes' => 10,
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Create the session
        $session_id = $this->CI->Attendance_session_model->insert($session_data);

        if ($session_id) {
            $this->log_debug("Pre-created session ID {$session_id} for next schedule");

            // Return the session with details
            return $this->CI->Attendance_session_model->get_session_with_details($session_id);
        }

        return null;
    }

    /**
     * Check and update session statuses for a teacher
     * This can be called periodically to ensure sessions are activated/deactivated appropriately
     *
     * @param int $teacher_id Teacher ID
     * @return array Status update results
     */
    public function update_session_statuses($teacher_id)
    {
        $current_date = date('Y-m-d');
        $current_time = date('H:i:s');
        $current_timestamp = time();
        $results = [
            'activated' => [],
            'deactivated' => [],
            'created' => []
        ];

        // Get all sessions for today
        $this->CI->db->select('id, schedule_id, start_time, end_time, is_active');
        $this->CI->db->from('attendance_sessions');
        $this->CI->db->where('created_by_teacher_id', $teacher_id);
        $this->CI->db->where('session_date', $current_date);
        $all_sessions = $this->CI->db->get()->result();

        // Process each session
        foreach ($all_sessions as $session) {
            // Calculate timestamps
            $start_timestamp = strtotime($current_date . ' ' . $session->start_time);
            $end_timestamp = strtotime($current_date . ' ' . $session->end_time);

            // Check if session should be active/inactive based on current time
            $should_be_active = ($current_timestamp >= $start_timestamp && $current_timestamp < $end_timestamp);

            // Update status if needed
            if ($should_be_active && !$session->is_active) {
                // Activate the session
                $this->CI->Attendance_session_model->update($session->id, ['is_active' => 1]);
                $results['activated'][] = $session->id;

                // Notify if Socket.IO is available
                if (isset($this->CI->socket_io)) {
                    $this->CI->socket_io->emit_session_status_changed(
                        $session->id,
                        'activated',
                        'Session automatically activated based on schedule'
                    );
                }
            } else if (!$should_be_active && $session->is_active && $current_timestamp >= $end_timestamp) {
                // Deactivate the session if it has ended
                $this->CI->Attendance_session_model->update($session->id, ['is_active' => 0]);
                $results['deactivated'][] = $session->id;

                // Notify if Socket.IO is available
                if (isset($this->CI->socket_io)) {
                    $this->CI->socket_io->emit_session_status_changed(
                        $session->id,
                        'deactivated',
                        'Session automatically deactivated as it has ended'
                    );
                }
            }
        }

        // Look for active schedules that don't have sessions yet
        $active_schedules = $this->get_active_schedules_for_current_time($teacher_id, strtolower(date('l')), $current_time);

        foreach ($active_schedules as $schedule) {
            // Check if a session exists for this schedule
            $existing_session = $this->CI->Attendance_session_model->get_by([
                'schedule_id' => $schedule->id,
                'session_date' => $current_date
            ]);

            if (!$existing_session) {
                // Create a new session
                $course = $this->CI->Course_model->get($schedule->course_id);

                if ($course) {
                    $session_data = [
                        'course_id' => $schedule->course_id,
                        'schedule_id' => $schedule->id,
                        'created_by_teacher_id' => $teacher_id,
                        'session_name' => $course->name . ' - ' . date('d M Y'),
                        'session_date' => $current_date,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'location' => $schedule->room . ', ' . $schedule->building,
                        'is_active' => 1,
                        'interval_minutes' => 10,
                        'created_at' => date('Y-m-d H:i:s')
                    ];

                    $session_id = $this->CI->Attendance_session_model->insert($session_data);

                    if ($session_id) {
                        $results['created'][] = $session_id;

                        // Notify if Socket.IO is available
                        if (isset($this->CI->socket_io)) {
                            $this->CI->socket_io->emit_session_status_changed(
                                $session_id,
                                'activated',
                                'Session automatically created and activated based on schedule'
                            );
                        }
                    }
                }
            }
        }

        // Also prepare the next session
        $prepared_session = $this->prepare_next_session($teacher_id);
        if ($prepared_session) {
            $results['prepared'] = $prepared_session->id;
        }

        return $results;
    }
}
