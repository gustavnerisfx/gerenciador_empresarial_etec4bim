<?php
// Componente da navbar: usa somente a conta autenticada, nunca um ID vindo da URL.
require_once __DIR__ . '/csrf.php';
$perfilConta = usuario_atual();
if ($perfilConta === null) {
    return;
}

$escPerfil = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$nomePerfil = trim((string) $perfilConta['nome']);
$nomePerfil = $nomePerfil !== '' ? $nomePerfil : 'Usuário';
$loginPerfil = (string) $perfilConta['user'];
$adminPerfil = $perfilConta['perfil'] === 'admin';
$rotuloPerfil = $adminPerfil ? 'Administrador' : 'Usuário comum';
$classePerfil = $adminPerfil ? 'is-admin' : 'is-user';

// As imagens são armazenadas em usuarios/fotos, não no diretório img dos gerentes.
$arquivoPerfil = (string) ($perfilConta['foto'] ?? '');
$urlFotoPerfil = null;
if ($arquivoPerfil !== '' && preg_match('/^[a-zA-Z0-9._-]+\.(?:jpe?g|png|gif|webp)$/iD', $arquivoPerfil)) {
    $caminhoFoto = ABSPATH . 'usuarios/fotos/' . $arquivoPerfil;
    if (is_file($caminhoFoto) && is_readable($caminhoFoto)) {
        $urlFotoPerfil = BASEURL . 'usuarios/fotos/' . rawurlencode($arquivoPerfil);
    }
}

// O avatar continua funcionando para contas sem foto e sem a extensão mbstring.
preg_match('/^./us', $nomePerfil, $primeiraLetra);
$inicialPerfil = $primeiraLetra[0] ?? 'U';
$inicialPerfil = function_exists('mb_strtoupper') ? mb_strtoupper($inicialPerfil, 'UTF-8') : strtoupper($inicialPerfil);
?>
<div class="nav-profile dropdown">
    <button class="nav-profile-trigger" id="profileDropdown" type="button"
            data-bs-toggle="dropdown" aria-expanded="false" aria-controls="profileMenu"
            aria-label="Abrir perfil de <?= $escPerfil($nomePerfil); ?>" title="Minha conta">
        <span class="profile-avatar profile-avatar-sm" aria-hidden="true">
            <span><?= $escPerfil($inicialPerfil); ?></span>
            <?php if ($urlFotoPerfil !== null): ?>
                <img src="<?= $escPerfil($urlFotoPerfil); ?>" alt="" width="40" height="40" class="profile-avatar-image">
            <?php endif; ?>
        </span>
        <span class="profile-online-dot" aria-hidden="true"></span>
    </button>

    <div class="dropdown-menu dropdown-menu-end nav-profile-menu" id="profileMenu" aria-labelledby="profileDropdown">
        <div class="profile-menu-heading">
            <span>MINHA CONTA</span>
            <span class="profile-session"><span aria-hidden="true"></span> Conectado</span>
        </div>

        <div class="profile-identity">
            <span class="profile-avatar profile-avatar-lg" aria-hidden="true">
                <span><?= $escPerfil($inicialPerfil); ?></span>
                <?php if ($urlFotoPerfil !== null): ?>
                    <img src="<?= $escPerfil($urlFotoPerfil); ?>" alt="" width="64" height="64" class="profile-avatar-image">
                <?php endif; ?>
            </span>
            <div class="profile-identity-text">
                <strong class="profile-name"><?= $escPerfil($nomePerfil); ?></strong>
                <span class="profile-login">@<?= $escPerfil($loginPerfil); ?></span>
            </div>
        </div>

        <div class="profile-access">
            <span class="profile-access-icon" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
            <div class="profile-access-text">
                <span>Nível de permissão</span>
                <strong class="profile-role <?= $classePerfil; ?>"><?= $escPerfil($rotuloPerfil); ?></strong>
            </div>
        </div>

        <div class="profile-menu-divider"></div>
        <form action="<?= $escPerfil(BASEURL . 'inc/logout.php'); ?>" method="post" class="m-0">
            <input type="hidden" name="csrf_token" value="<?= $escPerfil(token_formulario()); ?>">
            <button type="submit" class="dropdown-item profile-logout">
                <span class="profile-logout-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></span>
                <span>Sair da conta</span>
                <i class="fa-solid fa-chevron-right profile-logout-arrow" aria-hidden="true"></i>
            </button>
        </form>
    </div>
</div>
