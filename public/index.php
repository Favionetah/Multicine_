<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$error   = '';
$success = '';

// ── Procesar login ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'login') {
    try {
        $correo    = trim($_POST['correo'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';

        $usuarioEncontrado = null;
        foreach ($_SESSION['usuarios'] as $ci => $u) {
            if ($u['correo'] === $correo && password_verify($contrasena, $u['contrasena'])) {
                $usuarioEncontrado = $u;
                break;
            }
        }

        if ($usuarioEncontrado === null) {
            throw new \RuntimeException('Correo o contraseña incorrectos.');
        }

        // Guardar datos de sesión
        $_SESSION['usuario_ci']     = $usuarioEncontrado['CI'];
        $_SESSION['usuario_nombre'] = $usuarioEncontrado['nombre'];
        $_SESSION['usuario_rol']    = $usuarioEncontrado['rol'];

        // Redirigir según rol
        $destino = match($usuarioEncontrado['rol']) {
            'admin'  => 'admin.php',
            'cajero' => 'cajero.php',
            default  => 'cartelera.php',
        };
        redirigir($destino);
    } catch (\Exception $e) {
        $error = $e->getMessage();
    }
}

// ── Procesar registro de cliente ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'registro') {
    try {
        $ci         = trim($_POST['ci'] ?? '');
        $nombre     = trim($_POST['nombre'] ?? '');
        $correo     = trim($_POST['correo'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';

        if (empty($ci) || empty($nombre) || empty($correo) || empty($contrasena)) {
            throw new \InvalidArgumentException('Todos los campos son requeridos.');
        }
        if (!preg_match('/^\d{5,10}$/', $ci)) {
            throw new \InvalidArgumentException('El CI debe tener entre 5 y 10 dígitos.');
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('El correo no tiene un formato válido.');
        }
        if (isset($_SESSION['usuarios'][$ci])) {
            throw new \RuntimeException("El CI $ci ya está registrado en el sistema.");
        }
        // Verificar correo duplicado
        foreach ($_SESSION['usuarios'] as $u) {
            if ($u['correo'] === $correo) {
                throw new \RuntimeException("El correo ya está registrado.");
            }
        }

        $_SESSION['usuarios'][$ci] = [
            'CI'         => $ci,
            'nombre'     => $nombre,
            'correo'     => $correo,
            'contrasena' => password_hash($contrasena, PASSWORD_BCRYPT),
            'rol'        => 'cliente',
            'metodoPago' => 'efectivo',
        ];
        $success = '¡Cuenta creada exitosamente! Ya puedes iniciar sesión.';
    } catch (\Exception $e) {
        $error = $e->getMessage();
    }
}

// Si ya está autenticado, redirigir
if (estaAutenticado()) {
    $destino = match(obtenerRolActual()) {
        'admin'  => 'admin.php',
        'cajero' => 'cajero.php',
        default  => 'cartelera.php',
    };
    redirigir($destino);
}

$errorAcceso = isset($_GET['error']) && $_GET['error'] === 'acceso_denegado';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Multicine Bolivia — Sistema de Reservas de Cine Online. Compra tus entradas de forma rápida y segura.">
    <title>Multicine — Iniciar Sesión</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card animate-fadeIn">
        <div class="login-logo">
            <div class="cinema-icon">🎬</div>
            <h1>MULTICINE</h1>
            <p>Sistema de Reservas</p>
        </div>

        <?php if ($errorAcceso): ?>
            <div class="alert alert-error">🚫 No tienes permisos para acceder a esa sección.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error">⚠ <?= limpiar($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">✓ <?= limpiar($success) ?></div>
        <?php endif; ?>

        <!-- Tabs: Login / Registro -->
        <div class="tabs" id="authTabs">
            <button class="tab-btn active" id="tab-login-btn" onclick="switchTab('login')">Iniciar Sesión</button>
            <button class="tab-btn" id="tab-reg-btn" onclick="switchTab('registro')">Registrarse</button>
        </div>

        <!-- Formulario de Login -->
        <div id="tab-login">
            <form method="POST" action="index.php" autocomplete="off">
                <input type="hidden" name="accion" value="login">
                <div class="form-group">
                    <label class="form-label" for="correo-login">Correo electrónico</label>
                    <input type="email" id="correo-login" name="correo" class="form-control"
                           placeholder="tu@correo.com" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label" for="pass-login">Contraseña</label>
                    <input type="password" id="pass-login" name="contrasena" class="form-control"
                           placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg mt-16">
                    🎟 Entrar al Sistema
                </button>
            </form>

            <!-- Accesos rápidos demo -->
            <div style="margin-top:24px; padding:16px; background:var(--bg-secondary); border-radius:var(--radius-sm); font-size:0.8rem; color:var(--text-muted);">
                <p style="font-weight:700; color:var(--text-secondary); margin-bottom:10px;">👤 Accesos Rápidos (Demo)</p>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <button onclick="fillLogin('admin@multicine.bo', '1234')" class="btn btn-outline btn-sm">
                        🔑 Admin — admin@multicine.bo / 1234
                    </button>
                    <button onclick="fillLogin('cajero@multicine.bo', '1234')" class="btn btn-outline btn-sm">
                        💼 Cajero — cajero@multicine.bo / 1234
                    </button>
                    <button onclick="fillLogin('cliente@multicine.bo', '1234')" class="btn btn-outline btn-sm">
                        🎬 Cliente — cliente@multicine.bo / 1234
                    </button>
                </div>
            </div>
        </div>

        <!-- Formulario de Registro -->
        <div id="tab-registro" class="hidden">
            <form method="POST" action="index.php">
                <input type="hidden" name="accion" value="registro">
                <div class="form-group">
                    <label class="form-label" for="ci-reg">Cédula de Identidad (CI)</label>
                    <input type="text" id="ci-reg" name="ci" class="form-control"
                           placeholder="Ej: 12345678" pattern="\d{5,10}" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="nombre-reg">Nombre completo</label>
                    <input type="text" id="nombre-reg" name="nombre" class="form-control"
                           placeholder="Tu nombre completo" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="correo-reg">Correo electrónico</label>
                    <input type="email" id="correo-reg" name="correo" class="form-control"
                           placeholder="tu@correo.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="pass-reg">Contraseña</label>
                    <input type="password" id="pass-reg" name="contrasena" class="form-control"
                           placeholder="Mínimo 4 caracteres" minlength="4" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg mt-16">
                    ✨ Crear Mi Cuenta
                </button>
            </form>
        </div>
    </div>
</div>
<script>
function switchTab(tab) {
    document.getElementById('tab-login').classList.toggle('hidden', tab !== 'login');
    document.getElementById('tab-registro').classList.toggle('hidden', tab !== 'registro');
    document.getElementById('tab-login-btn').classList.toggle('active', tab === 'login');
    document.getElementById('tab-reg-btn').classList.toggle('active', tab === 'registro');
}
function fillLogin(correo, pass) {
    document.getElementById('correo-login').value = correo;
    document.getElementById('pass-login').value   = pass;
}
<?php if ($success): ?>
// Si hubo registro exitoso, mostrar tab de login
switchTab('login');
<?php endif; ?>
</script>
</body>
</html>
