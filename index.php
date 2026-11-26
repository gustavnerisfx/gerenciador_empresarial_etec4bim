<?php

require_once __DIR__ . '/inc/auth.php';

$erro = null;
$totais = ['customers' => 0, 'gerentes' => 0, 'usuarios' => 0];

try {
    $db = open_database();

    if (!$db) {
        $erro = "Não foi possível estabelecer conexão com o banco.";
    } else {
        foreach (array_keys($totais) as $tabela) {
            try {
                $res = $db->query('SELECT COUNT(*) FROM ' . tabela_sql($tabela));
                $totais[$tabela] = $res ? (int) $res->fetch_row()[0] : 0;
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        $db->close();
    }

} catch (Throwable $e) {
    error_log($e->getMessage());
    $erro = "Falha na conexão com o banco de dados.";
}

$conta = esta_logado() ? usuario_atual() : null;
$primeiro_nome = $conta ? explode(' ', trim($conta['nome']))[0] : null;

include HEADER_TEMPLATE;

?>

<div class="container1">

    <?php if (!$erro): ?>

        <section class="hero">
            <svg class="hero-radar" viewBox="0 0 400 400" fill="none" aria-hidden="true">
                <defs>
                    <radialGradient id="rg" cx="50%" cy="50%" r="50%">
                        <stop offset="0" stop-color="#38bdf8" stop-opacity=".0" />
                        <stop offset="1" stop-color="#38bdf8" stop-opacity=".25" />
                    </radialGradient>
                    <linearGradient id="sw" x1="200" y1="200" x2="200" y2="10" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#22d3ee" stop-opacity=".55" />
                        <stop offset="1" stop-color="#22d3ee" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <circle cx="200" cy="200" r="190" fill="url(#rg)" stroke="#38bdf8" stroke-opacity=".3" />
                <circle cx="200" cy="200" r="140" stroke="#38bdf8" stroke-opacity=".22" />
                <circle cx="200" cy="200" r="90" stroke="#38bdf8" stroke-opacity=".22" />
                <circle cx="200" cy="200" r="40" stroke="#38bdf8" stroke-opacity=".22" />
                <path d="M200 10V390M10 200H390" stroke="#38bdf8" stroke-opacity=".18" />
                <path d="M65 65L335 335M335 65L65 335" stroke="#38bdf8" stroke-opacity=".08" />
                <g class="sweep"><path d="M200 200L200 10A190 190 0 0 1 300 35Z" fill="url(#sw)" /></g>
                <circle cx="268" cy="118" r="4" fill="#fbbf24" /><circle cx="268" cy="118" r="10" stroke="#fbbf24" stroke-opacity=".4" />
                <circle cx="140" cy="262" r="3" fill="#34d399" /><circle cx="305" cy="240" r="3" fill="#22d3ee" />
            </svg>

            <div class="position-relative">
                <span class="page-eyebrow">Painel de controle</span>
                <h1>
                    <?php if ($primeiro_nome): ?>
                        Bem-vindo a bordo,<br><em><?= htmlspecialchars($primeiro_nome, ENT_QUOTES, 'UTF-8'); ?></em>.
                    <?php else: ?>
                        Bem-vindo <em>ao seu novo</em><br>gerenciador para sua empresa
                    <?php endif; ?>
                </h1>
                <p>Clientes, gerentes e usuários da TECH AERO reunidos em um só lugar — cadastros organizados, rápidos de encontrar e sempre atualizados.</p>
                <span class="status">Todos os sistemas operacionais</span>
            </div>
        </section>

        <div class="section-label">Clientes</div>
        <div class="row g-3">
            <?php if (esta_logado()): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="customers/add.php" class="index-buttom dashboard-tile">
                        <i class="fa fa-user-plus index-icon"></i>
                        <p class="index-p">Novo Cliente<small>Cadastrar um registro</small></p>
                    </a>
                </div>
            <?php endif; ?>
            <div class="col-6 col-md-4 col-lg-3">
                <a href="customers" class="index-buttom dashboard-tile">
                    <i class="fa fa-user-group index-icon"></i>
                    <p class="index-p">Clientes<small>Consultar e pesquisar</small></p>
                </a>
            </div>
        </div>

        <div class="section-label">Gerentes</div>
        <div class="row g-3">
            <?php if (esta_logado()): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="gerentes/add.php" class="index-buttom dashboard-tile">
                        <i class="fa fa-user-plus index-icon"></i>
                        <p class="index-p">Novo Gerente<small>Cadastrar um registro</small></p>
                    </a>
                </div>
            <?php endif; ?>
            <div class="col-6 col-md-4 col-lg-3">
                <a href="gerentes" class="index-buttom dashboard-tile">
                    <i class="fa fa-user-tie index-icon"></i>
                    <p class="index-p">Gerentes<small>Consultar e pesquisar</small></p>
                </a>
            </div>
        </div>

        <?php if (eh_admin()): ?>
            <div class="section-label">Usuários</div>
            <div class="row g-3">
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="usuarios/add.php" class="index-buttom dashboard-tile">
                        <i class="fa fa-user-plus index-icon"></i>
                        <p class="index-p">Novo Usuário<small>Conceder acesso</small></p>
                    </a>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="usuarios" class="index-buttom dashboard-tile">
                        <i class="fa fa-users-gear index-icon"></i>
                        <p class="index-p">Usuários<small>Perfis e permissões</small></p>
                    </a>
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>

        <div class="alert alert-danger" role="alert">
            <p class="mb-0">
                <b>ERRO:</b>
                Não foi possível conectar ao banco de dados!
                <br>
                <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        </div>

    <?php endif; ?>

</div>

<?php include FOOTER_TEMPLATE; ?>