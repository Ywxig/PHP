<?php

declare(strict_types=1);

/**
 * Инициализация приложения: автозагрузка, БД, репозитории, Twig и сервисы.
 *
 * Подключается из точек входа index.php и edit.php. После require в области
 * видимости доступны: $config, $db, $entries, $moods, $tags, $view,
 * $requestHandler, $template, $csrfToken.
 */

use App\Csrf;
use App\Database;
use App\FormHandler;
use App\Repository\EntryRepository;
use App\Repository\MoodRepository;
use App\Repository\TagRepository;
use App\RequestHandler;
use App\Twig\MoodIconExtension;
use App\Validator\DateValidator;
use App\Validator\EnumValidator;
use App\Validator\LengthValidator;
use App\Validator\RequiredValidator;
use App\View;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

require __DIR__ . '/../vendor/autoload.php';

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/../config.php';

$db = new Database($config['db']);
$moods = new MoodRepository($db);
$tags = new TagRepository($db);
$entries = new EntryRepository($db, $moods, $tags, $config['sortable']);

$twig = new Environment(new FilesystemLoader($config['templates']), [
    'autoescape' => 'html',
    'strict_variables' => false,
    'cache' => false,
]);
$twig->addExtension(new MoodIconExtension($moods));

$view = new View($config['templates'], $twig);

$formHandler = new FormHandler([
    'title' => [new RequiredValidator(), new LengthValidator(3, 80)],
    'author' => [new RequiredValidator(), new LengthValidator(2, 50)],
    'entry_date' => [new RequiredValidator(), new DateValidator()],
    'mood' => [new RequiredValidator(), new EnumValidator($moods->codes())],
    'tags' => [new EnumValidator($tags->codes())],
    'note' => [new RequiredValidator(), new LengthValidator(10, 1000)],
]);

$requestHandler = new RequestHandler($entries, $formHandler);

$template = current_template((string) ($config['default_template'] ?? 'native'));
$csrfToken = Csrf::token();
