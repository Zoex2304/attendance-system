<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
// $route['default_controller'] = 'welcome';

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|    example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|    https://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|    $route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|    $route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|    $route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:    my-controller/index    -> my_controller/index
|        my-controller/my-method    -> my_controller/my_method
*/

// Default route to auth controller
$route['default_controller'] = 'auth';

// 404 override route
$route['404_override'] = 'errors/error_404';

// Translate URI dashes
$route['translate_uri_dashes'] = FALSE;

// Auth Routes untuk siswa
$route['login'] = 'auth/login';  // login siswa
$route['register'] = 'auth/register'; //register siswa
$route['logout'] = 'auth/logout'; // punya siswa
$route['forgot-password'] = 'auth/forgot_password';
$route['reset-password/(:any)'] = 'auth/reset_password/$1';
$route['verify/(:any)'] = 'auth/verify/$1';
$route['oauth/callback'] = 'auth/oauth_callback';
$route['oauth/register'] = 'auth/oauth_register';

// Admin Routes
$route['admin'] = 'admin/dashboard';
$route['admin/dashboard'] = 'admin/dashboard';

// Admin Students
$route['admin/students'] = 'admin/students';
$route['admin/students/create'] = 'admin/students/create';
$route['admin/students/edit/(:num)'] = 'admin/students/edit/$1';
$route['admin/students/view/(:num)'] = 'admin/students/view/$1';
$route['admin/students/delete/(:num)'] = 'admin/students/delete/$1';
$route['admin/students/import'] = 'admin/students/import';
$route['admin/students/export'] = 'admin/students/export';

// Admin Programs
$route['admin/programs'] = 'admin/programs';
$route['admin/programs/create'] = 'admin/programs/create';
$route['admin/programs/edit/(:num)'] = 'admin/programs/edit/$1';
$route['admin/programs/delete/(:num)'] = 'admin/programs/delete/$1';

// Admin Courses
$route['admin/courses'] = 'admin/courses';
$route['admin/courses/create'] = 'admin/courses/create';
$route['admin/courses/edit/(:num)'] = 'admin/courses/edit/$1';
$route['admin/courses/delete/(:num)'] = 'admin/courses/delete/$1';

// Admin Attendance
$route['admin/attendance'] = 'admin/attendance';
$route['admin/attendance/create-session'] = 'admin/attendance/create_session';
$route['admin/attendance/session/(:num)'] = 'admin/attendance/session/$1';
$route['admin/attendance/activate/(:num)'] = 'admin/attendance/activate_session/$1';
$route['admin/attendance/deactivate/(:num)'] = 'admin/attendance/deactivate_session/$1';
$route['admin/attendance/generate-qr/(:num)'] = 'admin/attendance/generate_qr/$1';
$route['admin/attendance/record-by-nim'] = 'admin/attendance/record_by_nim';
$route['admin/attendance/record-by-code'] = 'admin/attendance/record_by_code';
$route['admin/attendance/record-by-qr'] = 'admin/attendance/record_by_qr';
$route['admin/attendance/sessions'] = 'admin/attendance/sessions';
$route['admin/attendance/records'] = 'admin/attendance/records';
$route['admin/attendance/export/(:num)'] = 'admin/attendance/export/$1';

// Admin Menu Management
$route['admin/menu'] = 'admin/menu';
$route['admin/menu/create'] = 'admin/menu/create';
$route['admin/menu/edit/(:num)'] = 'admin/menu/edit/$1';
$route['admin/menu/delete/(:num)'] = 'admin/menu/delete/$1';
$route['admin/menu/toggle/(:num)'] = 'admin/menu/toggle_status/$1';
$route['admin/menu/reorder'] = 'admin/menu/reorder';
$route['admin/menu/icons'] = 'admin/menu/icons';

// Admin Reports
$route['admin/reports'] = 'admin/reports';
$route['admin/reports/attendance'] = 'admin/reports/attendance';
$route['admin/reports/students'] = 'admin/reports/students';
$route['admin/reports/export/(:any)'] = 'admin/reports/export/$1';

// Admin Settings
$route['admin/settings'] = 'admin/settings';
$route['admin/settings/profile'] = 'admin/settings/profile';
$route['admin/settings/change-password'] = 'admin/settings/change_password';
$route['admin/settings/system'] = 'admin/settings/system';
$route['admin/settings/email'] = 'admin/settings/email';
$route['admin/settings/backup'] = 'admin/settings/backup';
$route['admin/settings/logs'] = 'admin/settings/logs';

// Student Routes
$route['student'] = 'student/dashboard';
$route['student/dashboard'] = 'student/dashboard';

