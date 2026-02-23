<?php
declare(strict_types=1);

namespace App\Services;

use App\Interfaces\Reservable;
use App\Interfaces\Gestionable;
use App\Traits\Loggable;
use App\Traits\Validatable;
use App\Exceptions\AsientoNoDisponibleException;

/**
 * ReservaService
 * Servicio central que implementa la lógica de negocio de reservas.
 * Implementa las interfaces Reservable y Gestionable.
 * Actúa como orquestador entre los modelos sin depender de base de datos.
 */
class ReservaService implements Reservable, Gestionable
{
    use Loggable;
    use Validatable;

    public function __construct(
        private array &$reservas,
        private array &$funciones,
        private array &$pagos,
        private array &$tickets
    ) {}

    /**
     * Crea una reserva completa verificando disponibilidad de asientos.
     * Implementa el método de la interface Reservable.
     * @throws AsientoNoDisponibleException Si algún asiento ya está ocupado
     */
    public function crearReserva(string $ciCliente, int $idFuncion, array $idsAsientos): int
    {
        try {
            if (!isset($this->funciones[$idFuncion])) {
                throw new \RuntimeException("Función $idFuncion no encontrada.");
            }

            $monto = 0.0;
            $asientosReservados = [];

            foreach ($idsAsientos as $idAsiento) {
                $encontrado = false;
                foreach ($this->funciones[$idFuncion]['asientos'] as &$asiento) {
                    if ($asiento['idAsiento'] === $idAsiento) {
                        if ($asiento['estado'] !== 'libre') {
                            throw new AsientoNoDisponibleException((string)$idAsiento);
                        }
                        $asiento['estado'] = 'reservado';
                        $asientosReservados[] = $asiento;
                        $monto += match($asiento['tipo'] ?? 'normal') {
                            'vip'    => $this->funciones[$idFuncion]['precioBase'] * 1.5,
                            'premium'=> $this->funciones[$idFuncion]['precioBase'] * 1.3,
                            default  => (float)$this->funciones[$idFuncion]['precioBase'],
                        };
                        $encontrado = true;
                        break;
                    }
                }
                if (!$encontrado) {
                    throw new AsientoNoDisponibleException((string)$idAsiento, 'No existe en la función');
                }
            }

            $idReserva = empty($this->reservas) ? 1 : (max(array_keys($this->reservas)) + 1);
            $this->reservas[$idReserva] = [
                'idReserva'    => $idReserva,
                'CICliente'    => $ciCliente,
                'idFuncion'    => $idFuncion,
                'CIEmpleado'   => '',
                'fechaCreacion'=> date('Y-m-d H:i:s'),
                'estado'       => 'pendiente',
                'montoTotal'   => $monto,
                'asientos'     => $asientosReservados,
                'tickets'      => [],
            ];

            // Generar tickets para cada asiento
            foreach ($asientosReservados as $asiento) {
                $idTicket = count($this->tickets) + 1;
                $t = new \App\Models\Ticket($idTicket, $idReserva, $asiento['idAsiento'], '', $monto / count($idsAsientos));
                $qr = $t->generarQR();
                $ticketArr = $t->toArray();
                $this->tickets[$idTicket] = $ticketArr;
                $this->reservas[$idReserva]['tickets'][] = $ticketArr;
            }

            $this->log("Reserva $idReserva creada para cliente $ciCliente");
            return $idReserva;
        } catch (AsientoNoDisponibleException $e) {
            $this->logError("Error al crear reserva", $e);
            throw $e;
        } finally {
            $this->log("Proceso crearReserva finalizado para función $idFuncion");
        }
    }

    /**
     * Confirma el pago de una reserva y la marca como 'confirmada'.
     * Implementa el método de la interface Reservable.
     */
    public function confirmarPago(int $idReserva, string $metodoPago): bool
    {
        if (!isset($this->reservas[$idReserva])) return false;
        if ($this->reservas[$idReserva]['estado'] !== 'pendiente') return false;

        $idPago = empty($this->pagos) ? 1 : (max(array_keys($this->pagos)) + 1);
        $transaccionId = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));

        $this->pagos[$idPago] = [
            'idPago'        => $idPago,
            'idReserva'     => $idReserva,
            'monto'         => $this->reservas[$idReserva]['montoTotal'],
            'metodoPago'    => $metodoPago,
            'fechaPago'     => date('Y-m-d H:i:s'),
            'transaccionId' => $transaccionId,
        ];

        $this->reservas[$idReserva]['estado'] = 'confirmada';
        $this->log("Pago confirmado para reserva $idReserva — TX: $transaccionId");
        return true;
    }

    /**
     * Cancela una reserva y libera los asientos en la función.
     * Implementa el método de la interface Reservable.
     */
    public function cancelarReserva(int $idReserva): bool
    {
        if (!isset($this->reservas[$idReserva])) return false;

        $idFuncion = $this->reservas[$idReserva]['idFuncion'];
        // Liberar asientos
        foreach ($this->reservas[$idReserva]['asientos'] as $asientoReserva) {
            foreach ($this->funciones[$idFuncion]['asientos'] as &$asiento) {
                if ($asiento['idAsiento'] === $asientoReserva['idAsiento']) {
                    $asiento['estado'] = 'libre';
                }
            }
        }
        $this->reservas[$idReserva]['estado'] = 'cancelada';
        $this->log("Reserva $idReserva cancelada");
        return true;
    }

    // ── Implementación de Gestionable ──────────────────────────────────────

    /**
     * Crea una reserva desde datos crudos (implementación de Gestionable::crear).
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): bool
    {
        try {
            $this->crearReserva(
                ciCliente: $datos['CICliente'],
                idFuncion: (int)$datos['idFuncion'],
                idsAsientos: $datos['idsAsientos']
            );
            return true;
        } catch (\Exception $e) {
            $this->logError("Error al crear reserva vía Gestionable", $e);
            return false;
        }
    }

    /**
     * Actualiza el estado de una reserva (implementación de Gestionable::actualizar).
     * @param int|string $id
     * @param array<string, mixed> $datos
     */
    public function actualizar(int|string $id, array $datos): bool
    {
        if (!isset($this->reservas[(int)$id])) return false;
        if (isset($datos['estado'])) {
            $this->reservas[(int)$id]['estado'] = $datos['estado'];
        }
        return true;
    }

    /** Elimina (cancela) una reserva (implementación de Gestionable::eliminar). */
    public function eliminar(int|string $id): bool
    {
        return $this->cancelarReserva((int)$id);
    }

    /** Retorna todas las reservas (implementación de Gestionable::obtenerTodos). */
    public function obtenerTodos(): array
    {
        return $this->reservas;
    }
}
