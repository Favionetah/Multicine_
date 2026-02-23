<?php
declare(strict_types=1);

namespace App\Interfaces;

/**
 * Interface Gestionable
 * Define las operaciones básicas de gestión (CRUD) para entidades del sistema.
 * Implementada por servicios y controladores que manejan colecciones de datos.
 */
interface Gestionable
{
    /**
     * Crea un nuevo registro en la colección.
     * @param array<string, mixed> $datos Datos del nuevo registro
     * @return bool True si se creó correctamente
     */
    public function crear(array $datos): bool;

    /**
     * Actualiza un registro existente.
     * @param int|string $id Identificador del registro
     * @param array<string, mixed> $datos Nuevos datos
     * @return bool True si se actualizó correctamente
     */
    public function actualizar(int|string $id, array $datos): bool;

    /**
     * Elimina un registro de la colección.
     * @param int|string $id Identificador del registro
     * @return bool True si se eliminó correctamente
     */
    public function eliminar(int|string $id): bool;

    /**
     * Obtiene todos los registros de la colección.
     * @return array<int|string, mixed>
     */
    public function obtenerTodos(): array;
}
