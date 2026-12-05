<?php

declare(strict_types=1);

namespace App\Twig;

use App\Repository\MoodRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Собственное расширение Twig: фильтр mood_icon.
 *
 * Позволяет в шаблоне написать {{ entry.mood_code|mood_icon }} и получить
 * эмодзи настроения из справочника БД. Иконки загружаются один раз.
 */
final class MoodIconExtension extends AbstractExtension
{
    /** @var array<string, string> Код настроения => эмодзи. */
    private array $icons = [];

    /**
     * @param MoodRepository $moods Репозиторий настроений.
     */
    public function __construct(MoodRepository $moods)
    {
        foreach ($moods->all() as $mood) {
            $this->icons[$mood->code] = $mood->icon;
        }
    }

    /**
     * Регистрирует фильтры расширения.
     *
     * @return TwigFilter[]
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('mood_icon', [$this, 'moodIcon'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * Возвращает эмодзи для кода настроения.
     *
     * @param string|null $code Код настроения.
     * @return string Эмодзи или нейтральный символ.
     */
    public function moodIcon(?string $code): string
    {
        return $this->icons[$code ?? ''] ?? '❔';
    }
}
