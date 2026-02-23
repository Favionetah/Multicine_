<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Clase Empleado (abstracta)
 * Representa a un empleado del Multicine.
 * Hereda de Usuario y es base de Cajero y Administrador.
 */
abstract class Empleado extends Usuario
{
    /**
     * @param string $CI Cédula de identidad
     * @param string $nombre Nombre completo
     * @param string $correo Correo electrónico
     * @param string $contrasena Contraseña hasheada
     * @param string $rol Rol específico del empleado
     * @param string $codigoEmpleado Código único del empleado
     * @param string $turno Turno de trabajo (mañana, tarde, noche)
     * @param string $sucursal Sucursal donde trabaja
     */
    public function __construct(
        string $CI,
        string $nombre,
        string $correo,
        string $contrasena,
        string $rol,
        protected string $codigoEmpleado,
        protected string $turno,
        protected string $sucursal
    ) {
        parent::__construct($CI, $nombre, $correo, $contrasena, $rol);
    }

    public function getCodigoEmpleado(): string { return $this->codigoEmpleado; }
    public function getTurno(): string           { return $this->turno; }
    public function getSucursal(): string        { return $this->sucursal; }

    /**
     * Registra la entrada al turno del empleado en el log del sistema.
     */
    public function marcarEntrada(): void
    {
        $hora = date('Y-m-d H:i:s');
        $this->log("Entrada registrada — Empleado: {$this->CI} | Turno: {$this->turno} | Hora: $hora");
        $_SESSION['entrada_' . $this->CI] = $hora;
    }

    /**
     * Registra la salida del turno del empleado en el log del sistema.
     */
    public function marcarSalida(): void
    {
        $hora = date('Y-m-d H:i:s');
        $this->log("Salida registrada — Empleado: {$this->CI} | Turno: {$this->turno} | Hora: $hora");
        unset($_SESSION['entrada_' . $this->CI]);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'codigoEmpleado' => $this->codigoEmpleado,
            'turno'          => $this->turno,
            'sucursal'       => $this->sucursal,
        ]);
    }
}
