<?php
declare(strict_types=1);

namespace App\Traits;

/**
 * Trait Validatable
 * Proporciona métodos de validación reutilizables para cualquier clase del sistema.
 * Valida datos de entrada comunes como CI, correo, strings y números.
 */
trait Validatable
{
    /**
     * Valida que un string no esté vacío.
     * @param string $valor Valor a validar
     * @param string $campo Nombre del campo (para mensajes de error)
     * @throws \InvalidArgumentException Si el valor está vacío
     */
    protected function validarNoVacio(string $valor, string $campo): void
    {
        if (trim($valor) === '') {
            throw new \InvalidArgumentException("El campo '$campo' no puede estar vacío.");
        }
    }

    /**
     * Valida el formato de un correo electrónico.
     * @param string $correo Correo a validar
     * @throws \InvalidArgumentException Si el correo no tiene formato válido
     */
    protected function validarCorreo(string $correo): void
    {
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("El correo '$correo' no es válido.");
        }
    }

    /**
     * Valida que un número sea positivo.
     * @param int|float $numero Número a validar
     * @param string $campo Nombre del campo
     * @throws \InvalidArgumentException Si el número no es positivo
     */
    protected function validarPositivo(int|float $numero, string $campo): void
    {
        if ($numero <= 0) {
            throw new \InvalidArgumentException("El campo '$campo' debe ser un número positivo.");
        }
    }

    /**
     * Valida que un CI (cédula de identidad) tenga formato válido (5-10 dígitos).
     * @param string $ci CI a validar
     * @throws \InvalidArgumentException Si el CI no tiene el formato correcto
     */
    protected function validarCI(string $ci): void
    {
        if (!preg_match('/^\d{5,10}$/', $ci)) {
            throw new \InvalidArgumentException("El CI '$ci' no tiene un formato válido (5-10 dígitos).");
        }
    }

    /**
     * Valida que una fecha tenga el formato correcto (YYYY-MM-DD).
     * @param string $fecha Fecha a validar
     * @throws \InvalidArgumentException Si la fecha no es válida
     */
    protected function validarFecha(string $fecha): void
    {
        $d = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$d || $d->format('Y-m-d') !== $fecha) {
            throw new \InvalidArgumentException("La fecha '$fecha' no tiene el formato válido (YYYY-MM-DD).");
        }
    }

    /**
     * Retorna un array de errores de validación para un conjunto de datos.
     * @param array<string, mixed> $datos Datos a validar
     * @param array<string, string> $reglas Reglas: campo => 'requerido|correo|positivo'
     * @return array<string> Lista de errores encontrados
     */
    protected function validar(array $datos, array $reglas): array
    {
        $errores = [];
        foreach ($reglas as $campo => $regla) {
            $valor = $datos[$campo] ?? null;
            $reglasArray = explode('|', $regla);
            foreach ($reglasArray as $r) {
                try {
                    match ($r) {
                        'requerido' => $this->validarNoVacio((string)($valor ?? ''), $campo),
                        'correo'    => $this->validarCorreo((string)($valor ?? '')),
                        'positivo'  => $this->validarPositivo((float)($valor ?? 0), $campo),
                        'ci'        => $this->validarCI((string)($valor ?? '')),
                        'fecha'     => $this->validarFecha((string)($valor ?? '')),
                        default     => null
                    };
                } catch (\InvalidArgumentException $e) {
                    $errores[] = $e->getMessage();
                }
            }
        }
        return $errores;
    }
}
