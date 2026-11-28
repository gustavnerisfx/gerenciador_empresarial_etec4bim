<?php
ob_start();

require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/validacao_cadastro.php';

$customers = null;
$customer = null;
$termo_pesquisa = '';

function esc_cliente($valor)
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatadata_cliente($data, $formato = 'd/m/Y')
{
    if (empty($data)) {
        return '-';
    }
    try {
        return (new DateTime($data, new DateTimeZone('America/Sao_Paulo')))->format($formato);
    } catch (Exception $e) {
        return '-';
    }
}

function telefone_cliente($numero)
{
    $digitos = preg_replace('/\D/', '', (string) $numero);
    if (strlen($digitos) === 11) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7);
    }
    if (strlen($digitos) === 10) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6);
    }
    return (string) $numero;
}

function documento_cliente($documento)
{
    $digitos = preg_replace('/\D/', '', (string) $documento);
    if (strlen($digitos) === 11) {
        return substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3) . '-' . substr($digitos, 9, 2);
    }
    if (strlen($digitos) === 14) {
        return substr($digitos, 0, 2) . '.' . substr($digitos, 2, 3) . '.' . substr($digitos, 5, 3) . '/' . substr($digitos, 8, 4) . '-' . substr($digitos, 12, 2);
    }
    return (string) $documento;
}

function cep_cliente($cep)
{
    $digitos = preg_replace('/\D/', '', (string) $cep);
    return strlen($digitos) === 8 ? substr($digitos, 0, 5) . '-' . substr($digitos, 5, 3) : (string) $cep;
}

function csrf_cliente()
{
    if (empty($_SESSION['csrf_customers'])) {
        $_SESSION['csrf_customers'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_customers'];
}

function validar_csrf_cliente()
{
    if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) ||
        !hash_equals(csrf_cliente(), $_POST['csrf_token'])) {
        throw new Exception('Sessão de formulário inválida. Atualize a página e tente novamente.');
    }
}

function avisar_cliente($mensagem, $tipo = 'danger')
{
    $_SESSION['message'] = $mensagem;
    $_SESSION['type'] = $tipo;
}

function redirecionar_cliente($mensagem = null)
{
    if ($mensagem !== null) {
        avisar_cliente($mensagem);
    }
    header('Location: index.php');
    exit;
}

function colunas_pesquisa_cliente()
{
    return ['name', 'cpf_cnpj', 'address', 'hood', 'zip_code', 'city', 'state', 'phone', 'mobile', 'ie'];
}

// Recebe uma foto opcional e guarda apenas o nome do arquivo no banco.
function foto_cliente($campo = 'foto'): ?string
{
    if (!isset($_FILES[$campo])) {
        return null;
    }

    $arquivo = $_FILES[$campo];
    if (!is_array($arquivo) || !isset($arquivo['error']) || !is_int($arquivo['error'])) {
        throw new RuntimeException('Envio de foto inválido.');
    }
    if ($arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK ||
        !is_string($arquivo['tmp_name'] ?? null) ||
        !is_uploaded_file($arquivo['tmp_name'])) {
        throw new RuntimeException('Erro ao receber a foto do cliente.');
    }

    $tamanho = filesize($arquivo['tmp_name']);
    if ($tamanho === false || $tamanho < 1 || $tamanho > 5 * 1024 * 1024) {
        throw new RuntimeException('A foto deve ter no máximo 5 MB e não pode estar vazia.');
    }

    $permitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    $imagem = @getimagesize($arquivo['tmp_name']);
    if (!isset($permitidos[$mime]) || $imagem === false || ($imagem['mime'] ?? '') !== $mime) {
        throw new RuntimeException('Foto inválida. Utilize JPG, PNG, GIF ou WEBP.');
    }

    // Usa a mesma pasta img/ dos gerentes, definida no config.php.
    if (!is_dir(UPLOAD_PATH) && !mkdir(UPLOAD_PATH, 0755, true) && !is_dir(UPLOAD_PATH)) {
        throw new RuntimeException('Não foi possível criar a pasta de fotos.');
    }

    $nome = 'cliente_' . bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], UPLOAD_PATH . $nome)) {
        throw new RuntimeException('Não foi possível salvar a foto do cliente.');
    }
    return $nome;
}

// Remove somente arquivos gerados pelo upload de clientes.
function remover_foto_cliente($nome): void
{
    if (!is_string($nome) || !preg_match('/\Acliente_[a-f0-9]{32}\.(jpg|png|gif|webp)\z/', $nome)) {
        return;
    }
    $arquivo = UPLOAD_PATH . $nome;
    if (is_file($arquivo) && !is_link($arquivo) && !@unlink($arquivo)) {
        error_log('[TECH AERO] Não foi possível remover a foto de cliente: ' . $nome);
    }
}

