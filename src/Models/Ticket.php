<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;

/**
 * Clase Ticket
 * Representa el ticket digital de un asiento reservado en el Multicine.
 * Contiene el código QR para validar la entrada a la sala.
 */
class Ticket
{
    use Loggable;

    public function __construct(
        private int    $idTicket,
        private int    $idReserva,
        private int    $idAsiento,
        private string $codigoQR,
        private float  $precioFinal
    ) {}

    public function getIdTicket(): int       { return $this->idTicket; }
    public function getIdReserva(): int      { return $this->idReserva; }
    public function getIdAsiento(): int      { return $this->idAsiento; }
    public function getCodigoQR(): string    { return $this->codigoQR; }
    public function getPrecioFinal(): float  { return $this->precioFinal; }

    /**
     * Genera un código QR simplificado (texto representativo del ticket).
     * En producción, este método generaría una imagen QR real.
     * @return string Código QR textual único
     */
    public function generarQR(): string
    {
        $this->codigoQR = 'QR-MCN-' . str_pad((string)$this->idReserva, 4, '0', STR_PAD_LEFT)
                        . '-AST-' . str_pad((string)$this->idAsiento, 4, '0', STR_PAD_LEFT)
                        . '-' . strtoupper(substr(md5($this->idTicket . $this->idReserva), 0, 8));
        $this->log("QR generado para ticket {$this->idTicket}: {$this->codigoQR}");
        return $this->codigoQR;
    }

    /**
     * Valida si este ticket es válido para ingresar a la función.
     * @param array<int, array<string, mixed>> $reservas Array de reservas
     * @return bool True si la entrada es válida
     */
    public function validarEntrada(array $reservas): bool
    {
        if (!isset($reservas[$this->idReserva])) {
            return false;
        }
        $esValido = $reservas[$this->idReserva]['estado'] === 'confirmada';
        if ($esValido) {
            $this->log("Entrada válida para ticket {$this->idTicket}");
        } else {
            $this->logWarning("Entrada inválida para ticket {$this->idTicket} — Estado: {$reservas[$this->idReserva]['estado']}");
        }
        return $esValido;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idTicket'    => $this->idTicket,
            'idReserva'   => $this->idReserva,
            'idAsiento'   => $this->idAsiento,
            'codigoQR'    => $this->codigoQR,
            'precioFinal' => $this->precioFinal,
        ];
    }
}
