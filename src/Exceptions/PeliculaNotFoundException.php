<?php
declare(strict_types=1);

namespace App\Exceptions;

/**
 * PeliculaNotFoundException
 * Se lanza cuando se busca una película que no existe en el array de datos.
 */
class PeliculaNotFoundException extends \RuntimeException
{
    /**
     * @param int|string $idPelicula ID de la película no encontrada
     */
    public function __construct(int|string $idPelicula)
    {
        parent::__construct("No se encontró la película con ID: $idPelicula", 404);
    }
}
