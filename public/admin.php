<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

requiereRol('admin');

$mensajeExito = '';
$mensajeError  = '';

// Instanciar Administrador con los datos de sesión
$datosAdmin = $_SESSION['usuarios'][$_SESSION['usuario_ci']];
$admin = new \App\Models\Administrador(
    CI:             $datosAdmin['CI'],
    nombre:         $datosAdmin['nombre'],
    correo:         $datosAdmin['correo'],
    contrasena:     $datosAdmin['contrasena'],
    codigoEmpleado: $datosAdmin['codigoEmpleado'] ?? 'EMP-001',
    turno:          $datosAdmin['turno'] ?? 'completo',
    sucursal:       $datosAdmin['sucursal'] ?? 'Central'
);

// ═══════════════════════════════════════════════════════════════════════════
// PROCESAR ACCIONES POST
// ═══════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // ── HU-4: CREAR PELÍCULA ────────────────────────────────────────────────
    if ($accion === 'crear_pelicula') {
        try {
            $datos = [
                'titulo'        => trim($_POST['titulo'] ?? ''),
                'sinopsis'      => trim($_POST['sinopsis'] ?? ''),
                'duracion'      => (int)($_POST['duracion'] ?? 0),
                'genero'        => trim($_POST['genero'] ?? ''),
                'clasificacion' => trim($_POST['clasificacion'] ?? 'G'),
                'idioma'        => trim($_POST['idioma'] ?? 'Español'),
                'imagenPoster'  => trim($_POST['imagenPoster'] ?? ''),
            ];
            $id = $admin->crearPelicula($datos, $_SESSION['peliculas']);
            $mensajeExito = "✅ Película \"{$datos['titulo']}\" creada con ID $id.";
        } catch (\Exception $e) {
            $mensajeError = '❌ ' . $e->getMessage();
        }
    }

    // ── HU-4: EDITAR PELÍCULA ───────────────────────────────────────────────
    if ($accion === 'editar_pelicula') {
        try {
            $id = (int)($_POST['idPelicula'] ?? 0);
            $datos = [
                'titulo'        => trim($_POST['titulo'] ?? ''),
                'sinopsis'      => trim($_POST['sinopsis'] ?? ''),
                'duracion'      => (int)($_POST['duracion'] ?? 0),
                'genero'        => trim($_POST['genero'] ?? ''),
                'clasificacion' => trim($_POST['clasificacion'] ?? ''),
                'idioma'        => trim($_POST['idioma'] ?? ''),
                'imagenPoster'  => trim($_POST['imagenPoster'] ?? ''),
            ];
            $admin->editarPelicula($id, $datos, $_SESSION['peliculas']);
            $mensajeExito = "✅ Película #$id actualizada correctamente.";
        } catch (\App\Exceptions\PeliculaNotFoundException $e) {
            $mensajeError = '❌ ' . $e->getMessage();
        } catch (\Exception $e) {
            $mensajeError = '❌ ' . $e->getMessage();
        }
    }

    // ── HU-4: ELIMINAR PELÍCULA ─────────────────────────────────────────────
    if ($accion === 'eliminar_pelicula') {
        try {
            $id = (int)($_POST['idPelicula'] ?? 0);
            $titulo = $_SESSION['peliculas'][$id]['titulo'] ?? "ID $id";
            $admin->eliminarPelicula($id, $_SESSION['peliculas']);
            $mensajeExito = "✅ Película \"$titulo\" eliminada.";
        } catch (\App\Exceptions\PeliculaNotFoundException $e) {
            $mensajeError = '❌ ' . $e->getMessage();
        }
    }

    // ── HU-5: CREAR SALA ────────────────────────────────────────────────────
    if ($accion === 'crear_sala') {
        try {
            $datos = [
                'numero'      => trim($_POST['numero'] ?? ''),
                'tipoPantalla'=> trim($_POST['tipoPantalla'] ?? 'estandar'),
                'filas'       => (int)($_POST['filas'] ?? 0),
                'columnas'    => (int)($_POST['columnas'] ?? 0),
            ];
            $id = $admin->gestionarSala($datos, $_SESSION['salas']);
            $cap = $datos['filas'] * $datos['columnas'];
            $mensajeExito = "✅ Sala \"{$datos['numero']}\" creada (ID: $id) con $cap asientos generados.";
        } catch (\Exception $e) {
            $mensajeError = '❌ ' . $e->getMessage();
        }
    }

    // ── ELIMINAR SALA ───────────────────────────────────────────────────────
    if ($accion === 'eliminar_sala') {
        $id = (int)($_POST['idSala'] ?? 0);
        if (isset($_SESSION['salas'][$id])) {
            $num = $_SESSION['salas'][$id]['numero'];
            unset($_SESSION['salas'][$id]);
            $mensajeExito = "✅ Sala \"$num\" eliminada.";
        } else {
            $mensajeError = "❌ Sala $id no encontrada.";
        }
    }

    // ── CREAR FUNCIÓN ────────────────────────────────────────────────────────
    if ($accion === 'crear_funcion') {
        try {
            $datos = [
                'idPelicula'  => (int)($_POST['idPelicula'] ?? 0),
                'idSala'      => (int)($_POST['idSala'] ?? 0),
                'fechaFuncion'=> trim($_POST['fechaFuncion'] ?? ''),
                'horaInicio'  => trim($_POST['horaInicio'] ?? ''),
                'horaFin'     => trim($_POST['horaFin'] ?? ''),
                'precioBase'  => (float)($_POST['precioBase'] ?? 15),
            ];
            $id = $admin->gestionarFuncion($datos, $_SESSION['funciones'], $_SESSION['salas']);
            $mensajeExito = "✅ Función creada (ID: $id) para el {$datos['fechaFuncion']}.";
        } catch (\Exception $e) {
            $mensajeError = '❌ ' . $e->getMessage();
        }
    }

    // ── ELIMINAR FUNCIÓN ─────────────────────────────────────────────────────
    if ($accion === 'eliminar_funcion') {
        $id = (int)($_POST['idFuncion'] ?? 0);
        if (isset($_SESSION['funciones'][$id])) {
            unset($_SESSION['funciones'][$id]);
            $mensajeExito = "✅ Función #$id eliminada.";
        } else {
            $mensajeError = "❌ Función #$id no encontrada.";
        }
    }
}

