<?php

namespace Core;

/**
 * AFRITRAVEL Logger
 *
 * PSR-3 inspired file logger.
 * Levels: emergency, alert, critical, error, warning, notice, info, debug
 */
class Logger
{
    public const EMERGENCY = 'EMERGENCY';
    public const ALERT = 'ALERT';
    public const CRITICAL = 'CRITICAL';
    public const ERROR = 'ERROR';
    public const WARNING = 'WARNING';
    public const NOTICE = 'NOTICE';
    public const INFO = 'INFO';
    public const DEBUG = 'DEBUG';

    private static string $logDir = '';

    private static function getLogDir(): string
    {
        if (!self::$logDir) {
            self::$logDir = defined('LOG_PATH') ? LOG_PATH : dirname(__DIR__) . '/storage/logs';
        }
        return self::$logDir;
    }

    // ──────────────────────────────────────────────
    // Public Interface
    // ──────────────────────────────────────────────

    public static function emergency(string $message, array $context = []): void
    {
        self::log(self::EMERGENCY, $message, $context);
    }
    public static function alert(string $message, array $context = []): void
    {
        self::log(self::ALERT, $message, $context);
    }
    public static function critical(string $message, array $context = []): void
    {
        self::log(self::CRITICAL, $message, $context);
    }
    public static function error(string $message, array $context = []): void
    {
        self::log(self::ERROR, $message, $context);
    }
    public static function warning(string $message, array $context = []): void
    {
        self::log(self::WARNING, $message, $context);
    }
    public static function notice(string $message, array $context = []): void
    {
        self::log(self::NOTICE, $message, $context);
    }
    public static function info(string $message, array $context = []): void
    {
        self::log(self::INFO, $message, $context);
    }
    public static function debug(string $message, array $context = []): void
    {
        self::log(self::DEBUG, $message, $context);
    }

    /**
     * Log an exception with full stack trace.
     */
    public static function exception(\Throwable $e, string $level = self::ERROR): void
    {
        self::log($level, $e->getMessage(), [
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
    }

    // ──────────────────────────────────────────────
    // Core Write
    // ──────────────────────────────────────────────

    public static function log(string $level, string $message, array $context = []): void
    {
        $dir = self::getLogDir();

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $date = date('Y-m-d');
        $file = $dir . "/app-{$date}.log";
        $now = date('Y-m-d H:i:s');
        $context = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $line = "[{$now}] [{$level}] {$message}{$context}" . PHP_EOL;

        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    // ──────────────────────────────────────────────
    // Audit Log (DB)
    // ──────────────────────────────────────────────

    /**
     * Write a record to the audit_logs database table.
     */
    public static function audit(
        string $event,
        string $auditableType,
        int $auditableId,
        array $oldValues = [],
        array $newValues = [],
        ?int $userId = null
        ): void
    {
        try {
            $pdo = db();
            $stmt = $pdo->prepare(
                'INSERT INTO audit_logs
                 (user_id, event, auditable_type, auditable_id, old_values, new_values, url, ip_address, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId ?? Auth::id(),
                $event,
                $auditableType,
                $auditableId,
                $oldValues ? json_encode($oldValues) : null,
                $newValues ? json_encode($newValues) : null,
                $_SERVER['REQUEST_URI'] ?? null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
                date('Y-m-d H:i:s'),
            ]);
        }
        catch (\Throwable $e) {
            self::error('Failed to write audit log: ' . $e->getMessage());
        }
    }
}