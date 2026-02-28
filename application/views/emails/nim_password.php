<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\emails\nim_password.php -->
    Save this file as application/views/emails/nim_password.php
    This is a simple template for the NIM and password email 
-->
<!DOCTYPE html>
<html>
<head>
    <title>Your Student ID and Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        h1 {
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .credentials {
            background-color: #f8f9fa;
            border-left: 4px solid #5cb85c;
            padding: 15px;
            margin: 20px 0;
        }
        .credentials .label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .credentials .value {
            font-family: monospace;
            background: #efefef;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .warning {
            color: #a94442;
            font-weight: bold;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
        .footer {
            margin-top: 30px;
            font-size: 12px;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <h1>Welcome to <?php echo isset($app_name) ? $app_name : 'Attendance System'; ?></h1>
    
    <p>Hello <?php echo isset($name) ? htmlspecialchars($name) : 'Student'; ?>,</p>
    
    <p>Your account has been verified successfully! You can now access the system using the following credentials:</p>
    
    <div class="credentials">
        <div><span class="label">Student ID (NIM):</span> <span class="value"><?php echo isset($nim) ? htmlspecialchars($nim) : ''; ?></span></div>
        <div><span class="label">Password:</span> <span class="value"><?php echo isset($password) ? htmlspecialchars($password) : ''; ?></span></div>
    </div>
    
    <p class="warning">Important: For security reasons, please change your password after your first login.</p>
    
    <p>To log in to your account, please click the button below:</p>
    
    <a href="<?php echo isset($login_url) ? $login_url : base_url('auth/login'); ?>" class="button">Log In Now</a>
    
    <p>If the button above doesn't work, you can copy and paste the following URL into your browser:</p>
    
    <p><?php echo isset($login_url) ? $login_url : base_url('auth/login'); ?></p>
    
    <div class="footer">
        <p>This email was sent to you because you registered on our attendance system. If you did not request this, please ignore this email.</p>
        <p>&copy; <?php echo date('Y'); ?> <?php echo isset($app_name) ? $app_name : 'Attendance System'; ?>. All rights reserved.</p>
    </div>
</body>
</html>