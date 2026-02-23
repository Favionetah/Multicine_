<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;

/**
 * Clase Asiento
 * Representa un asiento individual dentro de una sala del Multicine.
 * Contiene coordenadas para visualización en el mapa de sala.
 */
class Asiento
{
    use Loggable;

    public function __construct(
        private int    $idAsiento,
        private int    $idSala,
        private string $fila,
        private int    $numero,
        private string $tipo,        // 'vip', 'normal', 'estandar'
        private int    $coordenadaX,
        private int    $coordenadaY,
        private string $estado = 'libre' // 'libre', 'vendido', 'reservado'
    ) {}

    public function getIdAsiento(): int    { return $this->idAsiento; }
    public function getIdSala(): int       { return $this->idSala; }
    public function getFila(): string      { return $this->fila; }
    public function getNumero(): int       { return $this->numero; }
    public function getTipo(): string      { return $this->tipo; }
    public function getCoordenadaX(): int  { return $this->coordenadaX; }
    public function getCoordenadaY(): int  { return $this->coordenadaY; }
    public function getEstado(): string    { return $this->estado; }

    /**
     * Actualiza las coordenadas visuales del asiento en el mapa.
     * @param int $x Nueva coordenada X
     * @param int $y Nueva coordenada Y
     */
    public function actualizarCoordenadas(int $x, int $y): void
    {
        $this->coordenadaX = $x;
        $this->coordenadaY = $y;
        $this->log("Coordenadas del asiento {$this->idAsiento} actualizadas: ($x, $y)");
    }

    /**
     * Cambia el estado del asiento.
     * @param string $nuevoEstado Estado nuevo: 'libre', 'vendido', 'reservado'
     * @throws \InvalidArgumentException Si el estado no es válido
     */
    public function cambiarEstado(string $nuevoEstado): void
    {
        $estadosValidos = ['libre', 'vendido', 'reservado'];
        if (!in_array($nuevoEstado, $estadosValidos, strict: true)) {
            throw new \InvalidArgumentException("Estado '$nuevoEstado' no válido. Use: " . implode(', ', $estadosValidos));
        }
        $anterior = $this->estado;
        $this->estado = $nuevoEstado;
        $this->log("Asiento {$this->idAsiento}: estado cambiado de '$anterior' a '$nuevoEstado'");
    }

    /**
     * Retorna la ubicación textual del asiento (ej: "Fila A - Asiento 5").
     * @return string Descripción de la ubicación
     */
    public function obtenerUbicacion(): string
    {
        return "Fila {$this->fila} — Asiento {$this->numero}";
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idAsiento'   => $this->idAsiento,
            'idSala'      => $this->idSala,
            'fila'        => $this->fila,
            'numero'      => $this->numero,
            'tipo'        => $this->tipo,
            'coordenadaX' => $this->coordenadaX,
            'coordenadaY' => $this->coordenadaY,
            'estado'      => $this->estado,
        ];
    }
}
