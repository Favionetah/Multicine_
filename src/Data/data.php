<?php
declare(strict_types=1);

/**
 * data.php — Datos del sistema Multicine almacenados en arrays PHP.
 * NO se usa ninguna base de datos. Todos los datos viven aquí y en $_SESSION.
 * Los datos se inicializan en sesión si no existen aún.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─────────────────────────────────────────────────────────────────────────────
// USUARIOS del sistema (admins, cajeros, clientes)
// La contraseña almacenada es el hash bcrypt del texto "1234"
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['usuarios'])) {
    $_SESSION['usuarios'] = [
        // Admin
        '12345678' => [
            'CI'             => '12345678',
            'nombre'         => 'Carlos Mamani',
            'correo'         => 'admin@multicine.bo',
            'contrasena'     => password_hash('1234', PASSWORD_BCRYPT),
            'rol'            => 'admin',
            'codigoEmpleado' => 'EMP-001',
            'turno'          => 'completo',
            'sucursal'       => 'Central',
        ],
        // Cajero
        '87654321' => [
            'CI'             => '87654321',
            'nombre'         => 'Ana Flores',
            'correo'         => 'cajero@multicine.bo',
            'contrasena'     => password_hash('1234', PASSWORD_BCRYPT),
            'rol'            => 'cajero',
            'codigoEmpleado' => 'EMP-002',
            'turno'          => 'tarde',
            'sucursal'       => 'Central',
        ],
        // Cliente de prueba
        '11111111' => [
            'CI'         => '11111111',
            'nombre'     => 'Juan Pérez',
            'correo'     => 'cliente@multicine.bo',
            'contrasena' => password_hash('1234', PASSWORD_BCRYPT),
            'rol'        => 'cliente',
            'metodoPago' => 'efectivo',
        ],
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// PELÍCULAS del sistema
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['peliculas'])) {
    $_SESSION['peliculas'] = [
        1 => [
            'idPelicula'    => 1,
            'titulo'        => 'Dune: Parte Tres',
            'sinopsis'      => 'Paul Atreides continúa su viaje épico en el desierto de Arrakis mientras las facciones del universo se preparan para la guerra final por el control de la especia.',
            'duracion'      => 165,
            'genero'        => 'Ciencia Ficción',
            'clasificacion' => 'PG-13',
            'idioma'        => 'Inglés/Subtitulada',
            'imagenPoster'  => 'https://via.placeholder.com/300x450/1a1a2e/e94560?text=DUNE+III',
        ],
        2 => [
            'idPelicula'    => 2,
            'titulo'        => 'El Rey León 2',
            'sinopsis'      => 'Simba y Nala crían a su hijo Kion en las tierras del reino. Cuando una nueva amenaza surge desde las sombras, toda la familia real debe unirse.',
            'duracion'      => 118,
            'genero'        => 'Animación',
            'clasificacion' => 'G',
            'idioma'        => 'Español',
            'imagenPoster'  => 'https://via.placeholder.com/300x450/2d6a4f/b7e4c7?text=REY+LEON+2',
        ],
        3 => [
            'idPelicula'    => 3,
            'titulo'        => 'Misión Imposible: Final',
            'sinopsis'      => 'Ethan Hunt enfrenta su misión más peligrosa: detener una inteligencia artificial que amenaza con controlar todos los sistemas del mundo.',
            'duracion'      => 145,
            'genero'        => 'Acción',
            'clasificacion' => 'PG-13',
            'idioma'        => 'Inglés/Subtitulada',
            'imagenPoster'  => 'https://via.placeholder.com/300x450/3d0000/ff6b6b?text=MISION+IMPOSIBLE',
        ],
        4 => [
            'idPelicula'    => 4,
            'titulo'        => 'Amor en el Tiempo',
            'sinopsis'      => 'Dos jóvenes se encuentran por casualidad en La Paz y descubren que comparten algo más que la misma ciudad: un destino entrelazado desde la infancia.',
            'duracion'      => 102,
            'genero'        => 'Romance',
            'clasificacion' => 'PG',
            'idioma'        => 'Español',
            'imagenPoster'  => 'https://via.placeholder.com/300x450/4a0e8f/c77dff?text=AMOR+EN+EL+TIEMPO',
        ],
        5 => [
            'idPelicula'    => 5,
            'titulo'        => 'Terror en el Bosque',
            'sinopsis'      => 'Un grupo de amigos se aventura en un bosque maldito durante las vacaciones. Lo que encuentran allí cambiará sus vidas para siempre.',
            'duracion'      => 98,
            'genero'        => 'Terror',
            'clasificacion' => 'R',
            'idioma'        => 'Inglés/Subtitulada',
            'imagenPoster'  => 'https://via.placeholder.com/300x450/0d0d0d/39ff14?text=TERROR+BOSQUE',
        ],
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// SALAS del Multicine
// Cada sala tiene una matriz bidimensional de asientos
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['salas'])) {

    // Función helper para generar la matriz de asientos de una sala
    $generarAsientos = function(int $idSala, int $filas, int $columnas): array {
        $letras = range('A', 'Z');
        $mapa   = [];
        $idBase = ($idSala * 1000) + 1;
        for ($f = 0; $f < $filas; $f++) {
            for ($c = 1; $c <= $columnas; $c++) {
                $tipo = match(true) {
                    $f === 0          => 'vip',
                    $f === $filas - 1 => 'estandar',
                    default           => 'normal',
                };
                $mapa[$f][$c - 1] = [
                    'idAsiento'   => $idBase + ($f * $columnas) + ($c - 1),
                    'idSala'      => $idSala,
                    'fila'        => $letras[$f] ?? "F$f",
                    'numero'      => $c,
                    'tipo'        => $tipo,
                    'coordenadaX' => $c,
                    'coordenadaY' => $f + 1,
                    'estado'      => 'libre',
                ];
            }
        }
        return $mapa;
    };

    $_SESSION['salas'] = [
        1 => [
            'idSala'        => 1,
            'numero'        => 'Sala 1 — VIP',
            'tipoPantalla'  => 'IMAX',
            'capacidadTotal'=> 30,
            'estado'        => 'activa',
            'filas'         => 5,
            'columnas'      => 6,
            'asientos'      => $generarAsientos(1, 5, 6),
        ],
        2 => [
            'idSala'        => 2,
            'numero'        => 'Sala 2 — Estándar',
            'tipoPantalla'  => '4K',
            'capacidadTotal'=> 40,
            'estado'        => 'activa',
            'filas'         => 5,
            'columnas'      => 8,
            'asientos'      => $generarAsientos(2, 5, 8),
        ],
        3 => [
            'idSala'        => 3,
            'numero'        => 'Sala 3 — 3D',
            'tipoPantalla'  => '3D',
            'capacidadTotal'=> 35,
            'estado'        => 'activa',
            'filas'         => 5,
            'columnas'      => 7,
            'asientos'      => $generarAsientos(3, 5, 7),
        ],
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// FUNCIONES — relaciona películas con salas y horarios del día de hoy
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['funciones'])) {

    // Construir lista plana de asientos para funciones desde las salas
    $flatAsientos = function(int $idSala): array {
        $asientosPlanos = [];
        foreach ($_SESSION['salas'][$idSala]['asientos'] as $fila) {
            foreach ($fila as $asiento) {
                $asiento['estado'] = 'libre';
                $asientosPlanos[]  = $asiento;
            }
        }
        return $asientosPlanos;
    };

    $hoy = date('Y-m-d');
    $_SESSION['funciones'] = [
        1 => [
            'idFuncion'    => 1,
            'idPelicula'   => 1, // Dune III
            'idSala'       => 1,
            'fechaFuncion' => $hoy,
            'horaInicio'   => '14:00',
            'horaFin'      => '16:45',
            'precioBase'   => 25.00,
            'asientos'     => $flatAsientos(1),
        ],
        2 => [
            'idFuncion'    => 2,
            'idPelicula'   => 2, // Rey León
            'idSala'       => 2,
            'fechaFuncion' => $hoy,
            'horaInicio'   => '15:00',
            'horaFin'      => '16:58',
            'precioBase'   => 20.00,
            'asientos'     => $flatAsientos(2),
        ],
        3 => [
            'idFuncion'    => 3,
            'idPelicula'   => 3, // Misión Imposible
            'idSala'       => 3,
            'fechaFuncion' => $hoy,
            'horaInicio'   => '18:00',
            'horaFin'      => '20:25',
            'precioBase'   => 22.00,
            'asientos'     => $flatAsientos(3),
        ],
        4 => [
            'idFuncion'    => 4,
            'idPelicula'   => 4, // Amor en el Tiempo
            'idSala'       => 1,
            'fechaFuncion' => $hoy,
            'horaInicio'   => '20:00',
            'horaFin'      => '21:42',
            'precioBase'   => 18.00,
            'asientos'     => $flatAsientos(1),
        ],
        5 => [
            'idFuncion'    => 5,
            'idPelicula'   => 5, // Terror en el Bosque
            'idSala'       => 2,
            'fechaFuncion' => $hoy,
            'horaInicio'   => '21:00',
            'horaFin'      => '22:38',
            'precioBase'   => 20.00,
            'asientos'     => $flatAsientos(2),
        ],
    ];

    // Marcar algunos asientos como ocupados para demo visual
    $_SESSION['funciones'][1]['asientos'][2]['estado'] = 'vendido';
    $_SESSION['funciones'][1]['asientos'][5]['estado'] = 'vendido';
    $_SESSION['funciones'][1]['asientos'][8]['estado'] = 'vendido';
    $_SESSION['funciones'][2]['asientos'][0]['estado'] = 'vendido';
    $_SESSION['funciones'][2]['asientos'][3]['estado'] = 'vendido';
    $_SESSION['funciones'][3]['asientos'][1]['estado'] = 'vendido';
    $_SESSION['funciones'][3]['asientos'][4]['estado'] = 'vendido';
    $_SESSION['funciones'][3]['asientos'][7]['estado'] = 'vendido';
}

// ─────────────────────────────────────────────────────────────────────────────
// RESERVAS — generadas durante la sesión
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['reservas'])) {
    $_SESSION['reservas'] = [];
}

// ─────────────────────────────────────────────────────────────────────────────
// PAGOS — generados durante la sesión
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['pagos'])) {
    $_SESSION['pagos'] = [];
}

// ─────────────────────────────────────────────────────────────────────────────
// TICKETS — generados durante la sesión
// ─────────────────────────────────────────────────────────────────────────────
if (!isset($_SESSION['tickets'])) {
    $_SESSION['tickets'] = [];
}
