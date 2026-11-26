<?php
require_once __DIR__ . '/csrf.php';

// Aceita apenas requisições POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASEURL . 'inc/login.php');
    exit;
}

// Verifica o token do formulário.
if (!validar_formulario()) {
    http_response_code(403);
    exit('Formulário inválido. Atualize a página.');
}

try {
    // Recebe as informações digitadas.
    $login = trim((string) ($_POST['login'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($login === '' || $senha === '' ||
        strlen($login) > 50 || strlen($senha) > 1024) {
        throw new RuntimeException(
            'Preencha corretamente o usuário e a senha.'
        );
    }

    // Limita tentativas repetidas na mesma sessão.
    if (($_SESSION['login_bloqueado_ate'] ?? 0) > time()) {
        throw new RuntimeException(
            'Muitas tentativas. Tente novamente em um minuto.'
        );
    }

    // Conecta ao banco.
    $bd = open_database();

    // Procura o login informado.
    $sql = "SELECT id, password, perfil
            FROM usuarios
            WHERE `user` = ?
            LIMIT 1";

    $query = $bd->prepare($sql);
    $query->bind_param('s', $login);
    $query->execute();

    $query->bind_result($id, $hash, $perfil);

    $encontrado = $query->fetch();

    $query->close();
    $bd->close();

    // Confere a senha e o perfil da conta.
    if (
        !$encontrado ||
        !password_verify($senha, (string) $hash) ||
        !in_array($perfil, ['admin', 'comum'], true)
    ) {
        $_SESSION['login_tentativas'] =
            ($_SESSION['login_tentativas'] ?? 0) + 1;

        if ($_SESSION['login_tentativas'] >= 5) {
            $_SESSION['login_bloqueado_ate'] = time() + 60;
            $_SESSION['login_tentativas'] = 0;
        }

        throw new RuntimeException(
            'Usuário ou senha inválidos.'
        );
    }

    // Login válido: cria uma nova sessão autenticada.
    session_regenerate_id(true);

    $_SESSION['auth_id'] = (int) $id;

    unset(
        $_SESSION['login_tentativas'],
        $_SESSION['login_bloqueado_ate']
    );

    $_SESSION['message'] = 'Login realizado com sucesso!';
    $_SESSION['type'] = 'success';

    header('Location: ' . BASEURL . 'index.php', true, 303);
    exit;

} catch (RuntimeException $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['type'] = 'danger';

} catch (Throwable $e) {
    error_log($e->getMessage());

    $_SESSION['message'] =
        'Não foi possível realizar o login.';

    $_SESSION['type'] = 'danger';
}

// Em caso de erro, retorna ao formulário.
header('Location: ' . BASEURL . 'inc/login.php', true, 303);
exit;
