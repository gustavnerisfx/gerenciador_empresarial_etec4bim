<?php
require_once 'functions.php';
view($_GET['id'] ?? null);
include HEADER_TEMPLATE;
?>

<div class="container1 row justify-content-center mb-5">
  <div class="col-12 col-xl-8 col-xxl-7">
    <div class="card shadow-sm form-card">
      <div class="card-body">


        <div class="view-header text-center">

          <?php if (
            !empty($customer['foto']) &&
            is_file(UPLOAD_PATH . basename($customer['foto']))
          ): ?>

            <img
              src="<?= htmlspecialchars(UPLOAD_URL . rawurlencode(basename($customer['foto'])), ENT_QUOTES, 'UTF-8'); ?>"
              alt="Foto de <?= htmlspecialchars($customer['name']); ?>" class="view-avatar">

          <?php else: ?>

            <i class="fa-solid fa-circle-user view-avatar-placeholder"></i>

          <?php endif; ?>

          <h2 class="view-nome">
            <?= htmlspecialchars($customer['name']); ?>
          </h2>

          <span class="view-id">
            Gerente #<?= (int) $customer['id']; ?>
          </span>

        </div>


        <hr class="my-4">
        <h5 class="text-muted mb-3">Dados pessoais</h5>
        <div class="row g-3 mb-1">
          <div class="col-md-6 view-field">
            <span class="view-label">CPF/CNPJ</span>
            <span class="view-value"><?= esc_cliente(documento_cliente($customer['cpf_cnpj'])); ?></span>
          </div>
          <div class="col-md-6 view-field">
            <span class="view-label">Data de nascimento</span>
            <span class="view-value"><?= esc_cliente(formatadata_cliente($customer['birthdate'])); ?></span>
          </div>
        </div>

        <hr class="my-4">
        <h5 class="text-muted mb-3">Endereço</h5>
        <div class="row g-3 mb-1">
          <div class="col-md-6 view-field">
            <span class="view-label">Endereço</span>
            <span class="view-value"><?= esc_cliente($customer['address']); ?></span>
          </div>
          <div class="col-md-4 view-field">
            <span class="view-label">Bairro</span>
            <span class="view-value"><?= esc_cliente($customer['hood']); ?></span>
          </div>
          <div class="col-md-2 view-field">
            <span class="view-label">CEP</span>
            <span class="view-value"><?= esc_cliente(cep_cliente($customer['zip_code'])); ?></span>
          </div>
          <div class="col-md-10 view-field">
            <span class="view-label">Município</span>
            <span class="view-value"><?= esc_cliente($customer['city']); ?></span>
          </div>
          <div class="col-md-2 view-field">
            <span class="view-label">UF</span>
            <span class="view-value"><?= esc_cliente($customer['state']); ?></span>
          </div>
        </div>

        <hr class="my-4">
        <h5 class="text-muted mb-3">Contato e informações fiscais</h5>
        <div class="row g-3 mb-1">
          <div class="col-md-4 view-field">
            <span class="view-label">Telefone</span>
            <span class="view-value"><?= esc_cliente(telefone_cliente($customer['phone'])); ?></span>
          </div>
          <div class="col-md-4 view-field">
            <span class="view-label">Celular</span>
            <span class="view-value"><?= esc_cliente(telefone_cliente($customer['mobile'])); ?></span>
          </div>
          <div class="col-md-4 view-field">
            <span class="view-label">Inscrição Estadual (IE)</span>
            <span class="view-value"><?= esc_cliente($customer['ie']); ?></span>
          </div>
        </div>

        <hr class="my-4">
        <h5 class="text-muted mb-3">Sistema</h5>
        <div class="row g-3">
          <div class="col-md-6 view-field">
            <span class="view-label">Data de cadastro</span>
            <span
              class="view-value"><?= esc_cliente(formatadata_cliente($customer['created'], 'd/m/Y H:i:s')); ?></span>
          </div>
          <div class="col-md-6 view-field">
            <span class="view-label">Última modificação</span>
            <span
              class="view-value"><?= esc_cliente(formatadata_cliente($customer['modified'], 'd/m/Y H:i:s')); ?></span>
          </div>
        </div>
      </div>

      <div id="actions" class="card-footer bg-transparent d-flex justify-content-center gap-2">
        <?php if (esta_logado()): ?>
          <a href="edit.php?id=<?= $customer['id']; ?>" class="btn btn-secondary">
            <i class="fa-solid fa-pen-to-square me-1"></i>Editar
          </a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary">
          <i class="fa-solid fa-arrow-rotate-left me-1"></i>Voltar
        </a>
      </div>
    </div>
  </div>
</div>

<?php include FOOTER_TEMPLATE; ?>