
<?php
require_once 'functions.php';
index();
include HEADER_TEMPLATE;
?>

<div class="container1 row justify-content-center">
  <div class="col-12 col-xl-10">

    <h2 class="mb-0 form-title">Usuários</h2>
    <hr class="mt-4 mb-4">

    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-2 mb-4">

      <form action="index.php" method="get" class="flex-grow-1"
        style="max-width:480px;min-width:240px;">

        <div class="input-group">

          <input type="text" name="q" class="form-control"
            placeholder="Pesquisar por nome ou login..."
            value="<?= esc_usuario($termo_pesquisa); ?>">

          <button type="submit" class="btn btn-secondary">
            Pesquisar
          </button>

          <?php if ($termo_pesquisa !== ''): ?>
            <a href="index.php"
              class="btn btn-outline-secondary"
              title="Limpar pesquisa">
              <i class="fa-solid fa-xmark"></i>
            </a>
          <?php endif; ?>

        </div>
      </form>

      <div class="d-flex gap-2">

        <a href="add.php" class="btn btn-secondary mt-2">
          <i class="fa-solid fa-user-plus me-1"></i>
          Novo Usuário
        </a>

        <a href="index.php" class="btn btn-outline-secondary mt-2">
          <i class="fa-solid fa-rotate me-1"></i>
          Atualizar
        </a>

      </div>
    </header>

    <?php if (!empty($_SESSION['message'])): ?>

      <div class="alert alert-<?= esc_usuario($_SESSION['type'] ?? 'danger'); ?> alert-dismissible fade show"
        role="alert">

        <?= esc_usuario($_SESSION['message']); ?>

        <button type="button"
          class="btn-close"
          data-bs-dismiss="alert"
          aria-label="Fechar">
        </button>

      </div>

      <?php unset($_SESSION['message'], $_SESSION['type']); ?>

    <?php endif; ?>

    <div class="card shadow-sm form-card mb-5">
      <div class="table-responsive">

        <table class="table table-hover align-middle mb-0">

          <thead>
            <tr>
              <th width="60">Foto</th>
              <th width="60">ID</th>
              <th width="25%">Nome</th>
              <th>Login</th>
              <th>Perfil</th>
              <th class="text-end">Opções</th>
            </tr>
          </thead>

          <tbody>

            <?php if ($usuarios): ?>
              <?php foreach ($usuarios as $registro): ?>

                <tr>

                  <td>

                    <?php if (
                      !empty($registro['foto']) &&
                      is_file(__DIR__ . '/fotos/' . basename($registro['foto']))
                    ): ?>

                      <img
                        src="<?= esc_usuario(BASEURL . 'usuarios/fotos/' . rawurlencode(basename($registro['foto']))); ?>"
                        alt="Foto de <?= esc_usuario($registro['nome']); ?>"
                        style="width:49px;height:49px;min-width:49px;max-width:49px;object-fit:cover;border-radius:50%;">

                    <?php else: ?>

                      <i class="fa-solid fa-circle-user fa-2x text-secondary"></i>

                    <?php endif; ?>

                  </td>

                  <td class="text-muted">
                    #<?= (int) $registro['id']; ?>
                  </td>

                  <td class="fw-semibold">
                    <?= esc_usuario($registro['nome']); ?>
                  </td>

                  <td>
                    <?= esc_usuario($registro['user']); ?>
                  </td>

                  <td>

                    <?php if (($registro['perfil'] ?? '') === 'admin'): ?>

                      <span class="badge bg-primary">
                        Administrador
                      </span>

                    <?php else: ?>

                      <span class="badge bg-secondary">
                        Comum
                      </span>

                    <?php endif; ?>

                  </td>

                  <td class="actions text-end">

                    <a href="view.php?id=<?= (int) $registro['id']; ?>"
                      class="btn btn-sm btn-custom mt-2 mb-2"
                      title="Visualizar">

                      <i class="fa fa-eye"></i>
                      Visualizar

                    </a>
                      
                    <a href="edit.php?id=<?= (int) $registro['id']; ?>"
                      class="btn btn-sm btn-custom mt-2 mb-2"
                      title="Editar">

                      <i class="fa fa-pencil"></i>
                      Editar

                    </a>

                    <?php if ((int) $registro['id'] !== (int) ($_SESSION['auth_id'] ?? 0)): ?>

                      <button type="button"
                        class="btn btn-sm btn-custom mt-2 mb-2"
                        data-bs-toggle="modal"
                        data-bs-target="#delete-modal"
                        data-delete-type="usuario"
                        data-delete-id="<?= (int) $registro['id']; ?>"
                        data-delete-name="<?= esc_usuario($registro['nome']); ?>"
                        title="Excluir">

                        <i class="fa fa-trash"></i>
                        Excluir

                      </button>

                    <?php endif; ?>

                  </td>
                </tr>

              <?php endforeach; ?>

            <?php else: ?>

              <tr>
                <td colspan="6" class="text-center text-muted py-5">

                  <i class="fa-solid fa-users-slash fa-2x mb-2 d-block"></i>

                  <?php if ($termo_pesquisa !== ''): ?>

                    Nenhum usuário encontrado para
                    "<?= esc_usuario($termo_pesquisa); ?>".

                  <?php else: ?>

                    Nenhum usuário cadastrado.

                  <?php endif; ?>

                </td>
              </tr>

            <?php endif; ?>

          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<?php
include 'modal.php';
include FOOTER_TEMPLATE;
?>
