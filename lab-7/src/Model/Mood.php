<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Модель настроения (справочник moods).
 */
final class Mood
{
    /**
     * @param int    $id    Идентификатор.
     * @param string $code  Машинный код (great, ok, bad).
     * @param string $label Человекочитаемая подпись.
     * @param string $icon  Эмодзи для вывода.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $label,
        public readonly string $icon
    ) {
    }

    /**
     * Создаёт модель из строки результата запроса.
     *
     * @param array<string, mixed> $row Строка БД.
     * @return self
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['code'],
            (string) $row['label'],
            (string) ($row['icon'] ?? '')
        );
    }

    /**
     * Преобразует модель в массив для представления.
     *
     * @return array{id: int, code: string, label: string, icon: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'label' => $this->label,
            'icon' => $this->icon,
        ];
    }
}
