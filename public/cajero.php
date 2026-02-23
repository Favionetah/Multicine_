<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

// Solo cajeros y admins
requiereRol('cajero', 'admin');

$mensajeExito = '';
$mensajeError = '';
$ventaResumen = null;

// ── Procesar venta presencial (HU-3) ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'vender') {
    try {
        $idFuncion    = (int)($_POST['idFuncion'] ?? 0);
        $asientosRaw  = $_POST['asientos'] ?? [];
        $idsAsientos  = array_map('intval', (array)$asientosRaw);

        if ($idFuncion <= 0 || empty($idsAsientos)) {
            throw new \InvalidArgumentException('Debes seleccionar función y al menos un asiento.');
        }

        $datosCajero = $_SESSION['usuarios'][$_SESSION['usuario_ci']];

        $cajero = new \App\Models\Cajero(
            CI:              $datosCajero['CI'],
            nombre:          $datosCajero['nombre'],
            correo:          $datosCajero['correo'],
            contrasena:      $datosCajero['contrasena'],
            codigoEmpleado:  $datosCajero['codigoEmpleado'] ?? 'EMP-000',
            turno:           $datosCajero['turno'] ?? 'mañana',
            sucursal:        $datosCajero['sucursal'] ?? 'Central'
        );

        $resumen = $cajero->venderTiketPresencial(
            idFuncion: $idFuncion,
            idsAsientos: $idsAsientos,
            funciones: $_SESSION['funciones'],
            reservas:  $_SESSION['reservas']
        );

        // Guardar total en sesión del cajero
        $_SESSION['total_turno_' . $datosCajero['CI']] =
            ($_SESSION['total_turno_' . $datosCajero['CI']] ?? 0) + $resumen['monto'];

        $ventaResumen    = $resumen;
        $mensajeExito    = '✅ Venta registrada correctamente.';
    } catch (\App\Exceptions\AsientoNoDisponibleException $e) {
        $mensajeError = '❌ ' . $e->getMessage();
    } catch (\Exception $e) {
        $mensajeError = '❌ ' . $e->getMessage();
    }
}

// ── Procesar cancelación de reserva ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cancelar') {
    try {
        $idReserva = (int)($_POST['idReserva'] ?? 0);
        $datosCajero = $_SESSION['usuarios'][$_SESSION['usuario_ci']];

        $cajero = new \App\Models\Cajero(
            CI:             $datosCajero['CI'],
            nombre:         $datosCajero['nombre'],
            correo:         $datosCajero['correo'],
            contrasena:     $datosCajero['contrasena'],
            codigoEmpleado: $datosCajero['codigoEmpleado'] ?? 'EMP-000',
            turno:          $datosCajero['turno'] ?? 'mañana',
            sucursal:       $datosCajero['sucursal'] ?? 'Central'
        );

        $ok = $cajero->cancelarReserva($idReserva, $_SESSION['reservas'], $_SESSION['funciones']);
        if ($ok) { $mensajeExito = "✅ Reserva #$idReserva cancelada exitosamente."; }
        else      { $mensajeError = "❌ No se encontró la reserva #$idReserva."; }
    } catch (\Exception $e) {
        $mensajeError = '❌ ' . $e->getMessage();
    }
}

// ── Filtro de función por búsqueda de película ────────────────────────────────
$busqueda  = trim($_GET['buscar'] ?? '');
$hoy       = date('Y-m-d');

// Arrow function para filtrar funciones del día
$funcionesHoy = array_filter(
    $_SESSION['funciones'],
    fn($f) => $f['fechaFuncion'] === $hoy
);

// Closure para buscar funciones por título de película
$buscarFuncionPorPelicula = function(string $termino) use ($funcionesHoy): array {
    if ($termino === '') return $funcionesHoy;
    return array_filter($funcionesHoy, function($f) use ($termino) {
        $titulo = $_SESSION['peliculas'][$f['idPelicula']]['titulo'] ?? '';
        return stripos($titulo, $termino) !== false;
    });
};
$funcionesFiltradas = $buscarFuncionPorPelicula($busqueda);

