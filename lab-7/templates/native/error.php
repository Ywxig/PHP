<?php
/**
 * Шаблон страницы ошибки (нативный PHP).
 *
 * @var string $message Текст ошибки.
 */
?>
<h2>Ошибка</h2>
<p class="error"><?= e($message) ?></p>
<p><a href="<?= e(with_template('index.php', $template)) ?>">← Вернуться к списку</a></p>
