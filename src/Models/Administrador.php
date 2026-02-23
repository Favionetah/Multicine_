<?php
declare(strict_types=1);

namespace App\Models;

use App\Exceptions\PeliculaNotFoundException;

/**
 * Clase Administrador
 * Representa al administrador del Multicine con acceso total al sistema.
 * Puede gestionar películas, salas, funciones y generar reportes.
 * Hereda de Empleado.
 */
class Administrador extends Empleado
{
    /**
     * @param bool $permisosTotales Indica si tiene permisos administrativos completos
     * @param array<string> $logAcciones Registro de acciones realizadas en la sesión
     */
    public function __construct(
        string $CI,
        string $nombre,
        string $correo,
        string $contrasena,
        string $codigoEmpleado,
        string $turno,
        string $sucursal,
        private bool $permisosTotales = true,
        private array $logAcciones    = []
    ) {
        parent::__construct($CI, $nombre, $correo, $contrasena, 'admin', $codigoEmpleado, $turno, $sucursal);
    }

    public function isPermisosTotales(): bool    { return $this->permisosTotales; }
    public function getLogAcciones(): array      { return $this->logAcciones; }

    /** Registra una acción en el log interno del administrador */
    private function registrarAccion(string $accion): void
    {
        $this->logAcciones[] = '[' . date('Y-m-d H:i:s') . '] ' . $accion;
        $this->log($accion);
    }

    /**
     * Crea una nueva película en el array global de películas.
     * @param array<string, mixed> $datos Datos de la película
     * @param array<int, array<string, mixed>> &$peliculas Array de películas (por referencia)
     * @return int ID de la nueva película
     */
    public function crearPelicula(array $datos, array &$peliculas): int
    {
        try {
            $this->validarNoVacio($datos['titulo'] ?? '', 'título');
            $this->validarNoVacio($datos['genero'] ?? '', 'género');
            $this->validarPositivo((float)($datos['duracion'] ?? 0), 'duración');

            $id = empty($peliculas) ? 1 : (max(array_keys($peliculas)) + 1);
            $peliculas[$id] = [
                'idPelicula'   => $id,
                'titulo'       => trim($datos['titulo']),
                'sinopsis'     => trim($datos['sinopsis'] ?? ''),
                'duracion'     => (int)$datos['duracion'],
                'genero'       => trim($datos['genero']),
                'clasificacion'=> trim($datos['clasificacion'] ?? 'G'),
                'idioma'       => trim($datos['idioma'] ?? 'Español'),
                'imagenPoster' => trim($datos['imagenPoster'] ?? ''),
            ];
            $this->registrarAccion("Película creada: {$datos['titulo']} (ID: $id)");
            return $id;
        } catch (\Exception $e) {
            $this->logError("Error al crear película", $e);
            throw $e;
        }
    }

    /**
     * Edita una película existente en el array.
     * @param int $idPelicula ID de la película a editar
     * @param array<string, mixed> $datos Nuevos datos
     * @param array<int, array<string, mixed>> &$peliculas Array de películas
     * @throws PeliculaNotFoundException Si la película no existe
     */
    public function editarPelicula(int $idPelicula, array $datos, array &$peliculas): void
    {
        if (!isset($peliculas[$idPelicula])) {
            throw new PeliculaNotFoundException($idPelicula);
        }
        // Merge de datos nuevos sobre los existentes sin perder campos no editados
        $peliculas[$idPelicula] = array_merge($peliculas[$idPelicula], array_filter(
            $datos,
            fn($v) => $v !== null && $v !== ''
        ));
        $this->registrarAccion("Película editada: ID $idPelicula");
    }

    /**
     * Elimina una película del array.
     * @param int $idPelicula ID de la película a eliminar
     * @param array<int, array<string, mixed>> &$peliculas Array de películas
     * @throws PeliculaNotFoundException Si la película no existe
     */
    public function eliminarPelicula(int $idPelicula, array &$peliculas): void
    {
        if (!isset($peliculas[$idPelicula])) {
            throw new PeliculaNotFoundException($idPelicula);
        }
        unset($peliculas[$idPelicula]);
        $this->registrarAccion("Película eliminada: ID $idPelicula");
    }

    /**
     * Gestiona una sala: crea o actualiza sus datos básicos.
     * @param array<string, mixed> $datos Datos de la sala
     * @param array<int, array<string, mixed>> &$salas Array de salas (por referencia)
     * @return int ID de la sala gestionada
     */
    public function gestionarSala(array $datos, array &$salas): int
    {
        $this->validarNoVacio($datos['numero'] ?? '', 'número de sala');
        $this->validarPositivo((float)($datos['filas'] ?? 0), 'filas');
        $this->validarPositivo((float)($datos['columnas'] ?? 0), 'columnas');

        $id = empty($salas) ? 1 : (max(array_keys($salas)) + 1);
        $filas    = (int)$datos['filas'];
        $columnas = (int)$datos['columnas'];

        // Generar matriz de asientos bidimensional
        $matrizAsientos = $this->disenarMapaAsientos($id, $filas, $columnas);

        $salas[$id] = [
            'idSala'        => $id,
            'numero'        => $datos['numero'],
            'tipoPantalla'  => $datos['tipoPantalla'] ?? 'estandar',
            'capacidadTotal'=> $filas * $columnas,
            'estado'        => 'activa',
            'filas'         => $filas,
            'columnas'      => $columnas,
            'asientos'      => $matrizAsientos,
        ];
        $this->registrarAccion("Sala gestionada: {$datos['numero']} (ID: $id)");
        return $id;
    }

