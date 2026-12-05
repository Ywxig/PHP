<?php

declare(strict_types=1);

/**
 * Процедурные CRUD-функции — обёртки над EntryRepository.
 *
 * Файл демонстрирует обязательный интерфейс работы с данными из задания.
 * Приложение использует ООП-слой (репозитории), а эти функции оставлены
 * для совместимости и могут вызываться из простых скриптов.
 *
 * Перед использованием должен быть подключён Composer-автозагрузчик.
 */

use App\Database;
use App\Repository\EntryRepository;
use App\Repository\MoodRepository;
use App\Repository\TagRepository;

/**
 * Лениво создаёт репозиторий записей на основе config.php.
 *
 * @return EntryRepository
 */
function record_repository(): EntryRepository
{
    /** @var EntryRepository|null $repository */
    static $repository = null;

    if ($repository === null) {
        /** @var array<string, mixed> $config */
        $config = require __DIR__ . '/../config.php';
        $db = new Database($config['db']);
        $repository = new EntryRepository(
            $db,
            new MoodRepository($db),
            new TagRepository($db),
            $config['sortable']
        );
    }

    return $repository;
}

/**
 * Добавляет новую запись.
 *
 * @param array<string, mixed> $data Поля: title, author, entry_date, mood, tags, note.
 * @return int Идентификатор созданной записи.
 */
function createRecord(array $data): int
{
    return record_repository()->create($data);
}

/**
 * Возвращает все записи в виде массивов.
 *
 * @param string $sort Поле сортировки.
 * @param string $dir  Направление: asc|desc.
 * @return array<int, array<string, mixed>>
 */
function getAllRecords(string $sort = 'created_at', string $dir = 'desc'): array
{
    return array_map(
        static fn ($entry): array => $entry->toArray(),
        record_repository()->findAll($sort, $dir)
    );
}

/**
 * Возвращает одну запись по идентификатору.
 *
 * @param int $id Идентификатор.
 * @return array<string, mixed>|null
 */
function getRecordById(int $id): ?array
{
    return record_repository()->findById($id)?->toArray();
}

/**
 * Обновляет существующую запись.
 *
 * @param int                  $id   Идентификатор.
 * @param array<string, mixed> $data Новые поля.
 * @return void
 */
function updateRecord(int $id, array $data): void
{
    record_repository()->update($id, $data);
}

/**
 * Удаляет запись по идентификатору.
 *
 * @param int $id Идентификатор.
 * @return void
 */
function deleteRecord(int $id): void
{
    record_repository()->delete($id);
}

/**
 * Ищет записи по ключевым словам.
 *
 * @param string $query Поисковая строка.
 * @return array<int, array<string, mixed>>
 */
function searchRecords(string $query): array
{
    return array_map(
        static fn ($entry): array => $entry->toArray(),
        record_repository()->findAll('created_at', 'desc', $query)
    );
}
