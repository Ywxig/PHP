<?php

declare(strict_types=1);

/**
 * Точка входа: список записей, создание и удаление.
 *
 * Логика: этот файл и src/* — обработка запроса, БД, подготовка переменных.
 * Представление: templates/native/*.php или templates/twig/*.twig.
 *
 * Выбор шаблонизатора: ?template=native или ?template=twig.
 */

require __DIR__ . '/src/bootstrap.php';

use App\Csrf;
use App\Model\Entry;

/** @var array<string, mixed> $config */
/** @var App\Repository\EntryRepository $entries */
/** @var App\Repository\MoodRepository $moods */
/** @var App\Repository\TagRepository $tags */
/** @var App\RequestHandler $requestHandler */
/** @var App\View $view */
/** @var string $template */
/** @var string $csrfToken */

$flash = [];

// Сообщения после редиректа (PRG).
if (isset($_GET['created'])) {
    $flash[] = ['type' => 'ok', 'message' => 'Запись успешно создана.'];
}
if (isset($_GET['updated'])) {
    $flash[] = ['type' => 'ok', 'message' => 'Изменения сохранены.'];
}
if (isset($_GET['deleted'])) {
    $flash[] = ['type' => 'ok', 'message' => 'Запись удалена.'];
}

$errors = [];
$old = empty_form_values();

// --- Обработка POST: создание или удаление ---------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::validate($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        $flash[] = ['type' => 'error', 'message' => 'Неверный CSRF-токен. Обновите страницу и повторите попытку.'];
    } else {
        $action = (string) ($_POST['action'] ?? 'create');

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $requestHandler->delete($id);
                Csrf::rotate();
                redirect(with_template('index.php?deleted=1', $template));
            }
        } else {
            $result = $requestHandler->create($_POST);
            if ($result['ok']) {
                Csrf::rotate();
                redirect(with_template('index.php?created=1', $template));
            }
            $errors = $result['errors'];
            $old = $result['old'];
        }
    }
}

// --- Параметры списка: сортировка и поиск ----------------------------------
$sortableKeys = array_keys($config['sortable']);
$requestedSort = (string) ($_GET['sort'] ?? 'created_at');
$sort = in_array($requestedSort, $sortableKeys, true) ? $requestedSort : 'created_at';
$dir = (($_GET['dir'] ?? 'desc') === 'asc') ? 'asc' : 'desc';
$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

$records = array_map(
    static fn (Entry $entry): array => $entry->toArray(),
    $entries->findAll($sort, $dir, $q)
);

// --- Подготовка переменных для представления -------------------------------
$data = [
    'title' => 'Дневник настроения',
    'template' => $template,
    'flash' => $flash,
    'records' => $records,
    'columns' => $config['columns'],
    'sortableKeys' => $sortableKeys,
    'sort' => $sort,
    'dir' => $dir,
    'q' => $q,
    'old' => $old,
    'errors' => $errors,
    'moods' => $moods->all(),
    'tags' => $tags->all(),
    'csrfToken' => $csrfToken,
];

$viewName = $template === 'twig' ? 'twig/list' : 'native/list';
echo $view->render($viewName, $data);