// Student Attendance
$route['student/attendance'] = 'student/attendance';
$route['student/attendance/scan'] = 'student/attendance/scan';
$route['student/attendance/code'] = 'student/attendance/code';
$route['student/attendance/submit-code'] = 'student/attendance/submit_code';
$route['student/attendance/submit-qr'] = 'student/attendance/submit_qr';
$route['student/attendance/history'] = 'student/attendance/history';
$route['student/attendance/statistics'] = 'student/attendance/statistics';

// Student Profile
$route['student/profile'] = 'student/profile';
$route['student/profile/edit'] = 'student/profile/edit';
$route['student/profile/change-password'] = 'student/profile/change_password';

// API Routes
$route['api/auth/login'] = 'api/auth/login';
$route['api/auth/refresh'] = 'api/auth/refresh';
$route['api/attendance/sessions'] = 'api/attendance/sessions';
$route['api/attendance/record'] = 'api/attendance/record';
$route['api/qrcode/generate/(:num)'] = 'api/qrcode/generate/$1';
$route['api/qrcode/validate'] = 'api/qrcode/validate';

// Theme routes
$route['theme/set/(:any)'] = 'theme/set/$1';
$route['theme/toggle'] = 'theme/toggle';
$route['admin/settings/set_theme/(:any)'] = 'theme/set/$1';
$route['student/profile/set_theme/(:any)'] = 'theme/set/$1';
$route['auth/set_theme/(:any)'] = 'theme/set/$1';


// Admin Routes
$route['admin'] = 'admin/dashboard';
$route['admin/login'] = 'admin/auth/login';
$route['admin/dashboard'] = 'admin/dashboard';
$route['admin/teachers'] = 'admin/teachers';
$route['admin/teachers/create'] = 'admin/teachers/create';
$route['admin/teachers/view/(:num)'] = 'admin/teachers/view/$1';
$route['admin/teachers/edit/(:num)'] = 'admin/teachers/edit/$1';
$route['admin/teachers/delete/(:num)'] = 'admin/teachers/delete/$1';
$route['admin/teachers/assign_course/(:num)'] = 'admin/teachers/assign_course/$1';
$route['admin/teachers/unassign_course/(:num)'] = 'admin/teachers/unassign_course/$1';
$route['admin/teachers/reset_password/(:num)'] = 'admin/teachers/reset_password/$1';
// Admin Courses
$route['admin/courses'] = 'admin/courses';
$route['admin/courses/create'] = 'admin/courses/create';
$route['admin/courses/edit/(:num)'] = 'admin/courses/edit/$1';
$route['admin/courses/delete/(:num)'] = 'admin/courses/delete/$1';

// Teacher routes
$route['auth/oauth_register_teacher'] = 'auth/oauth_register_teacher';
$route['teacher'] = 'teacher/Teacher';
$route['teacher/dashboard'] = 'teacher/Dashboard';
$route['teacher/login'] = 'auth/teacher_login';
$route['teacher/register'] = 'auth/register_teacher';
$route['teacher/profile'] = 'teacher/profile/index';
$route['teacher/profile/change_password'] = 'teacher/profile/change_password';
$route['teacher/course'] = 'teacher/course/index';
$route['teacher/attendance'] = 'teacher/attendance/index';
$route['teacher/attendance/generate_qr'] = 'teacher/attendance/generate_qr';
$route['teacher/attendance/history'] = 'teacher/attendance/history';
$route['teacher/report'] = 'teacher/report/index';
$route['teacher/attendance/ajax_generate_qr'] = 'teacher/attendance/ajax_generate_qr';


$route['admin/menu'] = 'admin/menu/index';
$route['admin/menu/create'] = 'admin/menu/create';
$route['admin/menu/edit/(:num)'] = 'admin/menu/edit/$1';
$route['admin/menu/delete/(:num)'] = 'admin/menu/delete/$1';
$route['admin/menu/toggle_status/(:num)'] = 'admin/menu/toggle_status/$1';
$route['admin/menu/reorder'] = 'admin/menu/reorder';
$route['admin/menu/icons'] = 'admin/menu/icons';

