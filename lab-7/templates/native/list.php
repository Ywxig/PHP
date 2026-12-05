<?php
/**
 * Шаблон страницы списка записей (нативный PHP).
 *
 * Содержит форму создания и таблицу с кнопками редактирования и удаления.
 *
 * @var array<int, array<string, mixed>> $records      Записи.
 * @var array<string, string>            $columns      Колонки таблицы.
 * @var string[]                         $sortableKeys Сортируемые поля.
 * @var string                           $sort         Текущее поле сортировки.
 * @var string                           $dir          Направление asc|desc.
 * @var string                           $q            Поисковый запрос.
 * @var string                           $template     native|twig.
 * @var array<string, mixed>             $old          Значения формы создания.
 * @var array<string, string>            $errors       Ошибки формы.
 * @var \App\Model\Mood[]                $moods        Настроения.
 * @var \App\Model\Tag[]                 $tags         Теги.
 * @var string                           $csrfToken    CSRF-токен.
 */

$formAction = with_template('index.php', $template);
$submitLabel = 'Добавить запись';
require __DIR__ . '/form.php';
?>
<section class="records">
    <div class="list-header">
        <h2>Записи (<?= count($records) ?>)</h2>
        <form method="get" action="index.php" class="search">
            <input type="hidden" name="template" value="<?= e($template) ?>">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Поиск по записям…">
            <button type="submit">Найти</button>
            <?php if ($q !== ''): ?>
                <a href="<?= e(with_template('index.php', $template)) ?>">Сбросить</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($records === []): ?>
        <p><?= $q !== '' ? 'Ничего не найдено.' : 'Пока нет записей.' ?></p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <?php foreach ($columns as $key => $label): ?>
                    <th>
                        <?php if (in_array($key, $sortableKeys, true)): ?>
                            <?php
                            $nextDir = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
                            $arrow = $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
                            $params = ['template' => $template, 'sort' => $key, 'dir' => $nextDir];
                            if ($q !== '') {
                                $params['q'] = $q;
                            }
                            ?>
                            <a href="index.php?<?= e(http_build_query($params)) ?>"><?= e($label . $arrow) ?></a>
                        <?php else: ?>
                            <?= e($label) ?>
                        <?php endif; ?>
                    </th>
                <?php endforeach; ?>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?= e((string) $record['title']) ?></td>
                    <td><?= e((string) $record['author']) ?></td>
                    <td><?= e((string) $record['entry_date']) ?></td>
                    <td><?= e((string) $record['mood_icon']) ?> <?= e((string) $record['mood_label']) ?></td>
                    <td>
                        <?php foreach ($record['tags'] as $tag): ?>
                            <span class="tag"><?= e((string) $tag['label']) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td><?= nl2br(e((string) $record['note'])) ?></td>
                    <td><?= e((string) $record['created_at']) ?></td>
                    <td class="actions">
                        <a class="button" href="edit.php?<?= e(http_build_query(['id' => $record['id'], 'template' => $template])) ?>">Редактировать</a>
                        <form method="post" action="<?= e(with_template('index.php', $template)) ?>"
                              onsubmit="return confirm('Удалить эту запись?');">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                            <button type="submit" class="danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
