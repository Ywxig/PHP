<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Tag;
use PDO;

/**
 * Репозиторий справочника тегов.
 */
final class TagRepository
{
    /**
     * @param Database $db Подключение к БД.
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Возвращает все теги, упорядоченные по идентификатору.
     *
     * @return Tag[]
     */
    public function all(): array
    {
        $stmt = $this->db->pdo()->query('SELECT id, code, label FROM tags ORDER BY id');
        return array_map(
            static fn (array $row): Tag => Tag::fromRow($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Возвращает список допустимых кодов тегов.
     *
     * @return string[]
     */
    public function codes(): array
    {
        return array_map(static fn (Tag $tag): string => $tag->code, $this->all());
    }

    /**
     * Находит идентификаторы тегов по их кодам.
     *
     * Неизвестные коды игнорируются.
     *
     * @param string[] $codes Коды тегов.
     * @return int[]
     */
    public function idsByCodes(array $codes): array
    {
        $codes = array_values(array_unique(array_filter($codes, 'is_string')));
        if ($codes === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($codes), '?'));
        $stmt = $this->db->pdo()->prepare(
            sprintf('SELECT id FROM tags WHERE code IN (%s) ORDER BY id', $placeholders)
        );
        $stmt->execute($codes);

        return array_map(static fn (array $row): int => (int) $row['id'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