    /**
     * Crea o actualiza una función cinematográfica.
     * @param array<string, mixed> $datos Datos de la función
     * @param array<int, array<string, mixed>> &$funciones Array de funciones
     * @param array<int, array<string, mixed>> $salas Array de salas (para copiar asientos)
     * @return int ID de la función creada
     */
    public function gestionarFuncion(array $datos, array &$funciones, array $salas): int
    {
        $this->validarPositivo((float)($datos['idPelicula'] ?? 0), 'idPelicula');
        $this->validarPositivo((float)($datos['idSala'] ?? 0), 'idSala');
        $this->validarFecha($datos['fechaFuncion'] ?? '');

        $id = empty($funciones) ? 1 : (max(array_keys($funciones)) + 1);
        $idSala = (int)$datos['idSala'];

        // Copia de los asientos de la sala para la función (estado independiente)
        $asientosFuncion = [];
        if (isset($salas[$idSala])) {
            foreach ($salas[$idSala]['asientos'] as $fila) {
                foreach ($fila as $asiento) {
                    $asiento['estado'] = 'libre';
                    $asientosFuncion[] = $asiento;
                }
            }
        }

        $funciones[$id] = [
            'idFuncion'    => $id,
            'idPelicula'   => (int)$datos['idPelicula'],
            'idSala'       => $idSala,
            'fechaFuncion' => $datos['fechaFuncion'],
            'horaInicio'   => $datos['horaInicio'] ?? '00:00',
            'horaFin'      => $datos['horaFin'] ?? '00:00',
            'precioBase'   => (float)($datos['precioBase'] ?? 15.0),
            'asientos'     => $asientosFuncion,
        ];
        $this->registrarAccion("Función creada: ID $id para película {$datos['idPelicula']}");
        return $id;
    }

    /**
     * Genera el reporte de ventas del sistema.
     * Usa una Closure para calcular el total por película.
     * @param array<int, array<string, mixed>> $reservas Array de reservas
     * @param array<int, array<string, mixed>> $peliculas Array de películas
     * @param array<int, array<string, mixed>> $funciones Array de funciones
     * @return array<string, mixed> Reporte con totales y detalles
     */
    public function generarReporteDeVentas(
        array $reservas,
        array $peliculas,
        array $funciones
    ): array {
        $totalGeneral = 0.0;
        $ventasPorPelicula = [];

        // Closure para obtener el nombre de la película de una función
        $obtenerNombrePelicula = function(int $idFuncion) use ($funciones, $peliculas): string {
            $idPelicula = $funciones[$idFuncion]['idPelicula'] ?? 0;
            return $peliculas[$idPelicula]['titulo'] ?? 'Desconocida';
        };

        foreach ($reservas as $reserva) {
            if ($reserva['estado'] === 'cancelada') continue;
            $monto = (float)$reserva['montoTotal'];
            $totalGeneral += $monto;
            $nombrePelicula = $obtenerNombrePelicula((int)$reserva['idFuncion']);
            $ventasPorPelicula[$nombrePelicula] = ($ventasPorPelicula[$nombrePelicula] ?? 0) + $monto;
        }

        $this->registrarAccion("Reporte de ventas generado — Total: $totalGeneral");
        return [
            'totalGeneral'      => $totalGeneral,
            'ventasPorPelicula' => $ventasPorPelicula,
            'totalReservas'     => count($reservas),
            'fechaReporte'      => date('d/m/Y H:i'),
        ];
    }

    /**
     * Genera la matriz bidimensional de asientos para una sala.
     * Cada celda es un array [idAsiento, idSala, fila, numero, tipo, estado].
     * @param int $idSala ID de la sala
     * @param int $filas Número de filas
     * @param int $columnas Número de columnas
     * @return array<int, array<int, array<string, mixed>>> Matriz bidimensional de asientos
     */
    public function disenarMapaAsientos(int $idSala, int $filas, int $columnas): array
    {
        $letras = range('A', 'Z');
        $mapa   = [];
        $idAsiento = ($idSala * 1000) + 1; // IDs únicos por sala

        for ($f = 0; $f < $filas; $f++) {
            $filaLetra = $letras[$f] ?? "F$f";
            for ($c = 1; $c <= $columnas; $c++) {
                // La primera fila es VIP, la última es estándar, el resto normal
                $tipo = match(true) {
                    $f === 0              => 'vip',
                    $f === $filas - 1     => 'estandar',
                    default               => 'normal',
                };
                $mapa[$f][$c - 1] = [
                    'idAsiento'  => $idAsiento,
                    'idSala'     => $idSala,
                    'fila'       => $filaLetra,
                    'numero'     => $c,
                    'tipo'       => $tipo,
                    'coordenadaX'=> $c,
                    'coordenadaY'=> $f + 1,
                    'estado'     => 'libre',
                ];
                $idAsiento++;
            }
        }
        return $mapa;
    }

    /**
     * Polimorfismo: el administrador tiene descripción de rol única.
     */
    public function obtenerDescripcionRol(): string
    {
        return 'Administrador del Multicine — acceso total al sistema.';
    }
}