$route['admin/menu_order/save'] = 'admin/MenuOrder/save';
// routes.php or custom_routes.php
// API Routes
$route['api/api_attendance/check_teacher_schedule'] = 'api/api_attendance/check_teacher_schedule';
$route['api/api_attendance/check_active_session'] = 'api/api_attendance/check_active_session';
$route['api/api_attendance/generate_qr_code'] = 'api/api_attendance/generate_qr_code';
$route['api/api_attendance/get_attendance_data'] = 'api/api_attendance/get_attendance_data';
$route['api/api_attendance/record_manual_attendance'] = 'api/api_attendance/record_manual_attendance';
$route['api/api_attendance/submit_qr'] = 'api/api_attendance/submit_qr';
$route['api/api_attendance/activate_schedule'] = 'api/api_attendance/activate_schedule';
$route['api/api_attendance/terminate_schedule/(:num)/(:any)'] = 'api/api_attendance/terminate_schedule/$1/$2';
// API Routes for Attendance System
$route['api/api_attendance/get_weekly_schedule'] = 'api/api_attendance/get_weekly_schedule';
$route['api/api_attendance/check_active_schedule'] = 'api/api_attendance/check_active_schedule';
// API Attendance routes
$route['api/api_attendance/activate_schedule'] = 'api/api_attendance/activate_schedule';


// Programs Routes
$route['admin/programs'] = 'admin/programs/index';
$route['admin/programs/create'] = 'admin/programs/create';
$route['admin/programs/edit/(:num)'] = 'admin/programs/edit/$1';
$route['admin/programs/view/(:num)'] = 'admin/programs/view/$1';
$route['admin/programs/delete/(:num)'] = 'admin/programs/delete/$1';

// Additional Program-related Routes
$route['admin/programs/check_code_unique'] = 'admin/programs/check_code_unique';
$route['admin/programs/get_courses'] = 'admin/programs/get_courses';
$route['admin/programs/toggle_status/(:num)'] = 'admin/programs/toggle_status/$1';

// Admin course routes
$route['admin/courses'] = 'admin/courses';
$route['admin/courses/create'] = 'admin/courses/create';
$route['admin/courses/edit/(:num)'] = 'admin/courses/edit/$1';
$route['admin/courses/view/(:num)'] = 'admin/courses/view/$1';
$route['admin/courses/delete/(:num)'] = 'admin/courses/delete/$1';
$route['admin/courses/get_credit_definitions_by_program'] = 'admin/courses/get_credit_definitions_by_program';
$route['admin/courses/calculate_hours'] = 'admin/courses/calculate_hours';

// Admin schedules routes
$route['admin/schedules'] = 'admin/schedules';
$route['admin/schedules/create'] = 'admin/schedules/create';
$route['admin/schedules/create_for_course/(:num)'] = 'admin/schedules/create_for_course/$1';
$route['admin/schedules/edit/(:num)'] = 'admin/schedules/edit/$1';
$route['admin/schedules/view/(:num)'] = 'admin/schedules/view/$1';
$route['admin/schedules/delete/(:num)'] = 'admin/schedules/delete/$1';
$route['admin/schedules/weekly_view'] = 'admin/schedules/weekly_view';

// Teacher course routes
$route['teacher/course'] = 'teacher/course';
$route['teacher/course/view/(:num)'] = 'teacher/course/view/$1';
$route['teacher/course/student_attendance/(:num)/(:num)'] = 'teacher/course/student_attendance/$1/$2';
$route['teacher/course/update_attendance/(:num)/(:num)/(:num)'] = 'teacher/course/update_attendance/$1/$2/$3';
$route['teacher/course/bulk_attendance/(:num)/(:num)'] = 'teacher/course/bulk_attendance/$1/$2';
$route['teacher/course/generate_qr/(:num)/(:num)'] = 'teacher/course/generate_qr/$1/$2';



// Buildings Routes
$route['admin/buildings'] = 'admin/buildings/index';
$route['admin/buildings/create'] = 'admin/buildings/create';
$route['admin/buildings/edit/(:num)'] = 'admin/buildings/edit/$1';
$route['admin/buildings/view/(:num)'] = 'admin/buildings/view/$1';
$route['admin/buildings/delete/(:num)'] = 'admin/buildings/delete/$1';
$route['admin/buildings/check_code'] = 'admin/buildings/check_code';
$route['admin/buildings/toggle_status/(:num)'] = 'admin/buildings/toggle_status/$1';

// Rooms Routes
$route['admin/rooms'] = 'admin/rooms/index';
$route['admin/rooms/create'] = 'admin/rooms/create';
$route['admin/rooms/edit/(:num)'] = 'admin/rooms/edit/$1';
$route['admin/rooms/view/(:num)'] = 'admin/rooms/view/$1';
$route['admin/rooms/delete/(:num)'] = 'admin/rooms/delete/$1';
$route['admin/rooms/get_by_building'] = 'admin/rooms/get_by_building';
$route['admin/rooms/check_room_number'] = 'admin/rooms/check_room_number';
$route['admin/rooms/toggle_status/(:num)'] = 'admin/rooms/toggle_status/$1';