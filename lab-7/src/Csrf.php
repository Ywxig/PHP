<?php

declare(strict_types=1);

namespace App;

/**
 * CSRF-защита форм.
 *
 * Токен хранится в сессии и передаётся в каждую форму скрытым полем.
 * При обработке POST токен проверяется через hash_equals().
 */
final class Csrf
{
    /** Ключ токена в сессии. */
    private const SESSION_KEY = '_csrf_token';

    /**
     * Возвращает текущий токен, создавая его при необходимости.
     *
     * @return string
     */
    public static function token(): string
    {
        self::startSession();
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Проверяет токен из формы.
     *
     * @param mixed $token Значение поля _csrf из POST.
     * @return bool
     */
    public static function validate(mixed $token): bool
    {
        self::startSession();
        $stored = $_SESSION[self::SESSION_KEY] ?? null;

        return is_string($token)
            && is_string($stored)
            && $stored !== ''
            && hash_equals($stored, $token);
    }

    /**
     * Перевыпускает токен (например, после успешной операции).
     *
     * @return void
     */
    public static function rotate(): void
    {
        self::startSession();
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }

    /**
     * Запускает сессию, если она ещё не активна.
     *
     * @return void
     */
    private static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}
