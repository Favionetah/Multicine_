<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/bootstrap.php';

// Solo clientes (y visitantes anónimos en vista simplificada)
if (estaAutenticado() && !in_array(obtenerRolActual(), ['cliente', 'cajero', 'admin'], strict: true)) {
    redirigir('index.php');
}

// Si es admin o cajero, permitir acceso (para que puedan ver cartelera también)
$rol = obtenerRolActual();

// ── Filtros via GET ───────────────────────────────────────────────────────────
$filtroGenero  = trim($_GET['genero'] ?? '');
$filtroFuncion = isset($_GET['funcion']) ? (int)$_GET['funcion'] : null;

// ── Generar lista de géneros únicos con arrow function ────────────────────────
$generos = array_unique(
    array_map(fn($p) => $p['genero'], $_SESSION['peliculas'])
);
sort($generos);

// ── Filtrar películas según género ────────────────────────────────────────────
$peliculasFiltradas = $filtroGenero !== ''
    ? array_filter($_SESSION['peliculas'], fn($p) => $p['genero'] === $filtroGenero)
    : $_SESSION['peliculas'];

// ── Agrupar funciones por película para el día de hoy ─────────────────────────
$hoy = date('Y-m-d');
$funcionesPorPelicula = [];
foreach ($_SESSION['funciones'] as $f) {
    if ($f['fechaFuncion'] === $hoy) {
        $funcionesPorPelicula[$f['idPelicula']][] = $f;
    }
}

// ── Obtener nombre de sala ────────────────────────────────────────────────────
$nombreSala = fn(int $id): string => $_SESSION['salas'][$id]['numero'] ?? "Sala $id";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Cartelera Multicine — Ver películas disponibles y sus horarios hoy.">
    <title>Cartelera — Multicine</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- ── Navbar ──────────────────────────────────────────────────────────────── -->
<nav class="navbar">
    <div class="navbar-inner">
        <a href="cartelera.php" class="navbar-brand">
            <div class="brand-icon">🎬</div>
            <span>MULTICINE</span>
        </a>
        <ul class="navbar-nav">
            <li class="nav-item active"><a href="cartelera.php">Cartelera</a></li>
            <?php if ($rol === 'cajero'): ?>
                <li class="nav-item"><a href="cajero.php">Panel Cajero</a></li>
            <?php elseif ($rol === 'admin'): ?>
                <li class="nav-item"><a href="admin.php">Panel Admin</a></li>
            <?php endif; ?>
        </ul>
        <div class="d-flex align-center gap-12">
            <?php if (estaAutenticado()): ?>
                <div class="nav-user">
                    <div class="user-avatar"><?= strtoupper(substr($_SESSION['usuario_nombre'], 0, 1)) ?></div>
                    <div>
                        <div class="user-name"><?= limpiar($_SESSION['usuario_nombre']) ?></div>
                        <div class="user-role"><?= limpiar($rol) ?></div>
                    </div>
                </div>
                <a href="logout.php" class="btn btn-outline btn-sm">Salir</a>
            <?php else: ?>
                <a href="index.php" class="btn btn-primary btn-sm">Iniciar Sesión</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- ── Header ──────────────────────────────────────────────────────────────── -->
<div class="page-header">
    <div class="container">
        <h1>🎭 Cartelera de Hoy</h1>
        <p>📅 <?= date('l, d \d\e F \d\e Y') ?> — Elige tu película y compra tu entrada</p>
    </div>
</div>

