<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Модель записи дневника (таблица entries).
 */
final class Entry
{
    /**
     * @param int|null  $id         Идентификатор (null для новой записи).
     * @param int       $moodId     Идентификатор настроения.
     * @param string    $title      Заголовок.
     * @param string    $author     Автор.
     * @param string    $entryDate  Дата записи (Y-m-d).
     * @param string    $note       Текст заметки.
     * @param string    $createdAt  Дата и время создания.
     * @param string    $moodCode   Код настроения.
     * @param string    $moodLabel  Подпись настроения.
     * @param string    $moodIcon   Эмодзи настроения.
     * @param Tag[]     $tags       Связанные теги.
     */
    public function __construct(
        public readonly ?int $id,
        public readonly int $moodId,
        public readonly string $title,
        public readonly string $author,
        public readonly string $entryDate,
        public readonly string $note,
        public readonly string $createdAt,
        public readonly string $moodCode = '',
        public readonly string $moodLabel = '',
        public readonly string $moodIcon = '',
        public readonly array $tags = []
    ) {
    }

    /**
     * Создаёт модель из объединённой строки entries + moods.
     *
     * @param array<string, mixed> $row Строка результата запроса.
     * @return self
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['mood_id'],
            (string) $row['title'],
            (string) $row['author'],
            (string) $row['entry_date'],
            (string) $row['note'],
            (string) $row['created_at'],
            (string) ($row['mood_code'] ?? ''),
            (string) ($row['mood_label'] ?? ''),
            (string) ($row['mood_icon'] ?? '')
        );
    }

    /**
     * Возвращает копию модели с прикреплёнными тегами.
     *
     * @param Tag[] $tags Теги записи.
     * @return self
     */
    public function withTags(array $tags): self
    {
        return new self(
            $this->id,
            $this->moodId,
            $this->title,
            $this->author,
            $this->entryDate,
            $this->note,
            $this->createdAt,
            $this->moodCode,
            $this->moodLabel,
            $this->moodIcon,
            $tags
        );
    }

    /**
     * Преобразует модель в массив для слоя представления.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'mood_id' => $this->moodId,
            'title' => $this->title,
            'author' => $this->author,
            'entry_date' => $this->entryDate,
            'note' => $this->note,
            'created_at' => $this->createdAt,
            'mood_code' => $this->moodCode,
            'mood_label' => $this->moodLabel,
            'mood_icon' => $this->moodIcon,
            'tags' => array_map(static fn (Tag $tag): array => $tag->toArray(), $this->tags),
        ];
    }

    /**
     * Преобразует модель в массив значений формы редактирования.
     *
     * @return array<string, mixed>
     */
    public function toFormArray(): array
    {
        return [
            'title' => $this->title,
            'author' => $this->author,
            'entry_date' => $this->entryDate,
            'mood' => $this->moodCode,
            'tags' => array_map(static fn (Tag $tag): string => $tag->code, $this->tags),
            'note' => $this->note,
        ];
    }
}
