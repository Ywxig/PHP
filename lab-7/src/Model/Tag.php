<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Модель тега (справочник tags).
 */
final class Tag
{
    /**
     * @param int    $id    Идентификатор.
     * @param string $code  Машинный код (work, study, ...).
     * @param string $label Человекочитаемая подпись.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $label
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
            (string) $row['label']
        );
    }

    /**
     * Преобразует модель в массив для представления.
     *
     * @return array{id: int, code: string, label: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'label' => $this->label,
        ];
    }
}
