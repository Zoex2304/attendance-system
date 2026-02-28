<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Welcome.php
defined('BASEPATH') OR exit('No direct script access allowed');

#[AllowDynamicProperties]
class Welcome extends CI_Controller {

    public function index()
    {
        $data['title'] = 'Welcome to CodeIgniter';
        $this->load->view('templates/header', $data);
        $this->load->view('welcome_message');
        $this->load->view('templates/footer');
    }
}
