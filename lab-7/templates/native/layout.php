<?php
/**
 * Общий макет страницы (нативные PHP-шаблоны).
 *
 * @var string $title   Заголовок страницы.
 * @var string $template Выбранный шаблонизатор: native|twig.
 * @var array<int, array{type: string, message: string}> $flash Сообщения.
 * @var string $content HTML-содержимое страницы.
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Дневник настроения') ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Дневник настроения</h1>
    <nav class="switcher">
        <span>Представление:</span>
        <a href="index.php?template=native" class="<?= $template === 'native' ? 'active' : '' ?>">Нативные PHP-шаблоны</a>
        <a href="index.php?template=twig" class="<?= $template === 'twig' ? 'active' : '' ?>">Twig</a>
    </nav>
</header>

<?php foreach (($flash ?? []) as $message): ?>
    <div class="flash <?= e((string) $message['type']) ?>"><?= e((string) $message['message']) ?></div>
<?php endforeach; ?>

<main>
    <?= $content ?>
</main>

<footer>
    <p>Лабораторная работа №7 · PDO, слоистая архитектура, Twig</p>
</footer>
</body>
</html>
