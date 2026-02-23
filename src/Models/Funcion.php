<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;

/**
 * Clase Funcion
 * Representa una función cinematográfica en el Multicine.
 * Relaciona una película con una sala, horario y precio base.
 */
class Funcion
{
    use Loggable;

    /**
     * @param array<int, array<string, mixed>> $asientos Lista plana de asientos de la función
     */
    public function __construct(
        private int    $idFuncion,
        private int    $idPelicula,
        private int    $idSala,
        private string $fechaFuncion,
        private string $horaInicio,
        private string $horaFin,
        private float  $precioBase,
        private array  $asientos = []
    ) {}

    public function getIdFuncion(): int      { return $this->idFuncion; }
    public function getIdPelicula(): int     { return $this->idPelicula; }
    public function getIdSala(): int         { return $this->idSala; }
    public function getFechaFuncion(): string { return $this->fechaFuncion; }
    public function getHoraInicio(): string  { return $this->horaInicio; }
    public function getHoraFin(): string     { return $this->horaFin; }
    public function getPrecioBase(): float   { return $this->precioBase; }
    public function getAsientos(): array     { return $this->asientos; }

    /**
     * Calcula y retorna la cantidad de asientos disponibles (libres).
     * Usa arrow function para filtrar.
     * @return array<string, int> ['libres', 'ocupados', 'total']
     */
    public function calcularDisponibilidad(): array
    {
        // Arrow function para filtrar asientos libres
        $libres   = count(array_filter($this->asientos, fn($a) => $a['estado'] === 'libre'));
        $total    = count($this->asientos);
        return ['libres' => $libres, 'ocupados' => $total - $libres, 'total' => $total];
    }

    /**
     * Retorna el precio de un asiento específico según su tipo.
     * El precio varía según si es VIP, normal o estándar.
     * @param int $idAsiento ID del asiento
     * @return float Precio calculado para ese asiento
     */
    public function obtenerPrecioSegunAsiento(int $idAsiento): float
    {
        foreach ($this->asientos as $asiento) {
            if ($asiento['idAsiento'] === $idAsiento) {
                return match($asiento['tipo'] ?? 'normal') {
                    'vip'     => $this->precioBase * 1.5,
                    'premium' => $this->precioBase * 1.3,
                    default   => $this->precioBase,
                };
            }
        }
        return $this->precioBase;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idFuncion'   => $this->idFuncion,
            'idPelicula'  => $this->idPelicula,
            'idSala'      => $this->idSala,
            'fechaFuncion'=> $this->fechaFuncion,
            'horaInicio'  => $this->horaInicio,
            'horaFin'     => $this->horaFin,
            'precioBase'  => $this->precioBase,
            'asientos'    => $this->asientos,
        ];
    }
}
