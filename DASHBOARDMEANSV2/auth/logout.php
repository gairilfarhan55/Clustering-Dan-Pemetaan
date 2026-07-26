<?php
session_start();

// Cek apakah user sudah login
if(!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../index.php");
    exit();
}

// Proses logout hanya jika ada konfirmasi dari POST
if(isset($_POST['confirm']) && $_POST['confirm'] == 'yes') {
    // Hapus semua data session
    $_SESSION = array();

    // Hapus cookie session jika ada
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Hancurkan session
    session_destroy();

    // Redirect ke halaman login dengan pesan
    header("Location: ../index.php?logout=success");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Logout</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            min-height: 100%;
        }

        body {
            font-family: 'Segoe UI', 'Roboto', system-ui, sans-serif;
            background: #f5f5f5;
            color: #1a1a1a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .logout-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 16px;
            box-shadow: 0 8px 28px rgba(0,0,0,0.08);
            overflow: hidden;
            animation: fadeUp 0.25s ease-out;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logout-header {
            background: #1a1a1a;
            color: #ffffff;
            padding: 28px 24px;
            text-align: center;
        }

        .logout-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: rgba(255,255,255,0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            font-size: 28px;
        }

        .logout-header h2 {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .logout-header p {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
            line-height: 1.5;
        }

        .logout-body {
            padding: 24px;
            text-align: center;
        }

        .logout-body h3 {
            font-size: 18px;
            font-weight: 800;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .logout-body p {
            font-size: 13px;
            line-height: 1.6;
            color: #666666;
            margin-bottom: 22px;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .btn-logout,
        .btn-cancel {
            width: 100%;
            height: 40px;
            border: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-logout {
            background: #1a1a1a;
            color: #ffffff;
        }

        .btn-logout:hover {
            background: #333333;
            transform: translateY(-1px);
        }

        .btn-cancel {
            background: #f0f0f0;
            color: #1a1a1a;
        }

        .btn-cancel:hover {
            background: #e0e0e0;
            transform: translateY(-1px);
        }

        .logout-note {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #eeeeee;
            font-size: 11px;
            color: #777777;
            line-height: 1.5;
        }

        @media (max-width: 480px) {
            .logout-card {
                max-width: 100%;
            }

            .button-group {
                grid-template-columns: 1fr;
            }

            .logout-header {
                padding: 24px 18px;
            }

            .logout-body {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

    <div class="logout-card">
        <div class="logout-header">
            <div class="logout-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h2>Konfirmasi Logout</h2>
            <p>Dari K-Means & Pemetaan</p>
        </div>

        <div class="logout-body">
            <h3>Keluar dari Sistem?</h3>
            <p>Apakah Anda yakin ingin mengakhiri sesi dan keluar dari dashboard?</p>

            <div class="button-group">
                <form method="POST">
                    <input type="hidden" name="confirm" value="yes">
                    <button type="submit" class="btn-logout">
                        <i class="fas fa-check"></i>
                        Ya, Logout
                    </button>
                </form>

                <button type="button" onclick="window.location.href='../pages/dashboard.php'" class="btn-cancel">
                    <i class="fas fa-times"></i>
                    Batal
                </button>
            </div>

            <div class="logout-note">
                Jika logout, Anda perlu login kembali untuk mengakses dashboard.
            </div>
        </div>
    </div>

</body>
</html>
<?php exit(); ?>
