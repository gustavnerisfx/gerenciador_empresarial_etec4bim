<?php
require_once 'functions.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
  avisar_usuario('ID de usuário inválido.');
  header('Location: index.php', true, 303);
  exit;
}
view($id);
if (!$usuario) {
  avisar_usuario('Usuário não encontrado.');
  header('Location: index.php', true, 303);
  exit;
}
include HEADER_TEMPLATE;
?>

<div class="row justify-content-center mb-5">
  <div class="col-12 col-xl-8 col-xxl-7">
    <div class="card shadow-sm form-card">
      <div class="card-body">


        <div class="view-header text-center">

          <?php if (
            !empty($usuario['foto']) &&
            is_file(UPLOAD_PATH . basename($usuario['foto']))
          ): ?>

            <img
              src="<?= htmlspecialchars(UPLOAD_URL . rawurlencode(basename($usuario['foto'])), ENT_QUOTES, 'UTF-8'); ?>"
              alt="Foto de <?= htmlspecialchars($usuario['nome']); ?>" class="view-avatar">

          <?php else: ?>

            <i class="fa-solid fa-circle-user view-avatar-placeholder"></i>

          <?php endif; ?>

          <h2 class="view-nome">
            <?= htmlspecialchars($usuario['nome']); ?>
          </h2>

          <span class="view-id">
            Gerente #<?= (int) $usuario['id']; ?>
          </span>

        </div>


        <hr class="my-4">
        <h5 class="text-muted mb-3">Dados de acesso</h5>
        <div class="row g-3">
          <div class="col-md-6 view-field"><span class="view-label">Login</span><span
              class="view-value"><?= esc_usuario($usuario['user']); ?></span></div>
          <div class="col-md-6 view-field"><span class="view-label">Perfil</span><span
              class="view-value"><?= ($usuario['perfil'] ?? '') === 'admin' ? 'Administrador' : 'Usuário comum'; ?></span>
          </div>
        </div>
      </div>
      <div id="actions" class="card-footer bg-transparent d-flex justify-content-center gap-2">
        <a href="edit.php?id=<?= (int) $usuario['id']; ?>" class="btn btn-secondary"><i
            class="fa-solid fa-pen-to-square me-1"></i>Editar</a>
        <a href="index.php" class="btn btn-outline-secondary"><i
            class="fa-solid fa-arrow-rotate-left me-1"></i>Voltar</a>
      </div>
    </div>
  </div>
</div>
<?php include FOOTER_TEMPLATE; ?>