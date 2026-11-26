<?php
require_once __DIR__ . '/csrf.php';

if (esta_logado()) {
    header('Location: ' . BASEURL . 'index.php');
    exit;
}

include HEADER_TEMPLATE;
?>

<div id="actions" class="mt-5 mb-5">

    <span class="page-eyebrow">Acesso restrito</span>
    <h2 class="mt-2">Entrar no sistema</h2>

    <?php if (!empty($_SESSION['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars(in_array($_SESSION['type'] ?? 'danger', ['danger', 'warning', 'success', 'info'], true) ? $_SESSION['type'] : 'danger', ENT_QUOTES, 'UTF-8'); ?>" role="alert">
            <?= htmlspecialchars(
                $_SESSION['message'],
                ENT_QUOTES,
                'UTF-8'
            ); ?>
        </div>

        <?php
        unset($_SESSION['message'], $_SESSION['type']);
        ?>
    <?php endif; ?>

    <form action="valida.php" method="post">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                token_formulario(),
                ENT_QUOTES,
                'UTF-8'
            ); ?>"
        >

        <div class="row">

            <div class="form-floating col-12 mb-2">
                <input
                    type="text"
                    class="form-control"
                    id="log"
                    placeholder="Usuário"
                    name="login"
                    maxlength="50"
                    autocomplete="username"
                    required
                >
                <label for="log">Usuário</label>
            </div>

            <div class="form-floating col-12 mb-2">
                <input
                    type="password"
                    class="form-control"
                    id="pass"
                    placeholder="Senha"
                    name="senha"
                    autocomplete="current-password"
                    required
                >
                <label for="pass">Senha</label>
            </div>

            <div class="col-12 mb-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="fa-solid fa-user-check"></i>
                    Conectar
                </button>

                <a href="<?= BASEURL; ?>index.php"
                   class="btn btn-light">
                    Cancelar
                </a>
            </div>

        </div>
    </form>
</div>

<?php include FOOTER_TEMPLATE; ?>
