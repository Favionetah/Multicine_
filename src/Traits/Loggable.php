<?php
declare(strict_types=1);

namespace App\Traits;

/**
 * Trait Loggable
 * Proporciona funcionalidad de logging reutilizable para cualquier clase del sistema.
 * Registra eventos y errores en un archivo de texto plano.
 */
trait Loggable
{
    /** @var string Ruta del archivo de log */
    private string $logFile = __DIR__ . '/../../logs/app.log';

    /**
     * Registra un mensaje informativo en el log.
     * @param string $mensaje Mensaje a registrar
     * @param string $nivel Nivel del log (INFO, WARNING, ERROR)
     */
    public function log(string $mensaje, string $nivel = 'INFO'): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $clase = get_class($this);
        $entrada = "[$timestamp] [$nivel] [$clase] $mensaje" . PHP_EOL;

        // Crea el directorio de logs si no existe
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir(directory: $dir, recursive: true);
        }

        file_put_contents($this->logFile, $entrada, FILE_APPEND | LOCK_EX);
    }

    /**
     * Registra un error en el log.
     * @param string $mensaje Descripción del error
     * @param \Throwable|null $excepcion Excepción opcional para incluir el stack trace
     */
    public function logError(string $mensaje, ?\Throwable $excepcion = null): void
    {
        $detalle = $excepcion ? " | Exception: " . $excepcion->getMessage() : '';
        $this->log($mensaje . $detalle, 'ERROR');
    }

    /**
     * Registra una advertencia en el log.
     * @param string $mensaje Descripción de la advertencia
     */
    public function logWarning(string $mensaje): void
    {
        $this->log($mensaje, 'WARNING');
    }
}
