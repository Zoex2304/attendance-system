<?php
defined('BASEPATH') or exit('No direct script access allowed');

// class SessionExpiry_hook
// {
//     public function check_expired_sessions()
//     {
//         $CI = &get_instance();

//         // Skip this hook for AJAX requests to avoid duplicate checks
//         if ($CI->input->is_ajax_request()) {
//             return;
//         }

//         // Only load the model if it hasn't been loaded already
//         if (!isset($CI->Attendance_session_model)) {
//             $CI->load->model('Attendance_session_model');
//         }

//         // Delete expired sessions in real-time
//         $deleted = $CI->Attendance_session_model->delete_expired_sessions();

//         // Add to log for debugging
//         if ($deleted > 0) {
//             log_message('info', 'Deleted ' . $deleted . ' expired attendance sessions');
//         }
//     }
// }
