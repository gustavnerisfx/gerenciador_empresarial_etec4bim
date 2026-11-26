<?php
require_once __DIR__ . '/auth.php';

function token_exclusao(): string
{
    if (empty($_SESSION['csrf_exclusao'])) {
        $_SESSION['csrf_exclusao'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_exclusao'];
}

function validar_token_exclusao($token): bool
{
    return is_string($token) && hash_equals(token_exclusao(), $token);
}
