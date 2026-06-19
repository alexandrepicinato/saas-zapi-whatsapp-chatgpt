<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type,
    ];
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function only_digits(?string $value): string
{
    return preg_replace('/\D+/', '', (string) $value);
}

function str_limit(?string $value, int $limit = 120): string
{
    $value = trim((string) $value);

    if (mb_strlen($value) <= $limit) {
        return $value;
    }

    return mb_substr($value, 0, $limit - 3) . '...';
}

