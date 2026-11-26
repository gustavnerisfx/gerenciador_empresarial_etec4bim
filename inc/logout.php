<?php
require_once __DIR__ . '/csrf.php';

// Logout deve ser solicitado pelo formulário POST.
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !validar_formulario()
) {
    http_response_code(403);
    exit('Solicitação de saída inválida.');
}

// Limpa os dados da sessão.
$_SESSION = [];

// Remove o cookie de sessão do navegador.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => 'Lax'
    ]);
}

// Destrói a sessão no servidor.
session_destroy();

// Volta ao início como visitante.
header('Location: ' . BASEURL . 'index.php', true, 303);
exit;
