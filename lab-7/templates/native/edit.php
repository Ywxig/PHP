<?php
/**
 * Шаблон страницы редактирования записи (нативный PHP).
 *
 * @var array<string, mixed>  $old        Значения полей записи.
 * @var array<string, string> $errors     Ошибки валидации.
 * @var \App\Model\Mood[]     $moods      Настроения.
 * @var \App\Model\Tag[]      $tags       Теги.
 * @var string                $csrfToken  CSRF-токен.
 * @var string                $template   native|twig.
 * @var array<string, mixed>  $record     Запись.
 */

$formAction = 'edit.php?' . http_build_query(['id' => (int) $record['id'], 'template' => $template]);
$submitLabel = 'Сохранить изменения';
?>
<p><a href="<?= e(with_template('index.php', $template)) ?>">← К списку записей</a></p>
<h2>Редактирование записи #<?= (int) $record['id'] ?></h2>
<?php require __DIR__ . '/form.php'; ?>
