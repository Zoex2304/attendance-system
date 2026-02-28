<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Akun Anda Telah Aktif!</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(to right, #e3f2fd, #f4f6f8);
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            max-width: 600px;
            background: #fff;
            margin: 40px auto;
            padding: 0;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 30px 40px;
        }

        .header h1 {
            margin: 0;
            font-size: 26px;
        }

        .content {
            padding: 30px 40px;
        }

        h4 {
            margin-top: 0;
            font-size: 18px;
        }

        p {
            margin: 12px 0;
        }

        .credentials {
            background: #f0f7ff;
            border-left: 4px solid #3498db;
            padding: 20px;
            border-radius: 8px;
            margin: 25px 0;
        }

        .credentials h4 {
            border-bottom: 1px solid #dbe9f4;
            padding-bottom: 8px;
            color: #2c3e50;
        }

        .label {
            font-weight: 600;
            display: inline-block;
            width: 160px;
            color: #555;
        }

        .value {
            font-family: monospace;
            background: #ecf0f1;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .warning {
            color: #c0392b;
            background: #fdecea;
            font-weight: 600;
            padding: 12px 15px;
            border-left: 4px solid #e74c3c;
            border-radius: 6px;
            margin-top: 30px;
        }

        .button {
            display: inline-block;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            font-weight: bold;
            border-radius: 6px;
            margin-top: 20px;
            transition: background 0.3s ease;
        }

        .button:hover {
            background: linear-gradient(135deg, #2980b9, #1f618d);
        }

        .button-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            margin-left: 10px;
        }

        .button-secondary:hover {
            background: linear-gradient(135deg, #7f8c8d, #636e72);
        }

        .button-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .button {
            flex: 1 1 45%;
            text-align: center;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 14px 0;
            text-decoration: none;
            font-weight: bold;
            border-radius: 6px;
            transition: background 0.3s ease;
            box-sizing: border-box;
        }

        .button:hover {
            background: linear-gradient(135deg, #2980b9, #1f618d);
        }

        .button-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
        }

        .button-secondary:hover {
            background: linear-gradient(135deg, #7f8c8d, #636e72);
        }

        .footer {
            margin-top: 40px;
            font-size: 12px;
            color: #999;
            border-top: 1px solid #eaeaea;
            padding: 20px 40px;
            background: #fafafa;
        }

        code {
            background: #f1f1f1;
            padding: 4px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Selamat Datang di <?php echo isset($app_name) ? $app_name : 'Attendance System'; ?></h1>
        </div>

        <div class="content">
            <p>Halo <strong><?php echo isset($name) ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : 'Mahasiswa'; ?></strong>,</p>

            <p>Akun Anda telah berhasil <strong>diverifikasi</strong> dan sekarang <strong>aktif</strong>. Simpan informasi login berikut dengan baik.</p>

            <div class="credentials">
                <h4>Sistem Perkuliahan</h4>
                <p>Gunakan NIM Anda untuk login ke sistem.</p>
                <div><span class="label">URL Login:</span> <span class="value"><?php echo isset($login_url) ? $login_url : ''; ?></span></div>
                <div><span class="label">Username (NIM):</span> <span class="value"><?php echo isset($nim) ? htmlspecialchars($nim, ENT_QUOTES, 'UTF-8') : ''; ?></span></div>
                <div><span class="label">Password:</span> <span class="value"><?php echo isset($app_password) ? htmlspecialchars($app_password, ENT_QUOTES, 'UTF-8') : ''; ?></span></div>
            </div>

            <div class="credentials">
                <h4>Akun Email Mahasiswa</h4>
                <p>Gunakan email ini untuk komunikasi resmi perkuliahan.</p>
                <div><span class="label">URL Webmail:</span> <span class="value"><?php echo isset($webmail_url) ? $webmail_url : ''; ?></span></div>
                <div><span class="label">Username (Email):</span> <span class="value"><?php echo isset($mail_user) ? htmlspecialchars($mail_user, ENT_QUOTES, 'UTF-8') : ''; ?></span></div>
                <div><span class="label">Password Email:</span> <span class="value"><?php echo isset($email_password) ? htmlspecialchars($email_password, ENT_QUOTES, 'UTF-8') : ''; ?></span></div>
            </div>

            <p class="warning">Penting: Segera ubah password default setelah login untuk menjaga keamanan akun Anda.</p>

            <p>Untuk masuk ke akun Anda, klik tombol di bawah:</p>

            <a href="<?php echo isset($login_url) ? $login_url : ''; ?>" class="button">Login Sekarang</a>
            <a href="<?php echo isset($change_password_url) ? $change_password_url : ''; ?>" class="button button-secondary">Ubah Password Email</a>

            <div class="button">
                <p>Jika tombol tidak berfungsi, salin dan tempelkan URL berikut ke browser Anda:</p>
                <p><code><?php echo isset($login_url) ? $login_url : ''; ?></code></p>
            </div>
        </div>

        <div class="footer">
            <p>Email ini dikirim karena Anda terdaftar di sistem perkuliahan kami. Jika Anda tidak merasa melakukan pendaftaran, abaikan email ini.</p>
            <p>&copy; <?php echo date('Y'); ?> <?php echo isset($app_name) ? $app_name : 'Sistem Perkuliahan'; ?>. All rights reserved.</p>
        </div>
    </div>
</body>

</html>