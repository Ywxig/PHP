<?php

declare(strict_types=1);

/**
 * Применение SQL-миграций.
 *
 * Собственная реализация: файлы migrations/*.sql применяются по порядку,
 * учёт выполненных миграций ведётся в таблице schema_migrations.
 *
 * Запуск: php bin/migrate.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/../config.php';

/**
 * Разбивает SQL-файл на отдельные инструкции.
 *
 * @param string $sql Содержимое миграции.
 * @return string[] Непустые SQL-инструкции.
 */
function split_sql_statements(string $sql): array
{
    // Удаляем однострочные комментарии, затем делим по точке с запятой
    // в конце строки (в данных проекта таких строк нет).
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $parts = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    return array_values(array_filter(
        array_map('trim', $parts),
        static fn (string $statement): bool => $statement !== ''
    ));
}

$db = new Database($config['db']);
$pdo = $db->pdo();

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        name       TEXT PRIMARY KEY,
        applied_at TEXT NOT NULL
    )'
);

$applied = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$applied = array_map('strval', $applied);

$files = glob($config['migrations'] . '/*.sql') ?: [];
sort($files);

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        echo "skip   {$name}\n";
        continue;
    }

    $statements = split_sql_statements((string) file_get_contents($file));
    $db->transaction(static function (PDO $pdo) use ($statements, $name): void {
        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }
        $stmt = $pdo->prepare('INSERT INTO schema_migrations (name, applied_at) VALUES (:name, :applied_at)');
        $stmt->execute(['name' => $name, 'applied_at' => date('Y-m-d H:i:s')]);
    });

    echo "apply  {$name}\n";
    $count++;
}

echo $count === 0 ? "Все миграции уже применены.\n" : "Применено миграций: {$count}.\n";
