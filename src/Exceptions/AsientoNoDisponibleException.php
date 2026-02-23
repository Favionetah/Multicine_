<?php
declare(strict_types=1);

namespace App\Exceptions;

/**
 * AsientoNoDisponibleException
 * Se lanza cuando se intenta reservar un asiento que ya está ocupado o no existe.
 */
class AsientoNoDisponibleException extends \RuntimeException
{
    /**
     * @param string $idAsiento ID del asiento no disponible
     * @param string $motivo Descripción del motivo
     */
    public function __construct(
        private readonly string $idAsiento,
        string $motivo = 'El asiento no está disponible'
    ) {
        parent::__construct("Asiento $idAsiento: $motivo", 409);
    }

    /** Retorna el ID del asiento que causó la excepción */
    public function getIdAsiento(): string
    {
        return $this->idAsiento;
    }
}