$nombrePelicula = fn(int $id): string => $_SESSION['peliculas'][$id]['titulo'] ?? "Película $id";
$nombreSala     = fn(int $id): string => $_SESSION['salas'][$id]['numero'] ?? "Sala $id";
$totalTurno     = $_SESSION['total_turno_' . ($_SESSION['usuario_ci'] ?? '')] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel Cajero — Multicine: Venta rápida de tickets presenciales.">
    <title>Panel Cajero — Multicine</title>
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
            <li class="nav-item active"><a href="cajero.php">Taquilla</a></li>
            <li class="nav-item"><a href="cartelera.php">Cartelera</a></li>
        </ul>
        <div class="d-flex align-center gap-12">
            <div class="nav-user">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['usuario_nombre'], 0, 1)) ?></div>
                <div>
                    <div class="user-name"><?= limpiar($_SESSION['usuario_nombre']) ?></div>
                    <div class="user-role">Cajero</div>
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
            <div class="sidebar-section-label">Taquilla</div>
            <button class="sidebar-item active" onclick="mostrarTab('venta')">
                <span class="item-icon">🎟</span> Venta Rápida
            </button>
            <button class="sidebar-item" onclick="mostrarTab('reservas')">
                <span class="item-icon">📋</span> Pedidos / Reservas
            </button>
            <button class="sidebar-item" onclick="mostrarTab('disponibilidad')">
                <span class="item-icon">💺</span> Disponibilidad
            </button>
        </div>
        <div class="sidebar-section">
            <div class="sidebar-section-label">Mi Turno</div>
            <div style="padding:12px;background:var(--bg-card);border-radius:var(--radius-sm);border:1px solid var(--border);">
                <p class="text-xs text-muted">Total vendido</p>
                <p class="fw-bold text-gold" style="font-size:1.3rem;"><?= formatearMonto($totalTurno) ?></p>
                <p class="text-xs text-muted mt-8">Turno: <?= limpiar($_SESSION['usuarios'][$_SESSION['usuario_ci']]['turno'] ?? 'N/A') ?></p>
            </div>
        </div>
    </aside>

    <!-- Contenido principal -->
    <main class="main-content">
        <?php if ($mensajeExito): ?>
            <div class="alert alert-success animate-fadeIn"><?= limpiar($mensajeExito) ?></div>
        <?php endif; ?>
        <?php if ($mensajeError): ?>
            <div class="alert alert-error animate-fadeIn"><?= limpiar($mensajeError) ?></div>
        <?php endif; ?>

        <!-- ════════════════════════════════════════════════════════════════ -->
        <!-- TAB: VENTA RÁPIDA (HU-3)                                       -->
        <!-- ════════════════════════════════════════════════════════════════ -->
        <div id="tab-venta">
            <div style="margin-bottom:24px;">
                <h2 class="card-title" style="font-size:1.5rem;margin-bottom:8px;">🎟 Venta Rápida en Taquilla</h2>
                <p class="text-muted">Busca una función, selecciona asientos y registra la venta en efectivo.</p>
            </div>

            <!-- Búsqueda de función -->
            <div class="card mb-16">
                <div class="card-header">
                    <span class="card-title">Buscar Función</span>
                </div>
                <div class="card-body">
                    <form method="GET" action="cajero.php" style="display:flex;gap:12px;flex-wrap:wrap;">
                        <input type="text" name="buscar" class="form-control"
                               placeholder="Buscar por título de película..." value="<?= limpiar($busqueda) ?>"
                               style="flex:1;min-width:200px;">
                        <button type="submit" class="btn btn-primary">🔍 Buscar</button>
                        <?php if ($busqueda): ?>
                            <a href="cajero.php" class="btn btn-outline">✕ Limpiar</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Lista de funciones con formulario de venta -->
            <?php if (empty($funcionesFiltradas)): ?>
                <div class="alert alert-info">No hay funciones disponibles<?= $busqueda ? " para \"$busqueda\"" : '' ?>.</div>
            <?php else: ?>
                <div style="display:grid;gap:16px;">
                    <?php foreach ($funcionesFiltradas as $f): ?>
                        <?php
                        $pid   = (int)$f['idPelicula'];
                        $sid   = (int)$f['idSala'];
                        $tituloP = $nombrePelicula($pid);
                        $tituloS = $nombreSala($sid);
                        $libres  = count(array_filter($f['asientos'], fn($a) => $a['estado'] === 'libre'));
                        $total   = count($f['asientos']);
                        ?>
                        <div class="card">
                            <div class="card-header" style="flex-wrap:wrap;gap:12px;">
                                <div>
                                    <h3 class="card-title"><?= limpiar($tituloP) ?></h3>
                                    <p class="text-sm text-muted">⏱ <?= limpiar($f['horaInicio']) ?> — <?= limpiar($f['horaFin']) ?> &bull; 🎭 <?= limpiar($tituloS) ?></p>
                                </div>
                                <div class="d-flex align-center gap-8">
                                    <span class="badge badge-green">💺 <?= $libres ?>/<?= $total ?> libres</span>
                                    <span class="badge badge-gold">💰 Bs. <?= number_format($f['precioBase'], 2) ?></span>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Mapa de asientos para cajero -->
                                <p class="text-xs text-muted mb-16">Selecciona los asientos a vender:</p>
                                <div class="seat-map-container">
                                    <div class="screen">PANTALLA</div>
                                    <?php
                                    // Agrupar por fila
                                    $filaMap = [];
                                    foreach ($f['asientos'] as $a) {
                                        $filaMap[$a['fila']][] = $a;
                                    }
                                    ksort($filaMap);
                                    foreach ($filaMap as $filaLetra => $asientosFila):
                                    ?>
                                    <div class="seat-row">
                                        <span class="row-label"><?= limpiar($filaLetra) ?></span>
                                        <?php foreach ($asientosFila as $a): ?>
                                            <?php
                                            $libre = $a['estado'] === 'libre';
                                            $esVip = $a['tipo'] === 'vip';
                                            $claseBase = $libre
                                                ? ($esVip ? 'seat-vip seat-libre' : 'seat-libre')
                                                : 'seat-ocupado';
                                            $precio = $esVip ? $f['precioBase'] * 1.5 : $f['precioBase'];
                                            ?>
                                            <button type="button"
                                                    class="seat <?= $claseBase ?> cajero-seat"
                                                    id="cajseat-<?= $f['idFuncion'] ?>-<?= $a['idAsiento'] ?>"
                                                    data-id="<?= $a['idAsiento'] ?>"
                                                    data-funcion="<?= $f['idFuncion'] ?>"
                                                    data-precio="<?= $precio ?>"
                                                    data-fila="<?= limpiar($a['fila']) ?>"
                                                    data-num="<?= $a['numero'] ?>"
                                                    <?= !$libre ? 'disabled' : '' ?>
                                                    onclick="toggleCajeroSeat(this, <?= $f['idFuncion'] ?>)"
                                                    title="<?= limpiar($a['fila'].$a['numero']) ?> — <?= limpiar($a['tipo']) ?>">
                                                <?= limpiar($a['fila'].$a['numero']) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Resumen y formulario de venta -->
                                <div id="resumen-<?= $f['idFuncion'] ?>" style="margin-top:16px;display:none;"></div>

                                <form method="POST" action="cajero.php" id="form-venta-<?= $f['idFuncion'] ?>"
                                      style="margin-top:16px;">
                                    <input type="hidden" name="accion" value="vender">
                                    <input type="hidden" name="idFuncion" value="<?= $f['idFuncion'] ?>">
                                    <div id="inputs-asientos-<?= $f['idFuncion'] ?>"></div>
                                    <button type="submit" id="btn-vender-<?= $f['idFuncion'] ?>"
                                            class="btn btn-primary" disabled>
                                        💵 Registrar Venta en Efectivo
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                </div>

            <!-- Resumen de la venta recién realizada -->
            <?php if ($ventaResumen): ?>
                <div class="card animate-fadeIn" style="margin-top:24px;border-color:rgba(34,197,94,0.4);">
                    <div class="card-header" style="background:rgba(34,197,94,0.05);">
                        <span class="card-title">✅ Resumen de Venta #<?= $ventaResumen['idReserva'] ?></span>
                        <span class="badge badge-green">Efectivo</span>
                    </div>
                    <div class="card-body">
                        <div class="purchase-summary">
                            <div class="summary-row"><span>Cajero</span><span><?= limpiar($ventaResumen['cajero']) ?></span></div>
                            <div class="summary-row"><span>Fecha</span><span><?= limpiar($ventaResumen['fecha']) ?></span></div>
                            <div class="summary-row"><span>Asientos</span>
                                <span>
                                    <?php foreach ($ventaResumen['asientos'] as $a): ?>
                                        <span class="badge badge-blue"><?= limpiar($a['fila'].$a['numero']) ?></span>
                                    <?php endforeach; ?>
                                </span>
                            </div>
                            <div class="summary-row">
                                <span class="fw-bold">Total Cobrado</span>
                                <span class="summary-total"><?= formatearMonto($ventaResumen['monto']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- ════════════════════════════════════════════════════════════════ -->
        <!-- TAB: PEDIDOS / RESERVAS                                         -->
        <!-- ════════════════════════════════════════════════════════════════ -->
        <div id="tab-reservas" class="hidden">
            <div style="margin-bottom:24px;">
                <h2 class="card-title" style="font-size:1.5rem;margin-bottom:8px;">📋 Pedidos y Reservas</h2>
                <p class="text-muted">Gestiona las reservas activas. Puedes cancelar reservas.</p>
            </div>

            <?php if (empty($_SESSION['reservas'])): ?>
                <div class="alert alert-info">No hay reservas registradas en esta sesión.</div>
            <?php else: ?>
            <div class="card">
                <div class="overflow-table">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Cliente</th>
                                <th>Película</th>
                                <th>Asientos</th>
                                <th>Monto</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_reverse($_SESSION['reservas'], preserve_keys: true) as $id => $r): ?>
                                <?php
                                $funcion  = $_SESSION['funciones'][$r['idFuncion']] ?? [];
                                $pelicula = $_SESSION['peliculas'][$funcion['idPelicula'] ?? 0] ?? [];
                                $estadoBadge = match($r['estado']) {
                                    'confirmada' => 'badge-green',
                                    'cancelada'  => 'badge-gray',
                                    'pendiente'  => 'badge-gold',
                                    default      => 'badge-gray',
                                };
                                ?>
                                <tr>
                                    <td><span class="fw-bold">#<?= $r['idReserva'] ?></span></td>
                                    <td><?= $r['CICliente'] === 'PRESENCIAL' ? '<span class="badge badge-blue">Presencial</span>' : limpiar($r['CICliente']) ?></td>
                                    <td><?= limpiar($pelicula['titulo'] ?? 'N/A') ?></td>
                                    <td>
                                        <?php foreach ($r['asientos'] as $a): ?>
                                            <span class="badge badge-blue" style="margin:2px;"><?= limpiar($a['fila'].$a['numero']) ?></span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td class="text-gold fw-bold"><?= formatearMonto((float)$r['montoTotal']) ?></td>
                                    <td><span class="badge <?= $estadoBadge ?>"><?= limpiar($r['estado']) ?></span></td>
                                    <td>
                                        <?php if ($r['estado'] !== 'cancelada'): ?>
                                            <form method="POST" action="cajero.php" style="display:inline;">
                                                <input type="hidden" name="accion" value="cancelar">
                                                <input type="hidden" name="idReserva" value="<?= $r['idReserva'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                        onclick="return confirm('¿Cancelar reserva #<?= $r['idReserva'] ?>?')">
                                                    ✕ Cancelar
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted text-xs">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ════════════════════════════════════════════════════════════════ -->
        <!-- TAB: DISPONIBILIDAD                                              -->
        <!-- ════════════════════════════════════════════════════════════════ -->
        <div id="tab-disponibilidad" class="hidden">
            <div style="margin-bottom:24px;">
                <h2 class="card-title" style="font-size:1.5rem;margin-bottom:8px;">💺 Disponibilidad de Funciones</h2>
                <p class="text-muted">Consulta rápida de asientos disponibles por función.</p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
                <?php foreach ($funcionesHoy as $f): ?>
                    <?php
                    $libres   = count(array_filter($f['asientos'], fn($a) => $a['estado'] === 'libre'));
                    $total    = count($f['asientos']);
                    $ocupados = $total - $libres;
                    $porcentaje = $total > 0 ? round(($ocupados / $total) * 100) : 0;
                    $colorBarra = $porcentaje > 80 ? '#ef4444' : ($porcentaje > 50 ? '#f4b942' : '#22c55e');
                    ?>
                    <div class="stat-card" style="flex-direction:column;align-items:flex-start;">
                        <div>
                            <p class="fw-bold"><?= limpiar($nombrePelicula((int)$f['idPelicula'])) ?></p>
                            <p class="text-sm text-muted"><?= limpiar($nombreSala((int)$f['idSala'])) ?> &bull; <?= $f['horaInicio'] ?></p>
                        </div>
                        <div style="width:100%;margin-top:12px;">
                            <div style="display:flex;justify-content:space-between;font-size:0.8rem;margin-bottom:6px;">
                                <span class="text-success">✅ <?= $libres ?> libres</span>
                                <span style="color:#ef4444;">❌ <?= $ocupados ?> ocupados</span>
                            </div>
                            <div style="height:6px;background:var(--bg-primary);border-radius:3px;overflow:hidden;">
                                <div style="height:100%;width:<?= $porcentaje ?>%;background:<?= $colorBarra ?>;border-radius:3px;transition:width 0.5s;"></div>
                            </div>
                            <p class="text-xs text-muted mt-8"><?= $porcentaje ?>% ocupado</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<script>
