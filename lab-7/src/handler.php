<?php

declare(strict_types=1);

namespace App;

use App\Repository\EntryRepository;
use InvalidArgumentException;

/**
 * Обработчики запросов: создание, обновление и удаление записей.
 *
 * Контроллеры (index.php, edit.php) занимаются маршрутизацией и CSRF,
 * а вся бизнес-логика изменения данных собрана в этом классе.
 */
final class RequestHandler
{
    /**
     * @param EntryRepository $entries Репозиторий записей.
     * @param FormHandler     $form    Валидатор формы.
     */
    public function __construct(
        private EntryRepository $entries,
        private FormHandler $form
    ) {
    }

    /**
     * Обрабатывает создание записи.
     *
     * @param array<string, mixed> $post Данные формы.
     * @return array{ok: bool, errors: array<string, string>, old: array<string, mixed>, id: int|null}
     */
    public function create(array $post): array
    {
        [$data, $errors] = $this->form->handle($post);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'old' => $data, 'id' => null];
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $id = $this->entries->create($data);

        return ['ok' => true, 'errors' => [], 'old' => $data, 'id' => $id];
    }

    /**
     * Обрабатывает обновление существующей записи.
     *
     * @param int                  $id   Идентификатор записи.
     * @param array<string, mixed> $post Данные формы.
     * @return array{ok: bool, errors: array<string, string>, old: array<string, mixed>}
     * @throws InvalidArgumentException Если запись или настроение не найдены.
     */
    public function update(int $id, array $post): array
    {
        [$data, $errors] = $this->form->handle($post);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'old' => $data];
        }

        $this->entries->update($id, $data);

        return ['ok' => true, 'errors' => [], 'old' => $data];
    }

    /**
     * Удаляет запись.
     *
     * @param int $id Идентификатор записи.
     * @return void
     */
    public function delete(int $id): void
    {
        $this->entries->delete($id);
    }
}