function preparar_dados_cliente($entrada)
{
    if (!is_array($entrada)) {
        throw new Exception('Preencha os dados do cliente.');
    }

    $campos = [
        'name' => ['Nome', 255],
        'cpf_cnpj' => ['CPF/CNPJ', 15],
        'birthdate' => ['Data de nascimento', 19],
        'address' => ['Endereço', 255],
        'hood' => ['Bairro', 100],
        'zip_code' => ['CEP', 8],
        'city' => ['Município', 100],
        'state' => ['UF', 2],
        'phone' => ['Telefone', 13],
        'mobile' => ['Celular', 13],
        'ie' => ['Inscrição estadual', 15],
    ];

    $dados = [];
    $faltando = [];
    foreach ($campos as $campo => $detalhes) {
        if (!isset($entrada[$campo]) || !is_scalar($entrada[$campo])) {
            $dados[$campo] = '';
        } else {
            $dados[$campo] = trim((string) $entrada[$campo]);
        }
        if (cadastro_em_branco($dados[$campo])) {
            $faltando[] = $detalhes[0];
        }
    }
    if ($faltando) {
        throw new Exception('Preencha os campos obrigatórios: ' . implode(', ', $faltando) . '.');
    }

    // As colunas cpf_cnpj, zip_code, phone e mobile não comportam algumas máscaras.
    // Salvar apenas dígitos evita truncamento no MySQL (ex.: CNPJ formatado tem 18 caracteres).
    foreach (['cpf_cnpj', 'zip_code', 'phone', 'mobile'] as $campo) {
        $dados[$campo] = cadastro_digitos($dados[$campo], $campos[$campo][0]);
    }
    $dados['state'] = strtoupper($dados['state']);

    if (!cadastro_cpf_valido($dados['cpf_cnpj']) && !cadastro_cnpj_valido($dados['cpf_cnpj'])) {
        throw new RuntimeException('CPF/CNPJ inválido. Confira os dígitos verificadores.');
    }
    if (strlen($dados['zip_code']) !== 8) {
        throw new Exception('O CEP deve conter 8 dígitos.');
    }
    if (!in_array(strlen($dados['phone']), [10, 11], true)) {
        throw new Exception('O telefone deve conter 10 ou 11 dígitos (com DDD).');
    }
    if (strlen($dados['mobile']) !== 11) {
        throw new Exception('O celular deve conter 11 dígitos (com DDD).');
    }
    if (!cadastro_uf_valida($dados['state'])) {
        throw new RuntimeException('Informe uma UF brasileira válida.');
    }

    $data = cadastro_data_nascimento($dados['birthdate']);
    $dados['birthdate'] = $data->format('Y-m-d H:i:s');

    foreach ($campos as $campo => $detalhes) {
        $tamanho = function_exists('mb_strlen') ? mb_strlen($dados[$campo], 'UTF-8') : strlen($dados[$campo]);
        if ($tamanho > $detalhes[1]) {
            throw new Exception('O campo ' . $detalhes[0] . ' excede o limite de ' . $detalhes[1] . ' caracteres.');
        }
    }

    return $dados;
}

function index()
{
    global $customers, $termo_pesquisa;
    $termo_pesquisa = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $customers = $termo_pesquisa !== ''
        ? search('customers', colunas_pesquisa_cliente(), $termo_pesquisa)
        : find_all('customers');
}

function view($id = null)
{
    global $customer;
    $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        redirecionar_cliente('Cliente inválido.');
    }
    $customer = find('customers', $id);
    if (!$customer) {
        redirecionar_cliente('Cliente não encontrado.');
    }
}

function add()
{
    global $customer;
    exigir_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $entrada = $_POST['customers'] ?? [];
    $customer = cadastro_reexibir($entrada, ['name','cpf_cnpj','birthdate','address','hood','zip_code','city','state','phone','mobile','ie']);
    $foto = null;
    try {
        validar_csrf_cliente();
        $dados = preparar_dados_cliente($entrada);
        $agora = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');
        $dados['created'] = $agora;
        $dados['modified'] = $agora;

        $foto = foto_cliente();
        $dados['foto'] = $foto;

        if (save('customers', $dados)) {
            redirecionar_cliente();
        }
        // Se o INSERT falhar, não deixa um arquivo sem registro.
        remover_foto_cliente($foto);
    } catch (Exception $e) {
        remover_foto_cliente($foto);
        avisar_cliente($e->getMessage());
    } catch (Throwable $e) {
        remover_foto_cliente($foto);
        error_log($e->getMessage());
        avisar_cliente('Não foi possível cadastrar o cliente.');
    }
}

function edit()
{
    global $customer;
    exigir_login();
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        redirecionar_cliente('Cliente inválido.');
    }

    $atual = find('customers', $id);
    if (!$atual) {
        redirecionar_cliente('Cliente não encontrado.');
    }
    $customer = $atual;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $entrada = is_array($_POST['customers'] ?? null) ? $_POST['customers'] : [];
    $customer = array_merge($atual, cadastro_reexibir($entrada, ['name','cpf_cnpj','birthdate','address','hood','zip_code','city','state','phone','mobile','ie']));
    $foto = null;
    try {
        validar_csrf_cliente();
        $dados = preparar_dados_cliente($entrada);
        $dados['modified'] = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');

        $foto = foto_cliente();
        // Sem novo arquivo, mantém a foto atual no banco.
        if ($foto !== null) {
            $dados['foto'] = $foto;
        }

        if (update('customers', $id, $dados)) {
            // Apaga a foto anterior somente após confirmar o UPDATE.
            if ($foto !== null) {
                remover_foto_cliente($atual['foto'] ?? null);
            }
            redirecionar_cliente();
        }
        remover_foto_cliente($foto);
    } catch (Exception $e) {
        remover_foto_cliente($foto);
        avisar_cliente($e->getMessage());
    } catch (Throwable $e) {
        remover_foto_cliente($foto);
        error_log($e->getMessage());
        avisar_cliente('Não foi possível editar o cliente.');
    }
}

function delete($id = null)
{
    exigir_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirecionar_cliente('Exclusão permitida somente por formulário.');
    }
    try {
        validar_csrf_cliente();
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            throw new Exception('Cliente inválido.');
        }
        $atual = find('customers', $id);
        if (!$atual) {
            throw new Exception('Cliente não encontrado.');
        }
        if (remove('customers', $id)) {
            remover_foto_cliente($atual['foto'] ?? null);
        }
    } catch (Exception $e) {
        avisar_cliente($e->getMessage());
    } catch (Throwable $e) {
        error_log($e->getMessage());
        avisar_cliente('Não foi possível excluir o cliente.');
    }
    redirecionar_cliente();
}
