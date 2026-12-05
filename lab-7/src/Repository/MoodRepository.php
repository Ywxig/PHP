<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Mood;
use PDO;

/**
 * Репозиторий справочника настроений.
 */
final class MoodRepository
{
    /**
     * @param Database $db Подключение к БД.
     */
    public function __construct(private Database $db)
    {
    }

    /**
     * Возвращает все настроения, упорядоченные по идентификатору.
     *
     * @return Mood[]
     */
    public function all(): array
    {
        $stmt = $this->db->pdo()->query('SELECT id, code, label, icon FROM moods ORDER BY id');
        return array_map(
            static fn (array $row): Mood => Mood::fromRow($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Находит настроение по коду.
     *
     * @param string $code Машинный код.
     * @return Mood|null
     */
    public function findByCode(string $code): ?Mood
    {
        $stmt = $this->db->pdo()->prepare('SELECT id, code, label, icon FROM moods WHERE code = :code');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : Mood::fromRow($row);
    }

    /**
     * Возвращает список допустимых кодов настроений.
     *
     * @return string[]
     */
    public function codes(): array
    {
        return array_map(static fn (Mood $mood): string => $mood->code, $this->all());
    }
}
