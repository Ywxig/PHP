<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Инкапсулирует подключение к базе данных через PDO.
 *
 * Класс создаёт PDO-соединение по конфигурации, настраивает режим ошибок
 * и предоставляет удобную обёртку для транзакций.
 */
final class Database
{
    /** @var PDO Активное соединение с базой данных. */
    private PDO $pdo;

    /**
     * @param array{
     *     dsn: string,
     *     user?: string,
     *     password?: string,
     *     options?: array<int, mixed>
     * } $config Параметры подключения.
     *
     * @throws RuntimeException Если соединение установить не удалось.
     */
    public function __construct(array $config)
    {
        $dsn = $config['dsn'];

        // Для файловой SQLite заранее создаём каталог с файлом БД.
        if (str_starts_with($dsn, 'sqlite:')) {
            $path = substr($dsn, strlen('sqlite:'));
            if ($path !== ':memory:') {
                $dir = dirname($path);
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new RuntimeException(sprintf('Не удалось создать каталог БД: %s', $dir));
                }
            }
        }

        try {
            $this->pdo = new PDO(
                $dsn,
                $config['user'] ?? '',
                $config['password'] ?? '',
                $config['options'] ?? []
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Не удалось подключиться к базе данных: ' . $e->getMessage(), 0, $e);
        }

        // Внешние ключи в SQLite включаются отдельно для каждого соединения.
        if (str_starts_with($dsn, 'sqlite:')) {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    /**
     * Возвращает активное PDO-соединение.
     *
     * @return PDO
     */
    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Выполняет callback внутри транзакции.
     *
     * При исключении изменения откатываются, исключение пробрасывается дальше.
     *
     * @template T
     * @param callable(PDO): T $callback Действия, выполняемые атомарно.
     * @return T Результат callback.
     * @throws Throwable Если callback выбросил исключение.
     */
    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback($this->pdo);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
