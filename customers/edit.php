<?php
require_once 'functions.php';

// Impede visitantes de editar clientes
exigir_login();

edit();

include HEADER_TEMPLATE;
?>


<div class="row justify-content-center mb-5 crud-form-layout">
  <div class="col-12 crud-form-shell">
    <h2 class="mb-3 form-title">Atualizar Cliente</h2>
    <?php if (!empty($_SESSION['message'])): ?>
      <div class="alert alert-<?= esc_cliente($_SESSION['type'] ?? 'danger'); ?> alert-dismissible fade show" role="alert">
        <?= esc_cliente($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>
      <?php unset($_SESSION['message'], $_SESSION['type']); ?>
    <?php endif; ?>

    <form class="crud-form" action="edit.php?id=<?= (int) $customer['id']; ?>" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= esc_cliente(csrf_cliente()); ?>">
      <div class="card shadow-sm form-card">
        <div class="card-body">
          <p class="crud-form-note">Preencha todos os campos, exceto os indicados como opcionais.</p>
          <h5 class="text-muted mb-3">Dados pessoais</h5>
          <div class="row g-3">
            <div class="col-12 col-lg-4">
              <label for="foto" class="form-label">Foto (opcional)</label>
              <input type="file" class="form-control" id="foto" data-validar="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp"
                onchange="previewFoto(this, 'foto-preview')">
              <img id="foto-preview" src="<?php echo !empty($customer['foto']) ? htmlspecialchars(UPLOAD_URL . rawurlencode(basename($customer['foto'])), ENT_QUOTES, 'UTF-8') : ''; ?>"
                alt="Pré-visualização" onerror="this.style.display='none'"
                style="<?php echo !empty($customer['foto']) ? '' : 'display:none;'; ?> margin-top:10px; max-width:100px; max-height:100px; border-radius:6px; object-fit:cover;">
            </div>
            <div class="col-12">
              <label for="name" class="form-label">Nome completo</label>
              <input type="text" class="form-control" id="name" name="customers[name]" maxlength="255"
                value="<?= esc_cliente($customer['name'] ?? ''); ?>" required>
            </div>
            <div class="col-12 col-sm-6">
              <label for="cpf_cnpj" class="form-label">CPF / CNPJ</label>
              <input type="text" class="form-control" id="cpf_cnpj" data-validar="documento" pattern="(?:[0-9]{11}|[0-9]{14}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}\-[0-9]{2}|[0-9]{2}\.[0-9]{3}\.[0-9]{3}\/[0-9]{4}\-[0-9]{2})" title="Informe um CPF ou CNPJ numérico válido" name="customers[cpf_cnpj]" maxlength="18"
                placeholder="CPF ou CNPJ" inputmode="numeric"
                value="<?= esc_cliente(documento_cliente($customer['cpf_cnpj'] ?? '')); ?>" required>
            </div>
            <div class="col-12 col-sm-6">
              <label for="birthdate" class="form-label">Data de nascimento</label>
              <input type="date" class="form-control" id="birthdate" data-validar="data" min="1000-01-01" max="<?= (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d'); ?>" name="customers[birthdate]"
                value="<?= esc_cliente(!empty($customer['birthdate']) ? substr($customer['birthdate'], 0, 10) : ''); ?>" required>
            </div>
          </div>

          <hr class="my-4">
          <h5 class="text-muted mb-3">Endereço</h5>
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label for="address" class="form-label">Endereço</label>
              <input type="text" class="form-control" id="address" name="customers[address]" maxlength="255"
                value="<?= esc_cliente($customer['address'] ?? ''); ?>" required>
            </div>
            <div class="col-12 col-md-6">
              <label for="hood" class="form-label">Bairro</label>
              <input type="text" class="form-control" id="hood" name="customers[hood]" maxlength="100"
                value="<?= esc_cliente($customer['hood'] ?? ''); ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
              <label for="zip_code" class="form-label">CEP</label>
              <input type="text" class="form-control" id="zip_code" data-validar="cep" placeholder="00000-000" pattern="[0-9]{5}\-?[0-9]{3}" title="CEP com 8 dígitos" name="customers[zip_code]" maxlength="9"
                inputmode="numeric" value="<?= esc_cliente(cep_cliente($customer['zip_code'] ?? '')); ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-5">
              <label for="city" class="form-label">Município</label>
              <input type="text" class="form-control" id="city" name="customers[city]" maxlength="100"
                value="<?= esc_cliente($customer['city'] ?? ''); ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
              <label for="state" class="form-label">UF</label>
              <input type="text" class="form-control" id="state" data-validar="uf" name="customers[state]" maxlength="2"
                pattern="[a-zA-Z]{2}" title="Sigla do estado com 2 letras"
                value="<?= esc_cliente($customer['state'] ?? ''); ?>" required>
            </div>
          </div>

          <hr class="my-4">
          <h5 class="text-muted mb-3">Contato e informações fiscais</h5>
          <div class="row g-3">
            <div class="col-12 col-sm-6 col-lg-4">
              <label for="phone" class="form-label">Telefone</label>
              <input type="text" class="form-control" id="phone" inputmode="tel" data-validar="telefone" pattern="(?:[0-9]{10,11}|\([0-9]{2}\) [0-9]{4,5}\-[0-9]{4})" title="Informe o DDD e 10 ou 11 dígitos" placeholder="(00) 0000-0000" name="customers[phone]" maxlength="15"
                value="<?= esc_cliente(telefone_cliente($customer['phone'] ?? '')); ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
              <label for="mobile" class="form-label">Celular</label>
              <input type="text" class="form-control" id="mobile" inputmode="tel" data-validar="celular" pattern="(?:[0-9]{11}|\([0-9]{2}\) [0-9]{5}\-[0-9]{4})" title="Informe o DDD e 11 dígitos" placeholder="(00) 00000-0000" name="customers[mobile]" maxlength="15"
                value="<?= esc_cliente(telefone_cliente($customer['mobile'] ?? '')); ?>" required>
            </div>
            <div class="col-12 col-lg-4">
              <label for="ie" class="form-label">Inscrição Estadual (IE)</label>
              <input type="text" class="form-control" id="ie" name="customers[ie]" maxlength="15"
                value="<?= esc_cliente($customer['ie'] ?? ''); ?>" required>
            </div>
          </div>
          
          <hr class="my-4">
          <div class="row g-3">
            <div class="col-12 col-sm-6">
              <label for="created" class="form-label">Data de cadastro (informativo)</label>
              <input type="text" class="form-control" id="created" disabled
                value="<?= esc_cliente(formatadata_cliente($customer['created'] ?? '', 'd/m/Y H:i:s')); ?>">
            </div>
          </div>
        </div>

        <div id="actions" class="card-footer bg-transparent d-flex gap-2">
          <button type="submit" class="btn btn-secondary">
            <i class="fa-solid fa-floppy-disk me-1"></i>Salvar
          </button>
          <a href="index.php" class="btn btn-outline-secondary">
            <i class="fa-solid fa-xmark me-1"></i>Cancelar
          </a>
        </div>

      </div>
    </form>
  </div>
</div>

<?php include FOOTER_TEMPLATE; ?>
