<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Postfix_library
{
    protected $CI;
    protected $config = [];
    protected $from_email;
    protected $from_name;
    protected $to;
    protected $subject;
    protected $message;
    protected $template_path;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('email');
        $this->CI->load->helper('dotenv');
        $this->template_path = APPPATH . 'views/emails/';
        $this->config = [
            'protocol'    => 'smtp',
            'smtp_host'   => '192.168.100.36',
            'smtp_port'   => 25,
            'smtp_user'   => 'admin@chillandbreak.com',
            'smtp_pass'   => 'zikri234mailserver',
            'smtp_crypto' => '',
            'mailtype'    => 'html',
            'charset'     => 'utf-8',
            'newline'     => "\r\n",
            'crlf'        => "\r\n",
            'wordwrap'    => TRUE,
        ];
        $this->from_email = 'admin@chillandbreak.com';
        $this->from_name  = 'Chill&Break System';
    }

    public function to($to)
    {
        $this->to = $to;
        return $this;
    }
    public function subject($subject)
    {
        $this->subject = $subject;
        return $this;
    }

    public function template($template, $data = [])
    {
        $template_file = $this->template_path . $template . '.php';
        if (!file_exists($template_file)) {
            log_message('error', 'Email template not found: ' . $template_file);
            $this->message = "Error: Email template '{$template}' not found.";
            return $this;
        }
        $data['app_name'] = env('APP_NAME', 'Chill&Break System');
        $data['base_url'] = base_url();
        $this->message = $this->CI->load->view('emails/' . $template, $data, TRUE);
        return $this;
    }

    public function send()
    {
        $this->CI->email->initialize($this->config);
        $this->CI->email->from($this->from_email, $this->from_name);
        $this->CI->email->to($this->to);
        $this->CI->email->subject($this->subject);
        $this->CI->email->message($this->message);
        $result = $this->CI->email->send(FALSE);
        if (!$result) {
            log_message('error', 'Postfix_library failed to send email. Debugger: ' . $this->CI->email->print_debugger(['headers']));
        }
        $this->CI->email->clear(TRUE);
        return $result;
    }

    public function send_verification($email, $name, $verification_token)
    {
        if (empty($verification_token)) return false;
        $this->to($email);
        $this->subject('Account Verification - ' . env('APP_NAME', 'Chill&Break System'));
        $verification_url = base_url('auth/verify/' . urlencode($verification_token));
        $this->template('verification', ['name' => $name, 'verification_url' => $verification_url]);
        return $this->send();
    }

    /**
     * TAHAP 2: Mengirim email selamat datang dengan kredensial yang berbeda.
     */
    public function send_welcome_with_credentials($email, $name, $nim, $app_password, $email_password)
    {
        $this->to($email);
        $this->subject('Welcome! Your Account is Active - ' . env('APP_NAME', 'Chill&Break System'));
        $data = [
            'name'           => $name,
            'login_url'      => base_url('auth/login'),
            'webmail_url'    => 'http://' . $this->config['smtp_host'] . '/roundcube',
            'nim'            => $nim,
            'app_password'   => $app_password, // Password acak untuk aplikasi
            'mail_user'      => $email,
            'email_password' => $email_password, // Password default untuk email
        ];
        $this->template('welcome_credentials', $data);
        return $this->send();
    }
}
