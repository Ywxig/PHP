<?php

declare(strict_types=1);

/**
 * Экранирует строку для безопасного вывода в HTML (защита от XSS).
 *
 * @param string $s Исходная строка.
 * @return string Экранированная строка.
 */
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Выполняет перенаправление и завершает скрипт.
 *
 * @param string $url Адрес перенаправления.
 * @return never
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Определяет выбранный шаблонизатор по параметру URL.
 *
 * Допустимы только native и twig; иначе используется значение по умолчанию.
 *
 * @param string $default Шаблонизатор по умолчанию.
 * @return string native|twig
 */
function current_template(string $default): string
{
    $requested = $_GET['template'] ?? '';

    return is_string($requested) && in_array($requested, ['native', 'twig'], true)
        ? $requested
        : (in_array($default, ['native', 'twig'], true) ? $default : 'native');
}

/**
 * Возвращает пустые значения формы создания записи.
 *
 * @return array<string, mixed>
 */
function empty_form_values(): array
{
    return [
        'title' => '',
        'author' => '',
        'entry_date' => date('Y-m-d'),
        'mood' => '',
        'tags' => [],
        'note' => '',
    ];
}

/**
 * Добавляет параметр шаблонизатора к URL.
 *
 * @param string $url      Базовый URL.
 * @param string $template native|twig.
 * @return string
 */
function with_template(string $url, string $template): string
{
    $separator = str_contains($url, '?') ? '&' : '?';

    return $url . $separator . 'template=' . rawurlencode($template);
}
