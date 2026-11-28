<?php
// Camada de acesso ao banco: somente tabelas e colunas conhecidas podem integrar SQL dinâmico.

function campos_banco(): array
{
    return [
        'gerentes' => [
            'id', 'foto', 'nome', 'cpf', 'datanasc',
            'depto', 'cep', 'cidade', 'estado', 'bairro',
            'endereco', 'telefone', 'celular',
            'created', 'modified'
        ],

        'customers' => [
            'id', 'foto', 'name', 'cpf_cnpj',
            'birthdate', 'address', 'hood', 'zip_code',
            'city', 'state', 'phone', 'mobile', 'ie',
            'created', 'modified'
        ],

        'usuarios' => [
            'id', 'nome', 'user', 'password',
            'foto', 'perfil'
        ],
    ];
}


function tabela_sql(string $tabela): string
{
    if (!array_key_exists($tabela, campos_banco())) {
        throw new InvalidArgumentException('Tabela inválida.');
    }
    return '`' . $tabela . '`';
}

function coluna_sql(string $tabela, string $coluna): string
{
    if (!in_array($coluna, campos_banco()[$tabela] ?? [], true)) {
        throw new InvalidArgumentException('Coluna inválida.');
    }
    return '`' . $coluna . '`';
}

function open_database(): mysqli
{
    // Garante que falhas de consultas disparem exceções em todas as versões compatíveis.
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
    $conn->set_charset('utf8mb4');
    return $conn;
}

function close_database(mysqli $conn): void
{
    $conn->close();
}

function erro_banco(Throwable $erro): void
{
    error_log('[TECH AERO] ' . $erro->getMessage());
    $_SESSION['message'] = 'Não foi possível concluir a operação no banco de dados.';
    $_SESSION['type'] = 'danger';
}

function find(string $table, $id = null)
{
    $nomeTabela = tabela_sql($table);
    try {
        $db = open_database();
        if ($id !== null) {
            $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) return null;
            $stmt = $db->prepare("SELECT * FROM $nomeTabela WHERE `id` = ? LIMIT 1");
            $stmt->bind_param('i', $id);
        } else {
            $stmt = $db->prepare("SELECT * FROM $nomeTabela ORDER BY `id` DESC");
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $registros = $id !== null ? ($res->fetch_assoc() ?: null) : $res->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $registros;
    } catch (Throwable $e) {
        erro_banco($e);
        return $id === null ? [] : null;
    } finally {
        if (isset($db)) $db->close();
    }
}

function find_all(string $table): array
{
    return find($table) ?: [];
}

function search(string $table, array $colunas, string $termo): array
{
    $termo = trim($termo);
    if ($termo === '') return find_all($table);
    $nomeTabela = tabela_sql($table);
    if (!$colunas) return [];

    $condicoes = array_map(static fn($c) => coluna_sql($table, $c) . ' LIKE ?', $colunas);
    $sql = "SELECT * FROM $nomeTabela WHERE " . implode(' OR ', $condicoes) . ' ORDER BY `id` DESC';
    $termoLike = '%' . addcslashes($termo, '%_\\') . '%';
    $params = array_fill(0, count($colunas), $termoLike);

    try {
        $db = open_database();
        $stmt = $db->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
        $retorno = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $retorno;
    } catch (Throwable $e) {
        erro_banco($e);
        return [];
    } finally {
        if (isset($db)) $db->close();
    }
}

function dados_sql(string $table, $data): array
{
    if (!is_array($data) || !$data) throw new InvalidArgumentException('Dados inválidos.');
    $saida = [];
    foreach ($data as $campo => $valor) {
        coluna_sql($table, (string) $campo);
        if ($campo === 'id') throw new InvalidArgumentException('O identificador não pode ser alterado.');
        if ($valor !== null && !is_scalar($valor)) throw new InvalidArgumentException('Valor inválido.');
        $saida[$campo] = $valor === null ? null : (string) $valor;
    }
    return $saida;
}

function save(string $table, array $data): bool
{
    try {
        $nomeTabela = tabela_sql($table);
        $dados = dados_sql($table, $data);
        $colunas = array_map(fn($campo) => coluna_sql($table, $campo), array_keys($dados));
        $campos = implode(', ', $colunas);
        $marcadores = implode(', ', array_fill(0, count($dados), '?'));
        $db = open_database();
        $stmt = $db->prepare("INSERT INTO $nomeTabela ($campos) VALUES ($marcadores)");
        $valores = array_values($dados);
        $stmt->bind_param(str_repeat('s', count($valores)), ...$valores);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = 'Registro cadastrado com sucesso.';
        $_SESSION['type'] = 'success';
        return true;
    } catch (Throwable $e) {
        erro_banco($e);
        return false;
    } finally {
        if (isset($db)) $db->close();
    }
}

function update(string $table, $id, array $data): bool
{
    try {
        $nomeTabela = tabela_sql($table);
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) throw new InvalidArgumentException('ID inválido.');
        $dados = dados_sql($table, $data);
        $sets = array_map(fn($c) => coluna_sql($table, $c) . ' = ?', array_keys($dados));
        $db = open_database();
        $stmt = $db->prepare("UPDATE $nomeTabela SET " . implode(', ', $sets) . ' WHERE `id` = ?');
        $valores = array_values($dados);
        $valores[] = $id;
        $stmt->bind_param(str_repeat('s', count($dados)) . 'i', ...$valores);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = 'Registro atualizado com sucesso.';
        $_SESSION['type'] = 'success';
        return true;
    } catch (Throwable $e) {
        erro_banco($e);
        return false;
    } finally {
        if (isset($db)) $db->close();
    }
}

function remove(string $table, $id): bool
{
    try {
        $nomeTabela = tabela_sql($table);
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) throw new InvalidArgumentException('ID inválido.');
        $db = open_database();
        $stmt = $db->prepare("DELETE FROM $nomeTabela WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $removidos = $stmt->affected_rows;
        $stmt->close();
        if ($removidos < 1) {
            $_SESSION['message'] = 'Registro não encontrado.';
            $_SESSION['type'] = 'danger';
            return false;
        }
        $_SESSION['message'] = 'Registro removido com sucesso.';
        $_SESSION['type'] = 'success';
        return true;
    } catch (Throwable $e) {
        erro_banco($e);
        return false;
    } finally {
        if (isset($db)) $db->close();
    }
}

// Função legada mantida apenas para compatibilidade; novas consultas devem usar search().
function filter(string $table, $p = null): array
{
    throw new BadMethodCallException('Utilize search() com parâmetros preparados.');
}

function clear_messages(): void
{
    unset($_SESSION['message'], $_SESSION['type']);
}
