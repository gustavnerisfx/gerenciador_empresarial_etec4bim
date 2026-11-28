<?php
require_once 'functions.php';
index();
include HEADER_TEMPLATE;
?>

<div class="container1 row justify-content-center">
  <div class="col-12 col-xl-10">
    <h2 class="mb-0 form-title">Clientes</h2>
    <hr class="mt-4 mb-4">

    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-2 mb-4">

      <!-- Pesquisa: disponível para todos -->
      <form action="index.php" method="get" class="flex-grow-1" style="max-width:480px;min-width:240px;">
        <div class="input-group">
          <input type="text" name="q" class="form-control" placeholder="Pesquisar por nome, CPF/CNPJ, cidade..."
            value="<?= esc_cliente($termo_pesquisa); ?>">

          <button type="submit" class="btn btn-secondary">
            Pesquisar
          </button>

          <?php if ($termo_pesquisa !== ''): ?>
            <a href="index.php" class="btn btn-outline-secondary" title="Limpar pesquisa">
              <i class="fa-solid fa-xmark"></i>
            </a>
          <?php endif; ?>
        </div>
      </form>

      <div class="d-flex gap-2">

        <!-- Somente usuários logados podem cadastrar -->
        <?php if (esta_logado()): ?>
          <a class="btn btn-secondary mt-2" href="add.php">
            <i class="fa-solid fa-user-plus me-1"></i>
            Novo Cliente
          </a>
        <?php endif; ?>

        <!-- Atualizar: disponível para todos -->
        <a class="btn btn-outline-secondary mt-2" href="index.php">
          <i class="fa-solid fa-rotate me-1"></i>
          Atualizar
        </a>

      </div>
    </header>

    <!-- Mensagens do sistema -->
    <?php if (!empty($_SESSION['message'])): ?>
      <div class="alert alert-<?= esc_cliente($_SESSION['type'] ?? 'danger'); ?> alert-dismissible fade show"
        role="alert">
        <?= esc_cliente($_SESSION['message']); ?>

        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>

      <?php unset($_SESSION['message'], $_SESSION['type']); ?>
    <?php endif; ?>

    <!-- Tabela de clientes -->
    <div class="card shadow-sm form-card mb-5">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th width="60">Foto</th>
              <th width="60">ID</th>
              <th width="25%">Nome</th>
              <th>CPF/CNPJ</th>
              <th>Município/UF</th>
              <th>Contato</th>
              <th>Atualizado em</th>
              <th class="text-end">Opções</th>
            </tr>
          </thead>

          <tbody>
            <?php if ($customers): ?>
              <?php foreach ($customers as $customer): ?>
                <tr>

                  <td>
                    <?php if (!empty($customer['foto'])): ?>

                      <img src="<?= htmlspecialchars(
                        UPLOAD_URL . $customer['foto'],
                        ENT_QUOTES,
                        'UTF-8'
                      ); ?>" alt="Foto de <?= htmlspecialchars(
                         $customer['name'],
                         ENT_QUOTES,
                         'UTF-8'
                       ); ?>"
                        style="width:49px;height:49px;object-fit:cover;border-radius:50%;">

                    <?php else: ?>

                      <i class="fa-solid fa-circle-user fa-2x text-secondary"></i>

                    <?php endif; ?>
                  </td>

                  <!-- ID -->
                  <td class="text-muted">
                    #<?= (int) $customer['id']; ?>
                  </td>

                  <!-- Nome -->
                  <td class="fw-semibold">
                    <?= esc_cliente($customer['name']); ?>
                  </td>

                  <!-- CPF/CNPJ -->
                  <td>
                    <?= esc_cliente(documento_cliente($customer['cpf_cnpj'])); ?>
                  </td>

                  <!-- Município/UF -->
                  <td>
                    <?= esc_cliente($customer['city']); ?>/<?= esc_cliente($customer['state']); ?>
                  </td>

                  <!-- Contato -->
                  <td>
                    <?= esc_cliente(telefone_cliente($customer['mobile'])); ?>
                  </td>

                  <!-- Atualização -->
                  <td class="text-muted small">
                    <?= esc_cliente(formatadata_cliente($customer['modified'], 'd/m/Y - H:i:s')); ?>
                  </td>

                  <!-- Ações -->
                  <td class="actions text-end">

                    <!-- Visualizar: disponível para todos -->
                    <a href="view.php?id=<?= (int) $customer['id']; ?>" class="btn btn-sm btn-custom mt-2 mb-2"
                      title="Visualizar">
                      <i class="fa fa-eye"></i>
                      Visualizar
                    </a>

                    <!-- Editar e excluir: somente usuários logados -->
                    <?php if (esta_logado()): ?>

                      <a href="edit.php?id=<?= (int) $customer['id']; ?>" class="btn btn-sm btn-custom mt-2 mb-2"
                        title="Editar">
                        <i class="fa fa-pencil"></i>
                        Editar
                      </a>

                      <button type="button" class="btn btn-sm btn-custom mt-2 mb-2" data-bs-toggle="modal"
                        data-bs-target="#delete-modal" data-delete-type="cliente"
                        data-delete-id="<?= (int) $customer['id']; ?>"
                        data-delete-name="<?= esc_cliente($customer['name']); ?>" title="Excluir">
                        <i class="fa fa-trash"></i>
                        Excluir
                      </button>

                    <?php endif; ?>

                  </td>
                </tr>
              <?php endforeach; ?>

            <?php else: ?>

              <tr>
                <td colspan="7" class="text-center text-muted py-5">
                  <i class="fa-solid fa-users-slash fa-2x mb-2 d-block"></i>

                  <?php if ($termo_pesquisa !== ''): ?>
                    Nenhum cliente encontrado para
                    "<?= esc_cliente($termo_pesquisa); ?>".
                  <?php else: ?>
                    Nenhum cliente cadastrado.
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
// Carrega o modal somente para usuários autenticados
if (esta_logado()) {
  include 'modal.php';
}

include FOOTER_TEMPLATE;
?>