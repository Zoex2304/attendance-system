<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\emails\nig_password.php -->
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Teacher ID and Password</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f9f9f9;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #eee;
        }
        .header img {
            max-height: 60px;
            width: auto;
        }
        .content {
            padding: 20px 0;
        }
        .credentials {
            background-color: #f5f7fa;
            border-left: 4px solid #4e73df;
            padding: 15px;
            margin: 20px 0;
            border-radius: 0 4px 4px 0;
        }
        .credentials p {
            margin: 5px 0;
        }
        .button-container {
            text-align: center;
            margin: 25px 0;
        }
        .button {
            display: inline-block;
            background-color: #4e73df;
            color: white;
            text-decoration: none;
            padding: 10px 25px;
            border-radius: 4px;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #777;
            font-size: 0.85em;
        }
        .warning {
            color: #856404;
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 0 4px 4px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?= $app_name ?></h1>
        </div>
        
        <div class="content">
            <h2>Welcome, <?= $name ?>!</h2>
            
            <p>Your teacher account has been successfully created in our system. You can now login to the attendance system using the credentials below:</p>
            
            <div class="credentials">
                <p><strong>Teacher ID (NIG):</strong> <?= $nig ?></p>
                <p><strong>Password:</strong> <?= $password ?></p>
            </div>
            
            <div class="warning">
                <p><strong>Important:</strong> For security reasons, please change your password after your first login.</p>
            </div>
            
            <p>With this account, you will be able to:</p>
            <ul>
                <li>Generate QR codes for student attendance</li>
                <li>Create attendance sessions for your courses</li>
                <li>View attendance reports for your classes</li>
                <li>Manage your courses and student attendance</li>
            </ul>
            
            <div class="button-container">
                <a href="<?= $login_url ?>" class="button">Login Now</a>
            </div>
            
            <p>If you have any questions or need assistance, please contact the system administrator.</p>
            
            <p>Thank you,<br>
            <?= $app_name ?> Team</p>
        </div>
        
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= $app_name ?>. All rights reserved.</p>
            <p>If you didn't create an account, please disregard this email.</p>
        </div>
    </div>
</body>
</html>