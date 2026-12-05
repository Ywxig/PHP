<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Entry;
use App\Model\Tag;
use InvalidArgumentException;
use PDO;

/**
 * Репозиторий записей дневника.
 *
 * Все SQL-запросы выполняются через подготовленные выражения.
 */
final class EntryRepository
{
    /**
     * @param Database       $db       Подключение к БД.
     * @param MoodRepository $moods    Справочник настроений.
     * @param TagRepository  $tags     Справочник тегов.
     * @param array<string, string> $sortable Белый список сортировки (поле => SQL-выражение).
     */
    public function __construct(
        private Database $db,
        private MoodRepository $moods,
        private TagRepository $tags,
        private array $sortable
    ) {
    }

    /**
     * Возвращает записи с настроением и тегами.
     *
     * @param string $sort   Поле сортировки (проверяется по белому списку).
     * @param string $dir    Направление: asc|desc.
     * @param string $search Поисковая строка (пустая — без фильтра).
     * @return Entry[]
     */
    public function findAll(string $sort = 'created_at', string $dir = 'desc', string $search = ''): array
    {
        $orderBy = $this->sortable[$sort] ?? $this->sortable['created_at'];
        $direction = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';

        $sql = 'SELECT e.id, e.mood_id, e.title, e.author, e.entry_date, e.note, e.created_at,
                       m.code AS mood_code, m.label AS mood_label, m.icon AS mood_icon
                FROM entries e
                JOIN moods m ON m.id = e.mood_id';

        $params = [];
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' WHERE e.title LIKE :q_title OR e.author LIKE :q_author
                        OR e.note LIKE :q_note OR m.label LIKE :q_mood
                        OR EXISTS (
                            SELECT 1 FROM entry_tags et
                            JOIN tags t ON t.id = et.tag_id
                            WHERE et.entry_id = e.id AND t.label LIKE :q_tag
                        )';
            $params = [
                'q_title' => $like,
                'q_author' => $like,
                'q_note' => $like,
                'q_mood' => $like,
                'q_tag' => $like,
            ];
        }

        $sql .= sprintf(' ORDER BY %s %s, e.id %s', $orderBy, $direction, $direction);

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $entries = array_map(static fn (array $row): Entry => Entry::fromRow($row), $rows);

