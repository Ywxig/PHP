<?php

declare(strict_types=1);

/**
 * Конфигурация приложения «Дневник настроения».
 *
 * Параметры подключения к базе данных можно переопределить переменными
 * окружения: DB_DSN, DB_USER, DB_PASSWORD, APP_TEMPLATE.
 */

$sqliteFile = __DIR__ . '/data/mood.sqlite';

return [
    /** @var array{dsn: string, user: string, password: string, options: array<int, mixed>} */
    'db' => [
        'dsn' => getenv('DB_DSN') ?: 'sqlite:' . $sqliteFile,
        'user' => getenv('DB_USER') ?: '',
        'password' => getenv('DB_PASSWORD') ?: '',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],

    /** Каталог с шаблонами. */
    'templates' => __DIR__ . '/templates',

    /** Каталог с SQL-миграциями. */
    'migrations' => __DIR__ . '/migrations',

    /** Шаблонизатор по умолчанию: native или twig. */
    'default_template' => getenv('APP_TEMPLATE') ?: 'native',

    /**
     * Колонки таблицы записей: ключ поля => заголовок.
     * Порядок ключей задаёт порядок колонок в представлении.
     */
    'columns' => [
        'title' => 'Заголовок',
        'author' => 'Автор',
        'entry_date' => 'Дата',
        'mood' => 'Настроение',
        'tags' => 'Теги',
        'note' => 'Заметка',
        'created_at' => 'Создано',
    ],

    /**
     * Белый список полей сортировки: имя поля из URL => SQL-выражение.
     * Защищает ORDER BY от SQL-инъекции.
     */
    'sortable' => [
        'title' => 'e.title',
        'author' => 'e.author',
        'entry_date' => 'e.entry_date',
        'mood' => 'm.label',
        'created_at' => 'e.created_at',
    ],
];
