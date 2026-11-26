<?php
require_once 'functions.php';

exigir_login();

require_once __DIR__ . '/../inc/csrf_exclusao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['message'] = 'A exclusão deve ser confirmada pelo formulário.';
    $_SESSION['type'] = 'danger';
    header('Location: index.php');
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id || !validar_token_exclusao($_POST['csrf_token'] ?? null)) {
    $_SESSION['message'] = 'Não foi possível confirmar a exclusão. Atualize a página e tente novamente.';
    $_SESSION['type'] = 'danger';
    header('Location: index.php');
    exit;
}

try {
    if (!find('gerentes', $id)) {
        throw new Exception('Gerente não encontrado.');
    }
    delete($id);
} catch (Throwable $e) {
    error_log($e->getMessage());
    $_SESSION['message'] = 'Não foi possível excluir o registro.';
    $_SESSION['type'] = 'danger';
    header('Location: index.php');
    exit;
}
