<?php
declare(strict_types=1);

namespace App\Interfaces;

/**
 * Interface Reservable
 * Define el contrato para crear y gestionar reservas en el sistema.
 * Implementada por servicios que manejan el flujo de reservas de asientos.
 */
interface Reservable
{
    /**
     * Crea una nueva reserva para una función con asientos seleccionados.
     * @param string $ciCliente CI del cliente
     * @param int $idFuncion ID de la función
     * @param array<int> $idsAsientos IDs de asientos seleccionados
     * @return int ID de la reserva creada
     */
    public function crearReserva(string $ciCliente, int $idFuncion, array $idsAsientos): int;

    /**
     * Confirma el pago de una reserva existente.
     * @param int $idReserva ID de la reserva
     * @param string $metodoPago Método de pago utilizado
     * @return bool True si el pago fue confirmado
     */
    public function confirmarPago(int $idReserva, string $metodoPago): bool;

    /**
     * Cancela una reserva por su ID.
     * @param int $idReserva ID de la reserva a cancelar
     * @return bool True si la cancelación fue exitosa
     */
    public function cancelarReserva(int $idReserva): bool;
}
