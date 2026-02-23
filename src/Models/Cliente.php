<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Clase Cliente
 * Representa a un cliente del Multicine que puede ver la cartelera y hacer reservas.
 * Hereda de Usuario e implementa las funcionalidades específicas del cliente.
 */
class Cliente extends Usuario
{
    /**
     * @param string $CI Cédula de identidad
     * @param string $nombre Nombre completo
     * @param string $correo Correo electrónico
     * @param string $contrasena Contraseña hasheada
     * @param string $metodoPago Método de pago preferido (efectivo, tarjeta, etc.)
     */
    public function __construct(
        string $CI,
        string $nombre,
        string $correo,
        string $contrasena,
        private string $metodoPago = 'efectivo'
    ) {
        parent::__construct($CI, $nombre, $correo, $contrasena, 'cliente');
    }

    public function getMetodoPago(): string { return $this->metodoPago; }
    public function setMetodoPago(string $metodo): void { $this->metodoPago = $metodo; }

    /**
     * Registra un nuevo cliente en el array global de usuarios.
     * Valida los datos y hashea la contraseña antes de guardar.
     * @param array<string, mixed> $datos Datos del cliente a registrar
     * @param array<string, mixed[]> &$usuarios Array global de usuarios (pasado por referencia)
     * @return bool True si el registro fue exitoso
     */
    public function registarse(array $datos, array &$usuarios): bool
    {
        try {
            $this->validarNoVacio($datos['nombre'] ?? '', 'nombre');
            $this->validarCorreo($datos['correo'] ?? '');
            $this->validarCI($datos['CI'] ?? '');

            // Verificar que el CI no esté ya registrado
            if (isset($usuarios[$datos['CI']])) {
                throw new \RuntimeException("El CI {$datos['CI']} ya está registrado.");
            }

            $hash = password_hash($datos['contrasena'], PASSWORD_BCRYPT);
            $usuarios[$datos['CI']] = [
                'CI'         => $datos['CI'],
                'nombre'     => $datos['nombre'],
                'correo'     => $datos['correo'],
                'contrasena' => $hash,
                'rol'        => 'cliente',
                'metodoPago' => $datos['metodoPago'] ?? 'efectivo',
            ];
            $this->log("Nuevo cliente registrado: {$datos['CI']}");
            return true;
        } catch (\Exception $e) {
            $this->logError("Error al registrar cliente", $e);
            return false;
        }
    }

    /**
     * Obtiene el historial de reservas del cliente filtrado por su CI.
     * Usa arrow function para filtrar el array de reservas.
     * @param array<int, array<string, mixed>> $reservas Array global de reservas
     * @return array<int, array<string, mixed>> Reservas que pertenecen a este cliente
     */
    public function verHistorialReservas(array $reservas): array
    {
        // Arrow function para filtrar reservas por CI del cliente
        return array_filter($reservas, fn($r) => $r['CICliente'] === $this->CI);
    }

    /**
     * Polimorfismo: el cliente tiene un rol descriptivo diferente a Cajero y Administrador.
     */
    public function obtenerDescripcionRol(): string
    {
        return 'Cliente del Multicine — puede ver cartelera y hacer reservas.';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_merge(parent::toArray(), ['metodoPago' => $this->metodoPago]);
    }
}
