<?php

declare(strict_types=1);

/**
 * Страница редактирования записи.
 *
 * Загружает запись из БД, показывает форму с текущими значениями,
 * обновляет запись и перенаправляет на список (Post/Redirect/Get).
 */

require __DIR__ . '/src/bootstrap.php';

use App\Csrf;

/** @var array<string, mixed> $config */
/** @var App\Repository\EntryRepository $entries */
/** @var App\Repository\MoodRepository $moods */
/** @var App\Repository\TagRepository $tags */
/** @var App\RequestHandler $requestHandler */
/** @var App\View $view */
/** @var string $template */
/** @var string $csrfToken */

$id = (int) ($_GET['id'] ?? 0);
$entry = $id > 0 ? $entries->findById($id) : null;

$renderError = static function (string $message, int $status) use ($view, $template, $config): void {
    http_response_code($status);
    echo $view->render(
        $template === 'twig' ? 'twig/error' : 'native/error',
        ['title' => 'Ошибка', 'template' => $template, 'flash' => [], 'message' => $message]
    );
};

if ($entry === null) {
    $renderError('Запись не найдена.', 404);
    exit;
}

$flash = [];
$errors = [];
$old = $entry->toFormArray();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::validate($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        $flash[] = ['type' => 'error', 'message' => 'Неверный CSRF-токен. Обновите страницу и повторите попытку.'];
    } else {
        try {
            $result = $requestHandler->update($id, $_POST);
            if ($result['ok']) {
                Csrf::rotate();
                redirect(with_template('index.php?updated=1', $template));
            }
            $errors = $result['errors'];
            $old = $result['old'];
        } catch (InvalidArgumentException $e) {
            $errors['mood'] = $e->getMessage();
        }
    }
}

$data = [
    'title' => 'Редактирование записи',
    'template' => $template,
    'flash' => $flash,
    'record' => $entry->toArray(),
    'old' => $old,
    'errors' => $errors,
    'moods' => $moods->all(),
    'tags' => $tags->all(),
    'csrfToken' => $csrfToken,
];

$viewName = $template === 'twig' ? 'twig/edit' : 'native/edit';
echo $view->render($viewName, $data);
