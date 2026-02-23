<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;

/**
 * Clase Sala
 * Representa una sala de cine en el Multicine.
 * Contiene la disposición de asientos como matriz bidimensional.
 */
class Sala
{
    use Loggable;

    /**
     * @param array<int, array<int, array<string, mixed>>> $asientos Matriz bidimensional de asientos
     */
    public function __construct(
        private int    $idSala,
        private string $numero,
        private string $tipoPantalla,
        private int    $capacidadTotal,
        private string $estado,
        private array  $asientos = []
    ) {}

    public function getIdSala(): int          { return $this->idSala; }
    public function getNumero(): string       { return $this->numero; }
    public function getTipoPantalla(): string { return $this->tipoPantalla; }
    public function getCapacidadTotal(): int  { return $this->capacidadTotal; }
    public function getEstado(): string       { return $this->estado; }
    public function getAsientos(): array      { return $this->asientos; }

    /**
     * Agrega un asiento a la sala en la posición indicada.
     * @param array<string, mixed> $asiento Datos del asiento a agregar
     * @param int $fila Índice de fila (0-based)
     * @param int $columna Índice de columna (0-based)
     */
    public function agregarAsiento(array $asiento, int $fila, int $columna): void
    {
        $this->asientos[$fila][$columna] = $asiento;
        $this->log("Asiento agregado en fila $fila, columna $columna a sala {$this->idSala}");
    }

    /**
     * Modifica la disposición completa de asientos (reemplaza la matriz).
     * @param array<int, array<int, array<string, mixed>>> $nuevaDisposicion Nueva matriz de asientos
     */
    public function modificarDisposicion(array $nuevaDisposicion): void
    {
        $this->asientos = $nuevaDisposicion;
        $this->capacidadTotal = array_sum(array_map(fn($fila) => count($fila), $nuevaDisposicion));
        $this->log("Disposición modificada para sala {$this->idSala}");
    }

    /**
     * Verifica la capacidad disponible de la sala.
     * @return array<string, int> ['total', 'libres', 'ocupados']
     */
    public function verificarCapacidad(): array
    {
        $total = 0;
        $libres = 0;
        foreach ($this->asientos as $fila) {
            foreach ($fila as $asiento) {
                $total++;
                if ($asiento['estado'] === 'libre') $libres++;
            }
        }
        return ['total' => $total, 'libres' => $libres, 'ocupados' => $total - $libres];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idSala'        => $this->idSala,
            'numero'        => $this->numero,
            'tipoPantalla'  => $this->tipoPantalla,
            'capacidadTotal'=> $this->capacidadTotal,
            'estado'        => $this->estado,
            'asientos'      => $this->asientos,
        ];
    }
}
