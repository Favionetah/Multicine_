<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/Services/ReservaService.php';

header('Content-Type: application/json');

// Solo usuarios autenticados pueden reservar
if (!estaAutenticado()) {
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no iniciada.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

try {
    $idFuncion  = (int)($_POST['idFuncion'] ?? 0);
    $asientosRaw = $_POST['asientos'] ?? [];
    $idsAsientos = array_map('intval', (array)$asientosRaw);

    if ($idFuncion <= 0 || empty($idsAsientos)) {
        throw new \InvalidArgumentException('Datos de reserva inválidos.');
    }

    $ciCliente = $_SESSION['usuario_ci'];

    $service = new \App\Services\ReservaService(
        reservas:  $_SESSION['reservas'],
        funciones: $_SESSION['funciones'],
        pagos:     $_SESSION['pagos'],
        tickets:   $_SESSION['tickets']
    );

    $idReserva = $service->crearReserva(
        ciCliente:   $ciCliente,
        idFuncion:   $idFuncion,
        idsAsientos: $idsAsientos
    );

    $reserva   = $_SESSION['reservas'][$idReserva];
    $funcion   = $_SESSION['funciones'][$idFuncion];
    $idPelicula = (int)$funcion['idPelicula'];
    $idSala     = (int)$funcion['idSala'];
    $pelicula  = $_SESSION['peliculas'][$idPelicula] ?? [];
    $sala      = $_SESSION['salas'][$idSala] ?? [];

    // Preparar tickets con info de asientos
    $ticketsOut = array_map(function($t) use ($reserva) {
        $asiento = array_filter($reserva['asientos'], fn($a) => $a['idAsiento'] === $t['idAsiento']);
        $asiento = array_values($asiento)[0] ?? [];
        return [
            'idTicket'  => $t['idTicket'],
            'codigoQR'  => $t['codigoQR'],
            'fila'      => $asiento['fila'] ?? '?',
            'numero'    => $asiento['numero'] ?? 0,
            'tipo'      => $asiento['tipo'] ?? 'normal',
        ];
    }, $reserva['tickets'] ?? []);

    echo json_encode([
        'ok'        => true,
        'idReserva' => $idReserva,
        'monto'     => $reserva['montoTotal'],
        'pelicula'  => $pelicula['titulo'] ?? 'N/A',
        'hora'      => $funcion['horaInicio'] . ' — ' . $funcion['horaFin'],
        'sala'      => $sala['numero'] ?? "Sala $idSala",
        'tickets'   => $ticketsOut,
    ]);
} catch (\App\Exceptions\AsientoNoDisponibleException $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
} catch (\Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
