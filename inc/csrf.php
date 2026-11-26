<?php
require_once __DIR__ . '/auth.php';

// Gera um token associado à sessão atual.
function token_formulario(): string
{
    if (empty($_SESSION['csrf_formulario'])) {
        $_SESSION['csrf_formulario'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_formulario'];
}

// Confere o token recebido por POST.
function validar_formulario(): bool
{
    $token = $_POST['csrf_token'] ?? null;

    return is_string($token)
        && hash_equals(token_formulario(), $token);
}
