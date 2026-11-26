<?php
require_once 'functions.php';
require_once __DIR__ . '/../inc/csrf.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validar_formulario()) {
    http_response_code(403);
    exit('Formulário inválido.');
}
edit();
include HEADER_TEMPLATE;
?>

<div class="row justify-content-center mb-5 crud-form-layout">
  <div class="col-12 crud-form-shell">
    <h2 class="mb-3 form-title">Atualizar Usuário</h2>

    <?php if (!empty($_SESSION['message'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc_usuario($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>
      <?php unset($_SESSION['message'], $_SESSION['type']); ?>
    <?php endif; ?>

    <form class="crud-form" action="edit.php?id=<?= (int) $usuario['id']; ?>" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= esc_usuario(token_formulario()); ?>">
      <div class="card shadow-sm form-card">
        <div class="card-body">
          <p class="crud-form-note">Preencha todos os campos, exceto a foto e a nova senha.</p>
          <h5 class="text-muted mb-3">Dados pessoais</h5>
          <div class="row g-3">
            <div class="col-12 col-lg-4">
              <label for="foto" class="form-label">Foto (opcional)</label>
              <input type="file" class="form-control" id="foto" data-validar="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp" onchange="previewFoto(this, 'foto-preview')">
              <?php if (!empty($usuario['foto'])): ?>
                <img id="foto-preview" src="<?= esc_usuario(BASEURL . 'usuarios/fotos/' . rawurlencode(basename($usuario['foto']))); ?>" alt="Foto de perfil" style="margin-top:10px; max-width:100px; max-height:100px; border-radius:6px; object-fit:cover;">
              <?php else: ?>
                <img id="foto-preview" src="" alt="Pré-visualização" style="display:none; margin-top:10px; max-width:100px; max-height:100px; border-radius:6px; object-fit:cover;">
              <?php endif; ?>
            </div>
            <div class="col-12 col-lg-8">
              <label for="nome" class="form-label">Nome completo</label>
              <input type="text" class="form-control" id="nome" name="usuario[nome]" maxlength="50" value="<?= esc_usuario($usuario['nome'] ?? ''); ?>" required>
            </div>
          </div>
          <hr class="my-4">
          <h5 class="text-muted mb-3">Dados de acesso</h5>
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label for="user" class="form-label">Usuário (login)</label>
              <input type="text" class="form-control" id="user" data-validar="login" minlength="3" pattern="[a-zA-Z0-9._\-]{3,50}" title="3 a 50 caracteres: letras, números, ponto, hífen ou sublinhado" name="usuario[user]" maxlength="50" autocomplete="username" value="<?= esc_usuario($usuario['user'] ?? ''); ?>" required>
            </div>
            <div class="col-12 col-md-6">
              <label for="password" class="form-label">Nova senha (deixe em branco para manter)</label>
              <input type="password" class="form-control" id="password" data-validar="senha" name="usuario[password]" minlength="8" maxlength="72" autocomplete="new-password">
            </div>
            <div class="col-12 col-md-6">
              <label for="perfil" class="form-label">Perfil de acesso</label>
              <select class="form-select" id="perfil" name="usuario[perfil]" required>
                <option value="comum" <?= ($usuario['perfil'] ?? '') === 'comum' ? 'selected' : ''; ?>>Usuário comum</option>
                <option value="admin" <?= ($usuario['perfil'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrador</option>
              </select>
            </div>
          </div>
        </div>
        <div id="actions" class="card-footer bg-transparent d-flex gap-2">
          <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar</button>
          <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark me-1"></i>Cancelar</a>
        </div>
      </div>
    </form>
  </div>
</div>
<?php include FOOTER_TEMPLATE; ?>
