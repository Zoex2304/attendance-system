<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Email Library
 * Handles email sending with templates
 */
class Email_library
{

    // CodeIgniter instance
    protected $CI;

    // Email configuration
    protected $config = [];

    // Email data
    protected $from_email;
    protected $from_name;
    protected $to;
    protected $cc;
    protected $bcc;
    protected $subject;
    protected $message;
    protected $attachments = [];

    // Template path
    protected $template_path;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Get CI instance
        $this->CI = &get_instance();

        // Load libraries
        $this->CI->load->library('email');
        $this->CI->load->helper('dotenv');

        // Set template path
        $this->template_path = APPPATH . 'views/emails/';

        // Set default config from environment variables
        $this->config = [
            'protocol' => env('MAIL_DRIVER', 'smtp'),
            'smtp_host' => env('MAIL_HOST', 'smtp.gmail.com'),
            'smtp_port' => env('MAIL_PORT', 587),
            'smtp_user' => env('MAIL_USERNAME', ''),
            'smtp_pass' => env('MAIL_PASSWORD', ''),
            'smtp_crypto' => env('MAIL_ENCRYPTION', 'tls'),
            'mailtype' => 'html',
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'crlf' => "\r\n",
            'wordwrap' => TRUE
        ];

        // Set default sender
        $this->from_email = env('MAIL_FROM_ADDRESS', '');
        $this->from_name = env('MAIL_FROM_NAME', 'Attendance System');
    }

    /**
     * Set email configuration
     * 
     * @param array $config Configuration options
     * @return Email_library
     */
    public function set_config($config)
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }

    /**
     * Set email sender
     * 
     * @param string $email Sender email
     * @param string $name Sender name
     * @return Email_library
     */
    public function from($email, $name = '')
    {
        $this->from_email = $email;
        $this->from_name = $name;
        return $this;
    }

    /**
     * Set email recipient
     * 
     * @param string|array $to Recipient email(s)
     * @return Email_library
     */
    public function to($to)
    {
        $this->to = $to;
        return $this;
    }

    /**
     * Set email CC recipients
     * 
     * @param string|array $cc CC recipient email(s)
     * @return Email_library
     */
    public function cc($cc)
    {
        $this->cc = $cc;
        return $this;
    }

    /**
     * Set email BCC recipients
     * 
     * @param string|array $bcc BCC recipient email(s)
     * @return Email_library
     */
    public function bcc($bcc)
    {
        $this->bcc = $bcc;
        return $this;
    }

    /**
     * Set email subject
     * 
     * @param string $subject Email subject
     * @return Email_library
     */
    public function subject($subject)
    {
        $this->subject = $subject;
        return $this;
    }

    /**
     * Set email message content
     * 
     * @param string $message Email message
     * @return Email_library
     */
    public function message($message)
    {
        $this->message = $message;
        return $this;
    }

    /**
     * Add email attachment
     * 
     * @param string $file File path
     * @param string $name File name (optional)
     * @return Email_library
     */
    public function attach($file, $name = '')
    {
        $this->attachments[] = [
            'file' => $file,
            'name' => $name
        ];
        return $this;
    }

    /**
     * Load email template
     * 
     * @param string $template Template name
     * @param array $data Template data
     * @return Email_library
     */
    public function template($template, $data = [])
    {
        // Set template path
        $template_file = $this->template_path . $template . '.php';

        // Check if template exists
        if (!file_exists($template_file)) {
            log_message('error', 'Email template not found: ' . $template_file);
            return $this;
        }

        // Add app data
        $data['app_name'] = env('APP_NAME', 'Attendance System');
        $data['base_url'] = base_url();

        // Load template
        $this->message = $this->CI->load->view('emails/' . $template, $data, TRUE);

        return $this;
    }

    /**
     * Send email
     * 
     * @return bool Success or failure
     */
    public function send()
    {
        // Initialize email library
        $this->CI->email->initialize($this->config);

        // Set email data
        $this->CI->email->from($this->from_email, $this->from_name);
        $this->CI->email->to($this->to);

        if ($this->cc) {
            $this->CI->email->cc($this->cc);
        }

        if ($this->bcc) {
            $this->CI->email->bcc($this->bcc);
        }

        $this->CI->email->subject($this->subject);
        $this->CI->email->message($this->message);

        // Add attachments
        foreach ($this->attachments as $attachment) {
            $this->CI->email->attach($attachment['file'], 'attachment', $attachment['name']);
        }

        // Send email
        $result = $this->CI->email->send();

        // Log email sending
        if ($result) {
            log_message('info', 'Email sent successfully to: ' . (is_array($this->to) ? implode(', ', $this->to) : $this->to));
        } else {
            log_message('error', 'Failed to send email to: ' . (is_array($this->to) ? implode(', ', $this->to) : $this->to));
            log_message('error', $this->CI->email->print_debugger());
        }

        // Clear email data
        $this->CI->email->clear();

        // Reset object properties
        $this->to = null;
        $this->cc = null;
        $this->bcc = null;
        $this->subject = null;
        $this->message = null;
        $this->attachments = [];

        return $result;
    }

    /**
     * Send verification email
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $verification_token Verification token
     * @return bool Success or failure
     */
    /**
     * Send verification email
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $verification_token Verification token
     * @return bool Success or failure
     */
    public function send_verification($email, $name, $verification_token)
    {
        // Enhanced token logging for debugging
        log_message('debug', 'Sending verification email with token length: ' . strlen($verification_token));
        log_message('debug', 'Token sample: ' . substr($verification_token, 0, 8) . '...' . substr($verification_token, -8));

        // Check if token is missing
        if (empty($verification_token)) {
            log_message('error', 'Empty verification token for email: ' . $email);
            return false;
        }

        // Set email data
        $this->to($email);
        $this->subject('Email Verification - ' . env('APP_NAME', 'Attendance System'));

        // Make sure token is URL encoded
        $encoded_token = urlencode($verification_token);

        // Create verification URL
        $verification_url = base_url('auth/verify/' . $encoded_token);

        // Log the full URL for debugging
        log_message('debug', 'Verification URL: ' . $verification_url);

        // Set template data
        $data = [
            'name' => $name,
            'verification_url' => $verification_url
        ];

        // Load template
        $this->template('verification', $data);

        // Send email
        return $this->send();
    }

    /**
     * Send password reset email
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $reset_token Reset token
     * @return bool Success or failure
     */
    public function send_password_reset($email, $name, $reset_token)
    {
        // Log the token for debugging
        log_message('debug', 'Sending password reset email with token: ' . $reset_token);

        // Check if token is missing
        if (empty($reset_token)) {
            log_message('error', 'Empty reset token for email: ' . $email);
            return false;
        }

        // Set email data
        $this->to($email);
        $this->subject('Password Reset - ' . env('APP_NAME', 'Attendance System'));

        // Make sure token is URL encoded
        $encoded_token = urlencode($reset_token);

        // Create reset URL
        $reset_url = base_url('auth/reset_password/' . $encoded_token);

        // Log the full URL for debugging
        log_message('debug', 'Password reset URL: ' . $reset_url);

        // Set template data
        $data = [
            'name' => $name,
            'reset_url' => $reset_url
        ];

        // Load template
        $this->template('password_reset', $data);

        // Send email
        return $this->send();
    }
    /**
     * Send attendance confirmation email
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param array $attendance_data Attendance data
     * @return bool Success or failure
     */
    public function send_attendance_confirmation($email, $name, $attendance_data)
    {
        // Set email data
        $this->to($email);
        $this->subject('Attendance Confirmation - ' . env('APP_NAME', 'Attendance System'));

        // Set template data
        $data = [
            'name' => $name,
            'attendance' => $attendance_data
        ];

        // Load template
        $this->template('attendance_confirmation', $data);

        // Send email
        return $this->send();
    }

    /**
     * Send NIM and password after verification
     * 
     * @param string $email Recipient email
     * @param string $name Recipient name
     * @param string $nim Student NIM
     * @param string $password Password
     * @return bool Success or failure
     */
    public function send_nim_and_password($email, $name, $nim, $password)
    {
        // Set email data
        $this->to($email);
        $this->subject('Your Student ID and Password - ' . env('APP_NAME', 'Attendance System'));

        // Set template data
        $data = [
            'name' => $name,
            'nim' => $nim,
            'password' => $password,
            'login_url' => base_url('auth/login')
        ];

        // Load template
        $this->template('nim_password', $data);

        // Send email
        return $this->send();
    }
}
