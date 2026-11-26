<?php
// Validações compartilhadas dos formulários de cadastro e edição.
// O PHP é a autoridade final: as validações do navegador são apenas auxiliares.
function cadastro_cpf_valido(string $cpf): bool
{
    if (!preg_match('/^[0-9]{11}$/D', $cpf) || preg_match('/^([0-9])\1{10}$/D', $cpf)) return false;
    for ($pos = 9; $pos <= 10; $pos++) {
        $soma = 0;
        for ($i = 0; $i < $pos; $i++) $soma += (int) $cpf[$i] * ($pos + 1 - $i);
        $digito = ($soma * 10) % 11;
        if ($digito === 10) $digito = 0;
        if ($digito !== (int) $cpf[$pos]) return false;
    }
    return true;
}

function cadastro_cnpj_valido(string $cnpj): bool
{
    if (!preg_match('/^[0-9]{14}$/D', $cnpj) || preg_match('/^([0-9])\1{13}$/D', $cnpj)) return false;
    foreach ([[5,4,3,2,9,8,7,6,5,4,3,2], [6,5,4,3,2,9,8,7,6,5,4,3,2]] as $pesos) {
        $soma = 0;
        foreach ($pesos as $i => $peso) $soma += (int) $cnpj[$i] * $peso;
        $resto = $soma % 11;
        if (($resto < 2 ? 0 : 11 - $resto) !== (int) $cnpj[count($pesos)]) return false;
    }
    return true;
}

function cadastro_uf_valida(string $uf): bool
{
    return in_array($uf, ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'], true);
}

function cadastro_data_nascimento(string $valor): DateTimeImmutable
{
    $tz = new DateTimeZone('America/Sao_Paulo');
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor, $tz);
    if (!$data || $data->format('Y-m-d') !== $valor || $valor < '1000-01-01') {
        throw new RuntimeException('Informe uma data de nascimento válida.');
    }
    if ($data > new DateTimeImmutable('today', $tz)) {
        throw new RuntimeException('A data de nascimento não pode estar no futuro.');
    }
    return $data;
}

function cadastro_digitos(string $valor, string $rotulo): string
{
    // Aceita apenas dígitos e caracteres usuais das máscaras, não letras.
    if (!preg_match('~^[0-9.()/ +\-]*$~D', $valor)) {
        throw new RuntimeException('O campo ' . $rotulo . ' contém caracteres inválidos.');
    }
    return preg_replace('/[^0-9]/', '', $valor);
}

function cadastro_em_branco(string $valor): bool
{
    return $valor === '' || preg_match('/^\s*$/uD', $valor) === 1;
}

// Repõe apenas campos editáveis e strings após erros; nunca ID, foto ou senha.
function cadastro_reexibir($entrada, array $campos): array
{
    if (!is_array($entrada)) return [];
    $saida = [];
    foreach ($campos as $campo) {
        if (isset($entrada[$campo]) && is_string($entrada[$campo])) $saida[$campo] = $entrada[$campo];
    }
    return $saida;
}