// ── Reporte de ventas ────────────────────────────────────────────────────────
$reporte = $admin->generarReporteDeVentas(
    $_SESSION['reservas'],
    $_SESSION['peliculas'],
    $_SESSION['funciones']
);

$nombrePelicula = fn(int $id): string => $_SESSION['peliculas'][$id]['titulo'] ?? "Película $id";
$nombreSala     = fn(int $id): string => $_SESSION['salas'][$id]['numero'] ?? "Sala $id";

// Genera los tabs disponibles según la seccion GET
$seccion = $_GET['sec'] ?? 'peliculas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel Administrador — Multicine: Gestión de películas, salas y funciones.">
    <title>Panel Administrador — Multicine</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-inner">
        <a href="cartelera.php" class="navbar-brand">
            <div class="brand-icon">🎬</div>
            <span>MULTICINE</span>
        </a>
        <ul class="navbar-nav">
            <li class="nav-item active"><a href="admin.php">Administración</a></li>
            <li class="nav-item"><a href="cartelera.php">Cartelera</a></li>
        </ul>
        <div class="d-flex align-center gap-12">
            <div class="nav-user">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['usuario_nombre'], 0, 1)) ?></div>
                <div>
                    <div class="user-name"><?= limpiar($_SESSION['usuario_nombre']) ?></div>
                    <div class="user-role">Administrador</div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-outline btn-sm">Salir</a>
        </div>
    </div>