// Estado de selección por función
const seleccionPorFuncion = {};

function mostrarTab(tab) {
    ['venta', 'reservas', 'disponibilidad'].forEach(t => {
        document.getElementById('tab-' + t).classList.toggle('hidden', t !== tab);
    });
    document.querySelectorAll('.sidebar-item').forEach((el, i) => {
        el.classList.toggle('active', ['venta','reservas','disponibilidad'][i] === tab);
    });
}

function toggleCajeroSeat(btn, idFuncion) {
    const idAsiento = parseInt(btn.dataset.id);
    const precio    = parseFloat(btn.dataset.precio);
    const fila      = btn.dataset.fila;
    const num       = btn.dataset.num;

    if (!seleccionPorFuncion[idFuncion]) seleccionPorFuncion[idFuncion] = [];

    const idx = seleccionPorFuncion[idFuncion].findIndex(x => x.id === idAsiento);
    if (idx === -1) {
        if (seleccionPorFuncion[idFuncion].length >= 6) {
            alert('Máximo 6 asientos por venta.');
            return;
        }
        seleccionPorFuncion[idFuncion].push({ id: idAsiento, precio, label: fila + num });
        btn.classList.remove('seat-libre', 'seat-vip');
        btn.classList.add('seat-seleccionado');
    } else {
        seleccionPorFuncion[idFuncion].splice(idx, 1);
        btn.classList.remove('seat-seleccionado');
        // Restaurar clase original
        const esVip = btn.title.includes('vip');
        btn.classList.add(esVip ? 'seat-vip' : '', 'seat-libre');
    }

    actualizarFormVenta(idFuncion);
}

