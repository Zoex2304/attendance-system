<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informasi Akun Anda</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { width: 90%; max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        .header { background-color: #f4f4f4; padding: 10px; text-align: center; }
        .content { padding: 20px 0; }
        .credentials { background-color: #f9f9f9; border: 1px solid #eee; padding: 15px; margin: 20px 0; }
        .credentials p { margin: 5px 0; }
        .credentials strong { display: inline-block; width: 150px; }
        .button { display: inline-block; background-color: #007bff; color: #ffffff; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .footer { text-align: center; font-size: 0.9em; color: #777; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Selamat Datang di <?= $app_name ?></h2>
        </div>
        <div class="content">
            <p>Halo <strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong>,</p>
            <p>Pendaftaran Anda telah berhasil! Berikut adalah informasi penting mengenai akun Anda. Simpan email ini baik-baik.</p>

            <h3>Langkah 1: Verifikasi Akun Anda</h3>
            <p>Silakan klik tombol di bawah ini untuk mengaktifkan akun sistem perkuliahan Anda. Tautan ini hanya berlaku selama 24 jam.</p>
            <p style="text-align:center; margin: 20px 0;">
                <a href="<?= $verification_url ?>" class="button">Verifikasi Akun Saya</a>
            </p>

            <h3>Langkah 2: Informasi Login Anda</h3>
            <p>Setelah verifikasi berhasil, Anda dapat login ke sistem perkuliahan dan webmail menggunakan informasi di bawah ini.</p>
            
            <div class="credentials">
                <h4>Sistem Perkuliahan</h4>
                <p><strong>URL Login:</strong> <a href="<?= $login_url ?>"><?= $login_url ?></a></p>
                <p><strong>Username:</strong> <strong><?= htmlspecialchars($nim, ENT_QUOTES, 'UTF-8') ?></strong></p>
                <p><strong>Password:</strong> <strong><?= htmlspecialchars($app_password, ENT_QUOTES, 'UTF-8') ?></strong></p>
            </div>

            <div class="credentials">
                <h4>Akun Email Mahasiswa</h4>
                <p><strong>URL Webmail:</strong> <a href="<?= $webmail_url ?>"><?= $webmail_url ?></a></p>
                <p><strong>Username:</strong> <strong><?= htmlspecialchars($mail_user, ENT_QUOTES, 'UTF-8') ?></strong></p>
                <p><strong>Password:</strong> <strong><?= htmlspecialchars($mail_password, ENT_QUOTES, 'UTF-8') ?></strong></p>
            </div>

            <p>Jika Anda tidak merasa melakukan pendaftaran ini, mohon abaikan email ini.</p>
            <p>Terima kasih.</p>
        </div>
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <?= $app_name ?>. Semua hak dilindungi.</p>
        </div>
    </div>
</body>
</html>