<!-- ── Contenido principal ─────────────────────────────────────────────────── -->
<main class="section">
    <div class="container">

        <!-- Filtros por género -->
        <div class="genre-filters">
            <button class="genre-btn <?= $filtroGenero === '' ? 'active' : '' ?>"
                    onclick="filtrarGenero('')">🎬 Todos</button>
            <?php foreach ($generos as $g): ?>
                <button class="genre-btn <?= $filtroGenero === $g ? 'active' : '' ?>"
                        onclick="filtrarGenero('<?= limpiar($g) ?>')">
                    <?= limpiar($g) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <?php if (empty($peliculasFiltradas)): ?>
            <div class="alert alert-info">
                🎬 No hay películas disponibles para el filtro seleccionado.
            </div>
        <?php else: ?>
        <!-- Grid de películas -->
        <div class="movie-grid" id="movieGrid">
            <?php foreach ($peliculasFiltradas as $peli): ?>
                <?php $funciones = $funcionesPorPelicula[$peli['idPelicula']] ?? []; ?>
                <div class="movie-card animate-fadeIn" id="movie-<?= $peli['idPelicula'] ?>">
                    <!-- Poster -->
                    <?php if (!empty($peli['imagenPoster'])): ?>
                        <img class="movie-poster"
                             src="<?= limpiar($peli['imagenPoster']) ?>"
                             alt="Póster de <?= limpiar($peli['titulo']) ?>"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="movie-poster-placeholder" style="display:none;">🎬</div>
                    <?php else: ?>
                        <div class="movie-poster-placeholder">🎬</div>
                    <?php endif; ?>

                    <!-- Información -->
                    <div class="movie-info">
                        <div class="movie-meta">
                            <span class="badge badge-red"><?= limpiar($peli['clasificacion']) ?></span>
                            <span class="badge badge-blue"><?= limpiar($peli['idioma']) ?></span>
                        </div>
                        <h2 class="movie-title"><?= limpiar($peli['titulo']) ?></h2>
                        <p class="movie-genre text-sm text-muted">
                            🎭 <?= limpiar($peli['genero']) ?> &bull; ⏱ <?= $peli['duracion'] ?> min
                        </p>

                        <!-- Horarios disponibles -->
                        <?php if (!empty($funciones)): ?>
                            <div class="movie-showtimes">
                                <?php foreach ($funciones as $f): ?>
                                    <?php
                                    $disp = count(array_filter($f['asientos'], fn($a) => $a['estado'] === 'libre'));
                                    ?>
                                    <button class="showtime-btn"
                                            onclick="abrirModalFuncion(<?= $f['idFuncion'] ?>)"
                                            title="<?= $nombreSala((int)$f['idSala']) ?> — <?= $disp ?> libres">
                                        🕐 <?= $f['horaInicio'] ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-muted mt-8">No hay funciones hoy</p>
                        <?php endif; ?>

                        <button class="btn btn-outline btn-sm w-100 mt-16"
                                onclick="verDetallePelicula(<?= $peli['idPelicula'] ?>)">
                            Ver Detalles
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- ── Modal: Detalle de película ─────────────────────────────────────────── -->
<div class="modal-overlay" id="modalDetalle">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="modalDetalleTitulo">Detalle</h3>
            <button class="modal-close" onclick="cerrarModal('modalDetalle')">✕</button>
        </div>
        <div class="modal-body" id="modalDetalleBody"></div>
    </div>
</div>

<!-- ── Modal: Selección de función y asientos ─────────────────────────────── -->
<div class="modal-overlay" id="modalFuncion">
    <div class="modal" style="max-width:720px;">
        <div class="modal-header">
            <h3 class="modal-title" id="modalFuncionTitulo">Seleccionar Asientos</h3>
            <button class="modal-close" onclick="cerrarModal('modalFuncion')">✕</button>
        </div>
        <div class="modal-body" id="modalFuncionBody">
            <div class="text-center" style="padding:40px;">Cargando...</div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="cerrarModal('modalFuncion')">Cancelar</button>
            <button class="btn btn-primary" id="btnConfirmarReserva" onclick="confirmarReserva()" disabled>
                🎟 Confirmar Reserva
            </button>
        </div>
    </div>
</div>

<!-- ── Modal: Comprobante ─────────────────────────────────────────────────── -->
<div class="modal-overlay" id="modalComprobante">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">✅ Reserva Confirmada</h3>
            <button class="modal-close" onclick="cerrarModal('modalComprobante')">✕</button>
        </div>
        <div class="modal-body" id="modalComprobanteBody"></div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="cerrarModal('modalComprobante')">Cerrar</button>
        </div>
    </div>
</div>

