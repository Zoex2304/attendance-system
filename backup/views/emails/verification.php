<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\emails\verification.php -->
<html>
<head>
    <meta charset="utf-8">
    <title>Email Verification</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .header {
            background-color: #007bff;
            color: white;
            padding: 15px;
            border-radius: 5px 5px 0 0;
            margin-bottom: 20px;
        }
        .footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            color: #777;
            font-size: 12px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><?php echo $app_name; ?></h2>
        </div>
        
        <p>Dear <?php echo $name; ?>,</p>
        
        <p>Thank you for registering with our system. To complete your registration, please verify your email address by clicking the button below:</p>
        
        <p><a href="<?php echo $verification_url; ?>" class="btn">Verify Email Address</a></p>
        
        <p>Or copy and paste the following URL into your browser:</p>
        <p><?php echo $verification_url; ?></p>
        
        <p>If you did not create an account, no further action is required.</p>
        
        <p>Regards,<br>
        <?php echo $app_name; ?> Team</p>
        
        <div class="footer">
            <p>This is an automated email, please do not reply.</p>
            <p>&copy; <?php echo date('Y'); ?> <?php echo $app_name; ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>