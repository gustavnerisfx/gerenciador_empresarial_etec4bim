<?php
require_once __DIR__ . '/../config.php';
require_once DBAPI;

// Inicia a sessão com configurações de segurança.
if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASEURL,
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Identifica o usuário pela sessão e consulta o banco.
function usuario_atual(): ?array
{
    static $consultado = false;
    static $usuario = null;

    if ($consultado) {
        return $usuario;
    }

    $consultado = true;

    $id = filter_var(
        $_SESSION['auth_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$id) {
        return null;
    }

    try {
        $db = open_database();

        $sql = "SELECT id, nome, `user`, perfil, foto
                FROM usuarios
                WHERE id = ?
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $stmt->bind_result(
            $uid,
            $nome,
            $login,
            $perfil,
            $foto
        );

        if ($stmt->fetch() &&
            in_array($perfil, ['admin', 'comum'], true)) {

            $usuario = [
                'id' => (int) $uid,
                'nome' => $nome,
                'user' => $login,
                'perfil' => $perfil,
                'foto' => $foto
            ];
        }

        $stmt->close();
        $db->close();

    } catch (Throwable $e) {
        error_log($e->getMessage());
    }

    if ($usuario === null) {
        unset($_SESSION['auth_id']);
    }

    return $usuario;
}

// Verifica se alguém está autenticado.
function esta_logado(): bool
{
    return usuario_atual() !== null;
}

// Verifica se o usuário é administrador.
function eh_admin(): bool
{
    $usuario = usuario_atual();

    return $usuario !== null
        && $usuario['perfil'] === 'admin';
}

// Exige autenticação para continuar.
function exigir_login(): void
{
    if (!esta_logado()) {
        $_SESSION['message'] =
            'Faça login para acessar este recurso.';

        $_SESSION['type'] = 'warning';

        header(
            'Location: ' . BASEURL . 'inc/login.php',
            true,
            303
        );
        exit;
    }
}

// Restringe o acesso aos administradores.
function exigir_admin(): void
{
    if (!eh_admin()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');

        echo '<h2>Acesso negado (403)</h2>';
        echo '<p>Somente administradores podem acessar esta página.</p>';
        echo '<a href="' . htmlspecialchars(BASEURL, ENT_QUOTES, 'UTF-8')
            . 'index.php">Voltar ao início</a>';

        exit;
    }
}