<script>
// ── Datos PHP ─────────────────────────────────────────────────────────────────
const PELICULAS = <?= json_encode(array_values($_SESSION['peliculas'])) ?>;
const FUNCIONES = <?= json_encode(array_values($_SESSION['funciones'])) ?>;
const SALAS     = <?= json_encode($_SESSION['salas']) ?>;
const ROL       = <?= json_encode($rol) ?>;
const AUTENTICADO = <?= json_encode(estaAutenticado()) ?>;

// ── Estado local de selección ─────────────────────────────────────────────────
let asientosSeleccionados = [];
let funcionActual         = null;
let precioBase            = 0;

// ── Filtro de género via URL ───────────────────────────────────────────────────
function filtrarGenero(genero) {
    const url = new URL(window.location.href);
    if (genero === '') { url.searchParams.delete('genero'); }
    else { url.searchParams.set('genero', genero); }
    window.location.href = url.toString();
}

// ── Modal helpers ─────────────────────────────────────────────────────────────
function abrirModal(id)  { document.getElementById(id).classList.add('show'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('show'); }

// ── Ver detalle de película ───────────────────────────────────────────────────
function verDetallePelicula(idPelicula) {
    const p = PELICULAS.find(x => x.idPelicula === idPelicula);
    if (!p) return;
    document.getElementById('modalDetalleTitulo').textContent = p.titulo;
    document.getElementById('modalDetalleBody').innerHTML = `
        <div style="display:flex;gap:20px;flex-wrap:wrap;">
            <img src="${p.imagenPoster || 'https://via.placeholder.com/120x180/1a1a26/666?text=🎬'}"
                 alt="Póster"
                 style="width:120px;height:180px;border-radius:8px;object-fit:cover;flex-shrink:0;"
                 onerror="this.src='data:image/svg+xml,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'120\\' height=\\'180\\' fill=\\'%231a1a26\\'><text y=\\'50%\\' x=\\'50%\\' text-anchor=\\'middle\\' dominant-baseline=\\'middle\\' fill=\\'%23666\\' font-size=\\'40\\'>🎬</text></svg>'">
            <div style="flex:1;min-width:200px;">
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
                    <span class="badge badge-red">${p.clasificacion}</span>
                    <span class="badge badge-blue">${p.idioma}</span>
                    <span class="badge badge-gold">${p.genero}</span>
                </div>
                <p style="color:var(--text-secondary);font-size:0.9rem;line-height:1.6;margin-bottom:16px;">${p.sinopsis}</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div><p class="text-xs text-muted">DURACIÓN</p><p class="fw-bold">${p.duracion} min</p></div>
                    <div><p class="text-xs text-muted">IDIOMA</p><p class="fw-bold">${p.idioma}</p></div>
                </div>
            </div>
        </div>
    `;
    abrirModal('modalDetalle');
}

// ── Abrir modal de selección de asientos ─────────────────────────────────────
function abrirModalFuncion(idFuncion) {
    <?php if (!estaAutenticado()): ?>
    if (!AUTENTICADO) {
        alert('Debes iniciar sesión para reservar.');
        window.location.href = 'index.php';
        return;
    }
    <?php endif; ?>

    const f = FUNCIONES.find(x => x.idFuncion === idFuncion);
    if (!f) return;
    const p = PELICULAS.find(x => x.idPelicula === f.idPelicula);

    funcionActual = f;
    precioBase    = f.precioBase;
    asientosSeleccionados = [];

    document.getElementById('modalFuncionTitulo').textContent =
        `${p ? p.titulo : 'Función'} — ${f.horaInicio} a ${f.horaFin}`;
    document.getElementById('btnConfirmarReserva').disabled = true;

    renderizarMapaAsientos(f);
    abrirModal('modalFuncion');
}

// ── Renderizar mapa de asientos ───────────────────────────────────────────────
function renderizarMapaAsientos(funcion) {
    const asientos = funcion.asientos;
    // Agrupar por fila
    const filas = {};
    asientos.forEach(a => {
        if (!filas[a.fila]) filas[a.fila] = [];
        filas[a.fila].push(a);
    });

    const sala = Object.values(SALAS).find(s => s.idSala === funcion.idSala);
    const libres   = asientos.filter(a => a.estado === 'libre').length;
    const ocupados = asientos.filter(a => a.estado !== 'libre').length;

    let html = `
        <div style="margin-bottom:16px;display:flex;gap:16px;flex-wrap:wrap;font-size:0.85rem;">
            <span>🎦 <strong>${sala ? sala.numero : 'Sala'}</strong></span>
            <span class="text-success">✅ ${libres} libres</span>
            <span style="color:#ef4444;">❌ ${ocupados} ocupados</span>
            <span class="text-gold">💰 Desde Bs. ${funcion.precioBase.toFixed(2)}</span>
        </div>
        <div class="screen">PANTALLA</div>
        <div class="seat-map-container">
    `;

    Object.keys(filas).sort().forEach(fila => {
        html += `<div class="seat-row">
            <span class="row-label">${fila}</span>`;
        filas[fila].sort((a,b) => a.numero - b.numero).forEach(asiento => {
            const seleccionado = asientosSeleccionados.includes(asiento.idAsiento);
            const esVip = asiento.tipo === 'vip';
            let clases = 'seat ';
            if (seleccionado)              clases += 'seat-seleccionado ';
            else if (asiento.estado !== 'libre') clases += 'seat-ocupado ';
            else                           clases += (esVip ? 'seat-vip ' : '') + 'seat-libre ';
            clases += esVip ? 'seat-vip' : '';

            const precio = calcularPrecioAsiento(asiento, funcion.precioBase);
            html += `<button class="${clases.trim()}"
                             id="seat-${asiento.idAsiento}"
                             onclick="toggleAsiento(${asiento.idAsiento})"
                             title="${asiento.fila}${asiento.numero} — ${asiento.tipo.toUpperCase()} — Bs. ${precio.toFixed(2)}"
                             ${asiento.estado !== 'libre' ? 'disabled' : ''}>
                        ${asiento.fila}${asiento.numero}
                     </button>`;
        });
        html += `</div>`;
    });

    html += `</div>
        <div class="seat-legend">
            <div class="legend-item">
                <div class="legend-seat" style="background:rgba(34,197,94,0.2);border-color:rgba(34,197,94,0.5);"></div> Libre
            </div>
            <div class="legend-item">
                <div class="legend-seat" style="background:rgba(239,68,68,0.2);border-color:rgba(239,68,68,0.4);"></div> Ocupado
            </div>
            <div class="legend-item">
                <div class="legend-seat" style="background:rgba(244,185,66,0.2);border-color:rgba(244,185,66,0.5);"></div> VIP
            </div>
            <div class="legend-item">
                <div class="legend-seat" style="background:rgba(76,201,240,0.3);border-color:var(--accent-blue);"></div> Seleccionado
            </div>
        </div>
        <div id="resumenSeleccion" style="margin-top:16px;"></div>
    `;

    document.getElementById('modalFuncionBody').innerHTML = html;
}

function calcularPrecioAsiento(asiento, base) {
    if (asiento.tipo === 'vip')    return base * 1.5;
    if (asiento.tipo === 'premium') return base * 1.3;
    return base;
}

// ── Toggle de selección de asiento ───────────────────────────────────────────
function toggleAsiento(idAsiento) {
    const idx = asientosSeleccionados.indexOf(idAsiento);
    const btn = document.getElementById('seat-' + idAsiento);

    if (idx === -1) {
        // Límite de 6 asientos
        if (asientosSeleccionados.length >= 6) {
            alert('Solo puedes seleccionar máximo 6 asientos por reserva.');
            return;
        }
        asientosSeleccionados.push(idAsiento);
        btn.classList.remove('seat-libre', 'seat-vip');
        btn.classList.add('seat-seleccionado');
    } else {
        asientosSeleccionados.splice(idx, 1);
        const asiento = funcionActual.asientos.find(a => a.idAsiento === idAsiento);
        btn.classList.remove('seat-seleccionado');
        btn.classList.add(asiento.tipo === 'vip' ? 'seat-vip' : '', 'seat-libre');
    }

    actualizarResumen();
    document.getElementById('btnConfirmarReserva').disabled = asientosSeleccionados.length === 0;
}

// ── Actualizar resumen de selección ──────────────────────────────────────────
function actualizarResumen() {
    const div = document.getElementById('resumenSeleccion');
    if (!div || asientosSeleccionados.length === 0) {
        if (div) div.innerHTML = '';
        return;
    }

    let total = 0;
    const filas = asientosSeleccionados.map(id => {
        const a = funcionActual.asientos.find(x => x.idAsiento === id);
        const precio = calcularPrecioAsiento(a, precioBase);
        total += precio;
        return `${a.fila}${a.numero} (${a.tipo})`;
    });

    div.innerHTML = `
        <div class="purchase-summary">
            <div class="summary-row">
                <span>Asientos seleccionados</span>
                <span>${filas.join(', ')}</span>
            </div>
            <div class="summary-row">
                <span>Cantidad</span>
                <span>${asientosSeleccionados.length}</span>
            </div>
            <div class="summary-row">
                <span class="fw-bold">Total</span>
                <span class="summary-total">Bs. ${total.toFixed(2)}</span>
            </div>
        </div>
    `;
}

// ── Confirmar reserva vía fetch ───────────────────────────────────────────────
async function confirmarReserva() {
    if (!AUTENTICADO) { window.location.href = 'index.php'; return; }
    if (asientosSeleccionados.length === 0) return;

    const btn = document.getElementById('btnConfirmarReserva');
    btn.disabled = true;
    btn.textContent = 'Procesando...';

    try {
        const fd = new FormData();
        fd.append('accion', 'reservar');
        fd.append('idFuncion', funcionActual.idFuncion);
        asientosSeleccionados.forEach(id => fd.append('asientos[]', id));

        const resp = await fetch('api/reservar.php', { method: 'POST', body: fd });
        const data = await resp.json();

        if (data.ok) {
            cerrarModal('modalFuncion');
            mostrarComprobante(data);
        } else {
            alert('Error: ' + data.mensaje);
        }
    } catch(e) {
        alert('Error de conexión. Intenta de nuevo.');
    } finally {
        btn.disabled = false;
        btn.textContent = '🎟 Confirmar Reserva';
    }
}

// ── Mostrar comprobante ───────────────────────────────────────────────────────
function mostrarComprobante(data) {
    const ticketList = (data.tickets || []).map(t =>
        `<div class="ticket-card mb-8">
            <p class="text-xs text-muted mb-8">TICKET #${t.idTicket}</p>
            <p><strong>${t.fila}${t.numero}</strong> — ${t.tipo.toUpperCase()}</p>
            <div class="ticket-qr" style="margin-top:10px;">${t.codigoQR}</div>
         </div>`
    ).join('');

    document.getElementById('modalComprobanteBody').innerHTML = `
        <div class="alert alert-success">🎉 ¡Tu reserva fue creada exitosamente!</div>
        <div class="purchase-summary mb-16">
            <div class="summary-row"><span>N° Reserva</span><span class="fw-bold">#${data.idReserva}</span></div>
            <div class="summary-row"><span>Película</span><span>${data.pelicula}</span></div>
            <div class="summary-row"><span>Hora</span><span>${data.hora}</span></div>
            <div class="summary-row"><span>Sala</span><span>${data.sala}</span></div>
            <div class="summary-row"><span>Estado</span><span class="badge badge-green">Pendiente de pago</span></div>
            <div class="summary-row"><span class="fw-bold">Total</span><span class="summary-total">Bs. ${parseFloat(data.monto).toFixed(2)}</span></div>
        </div>
        <h4 style="margin-bottom:12px;">🎟 Tus Tickets</h4>
        ${ticketList}
        <p class="text-xs text-muted mt-16 text-center">Presenta el código QR al ingresar a la sala.</p>
    `;
    abrirModal('modalComprobante');
    // Recargar la página para actualizar asientos
    setTimeout(() => location.reload(), 8000);
}
</script>
</body>
</html>
