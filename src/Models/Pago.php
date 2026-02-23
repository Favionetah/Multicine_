<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;

/**
 * Clase Pago
 * Representa el pago asociado a una reserva en el Multicine.
 * Procesa la transacción y genera el comprobante.
 */
class Pago
{
    use Loggable;

    public function __construct(
        private int    $idPago,
        private int    $idReserva,
        private float  $monto,
        private string $metodoPago,
        private string $fechaPago,
        private string $transaccionId
    ) {}

    public function getIdPago(): int             { return $this->idPago; }
    public function getIdReserva(): int          { return $this->idReserva; }
    public function getMonto(): float            { return $this->monto; }
    public function getMetodoPago(): string      { return $this->metodoPago; }
    public function getFechaPago(): string       { return $this->fechaPago; }
    public function getTransaccionId(): string   { return $this->transaccionId; }

    /**
     * Procesa la transacción del pago y actualiza los datos en el array global.
     * @param array<int, array<string, mixed>> &$pagos Array de pagos (por referencia)
     * @param array<int, array<string, mixed>> &$reservas Array de reservas (por referencia)
     * @return bool True si la transacción fue exitosa
     */
    public function procesarTransaccion(array &$pagos, array &$reservas): bool
    {
        try {
            if (!isset($reservas[$this->idReserva])) {
                throw new \RuntimeException("Reserva {$this->idReserva} no encontrada.");
            }

            // Generar ID de transacción único
            $this->transaccionId = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));

            $pagos[$this->idPago] = $this->toArray();
            $reservas[$this->idReserva]['estado'] = 'confirmada';

            $this->log("Transacción procesada: {$this->transaccionId} — Monto: {$this->monto}");
            return true;
        } catch (\Exception $e) {
            $this->logError("Error al procesar transacción para reserva {$this->idReserva}", $e);
            return false;
        }
    }

    /**
     * Genera los datos del comprobante de pago para mostrar al cliente.
     * @return array<string, mixed> Datos del comprobante
     */
    public function generarComprobante(): array
    {
        return [
            'numeroComprobante' => 'COMP-' . str_pad((string)$this->idPago, 6, '0', STR_PAD_LEFT),
            'idReserva'         => $this->idReserva,
            'monto'             => number_format($this->monto, 2) . ' Bs.',
            'metodoPago'        => $this->metodoPago,
            'fechaPago'         => date('d/m/Y H:i', strtotime($this->fechaPago)),
            'transaccionId'     => $this->transaccionId,
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idPago'        => $this->idPago,
            'idReserva'     => $this->idReserva,
            'monto'         => $this->monto,
            'metodoPago'    => $this->metodoPago,
            'fechaPago'     => $this->fechaPago,
            'transaccionId' => $this->transaccionId,
        ];
    }
}