        return $this->attachTags($entries);
    }

    /**
     * Находит запись по идентификатору.
     *
     * @param int $id Идентификатор записи.
     * @return Entry|null
     */
    public function findById(int $id): ?Entry
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT e.id, e.mood_id, e.title, e.author, e.entry_date, e.note, e.created_at,
                    m.code AS mood_code, m.label AS mood_label, m.icon AS mood_icon
             FROM entries e
             JOIN moods m ON m.id = e.mood_id
             WHERE e.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $entry = Entry::fromRow($row);
        [$entry] = $this->attachTags([$entry]);

        return $entry;
    }

    /**
     * Создаёт запись и связанные теги в одной транзакции.
     *
     * @param array<string, mixed> $data Проверенные данные формы.
     * @return int Идентификатор новой записи.
     * @throws InvalidArgumentException Если настроение не найдено.
     */
    public function create(array $data): int
    {
        $mood = $this->moods->findByCode((string) ($data['mood'] ?? ''));
        if ($mood === null) {
            throw new InvalidArgumentException('Неизвестное настроение.');
        }

        $tagIds = $this->tags->idsByCodes($this->normalizeTags($data['tags'] ?? []));

        return $this->db->transaction(function (PDO $pdo) use ($data, $mood, $tagIds): int {
            $stmt = $pdo->prepare(
                'INSERT INTO entries (mood_id, title, author, entry_date, note, created_at)
                 VALUES (:mood_id, :title, :author, :entry_date, :note, :created_at)'
            );
            $stmt->execute([
                'mood_id' => $mood->id,
                'title' => (string) $data['title'],
                'author' => (string) $data['author'],
                'entry_date' => (string) $data['entry_date'],
                'note' => (string) $data['note'],
                'created_at' => (string) ($data['created_at'] ?? date('Y-m-d H:i:s')),
            ]);
            $id = (int) $pdo->lastInsertId();

            $this->replaceTags($pdo, $id, $tagIds);

            return $id;
        });
    }

    /**
     * Обновляет запись и её теги в одной транзакции.
     *
     * @param int                  $id   Идентификатор записи.
     * @param array<string, mixed> $data Проверенные данные формы.
     * @return void
     * @throws InvalidArgumentException Если настроение не найдено.
     */
    public function update(int $id, array $data): void
    {
        $mood = $this->moods->findByCode((string) ($data['mood'] ?? ''));
        if ($mood === null) {
            throw new InvalidArgumentException('Неизвестное настроение.');
        }

        $tagIds = $this->tags->idsByCodes($this->normalizeTags($data['tags'] ?? []));

        $this->db->transaction(function (PDO $pdo) use ($id, $data, $mood, $tagIds): void {
            $stmt = $pdo->prepare(
                'UPDATE entries
                 SET mood_id = :mood_id, title = :title, author = :author,
                     entry_date = :entry_date, note = :note
                 WHERE id = :id'
            );
            $stmt->execute([
                'mood_id' => $mood->id,
                'title' => (string) $data['title'],
                'author' => (string) $data['author'],
                'entry_date' => (string) $data['entry_date'],
                'note' => (string) $data['note'],
                'id' => $id,
            ]);

            $pdo->prepare('DELETE FROM entry_tags WHERE entry_id = :id')->execute(['id' => $id]);
            $this->replaceTags($pdo, $id, $tagIds);
        });
    }

    /**
     * Удаляет запись. Связи entry_tags удаляются каскадно.
     *
     * @param int $id Идентификатор записи.
     * @return void
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->pdo()->prepare('DELETE FROM entries WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Возвращает количество записей.
     *
     * @return int
     */
    public function count(): int
    {
        return (int) $this->db->pdo()->query('SELECT COUNT(*) FROM entries')->fetchColumn();
    }

    /**
     * Прикрепляет теги к списку записей одним запросом.
     *
     * @param Entry[] $entries Записи.
     * @return Entry[]
     */
    private function attachTags(array $entries): array
    {
        if ($entries === []) {
            return [];
        }

        $ids = array_values(array_filter(
            array_map(static fn (Entry $entry): ?int => $entry->id, $entries),
            static fn (?int $id): bool => $id !== null
        ));
        if ($ids === []) {
            return $entries;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $this->db->pdo()->prepare(
            sprintf(
                'SELECT et.entry_id, t.id, t.code, t.label
                 FROM entry_tags et
                 JOIN tags t ON t.id = et.tag_id
                 WHERE et.entry_id IN (%s)
                 ORDER BY t.id',
                $placeholders
            )
        );
        $stmt->execute($ids);

        /** @var array<int, Tag[]> $byEntry */
        $byEntry = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byEntry[(int) $row['entry_id']][] = Tag::fromRow($row);
        }

        return array_map(
            static fn (Entry $entry): Entry => $entry->withTags($byEntry[$entry->id ?? 0] ?? []),
            $entries
        );
    }

    /**
     * Вставляет связи записи с тегами.
     *
     * @param PDO   $pdo    Соединение внутри транзакции.
     * @param int   $entryId Идентификатор записи.
     * @param int[] $tagIds Идентификаторы тегов.
     * @return void
     */
    private function replaceTags(PDO $pdo, int $entryId, array $tagIds): void
    {
        if ($tagIds === []) {
            return;
        }
        $stmt = $pdo->prepare('INSERT INTO entry_tags (entry_id, tag_id) VALUES (:entry_id, :tag_id)');
        foreach ($tagIds as $tagId) {
            $stmt->execute(['entry_id' => $entryId, 'tag_id' => $tagId]);
        }
    }

    /**
     * Нормализует массив тегов из формы.
     *
     * @param mixed $tags Значение поля tags.
     * @return string[]
     */
    private function normalizeTags(mixed $tags): array
    {
        if (!is_array($tags)) {
            return [];
        }

        return array_values(array_filter($tags, 'is_string'));
    }
}
