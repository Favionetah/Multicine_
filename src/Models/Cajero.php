<?php
declare(strict_types=1);

namespace App\Models;

use App\Exceptions\AsientoNoDisponibleException;

/**
 * Clase Cajero
 * Representa al cajero del Multicine.
 * Puede vender tickets presenciales, cancelar reservas y cerrar caja.
 * Hereda de Empleado.
 */
class Cajero extends Empleado
{
    /** @param float $totalVentaTurno Monto total vendido en el turno actual */
    public function __construct(
        string $CI,
        string $nombre,
        string $correo,
        string $contrasena,
        string $codigoEmpleado,
        string $turno,
        string $sucursal,
        private float $totalVentaTurno = 0.0
    ) {
        parent::__construct($CI, $nombre, $correo, $contrasena, 'cajero', $codigoEmpleado, $turno, $sucursal);
    }

    public function getTotalVentaTurno(): float { return $this->totalVentaTurno; }

    /**
     * Vende un ticket presencial actualizando los asientos en el array de sesión.
     * Polimorfismo: el cajero tiene acceso diferente al sistema vs el cliente.
     * @param int $idFuncion ID de la función
     * @param array<int> $idsAsientos Asientos a vender
     * @param array<int, array<string, mixed>> &$funciones Array de funciones (por referencia)
     * @param array<int, array<string, mixed>> &$reservas Array de reservas (por referencia)
     * @return array<string, mixed> Resumen de la venta
     * @throws AsientoNoDispondibleException Si algún asiento ya está ocupado
     */
    public function venderTiketPresencial(
        int $idFuncion,
        array $idsAsientos,
        array &$funciones,
        array &$reservas
    ): array {
        try {
            if (!isset($funciones[$idFuncion])) {
                throw new \RuntimeException("Función $idFuncion no encontrada.");
            }

            $funcion = &$funciones[$idFuncion];
            $precioBase = (float)$funcion['precioBase'];
            $asientosVendidos = [];
            $monto = 0.0;

            foreach ($idsAsientos as $idAsiento) {
                $asientoKey = array_search($idAsiento, array_column($funcion['asientos'], 'idAsiento'));
                if ($asientoKey === false) {
                    throw new AsientoNoDisponibleException((string)$idAsiento, "No existe en esta función");
                }
                if ($funcion['asientos'][$asientoKey]['estado'] !== 'libre') {
                    throw new AsientoNoDisponibleException((string)$idAsiento, "Ya está ocupado");
                }

                // Marcar asiento como vendido
                $funcion['asientos'][$asientoKey]['estado'] = 'vendido';
                $asientosVendidos[] = $funcion['asientos'][$asientoKey];

                // Precio diferenciado según tipo de asiento
                $tipo = $funcion['asientos'][$asientoKey]['tipo'] ?? 'estandar';
                $monto += match($tipo) {
                    'vip'      => $precioBase * 1.5,
                    'premium'  => $precioBase * 1.3,
                    default    => $precioBase,
                };
            }

            // Crear registro de reserva
            $idReserva = count($reservas) + 1;
            $reservas[$idReserva] = [
                'idReserva'    => $idReserva,
                'CICliente'    => 'PRESENCIAL',
                'idFuncion'    => $idFuncion,
                'CIEmpleado'   => $this->CI,
                'fechaCreacion'=> date('Y-m-d H:i:s'),
                'estado'       => 'confirmada',
                'montoTotal'   => $monto,
                'asientos'     => $asientosVendidos,
            ];

            $this->totalVentaTurno += $monto;
            $this->log("Venta presencial registrada — Reserva: $idReserva | Monto: $monto");

            return [
                'idReserva'  => $idReserva,
                'asientos'   => $asientosVendidos,
                'monto'      => $monto,
                'metodoPago' => 'Efectivo',
                'cajero'     => $this->nombre,
                'fecha'      => date('d/m/Y H:i'),
            ];
        } catch (AsientoNoDisponibleException $e) {
            $this->logError("Asiento no disponible en venta presencial", $e);
            throw $e;
        } finally {
            // El bloque finally garantiza que el log siempre se registre
            $this->log("Intento de venta finalizado para función: $idFuncion");
        }
    }

    /**
     * Cancela una reserva cambiando su estado y liberando los asientos.
     * @param int $idReserva ID de la reserva a cancelar
     * @param array<int, array<string, mixed>> &$reservas Array de reservas
     * @param array<int, array<string, mixed>> &$funciones Array de funciones
     * @return bool True si se canceló correctamente
     */
    public function cancelarReserva(int $idReserva, array &$reservas, array &$funciones): bool
    {
        if (!isset($reservas[$idReserva])) {
            return false;
        }
        $reservas[$idReserva]['estado'] = 'cancelada';
        $idFuncion = $reservas[$idReserva]['idFuncion'];

        // Liberar asientos en la función
        foreach ($reservas[$idReserva]['asientos'] as $asientoReserva) {
            foreach ($funciones[$idFuncion]['asientos'] as &$asiento) {
                if ($asiento['idAsiento'] === $asientoReserva['idAsiento']) {
                    $asiento['estado'] = 'libre';
                }
            }
        }
        $this->log("Reserva $idReserva cancelada por cajero: {$this->CI}");
        return true;
    }

    /**
     * Consulta la disponibilidad de asientos de una función.
     * @param int $idFuncion ID de la función
     * @param array<int, array<string, mixed>> $funciones Array de funciones
     * @return array<string, mixed> Info de disponibilidad
     */
    public function consultarDisponibilidad(int $idFuncion, array $funciones): array
    {
        if (!isset($funciones[$idFuncion])) {
            return ['libres' => 0, 'ocupados' => 0, 'total' => 0];
        }
        $asientos = $funciones[$idFuncion]['asientos'];
        $libres   = count(array_filter($asientos, fn($a) => $a['estado'] === 'libre'));
        $ocupados = count($asientos) - $libres;
        return ['libres' => $libres, 'ocupados' => $ocupados, 'total' => count($asientos)];
    }

    /**
     * Cierra la caja del turno y retorna el resumen de ventas.
     * @return array<string, mixed> Resumen con total de ventas del turno
     */
    public function cerrarCaja(): array
    {
        $resumen = [
            'cajero'       => $this->nombre,
            'turno'        => $this->turno,
            'totalVentas'  => $this->totalVentaTurno,
            'fechaCierre'  => date('Y-m-d H:i:s'),
        ];
        $this->log("Caja cerrada — Total turno: {$this->totalVentaTurno}");
        $this->totalVentaTurno = 0.0;
        return $resumen;
    }

    /**
     * Valida si un ticket QR es válido verificando el estado de la reserva.
     * @param string $codigoQR Código QR del ticket
     * @param array<int, array<string, mixed>> $reservas Array de reservas
     * @return bool True si el ticket es válido
     */
    public function validarEntrada(string $codigoQR, array $reservas): bool
    {
        foreach ($reservas as $reserva) {
            foreach ($reserva['tickets'] ?? [] as $ticket) {
                if ($ticket['codigoQR'] === $codigoQR && $reserva['estado'] === 'confirmada') {
                    $this->log("Entrada validada — QR: $codigoQR");
                    return true;
                }
            }
        }
        $this->logWarning("QR inválido: $codigoQR");
        return false;
    }

    /**
     * Polimorfismo: el cajero tiene una descripción de rol diferente a cliente y admin.
     */
    public function obtenerDescripcionRol(): string
    {
        return 'Cajero del Multicine — gestiona ventas presenciales y disponibilidad.';
    }
}
