<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;
use App\Traits\Validatable;
use App\Exceptions\PeliculaNotFoundException;

/**
 * Clase Pelicula
 * Representa una película en el sistema del Multicine.
 * Almacena toda la información necesaria para la cartelera.
 */
class Pelicula
{
    use Loggable;
    use Validatable;

    public function __construct(
        private int    $idPelicula,
        private string $titulo,
        private string $sinopsis,
        private int    $duracion,
        private string $genero,
        private string $clasificacion,
        private string $idioma,
        private string $imagenPoster
    ) {}

    // ── Getters ────────────────────────────────────────────────────────────
    public function getIdPelicula(): int    { return $this->idPelicula; }
    public function getTitulo(): string     { return $this->titulo; }
    public function getSinopsis(): string   { return $this->sinopsis; }
    public function getDuracion(): int      { return $this->duracion; }
    public function getGenero(): string     { return $this->genero; }
    public function getClasificacion(): string { return $this->clasificacion; }
    public function getIdioma(): string     { return $this->idioma; }
    public function getImagenPoster(): string { return $this->imagenPoster; }

    /**
     * Retorna un array con la información básica de la película para mostrar al cliente.
     * @return array<string, mixed>
     */
    public function verInfo(): array
    {
        return [
            'idPelicula'   => $this->idPelicula,
            'titulo'       => $this->titulo,
            'sinopsis'     => $this->sinopsis,
            'duracion'     => $this->duracion . ' min',
            'genero'       => $this->genero,
            'clasificacion'=> $this->clasificacion,
            'idioma'       => $this->idioma,
            'imagenPoster' => $this->imagenPoster,
        ];
    }

    /**
     * Actualiza los datos de la película con los valores proporcionados.
     * @param array<string, mixed> $datos Nuevos datos de la película
     */
    public function actualizarInfo(array $datos): void
    {
        try {
            if (isset($datos['titulo']))       { $this->validarNoVacio($datos['titulo'], 'titulo');    $this->titulo = $datos['titulo']; }
            if (isset($datos['sinopsis']))     { $this->sinopsis = $datos['sinopsis']; }
            if (isset($datos['duracion']))     { $this->validarPositivo($datos['duracion'], 'duracion'); $this->duracion = (int)$datos['duracion']; }
            if (isset($datos['genero']))       { $this->genero = $datos['genero']; }
            if (isset($datos['clasificacion'])){ $this->clasificacion = $datos['clasificacion']; }
            if (isset($datos['idioma']))       { $this->idioma = $datos['idioma']; }
            if (isset($datos['imagenPoster'])) { $this->imagenPoster = $datos['imagenPoster']; }
            $this->log("Película actualizada: {$this->idPelicula}");
        } catch (\Exception $e) {
            $this->logError("Error actualizando película {$this->idPelicula}", $e);
            throw $e;
        }
    }

    /**
     * Convierte la película a array asociativo para almacenar en datos.
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'idPelicula'   => $this->idPelicula,
            'titulo'       => $this->titulo,
            'sinopsis'     => $this->sinopsis,
            'duracion'     => $this->duracion,
            'genero'       => $this->genero,
            'clasificacion'=> $this->clasificacion,
            'idioma'       => $this->idioma,
            'imagenPoster' => $this->imagenPoster,
        ];
    }
}
