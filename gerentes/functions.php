<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/validacao_cadastro.php';

$gerentes = null;
$gerente = null;
$termo_pesquisa = '';

function esc_gerente($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatadata($data, $formato): string
{
    if (!$data) return '-';
    try {
        return (new DateTime((string) $data, new DateTimeZone('America/Sao_Paulo')))->format($formato);
    } catch (Throwable $e) {
        return '-';
    }
}

function telefone($tel): string
{
    $digitos = preg_replace('/\D/', '', (string) $tel);
    if (strlen($digitos) === 11) return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7, 4);
    if (strlen($digitos) === 10) return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6, 4);
    return (string) $tel;
}

function cpf_gerente($cpf): string
{
    $d = preg_replace('/\D/', '', (string) $cpf);
    return strlen($d) === 11 ? substr($d, 0, 3) . '.' . substr($d, 3, 3) . '.' . substr($d, 6, 3) . '-' . substr($d, 9) : (string) $cpf;
}

function cep_gerente($cep): string
{
    $d = preg_replace('/\D/', '', (string) $cep);
    return strlen($d) === 8 ? substr($d, 0, 5) . '-' . substr($d, 5) : (string) $cep;
}

function avisar_gerente(string $mensagem, string $tipo = 'danger'): void
{
    $_SESSION['message'] = $mensagem;
    $_SESSION['type'] = $tipo;
}

function foto_gerente($campo = 'foto'): ?string
{
    if (!isset($_FILES[$campo]) || ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$campo];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Erro ao receber a foto.');
    if ($f['size'] > 5 * 1024 * 1024) throw new RuntimeException('A foto deve ter no máximo 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($permitidos[$mime]) || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Arquivo inválido. Use uma imagem JPG, PNG, GIF ou WEBP.');
    }
    if (!is_dir(UPLOAD_PATH) && !mkdir(UPLOAD_PATH, 0755, true) && !is_dir(UPLOAD_PATH)) {
        throw new RuntimeException('Não foi possível criar a pasta das fotos.');
    }
    $nome = 'foto_' . bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_PATH . $nome)) throw new RuntimeException('Falha ao salvar a foto.');
    return $nome;
}

function remove_foto($nome): void
{
    if (!is_string($nome) || $nome === '' || basename($nome) !== $nome) return;
    $arquivo = UPLOAD_PATH . $nome;
    if (is_file($arquivo)) @unlink($arquivo);
}

function validar_gerente($entrada): array
{
    if (!is_array($entrada)) throw new RuntimeException('Preencha os dados do gerente.');
    $limites = [
        'nome' => 255, 'cpf' => 15, 'datanasc' => 19, 'depto' => 100,
        'cep' => 9, 'cidade' => 100, 'estado' => 2, 'bairro' => 100,
        'endereco' => 255, 'telefone' => 13, 'celular' => 13
    ];
    $dados = [];
    foreach ($limites as $chave => $max) {
        if (isset($entrada[$chave]) && !is_scalar($entrada[$chave])) throw new RuntimeException('Campo inválido: ' . $chave);
        $dados[$chave] = trim((string) ($entrada[$chave] ?? ''));
    }
    foreach ($dados as $chave => $valor) {
        if ($chave !== 'telefone' && cadastro_em_branco($valor)) throw new RuntimeException('Preencha o campo obrigatório: ' . $chave . '.');
    }
    foreach (['cpf', 'cep', 'celular', 'telefone'] as $c) $dados[$c] = cadastro_digitos($dados[$c], $c);
    $dados['estado'] = strtoupper($dados['estado']);
    if (!cadastro_cpf_valido($dados['cpf'])) throw new RuntimeException('CPF inválido. Confira os 11 dígitos e os dígitos verificadores.');
    if (strlen($dados['cep']) !== 8) throw new RuntimeException('CEP deve conter 8 dígitos.');
    if (!in_array(strlen($dados['telefone']), [0, 10, 11], true)) throw new RuntimeException('Telefone deve conter DDD e 10 ou 11 dígitos.');
    if (strlen($dados['celular']) !== 11) throw new RuntimeException('Celular deve conter DDD e 11 dígitos.');
    if (!cadastro_uf_valida($dados['estado'])) throw new RuntimeException('Informe uma UF brasileira válida.');
    $nasc = cadastro_data_nascimento($dados['datanasc']);
    $dados['datanasc'] = $nasc->format('Y-m-d H:i:s');
    foreach ($limites as $chave => $max) {
        $tamanho = function_exists('mb_strlen') ? mb_strlen($dados[$chave], 'UTF-8') : strlen($dados[$chave]);
        if ($tamanho > $max) throw new RuntimeException('O campo ' . $chave . ' excede ' . $max . ' caracteres.');
    }
    return $dados;
}

function index(): void
{
    global $gerentes, $termo_pesquisa;
    $termo_pesquisa = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $cols = ['nome', 'cpf', 'endereco', 'bairro', 'cidade', 'estado', 'telefone', 'celular', 'depto'];
    $gerentes = $termo_pesquisa === '' ? find_all('gerentes') : search('gerentes', $cols, $termo_pesquisa);
}

function view($id = null): void
{
    global $gerente;
    $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !($gerente = find('gerentes', $id))) {
        avisar_gerente('Gerente inválido ou não encontrado.');
        header('Location: index.php', true, 303);
        exit;
    }
}

function add(): void
{
    global $gerente;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $entrada = $_POST['gerentes'] ?? [];
    $gerente = cadastro_reexibir($entrada, ['nome','cpf','datanasc','depto','cep','cidade','estado','bairro','endereco','telefone','celular']);
    $foto = null;
    try {
        $dados = validar_gerente($entrada);
        $hoje = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');
        $dados['created'] = $hoje;
        $dados['modified'] = $hoje;
        $foto = foto_gerente();
        if ($foto !== null) $dados['foto'] = $foto;
        if (!save('gerentes', $dados)) {
            if ($foto !== null) remove_foto($foto);
            return;
        }
        header('Location: index.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($foto !== null) remove_foto($foto);
        avisar_gerente($e->getMessage());
    }
}

function edit(): void
{
    global $gerente;
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !($atual = find('gerentes', $id))) {
        avisar_gerente('Gerente inválido ou não encontrado.');
        header('Location: index.php', true, 303);
        exit;
    }
    $gerente = $atual;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $entrada = is_array($_POST['gerentes'] ?? null) ? $_POST['gerentes'] : [];
    $gerente = array_merge($atual, cadastro_reexibir($entrada, ['nome','cpf','datanasc','depto','cep','cidade','estado','bairro','endereco','telefone','celular']));
    $foto = null;
    try {
        $dados = validar_gerente($entrada);
        $dados['modified'] = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');
        $foto = foto_gerente();
        if ($foto !== null) $dados['foto'] = $foto;
        if (!update('gerentes', $id, $dados)) {
            if ($foto !== null) remove_foto($foto);
            return;
        }
        if ($foto !== null && !empty($atual['foto'])) remove_foto($atual['foto']);
        header('Location: index.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($foto !== null) remove_foto($foto);
        avisar_gerente($e->getMessage());
    }
}

function delete($id = null): void
{
    $gerente = find('gerentes', $id);
    if (!$gerente) {
        avisar_gerente('Gerente não encontrado.');
    } elseif (remove('gerentes', $id) && !empty($gerente['foto'])) {
        remove_foto($gerente['foto']);
    }
    header('Location: index.php', true, 303);
    exit;
}