function actualizarFormVenta(idFuncion) {
    const sel = seleccionPorFuncion[idFuncion] || [];
    const inputsDiv = document.getElementById('inputs-asientos-' + idFuncion);
    const resumenDiv= document.getElementById('resumen-' + idFuncion);
    const btnVender = document.getElementById('btn-vender-' + idFuncion);

    // Actualizar inputs ocultos
    inputsDiv.innerHTML = sel.map(s =>
        `<input type="hidden" name="asientos[]" value="${s.id}">`
    ).join('');

    btnVender.disabled = sel.length === 0;

    // Mostrar resumen
    if (sel.length === 0) {
        resumenDiv.style.display = 'none';
        return;
    }
    const total = sel.reduce((s, x) => s + x.precio, 0);
    resumenDiv.style.display = 'block';
    resumenDiv.innerHTML = `
        <div class="purchase-summary">
            <div class="summary-row">
                <span>Asientos</span>
                <span>${sel.map(s => '<span class="badge badge-blue">' + s.label + '</span>').join(' ')}</span>
            </div>
            <div class="summary-row">
                <span class="fw-bold">Total a Cobrar</span>
                <span class="summary-total">Bs. ${total.toFixed(2)}</span>
            </div>
        </div>
    `;
}
</script>
</body>
</html>
