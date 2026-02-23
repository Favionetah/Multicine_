<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Loggable;
use App\Traits\Validatable;

/**
 * Clase abstracta Usuario
 * Clase base de la jerarquía de usuarios del sistema Multicine.
 * No puede ser instanciada directamente; debe ser extendida por Cliente o Empleado.
 */
abstract class Usuario
{
    use Loggable;
    use Validatable;

    /**
     * Constructor con Promoted Constructor Properties (PHP 8.0+).
     * @param string $CI Cédula de identidad del usuario
     * @param string $nombre Nombre completo
     * @param string $correo Correo electrónico
     * @param string $contrasena Contraseña (se almacena como hash)
     * @param string $rol Rol del usuario en el sistema
     */
    public function __construct(
        protected string $CI,
        protected string $nombre,
        protected string $correo,
        protected string $contrasena,
        protected string $rol
    ) {}

    // ── Getters ────────────────────────────────────────────────────────────

    public function getCI(): string       { return $this->CI; }
    public function getNombre(): string   { return $this->nombre; }
    public function getCorreo(): string   { return $this->correo; }
    public function getRol(): string      { return $this->rol; }

    // ── Métodos de autenticación ────────────────────────────────────────────

    /**
     * Autentica al usuario iniciando sesión en el sistema.
     * Los datos de sesión se almacenan en $_SESSION.
     * Polimorfismo: cada subclase puede sobrescribir para agreagar datos propios.
     * @param string $correo Correo ingresado
     * @param string $contrasena Contraseña ingresada (texto plano, comparada con hash)
     * @return bool True si la autenticación fue exitosa
     */
    public function login(string $correo, string $contrasena): bool
    {
        if ($this->correo === $correo && password_verify($contrasena, $this->contrasena)) {
            $_SESSION['usuario_ci']     = $this->CI;
            $_SESSION['usuario_nombre'] = $this->nombre;
            $_SESSION['usuario_rol']    = $this->rol;
            $this->log("Login exitoso para usuario: {$this->CI}");
            return true;
        }
        $this->logWarning("Intento de login fallido para correo: $correo");
        return false;
    }

    /**
     * Cierra la sesión del usuario eliminando los datos de $_SESSION.
     */
    public function logout(): void
    {
        $this->log("Logout del usuario: {$this->CI}");
        session_unset();
        session_destroy();
    }

    /**
     * Actualiza los datos del perfil del usuario en el array de sesión.
     * @param string $nuevoNombre Nuevo nombre del usuario
     * @param string $nuevoCorreo Nuevo correo electrónico
     */
    public function gestionarPerfil(string $nuevoNombre, string $nuevoCorreo): void
    {
        $this->validarNoVacio($nuevoNombre, 'nombre');
        $this->validarCorreo($nuevoCorreo);
        $this->nombre = $nuevoNombre;
        $this->correo = $nuevoCorreo;
        $this->log("Perfil actualizado para usuario: {$this->CI}");
    }

    /**
     * Convierte el usuario a array asociativo para almacenar en sesión/datos.
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'CI'        => $this->CI,
            'nombre'    => $this->nombre,
            'correo'    => $this->correo,
            'contrasena'=> $this->contrasena,
            'rol'       => $this->rol,
        ];
    }

    /**
     * Método abstracto: cada subclase define su descripción de rol.
     */
    abstract public function obtenerDescripcionRol(): string;
}
