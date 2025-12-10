<?php

declare(strict_types=1);

final class Database
{
    private static ?\PDO $connection = null;

    /**
     * Returns a singleton PDO connection based on the project configuration.
     *
     * @throws \RuntimeException when the database connection fails.
     */
    public static function connection(): \PDO
    {
        if (self::$connection instanceof \PDO) {
            return self::$connection;
        }

        $configPath = __DIR__ . '/config.local.php';
        if (!is_file($configPath)) {
            $configPath = __DIR__ . '/config.php';
        }

        /** @var array<string, mixed> $config */
        $config = require $configPath;

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $pdo = new \PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (\PDOException $exception) {
            throw new \RuntimeException('Unable to connect to the database: ' . $exception->getMessage(), 0, $exception);
        }

        self::$connection = $pdo;

        return self::$connection;
    }
}

