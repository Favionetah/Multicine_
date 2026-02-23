<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;
use App\Exceptions\AsientoNoDisponibleException;

/**
 * Clase Reserva
 * Representa una reserva de asientos para una función del Multicine.
 * Gestiona el ciclo de vida de la reserva: creación, pago y expiración.
 */
class Reserva
{
    use Loggable;

    /**
     * @param array<int, array<string, mixed>> $asientos Asientos reservados
     * @param array<int, array<string, mixed>> $tickets Tickets generados
     */
    public function __construct(
        private int    $idReserva,
        private string $CICliente,
        private int    $idFuncion,
        private string $CIEmpleado,
        private string $fechaCreacion,
        private string $estado,        // 'pendiente', 'confirmada', 'cancelada', 'expirada'
        private float  $montoTotal,
        private array  $asientos = [],
        private array  $tickets  = []
    ) {}

    public function getIdReserva(): int       { return $this->idReserva; }
    public function getCICliente(): string    { return $this->CICliente; }
    public function getIdFuncion(): int       { return $this->idFuncion; }
    public function getCIEmpleado(): string   { return $this->CIEmpleado; }
    public function getFechaCreacion(): string { return $this->fechaCreacion; }
    public function getEstado(): string       { return $this->estado; }
    public function getMontoTotal(): float    { return $this->montoTotal; }
    public function getAsientos(): array      { return $this->asientos; }
    public function getTickets(): array       { return $this->tickets; }

    /**
     * Crea una nueva reserva verificando la disponibilidad de asientos.
     * @param array<int, array<string, mixed>> &$funciones Array de funciones (por referencia)
     * @param array<int, int> $idsAsientos IDs de asientos a reservar
     * @throws AsientoNoDisponibleException Si algún asiento no está disponible
     */
    public function crearReserva(array &$funciones, array $idsAsientos): void
    {
        try {
            if (!isset($funciones[$this->idFuncion])) {
                throw new \RuntimeException("Función {$this->idFuncion} no encontrada.");
            }

            $monto = 0.0;
            foreach ($idsAsientos as $idAsiento) {
                $encontrado = false;
                foreach ($funciones[$this->idFuncion]['asientos'] as &$asiento) {
                    if ($asiento['idAsiento'] === $idAsiento) {
                        if ($asiento['estado'] !== 'libre') {
                            throw new AsientoNoDisponibleException((string)$idAsiento);
                        }
                        $asiento['estado'] = 'reservado';
                        $this->asientos[]  = $asiento;
                        $monto += match($asiento['tipo'] ?? 'normal') {
                            'vip'    => $funciones[$this->idFuncion]['precioBase'] * 1.5,
                            'premium'=> $funciones[$this->idFuncion]['precioBase'] * 1.3,
                            default  => (float)$funciones[$this->idFuncion]['precioBase'],
                        };
                        $encontrado = true;
                        break;
                    }
                }
                if (!$encontrado) {
                    throw new AsientoNoDisponibleException((string)$idAsiento, 'No existe en esta función');
                }
            }
            $this->montoTotal = $monto;
            $this->estado     = 'pendiente';
            $this->log("Reserva {$this->idReserva} creada para cliente {$this->CICliente}");
        } catch (AsientoNoDisponibleException $e) {
            $this->logError("Asiento no disponible al crear reserva", $e);
            throw $e;
        } finally {
            $this->log("Proceso de creación de reserva finalizado: {$this->idReserva}");
        }
    }

    /**
     * Confirma el pago de la reserva cambiando su estado a 'confirmada'.
     * @param string $metodoPago Forma de pago utilizada
     * @return bool True si la confirmación fue exitosa
     */
    public function confirmarPago(string $metodoPago): bool
    {
        if ($this->estado !== 'pendiente') {
            $this->logWarning("Intento de confirmar reserva {$this->idReserva} en estado: {$this->estado}");
            return false;
        }
        $this->estado = 'confirmada';
        $this->log("Pago confirmado para reserva {$this->idReserva} — Método: $metodoPago");
        return true;
    }

    /**
     * Marca la reserva como expirada si no se pagó a tiempo.
     * Usualmente llamada por un proceso de limpieza.
     */
    public function expirarPorTiempo(): void
    {
        if ($this->estado === 'pendiente') {
            $this->estado = 'expirada';
            $this->logWarning("Reserva {$this->idReserva} expirada por tiempo sin confirmación.");
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idReserva'    => $this->idReserva,
            'CICliente'    => $this->CICliente,
            'idFuncion'    => $this->idFuncion,
            'CIEmpleado'   => $this->CIEmpleado,
            'fechaCreacion'=> $this->fechaCreacion,
            'estado'       => $this->estado,
            'montoTotal'   => $this->montoTotal,
            'asientos'     => $this->asientos,
            'tickets'      => $this->tickets,
        ];
    }
}
