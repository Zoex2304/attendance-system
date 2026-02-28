<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Berhasil</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background-color: #f0f2f5;
            font-family: 'Poppins', sans-serif;
            color: #4f4f4f;
            text-align: center;
        }

        .success-card {
            background-color: #ffffff;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            max-width: 450px;
            width: 90%;
            transform: scale(0.95);
            opacity: 0;
            animation: fadeInScale 0.5s forwards ease-out;
        }

        .success-icon {
            font-size: 100px;
            color: #28a745;
            line-height: 1;
            margin-bottom: 20px;
            animation: iconPop 0.5s 0.3s ease-out backwards;
        }

        h1 {
            color: #333;
            font-weight: 700;
            font-size: 2em;
            margin-bottom: 15px;
        }

        p {
            font-size: 1.1em;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .countdown-text {
            font-size: 0.9em;
            color: #888;
        }

        #countdown {
            font-weight: 600;
            color: #333;
        }

        @keyframes fadeInScale {
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes iconPop {
            0% {
                transform: scale(0.5);
                opacity: 0;
            }

            80% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
    </style>
</head>

<body>
    <div class="success-card">
        <div class="success-icon"><i class="bi bi-check-circle-fill"></i></div>
        <h1>Verifikasi Berhasil!</h1>
        <p>Akun Anda telah aktif. Kami telah mengirimkan detail login (NIM & Password) ke email Anda.</p>
        <p class="countdown-text">Anda akan diarahkan ke halaman login dalam <span id="countdown">10</span> detik...</p>
    </div>
    <script>
        (function() {
            let countdownElement = document.getElementById('countdown');
            let seconds = 5;
            const interval = setInterval(() => {
                seconds--;
                countdownElement.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(interval);
                    window.location.href = '<?= $login_url ?>';
                }
            }, 1000);
        })();
    </script>
</body>

</html>