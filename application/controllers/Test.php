<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Test.php
defined('BASEPATH') OR exit('No direct script access allowed');

class Test extends CI_Controller {
    public function index() {
        // Display loaded routes
        $router = &load_class('Router', 'core');
        echo "<h1>Routes</h1><pre>";
        print_r($this->router->routes);
        echo "</pre>";
        
        // Show class/method being matched
        echo "<h2>Current route</h2>";
        echo "Class: " . $this->router->fetch_class() . "<br>";
        echo "Method: " . $this->router->fetch_method() . "<br>";
        
        // Show all controllers
        echo "<h2>Controllers found</h2><pre>";
        $map = directory_map(APPPATH . 'controllers');
        print_r($map);
        echo "</pre>";
    }
}