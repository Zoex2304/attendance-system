<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function create_virtual_user($email, $plain_password)
{
    $CI =& get_instance();
    try {
        $mail_db = $CI->load->database('mailserver', TRUE);
        if (!$mail_db || !$mail_db->conn_id) {
            throw new Exception("Failed to connect to the 'mailserver' database.");
        }
    } catch (Exception $e) {
        log_message('error', 'Virtual Mail DB Connection Error: ' . $e->getMessage());
        return 'Could not connect to the mail server database.';
    }

    $domain_parts = explode('@', $email);
    if (count($domain_parts) !== 2) return "Invalid email format.";
    $domain_name = $domain_parts[1];

    $domain_query = $mail_db->get_where('virtual_domains', ['name' => $domain_name], 1);
    if ($domain_query->num_rows() == 0) {
        return "Mail domain '{$domain_name}' is not configured on the server.";
    }
    $domain_id = $domain_query->row()->id;

    $hashed_password = hash_password_for_dovecot($plain_password);
    $user_data = [
        'domain_id' => $domain_id,
        'email'     => $email,
        'password'  => $hashed_password,
        'active'    => 1
    ];

    if ($mail_db->insert('virtual_users', $user_data)) {
        return true;
    } else {
        $error = $mail_db->error();
        if ($error['code'] == 1062) {
             return 'This email address already exists on the mail server.';
        }
        return 'Failed to create mail account in database. ' . $error['message'];
    }
}

/**
 * FUNGSI BARU: Untuk mengupdate password user virtual di database mailserver.
 */
function update_virtual_user_password($email, $plain_password)
{
    $CI =& get_instance();
    try {
        $mail_db = $CI->load->database('mailserver', TRUE);
        if (!$mail_db || !$mail_db->conn_id) {
            throw new Exception("Failed to connect to the 'mailserver' database.");
        }
    } catch (Exception $e) {
        log_message('error', 'Virtual Mail DB Connection Error: ' . $e->getMessage());
        return false;
    }

    $hashed_password = hash_password_for_dovecot($plain_password);
    $mail_db->where('email', $email);
    return $mail_db->update('virtual_users', ['password' => $hashed_password]);
}

function hash_password_for_dovecot($password)
{
    $salt = '$6$' . substr(str_replace('+', '.', base64_encode(random_bytes(16))), 0, 16);
    return crypt($password, $salt);
}