</nav>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-section">
            <div class="sidebar-section-label">Gestión</div>
            <button class="sidebar-item <?= $seccion === 'peliculas' ? 'active' : '' ?>"
                    onclick="irA('peliculas')">
                <span class="item-icon">🎬</span> Películas
            </button>
            <button class="sidebar-item <?= $seccion === 'salas' ? 'active' : '' ?>"
                    onclick="irA('salas')">
                <span class="item-icon">🎭</span> Salas
            </button>
            <button class="sidebar-item <?= $seccion === 'funciones' ? 'active' : '' ?>"
                    onclick="irA('funciones')">
                <span class="item-icon">📅</span> Funciones
            </button>
        </div>
        <div class="sidebar-section">
            <div class="sidebar-section-label">Reportes</div>
            <button class="sidebar-item <?= $seccion === 'reporte' ? 'active' : '' ?>"
                    onclick="irA('reporte')">
                <span class="item-icon">📊</span> Ventas
            </button>
        </div>
        <div class="sidebar-section">
            <div style="padding:12px;background:var(--bg-card);border-radius:var(--radius-sm);border:1px solid var(--border);">
                <p class="text-xs text-muted">Total vendido</p>
                <p class="fw-bold text-gold" style="font-size:1.3rem;"><?= formatearMonto($reporte['totalGeneral']) ?></p>
                <p class="text-xs text-muted mt-8"><?= count($_SESSION['reservas']) ?> reservas</p>
            </div>
        </div>
    </aside>

    <!-- Contenido -->
    <main class="main-content">
        <?php if ($mensajeExito): ?>
            <div class="alert alert-success animate-fadeIn"><?= limpiar($mensajeExito) ?></div>
        <?php endif; ?>
        <?php if ($mensajeError): ?>
            <div class="alert alert-error animate-fadeIn"><?= limpiar($mensajeError) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid animate-fadeIn">
            <div class="stat-card">
                <div class="stat-icon red">🎬</div>
                <div><div class="stat-value"><?= count($_SESSION['peliculas']) ?></div><div class="stat-label">Películas</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">🎭</div>
                <div><div class="stat-value"><?= count($_SESSION['salas']) ?></div><div class="stat-label">Salas</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon gold">📅</div>
                <div><div class="stat-value"><?= count($_SESSION['funciones']) ?></div><div class="stat-label">Funciones</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div><div class="stat-value"><?= formatearMonto($reporte['totalGeneral']) ?></div><div class="stat-label">Ventas</div></div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- SECCIÓN: PELÍCULAS (HU-4)                                      -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div id="sec-peliculas" class="<?= $seccion !== 'peliculas' ? 'hidden' : '' ?>">
            <div class="d-flex justify-between align-center mb-16">
                <h2 class="card-title" style="font-size:1.5rem;">🎬 Gestión de Películas</h2>
                <button class="btn btn-primary" onclick="abrirModal('modalCrearPelicula')">+ Nueva Película</button>
            </div>

            <?php if (empty($_SESSION['peliculas'])): ?>
                <div class="alert alert-info">No hay películas registradas.</div>
            <?php else: ?>
            <div class="card">
                <div class="overflow-table">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Póster</th><th>Título</th><th>Género</th>
                                <th>Duración</th><th>Clasificación</th><th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($_SESSION['peliculas'] as $p): ?>
                            <tr>
                                <td>
                                    <?php if ($p['imagenPoster']): ?>
                                        <img src="<?= limpiar($p['imagenPoster']) ?>"
                                             alt="Póster"
                                             style="width:45px;height:65px;border-radius:6px;object-fit:cover;"
                                             onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <div style="width:45px;height:65px;background:var(--bg-surface);border-radius:6px;display:flex;align-items:center;justify-content:center;">🎬</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <p class="fw-bold"><?= limpiar($p['titulo']) ?></p>
                                    <p class="text-xs text-muted"><?= limpiar(mb_substr($p['sinopsis'], 0, 60)) ?>...</p>
                                </td>
                                <td><span class="badge badge-blue"><?= limpiar($p['genero']) ?></span></td>
                                <td><?= $p['duracion'] ?> min</td>
                                <td><span class="badge badge-red"><?= limpiar($p['clasificacion']) ?></span></td>
                                <td>
                                    <div class="d-flex gap-8">
                                        <button class="btn btn-outline btn-sm"
                                                onclick='abrirEditar(<?= json_encode($p) ?>)'>✏ Editar</button>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="accion" value="eliminar_pelicula">
                                            <input type="hidden" name="idPelicula" value="<?= $p['idPelicula'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('¿Eliminar \"<?= limpiar($p['titulo']) ?>\"?')">
                                                🗑 Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- SECCIÓN: SALAS (HU-5)                                          -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div id="sec-salas" class="<?= $seccion !== 'salas' ? 'hidden' : '' ?>">
            <div class="d-flex justify-between align-center mb-16">
                <h2 class="card-title" style="font-size:1.5rem;">🎭 Gestión de Salas</h2>
                <button class="btn btn-primary" onclick="abrirModal('modalCrearSala')">+ Nueva Sala</button>
            </div>

            <?php if (empty($_SESSION['salas'])): ?>
                <div class="alert alert-info">No hay salas registradas.</div>
            <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px;">
                <?php foreach ($_SESSION['salas'] as $sala): ?>
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title"><?= limpiar($sala['numero']) ?></h3>
                            <p class="text-sm text-muted">Sala #<?= $sala['idSala'] ?></p>
                        </div>
                        <div class="d-flex align-center gap-8">
                            <span class="badge badge-blue"><?= limpiar($sala['tipoPantalla']) ?></span>
                            <span class="badge badge-green"><?= limpiar($sala['estado']) ?></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:16px;">
                            <div>
                                <p class="text-xs text-muted">Filas</p>
                                <p class="fw-bold" style="font-size:1.3rem;"><?= $sala['filas'] ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-muted">Columnas</p>
                                <p class="fw-bold" style="font-size:1.3rem;"><?= $sala['columnas'] ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-muted">Capacidad</p>
                                <p class="fw-bold" style="font-size:1.3rem;"><?= $sala['capacidadTotal'] ?></p>
                            </div>
                        </div>
                        <!-- Mini mapa de asientos (solo visual) -->
                        <div style="margin-bottom:16px;">
                            <p class="text-xs text-muted mb-8">Vista de asientos:</p>
                            <div style="display:flex;flex-direction:column;gap:3px;background:var(--bg-secondary);padding:10px;border-radius:var(--radius-sm);">
                                <?php foreach ($sala['asientos'] as $fila): ?>
                                    <div style="display:flex;gap:3px;justify-content:center;">
                                        <?php foreach ($fila as $a): ?>
                                            <div title="<?= limpiar($a['fila'].$a['numero']) ?> (<?= $a['tipo'] ?>)"
                                                 style="width:14px;height:12px;border-radius:2px;
                                                        background:<?= $a['tipo'] === 'vip' ? 'rgba(244,185,66,0.5)' : 'rgba(34,197,94,0.3)' ?>;
                                                        border:1px solid <?= $a['tipo'] === 'vip' ? 'rgba(244,185,66,0.7)' : 'rgba(34,197,94,0.5)' ?>;"></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="d-flex gap-12 mt-8" style="font-size:0.7rem;color:var(--text-muted);">
                                <span>🟡 VIP (fila A)</span>
                                <span>🟢 Normal</span>
                                <span>⬜ Estándar (última fila)</span>
                            </div>
                        </div>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="accion" value="eliminar_sala">
                            <input type="hidden" name="idSala" value="<?= $sala['idSala'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"
                                    onclick="return confirm('¿Eliminar sala \"<?= limpiar($sala['numero']) ?>\"?')">
                                🗑 Eliminar Sala
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- SECCIÓN: FUNCIONES                                              -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div id="sec-funciones" class="<?= $seccion !== 'funciones' ? 'hidden' : '' ?>">
            <div class="d-flex justify-between align-center mb-16">
                <h2 class="card-title" style="font-size:1.5rem;">📅 Gestión de Funciones</h2>
                <button class="btn btn-primary" onclick="abrirModal('modalCrearFuncion')">+ Nueva Función</button>
            </div>

            <?php if (empty($_SESSION['funciones'])): ?>
                <div class="alert alert-info">No hay funciones registradas.</div>
            <?php else: ?>
            <div class="card">
                <div class="overflow-table">
                    <table class="data-table">
                        <thead>
                            <tr><th>#</th><th>Película</th><th>Sala</th><th>Fecha</th><th>Horario</th><th>Precio Base</th><th>Asientos</th><th>Acción</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_reverse($_SESSION['funciones'], preserve_keys:true) as $f): ?>
                            <?php
                            $libres = count(array_filter($f['asientos'], fn($a) => $a['estado'] === 'libre'));
                            $total  = count($f['asientos']);
                            ?>
                            <tr>
                                <td class="fw-bold">#<?= $f['idFuncion'] ?></td>
                                <td><?= limpiar($nombrePelicula((int)$f['idPelicula'])) ?></td>
                                <td><?= limpiar($nombreSala((int)$f['idSala'])) ?></td>
                                <td><?= limpiar($f['fechaFuncion']) ?></td>
                                <td><?= limpiar($f['horaInicio']) ?> — <?= limpiar($f['horaFin']) ?></td>
                                <td class="text-gold">Bs. <?= number_format((float)$f['precioBase'], 2) ?></td>
                                <td>
                                    <span class="text-success"><?= $libres ?></span>/<span class="text-muted"><?= $total ?></span>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="accion" value="eliminar_funcion">
                                        <input type="hidden" name="idFuncion" value="<?= $f['idFuncion'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('¿Eliminar función #<?= $f['idFuncion'] ?>?')">
                                            🗑
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- SECCIÓN: REPORTE DE VENTAS                                      -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div id="sec-reporte" class="<?= $seccion !== 'reporte' ? 'hidden' : '' ?>">
            <div style="margin-bottom:24px;">
                <h2 class="card-title" style="font-size:1.5rem;">📊 Reporte de Ventas</h2>
                <p class="text-muted">Generado: <?= limpiar($reporte['fechaReporte']) ?></p>
            </div>

            <div class="stats-grid mb-24">
                <div class="stat-card">
                    <div class="stat-icon green">💰</div>
                    <div><div class="stat-value"><?= formatearMonto($reporte['totalGeneral']) ?></div><div class="stat-label">Total General</div></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">🎟</div>
                    <div><div class="stat-value"><?= $reporte['totalReservas'] ?></div><div class="stat-label">Total Reservas</div></div>
                </div>
            </div>

            <?php if (!empty($reporte['ventasPorPelicula'])): ?>
            <div class="card">
                <div class="card-header"><span class="card-title">Ventas por Película</span></div>
                <div class="card-body" style="padding:0;">
                    <?php
                    $maxVenta = max($reporte['ventasPorPelicula']);
                    arsort($reporte['ventasPorPelicula']);
                    foreach ($reporte['ventasPorPelicula'] as $titulo => $monto):
                        $pct = $maxVenta > 0 ? ($monto / $maxVenta) * 100 : 0;
                    ?>
                    <div style="padding:16px 24px;border-bottom:1px solid var(--border);">
                        <div class="d-flex justify-between align-center mb-8">
                            <span class="fw-medium"><?= limpiar($titulo) ?></span>
                            <span class="text-gold fw-bold"><?= formatearMonto($monto) ?></span>
                        </div>
                        <div style="height:6px;background:var(--bg-secondary);border-radius:3px;">
                            <div style="height:100%;width:<?= round($pct) ?>%;background:linear-gradient(90deg,var(--accent-red),var(--accent-gold));border-radius:3px;transition:width 0.5s;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-info">No hay ventas registradas en esta sesión.</div>
            <?php endif; ?>

            <!-- Detalle de reservas -->
            <?php if (!empty($_SESSION['reservas'])): ?>
            <div class="card" style="margin-top:24px;">
                <div class="card-header"><span class="card-title">Detalle de Reservas</span></div>
                <div class="overflow-table">
                    <table class="data-table">
                        <thead>
                            <tr><th>#</th><th>Cliente</th><th>Película</th><th>Sala</th><th>Asientos</th><th>Monto</th><th>Estado</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($_SESSION['reservas'] as $r): ?>
                            <?php
                            $f = $_SESSION['funciones'][$r['idFuncion']] ?? [];
                            $p = $_SESSION['peliculas'][$f['idPelicula'] ?? 0] ?? [];
                            $s = $_SESSION['salas'][$f['idSala'] ?? 0] ?? [];
                            $badge = match($r['estado']) { 'confirmada' => 'badge-green', 'cancelada' => 'badge-gray', default => 'badge-gold' };
                            ?>
                            <tr>
                                <td class="fw-bold">#<?= $r['idReserva'] ?></td>
                                <td><?= $r['CICliente'] === 'PRESENCIAL' ? '<span class="badge badge-blue">Presencial</span>' : limpiar($r['CICliente']) ?></td>
                                <td><?= limpiar($p['titulo'] ?? 'N/A') ?></td>
                                <td><?= limpiar($s['numero'] ?? 'N/A') ?></td>
                                <td><?= count($r['asientos']) ?> asiento(s)</td>
                                <td class="text-gold fw-bold"><?= formatearMonto((float)$r['montoTotal']) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= limpiar($r['estado']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- MODALES                                                                   -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->

<!-- Modal Crear Película -->
<div class="modal-overlay" id="modalCrearPelicula">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">🎬 Nueva Película</h3>
            <button class="modal-close" onclick="cerrarModal('modalCrearPelicula')">✕</button>
        </div>
        <form method="POST" action="admin.php">
            <div class="modal-body">
                <input type="hidden" name="accion" value="crear_pelicula">
                <div class="form-group">
                    <label class="form-label">Título *</label>
                    <input type="text" name="titulo" class="form-control" required placeholder="Nombre de la película">
                </div>
                <div class="form-group">
                    <label class="form-label">Sinopsis</label>
                    <textarea name="sinopsis" class="form-control" placeholder="Descripción de la trama..."></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Duración (min) *</label>
                        <input type="number" name="duracion" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Clasificación</label>
                        <select name="clasificacion" class="form-control">
                            <option value="G">G (Todo público)</option>
                            <option value="PG">PG (Guía parental)</option>
                            <option value="PG-13">PG-13 (+13 años)</option>
                            <option value="R">R (Restringido)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Género *</label>
                        <select name="genero" class="form-control">
                            <option value="Acción">Acción</option>
                            <option value="Animación">Animación</option>
                            <option value="Ciencia Ficción">Ciencia Ficción</option>
                            <option value="Comedia">Comedia</option>
                            <option value="Drama">Drama</option>
                            <option value="Fantasía">Fantasía</option>
                            <option value="Romance">Romance</option>
                            <option value="Terror">Terror</option>
                            <option value="Thriller">Thriller</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Idioma</label>
                        <select name="idioma" class="form-control">
                            <option value="Español">Español</option>
                            <option value="Inglés/Subtitulada">Inglés/Subtitulada</option>
                            <option value="Inglés/Doblada">Inglés/Doblada</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">URL del Póster (imagen)</label>
                    <input type="url" name="imagenPoster" class="form-control"
                           placeholder="https://ejemplo.com/poster.jpg">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrearPelicula')">Cancelar</button>
                <button type="submit" class="btn btn-primary">✅ Crear Película</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Película -->
<div class="modal-overlay" id="modalEditarPelicula">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">✏ Editar Película</h3>
            <button class="modal-close" onclick="cerrarModal('modalEditarPelicula')">✕</button>
        </div>
        <form method="POST" action="admin.php">
            <div class="modal-body">
                <input type="hidden" name="accion" value="editar_pelicula">
                <input type="hidden" name="idPelicula" id="edit-id">
                <div class="form-group">
                    <label class="form-label">Título *</label>
                    <input type="text" name="titulo" id="edit-titulo" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Sinopsis</label>
                    <textarea name="sinopsis" id="edit-sinopsis" class="form-control"></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Duración (min) *</label>
                        <input type="number" name="duracion" id="edit-duracion" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Clasificación</label>
                        <select name="clasificacion" id="edit-clasificacion" class="form-control">
                            <option value="G">G</option><option value="PG">PG</option>
                            <option value="PG-13">PG-13</option><option value="R">R</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Género</label>
                        <input type="text" name="genero" id="edit-genero" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Idioma</label>
                        <input type="text" name="idioma" id="edit-idioma" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">URL del Póster</label>
                    <input type="url" name="imagenPoster" id="edit-poster" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditarPelicula')">Cancelar</button>
                <button type="submit" class="btn btn-gold">💾 Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Crear Sala -->
<div class="modal-overlay" id="modalCrearSala">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">🎭 Nueva Sala</h3>
            <button class="modal-close" onclick="cerrarModal('modalCrearSala')">✕</button>
        </div>
        <form method="POST" action="admin.php">
            <div class="modal-body">
                <input type="hidden" name="accion" value="crear_sala">
                <div class="form-group">
                    <label class="form-label">Nombre / Número de Sala *</label>
                    <input type="text" name="numero" class="form-control" required
                           placeholder="Ej: Sala 4 — Premiere">
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo de Pantalla</label>
                    <select name="tipoPantalla" class="form-control">
                        <option value="estandar">Estándar</option>
                        <option value="4K">4K</option>
                        <option value="IMAX">IMAX</option>
                        <option value="3D">3D</option>
                        <option value="Dolby">Dolby Atmos</option>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Número de Filas *</label>
                        <input type="number" name="filas" class="form-control" min="1" max="20" required
                               placeholder="Ej: 6" oninput="calcularCapacidad()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Número de Columnas *</label>
                        <input type="number" name="columnas" class="form-control" min="1" max="20" required
                               placeholder="Ej: 8" oninput="calcularCapacidad()">
                    </div>
                </div>
                <div class="alert alert-info" id="capacidadPreview" style="display:none;">
                    💺 Se generarán <strong id="numAsientos">0</strong> asientos automáticamente.
                    Fila A = VIP | Última fila = Estándar | Rest. = Normal
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrearSala')">Cancelar</button>
                <button type="submit" class="btn btn-primary">✅ Crear Sala</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Crear Función -->
<div class="modal-overlay" id="modalCrearFuncion">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">📅 Nueva Función</h3>
            <button class="modal-close" onclick="cerrarModal('modalCrearFuncion')">✕</button>
        </div>
        <form method="POST" action="admin.php">
            <div class="modal-body">
                <input type="hidden" name="accion" value="crear_funcion">
                <div class="form-group">
                    <label class="form-label">Película *</label>
                    <select name="idPelicula" class="form-control" required>
                        <option value="">— Seleccionar película —</option>
                        <?php foreach ($_SESSION['peliculas'] as $p): ?>
                            <option value="<?= $p['idPelicula'] ?>"><?= limpiar($p['titulo']) ?> (<?= $p['duracion'] ?> min)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Sala *</label>
                    <select name="idSala" class="form-control" required>
                        <option value="">— Seleccionar sala —</option>
                        <?php foreach ($_SESSION['salas'] as $s): ?>
                            <option value="<?= $s['idSala'] ?>"><?= limpiar($s['numero']) ?> (<?= $s['capacidadTotal'] ?> asientos)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de Función *</label>
                    <input type="date" name="fechaFuncion" class="form-control"
                           value="<?= date('Y-m-d') ?>" required min="<?= date('Y-m-d') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Hora Inicio *</label>
                        <input type="time" name="horaInicio" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hora Fin *</label>
                        <input type="time" name="horaFin" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Precio Base (Bs.)</label>
                        <input type="number" name="precioBase" class="form-control" value="15" min="1" step="0.50">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrearFuncion')">Cancelar</button>
                <button type="submit" class="btn btn-primary">✅ Crear Función</button>
            </div>
        </form>
    </div>
</div>

<script>
function irA(sec) {
    ['peliculas','salas','funciones','reporte'].forEach(s => {
        document.getElementById('sec-' + s).classList.toggle('hidden', s !== sec);
    });
    document.querySelectorAll('.sidebar-item').forEach(el => {
        el.classList.toggle('active', el.textContent.includes(
            {peliculas:'Películas', salas:'Salas', funciones:'Funciones', reporte:'Ventas'}[sec]
        ));
    });
    history.pushState(null, '', '?sec=' + sec);
}

function abrirModal(id)  { document.getElementById(id).classList.add('show'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('show'); }

function abrirEditar(pelicula) {
    document.getElementById('edit-id').value          = pelicula.idPelicula;
    document.getElementById('edit-titulo').value      = pelicula.titulo;
    document.getElementById('edit-sinopsis').value    = pelicula.sinopsis;
    document.getElementById('edit-duracion').value    = pelicula.duracion;
    document.getElementById('edit-clasificacion').value = pelicula.clasificacion;
    document.getElementById('edit-genero').value      = pelicula.genero;
    document.getElementById('edit-idioma').value      = pelicula.idioma;
    document.getElementById('edit-poster').value      = pelicula.imagenPoster;
    abrirModal('modalEditarPelicula');
}

function calcularCapacidad() {
    const f = parseInt(document.querySelector('[name="filas"]').value) || 0;
    const c = parseInt(document.querySelector('[name="columnas"]').value) || 0;
    const preview = document.getElementById('capacidadPreview');
    if (f > 0 && c > 0) {
        document.getElementById('numAsientos').textContent = f * c;
        preview.style.display = 'flex';
    } else {
        preview.style.display = 'none';
    }
}

// Iniciar según la sección URL
const urlSec = new URLSearchParams(window.location.search).get('sec');
if (urlSec && ['peliculas','salas','funciones','reporte'].includes(urlSec)) {
    irA(urlSec);
}
</script>
</body>
</html>
