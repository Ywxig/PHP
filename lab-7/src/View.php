<?php

declare(strict_types=1);

namespace App;

use RuntimeException;
use Twig\Environment;

/**
 * Слой представления: рендеринг нативных PHP-шаблонов и шаблонов Twig.
 *
 * Контроллеры передают сюда готовые данные; шаблоны не обращаются к БД
 * и не обрабатывают суперглобальные массивы.
 */
final class View
{
    /**
     * @param string      $basePath Каталог с шаблонами.
     * @param Environment $twig     Настроенное окружение Twig.
     */
    public function __construct(
        private string $basePath,
        private Environment $twig
    ) {
    }

    /**
     * Рендерит шаблон.
     *
     * Имя вида "native/list" рендерится нативным PHP с общим макетом,
     * имя вида "twig/list" — шаблонизатором Twig (файл twig/list.twig).
     *
     * @param string               $name Имя шаблона.
     * @param array<string, mixed> $data Переменные представления.
     * @return string HTML-код страницы.
     * @throws RuntimeException Если шаблон не найден.
     */
    public function render(string $name, array $data): string
    {
        if (str_starts_with($name, 'twig/')) {
            return $this->twig->render($name . '.twig', $data);
        }

        $content = $this->capture($this->basePath . '/' . $name . '.php', $data);

        return $this->capture(
            $this->basePath . '/native/layout.php',
            $data + ['content' => $content]
        );
    }

    /**
     * Подключает PHP-шаблон и возвращает результат как строку.
     *
     * @param string               $file Путь к файлу шаблона.
     * @param array<string, mixed> $data Переменные шаблона.
     * @return string
     * @throws RuntimeException Если файл не найден.
     */
    private function capture(string $file, array $data): string
    {
        if (!is_file($file)) {
            throw new RuntimeException('Шаблон не найден: ' . $file);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
