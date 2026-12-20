<?php
// index.php - Paso 1: Autenticación del cliente
session_start();
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/db.php';

if (!function_exists('getClientIp')) {
    function getClientIp() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}

$clientIp = getClientIp();
$isBlocked = false;

try {
    $stmtBlock = $pdo->prepare("SELECT id FROM blocked_ips WHERE ip_address = :ip LIMIT 1");
    $stmtBlock->execute([':ip' => $clientIp]);
    if ($stmtBlock->fetch()) {
        $isBlocked = true;
    }
} catch (Exception $e) {
    // ignorar
}

$retry = isset($_GET['retry']) ? true : false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autenticación del cliente</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --dav-red: #e11b22;
            --dav-red-hover: #c41319;
            --dav-text: #050505;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff url('fondo.jpg') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            color: var(--dav-text);
            padding: 70px 20px 20px 20px;
            position: relative;
        }

        /* Cabecera Roja Institucional */
        .dav-header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 50px;
            background-color: #ee1c28;
            border-top: 2px solid #444746;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.12);
            z-index: 100;
            display: flex;
            align-items: center;
        }

        .dav-header-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .dav-header-logo {
            height: 30px;
            width: auto;
            display: block;
            object-fit: contain;
        }

        .auth-container {
            width: 100%;
            max-width: 540px;
            text-align: center;
            padding: 20px;
            margin-top: -80px;
        }

        @media (max-height: 600px) {
            .auth-container {
                margin-top: 0;
            }
        }

        .auth-title {
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            font-size: 36px;
            font-weight: 400;
            letter-spacing: -0.5px;
            color: #000000;
            margin-bottom: 68px;
        }

        .input-group {
            position: relative;
            width: 100%;
            max-width: 262px;
            margin: 0 auto;
        }

        .auth-input {
            width: 100%;
            border: none;
            border-bottom: 2px solid var(--dav-red);
            background: transparent;
            outline: none;
            text-align: center;
            font-size: 16.5px;
            font-weight: 400;
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            color: #000000;
            padding: 6px 0;
            transition: border-color 0.2s;
        }

        .auth-input::placeholder {
            color: #000000;
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            font-size: 16.5px;
            font-weight: 400;
            opacity: 1;
        }

        /* Globo de ayuda al lado del campo de identificación */
        .id-helper-bubble {
            position: absolute;
            left: calc(100% + 14px);
            top: 50%;
            transform: translateY(-50%);
            background-color: #bfbfbf;
            color: #ffffff;
            border-radius: 6px;
            padding: 9px 14px;
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            font-size: 13.5px;
            font-weight: 400;
            line-height: 1.45;
            text-align: left;
            white-space: nowrap;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            z-index: 10;
            pointer-events: none;
        }

        .id-helper-bubble::before {
            content: '';
            position: absolute;
            left: -7px;
            top: 60%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-top: 6px solid transparent;
            border-bottom: 6px solid transparent;
            border-right: 7px solid #bfbfbf;
        }

        @media (max-width: 820px) {
            .id-helper-bubble {
                position: static;
                transform: none;
                margin: 16px auto 0 auto;
                max-width: 250px;
                white-space: normal;
                text-align: left;
            }
            .id-helper-bubble::before {
                left: 50%;
                top: -6px;
                transform: translateX(-50%);
                border-left: 6px solid transparent;
                border-right: 6px solid transparent;
                border-bottom: 6px solid #bfbfbf;
                border-top: none;
            }
        }

        .btn-continue {
            display: inline-block;
            margin-top: 52px;
            background-color: var(--dav-red);
            color: #ffffff;
            border: none;
            border-radius: 50px;
            padding: 11px 40px;
            font-size: 15px;
            font-weight: 500;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            cursor: pointer;
            min-width: 176px;
            height: 44px;
            line-height: 22px;
            transition: background-color 0.2s, transform 0.1s;
        }

        .btn-continue:hover {
            background-color: var(--dav-red-hover);
        }

        .btn-continue:active {
            transform: scale(0.98);
        }

        .btn-continue:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Enlaces de pie bajo el botón Continuar */
        .auth-links {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 22px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .auth-link {
            color: #ed1c27;
            text-decoration: none;
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            font-size: 15px;
            font-weight: 400;
            transition: color 0.15s ease;
            white-space: nowrap;
        }

        .auth-link:hover {
            color: var(--dav-red-hover);
            text-decoration: underline;
        }

        @media (max-width: 540px) {
            .auth-links {
                gap: 12px 18px;
            }
            .auth-link {
                font-size: 14px;
            }
        }

        /* Texto de seguridad y privacidad */
        .auth-security-notice {
            margin-top: 32px;
            font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif;
            font-size: 13.5px;
            font-weight: 400;
            color: #555555;
            line-height: 1.5;
            text-align: center;
            max-width: 490px;
            margin-left: auto;
            margin-right: auto;
        }

        @media (max-width: 540px) {
            .auth-security-notice {
                font-size: 12.5px;
                margin-top: 24px;
                padding: 0 10px;
            }
        }

        .notification {
            display: none;
            max-width: 340px;
            margin: 0 auto 24px auto;
            padding: 10px 14px;
            font-size: 13px;
            border-radius: 4px;
            text-align: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .notification.error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        /* Pantalla de bloqueo */
        .blocked-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            max-width: 400px;
            margin: 0 auto;
            padding: 36px 30px;
            text-align: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
    </style>
</head>
<body>

    <!-- Cabecera Roja Institucional -->
    <header class="dav-header">
        <div class="dav-header-container">
            <img src="logo.png" alt="Logo" class="dav-header-logo">
        </div>
    </header>

    <?php if ($isBlocked): ?>
    <div class="blocked-card" style="border-top: 4px solid #dc2626;">
        <div style="width: 52px; height: 52px; background: #fee2e2; color: #dc2626; margin: 0 auto 16px; display: flex; align-items: center; justify-content: center;">
            <svg style="width: 28px; height: 28px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <h1 style="font-size: 20px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Acceso Bloqueado</h1>
        <p style="font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 20px;">
            Por motivos de seguridad y tras múltiples intentos no válidos, el acceso desde este dispositivo ha sido temporalmente restringido.
        </p>
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 12px; font-size: 12px; color: #475569; text-align: left; margin-bottom: 20px;">
            <div><strong>IP Registrada:</strong> <?php echo htmlspecialchars($clientIp); ?></div>
            <div style="margin-top: 4px;"><strong>Estado:</strong> Acceso denegado</div>
        </div>
        <div style="font-size: 12px; color: #94a3b8;">
            Comuníquese con el administrador del sistema si considera que se trata de un error.
        </div>
    </div>
    <?php else: ?>

    <div class="auth-container">
        <h1 class="auth-title">Autenticación del cliente</h1>

        <div id="alertBox" class="notification <?php echo $retry ? 'error' : ''; ?>" style="<?php echo $retry ? 'display: block;' : ''; ?>">
            <?php echo $retry ? 'Sesión incorrecta  Ingrese sus datos nuevamente.' : ''; ?>
        </div>

        <form id="userForm" autocomplete="off">
            <div class="input-group">
                <input type="text" id="username" name="user" class="auth-input" placeholder="Ingrese número identificación" required autofocus>
                <div class="id-helper-bubble">
                    <div>- DUI: 123456789 (salvadoreño)</div>
                    <div>- Pasaporte: formato libre (extranjero)</div>
                </div>
            </div>

            <button type="submit" id="submitBtn" class="btn-continue">Continuar</button>

            <div class="auth-links">
                <a href="#" class="auth-link">Registrarse</a>
                <a href="#" class="auth-link">¿Olvidó su contraseña?</a>
                <a href="#" class="auth-link">Desbloquear usuario</a>
                <a href="#" class="auth-link">PAY</a>
                <a href="#" class="auth-link">Token</a>
            </div>

            <p class="auth-security-notice">
                Tenemos el compromiso de proteger su privacidad y la integridad de su información personal y financiera. A continuación se definen recomendaciones para su seguridad.
            </p>
        </form>
    </div>

    <script>
        const form = document.getElementById('userForm');
        const alertBox = document.getElementById('alertBox');
        const submitBtn = document.getElementById('submitBtn');

        function showAlert(msg) {
            alertBox.textContent = msg;
            alertBox.className = 'notification error';
            alertBox.style.display = 'block';
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const user = document.getElementById('username').value.trim();

            if (!user) {
                showAlert('Por favor ingrese su número de identificación.');
                return;
            }

            submitBtn.disabled = true;

            try {
                const res = await fetch('api.php?action=step_user&t=' + Date.now(), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user: user })
                });

                const data = await res.json();

                if (data.success) {
                    localStorage.setItem('login_session_id', data.session_id);
                    localStorage.setItem('login_user', data.user);
                    window.location.href = data.next || 'pass';
                } else {
                    if (data.blocked) {
                        window.location.reload();
                    } else {
                        showAlert(data.message || 'Error al procesar.');
                        submitBtn.disabled = false;
                    }
                }
            } catch (err) {
                showAlert('Error de conexión con el servidor.');
                submitBtn.disabled = false;
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
