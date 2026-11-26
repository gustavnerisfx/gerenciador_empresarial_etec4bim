<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/validacao_cadastro.php';
exigir_admin();

$usuario = null;
$usuarios = [];
$termo_pesquisa = '';

function esc_usuario($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function avisar_usuario(string $texto, string $tipo = 'danger'): void
{
    $_SESSION['message'] = $texto;
    $_SESSION['type'] = $tipo;
}

function index(): void
{
    global $usuarios, $termo_pesquisa;
    $termo_pesquisa = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $usuarios = $termo_pesquisa === '' ? find_all('usuarios') : search('usuarios', ['nome', 'user'], $termo_pesquisa);
}

function criptografia(string $senha): string
{
    return password_hash($senha, PASSWORD_DEFAULT);
}

function perfil_usuario_valido($perfil): bool
{
    return is_string($perfil) && in_array($perfil, ['comum', 'admin'], true);
}

function dados_usuario($entrada, bool $novo): array
{
    if (!is_array($entrada)) throw new RuntimeException('Preencha os dados do usuário.');
    foreach (['nome', 'user', 'perfil', 'password'] as $campo) {
        if (isset($entrada[$campo]) && !is_string($entrada[$campo])) throw new RuntimeException('Campo inválido: ' . $campo);
    }
    $nome = trim($entrada['nome'] ?? '');
    $login = trim($entrada['user'] ?? '');
    $senha = (string) ($entrada['password'] ?? '');
    $perfil = $entrada['perfil'] ?? null;
    if (cadastro_em_branco($nome) || cadastro_em_branco($login)) throw new RuntimeException('Preencha o nome e o login.');
    if ((function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome)) > 50 || strlen($login) > 50) {
        throw new RuntimeException('Nome e login devem ter até 50 caracteres.');
    }
    if (!perfil_usuario_valido($perfil)) throw new RuntimeException('Perfil de usuário inválido.');
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $login)) {
        throw new RuntimeException('Login deve ter de 3 a 50 caracteres e utilizar letras, números, ponto, hífen ou sublinhado.');
    }
    $dados = ['nome' => $nome, 'user' => $login, 'perfil' => $perfil];
    if ($novo || $senha !== '') {
        if (cadastro_em_branco($senha) || strlen($senha) < 8 || strlen($senha) > 72) throw new RuntimeException('A senha deve ter entre 8 e 72 caracteres em bytes.');
        $dados['password'] = criptografia($senha);
    }
    return $dados;
}

function login_ja_existe(string $login, ?int $idAtual = null): bool
{
    $db = open_database();
    try {
        if ($idAtual !== null) {
            $stmt = $db->prepare('SELECT id FROM usuarios WHERE `user` = ? AND id <> ? LIMIT 1');
            $stmt->bind_param('si', $login, $idAtual);
        } else {
            $stmt = $db->prepare('SELECT id FROM usuarios WHERE `user` = ? LIMIT 1');
            $stmt->bind_param('s', $login);
        }
        $stmt->execute();
        $stmt->store_result();
        $existe = $stmt->num_rows > 0;
        $stmt->close();
        return $existe;
    } finally {
        $db->close();
    }
}

function administradores_restantes(): int
{
    $db = open_database();
    try {
        $res = $db->query("SELECT COUNT(*) AS total FROM usuarios WHERE perfil = 'admin'");
        return (int) ($res->fetch_assoc()['total'] ?? 0);
    } finally {
        $db->close();
    }
}

function upload_foto_usuario(): ?string
{
    if (!isset($_FILES['foto']) || ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES['foto'];
    if (($f['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Não foi possível receber a foto.');
    if ($f['size'] > 5 * 1024 * 1024) throw new RuntimeException('A foto não pode ultrapassar 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($permitidos[$mime]) || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Foto inválida. Envie JPG, PNG, GIF ou WEBP.');
    }
    $pasta = __DIR__ . '/fotos/';
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de fotos.');
    }
    $nome = 'usr_' . bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    if (!move_uploaded_file($f['tmp_name'], $pasta . $nome)) throw new RuntimeException('Não foi possível salvar a foto.');
    return $nome;
}

function apagar_foto_usuario($nome): void
{
    if (!is_string($nome) || $nome === '' || basename($nome) !== $nome) return;
    $arquivo = __DIR__ . '/fotos/' . $nome;
    if (is_file($arquivo)) @unlink($arquivo);
}

function add(): void
{
    global $usuario;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $entrada = $_POST['usuario'] ?? [];
    $usuario = cadastro_reexibir($entrada, ['nome', 'user', 'perfil']);
    $foto = null;
    try {
        $dados = dados_usuario($entrada, true);
        if (login_ja_existe($dados['user'])) throw new RuntimeException('Este login já está cadastrado.');
        $foto = upload_foto_usuario();
        if ($foto !== null) $dados['foto'] = $foto;
        if (!save('usuarios', $dados)) {
            if ($foto !== null) apagar_foto_usuario($foto);
            return;
        }
        header('Location: index.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($foto !== null) apagar_foto_usuario($foto);
        error_log('[TECH AERO] Cadastro de usuário: ' . $e->getMessage());
        avisar_usuario($e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível cadastrar o usuário.');
    }
}

function edit(): void
{
    global $usuario;
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !($atual = find('usuarios', $id))) {
        avisar_usuario('Usuário inválido ou não encontrado.');
        header('Location: index.php', true, 303);
        exit;
    }
    $usuario = $atual;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $entrada = $_POST['usuario'] ?? [];
    $usuario = array_merge($atual, cadastro_reexibir($entrada, ['nome', 'user', 'perfil']));
    $foto = null;
    try {
        $dados = dados_usuario($entrada, false);
        if (login_ja_existe($dados['user'], $id)) throw new RuntimeException('Este login já está sendo usado por outra conta.');
        // Não é permitido perder os privilégios da conta administrativa atual.
        if ($id === (int) ($_SESSION['auth_id'] ?? 0) && $dados['perfil'] !== 'admin') {
            throw new RuntimeException('Você não pode retirar a permissão administrativa da própria conta.');
        }
        if (($atual['perfil'] ?? '') === 'admin' && $dados['perfil'] !== 'admin' && administradores_restantes() < 2) {
            throw new RuntimeException('O sistema precisa manter pelo menos um administrador.');
        }
        $foto = upload_foto_usuario();
        if ($foto !== null) $dados['foto'] = $foto;
        if (!update('usuarios', $id, $dados)) {
            if ($foto !== null) apagar_foto_usuario($foto);
            return;
        }
        if ($foto !== null && !empty($atual['foto'])) apagar_foto_usuario($atual['foto']);
        header('Location: index.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($foto !== null) apagar_foto_usuario($foto);
        error_log('[TECH AERO] Edição de usuário: ' . $e->getMessage());
        avisar_usuario($e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível atualizar o usuário.');
    }
}

function view($id = null): void
{
    global $usuario;
    $usuario = find('usuarios', $id);
}

function delete($id = null): void
{
    $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !($registro = find('usuarios', $id))) {
        avisar_usuario('Usuário não encontrado.');
    } elseif ($id === (int) ($_SESSION['auth_id'] ?? 0)) {
        avisar_usuario('Você não pode excluir sua própria conta.');
    } elseif (($registro['perfil'] ?? '') === 'admin' && administradores_restantes() < 2) {
        avisar_usuario('É necessário manter pelo menos um administrador.');
    } elseif (remove('usuarios', $id) && !empty($registro['foto'])) {
        apagar_foto_usuario($registro['foto']);
    }
    header('Location: index.php', true, 303);
    exit;
}
