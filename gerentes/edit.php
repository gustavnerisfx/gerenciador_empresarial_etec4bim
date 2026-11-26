<?php
require_once 'functions.php';
require_once __DIR__ . '/../inc/csrf.php';

exigir_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !validar_formulario()) {
    http_response_code(403);
    exit('Formulário inválido.');
}

edit();
include HEADER_TEMPLATE;
?>


<div class="row justify-content-center mb-5 crud-form-layout">
  <div class="col-12 crud-form-shell">

    <h2 class="mb-3 form-title">Atualizar Gerente</h2>

    <?php if (!empty($_SESSION['message'])): ?>
      <div class="alert alert-<?= esc_gerente($_SESSION['type'] ?? 'danger'); ?> alert-dismissible fade show" role="alert">
        <?= esc_gerente($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
      </div>
      <?php unset($_SESSION['message'], $_SESSION['type']); ?>
    <?php endif; ?>


    <form class="crud-form" action="edit.php?id=<?= (int) $gerente['id']; ?>" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= esc_gerente(token_formulario()); ?>">
      <div class="card shadow-sm form-card">
        <div class="card-body">
          <p class="crud-form-note">Preencha todos os campos, exceto os indicados como opcionais.</p>

          <h5 class="text-muted mb-3">Dados pessoais</h5>
          <div class="row g-3">
            <div class="col-12 col-lg-4">
              <label for="foto" class="form-label">Foto (opcional)</label>
              <input type="file" class="form-control" id="foto" data-validar="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp"
                onchange="previewFoto(this, 'foto-preview')">
              <img id="foto-preview" src="<?php echo !empty($gerente['foto']) ? htmlspecialchars(UPLOAD_URL . rawurlencode(basename($gerente['foto'])), ENT_QUOTES, 'UTF-8') : ''; ?>"
                alt="Pré-visualização" onerror="this.style.display='none'"
                style="<?php echo !empty($gerente['foto']) ? '' : 'display:none;'; ?> margin-top:10px; max-width:100px; max-height:100px; border-radius:6px; object-fit:cover;">
            </div>

            <div class="col-12 col-lg-8">
              <label for="nome" class="form-label">Nome</label>
              <input type="text" class="form-control" id="nome" name="gerentes[nome]" maxlength="255"
                value="<?= htmlspecialchars($gerente['nome'] ?? ''); ?>" required>
            </div>

            <div class="col-12 col-sm-6">
              <label for="cpf" class="form-label">CPF</label>
              <input type="text" class="form-control" id="cpf" inputmode="numeric" placeholder="000.000.000-00" data-validar="cpf" name="gerentes[cpf]" maxlength="14"
                pattern="(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}\-[0-9]{2})" title="Informe um CPF válido com 11 dígitos"
                value="<?= esc_gerente(cpf_gerente($gerente['cpf'] ?? '')); ?>" required>
            </div>

            <div class="col-12 col-sm-6">
              <label for="datanasc" class="form-label">Nascimento</label>
              <input type="date" class="form-control" id="datanasc" data-validar="data" min="1000-01-01" max="<?= (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d'); ?>" name="gerentes[datanasc]"
                value="<?= esc_gerente(substr($gerente['datanasc'] ?? '', 0, 10)); ?>"
                required>
            </div>
          </div>

          <hr class="my-4">

          <h5 class="text-muted mb-3">Endereço</h5>
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <label for="endereco" class="form-label">Endereço</label>
              <input type="text" class="form-control" id="endereco" name="gerentes[endereco]" maxlength="255"
                value="<?= htmlspecialchars($gerente['endereco'] ?? ''); ?>" required>
            </div>

            <div class="col-12 col-md-6">
              <label for="bairro" class="form-label">Bairro</label>
              <input type="text" class="form-control" id="bairro" name="gerentes[bairro]" maxlength="100"
                value="<?= htmlspecialchars($gerente['bairro'] ?? ''); ?>" required>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
              <label for="cep" class="form-label">CEP</label>
              <input type="text" class="form-control" id="cep" inputmode="numeric" data-validar="cep" placeholder="00000-000" pattern="[0-9]{5}\-?[0-9]{3}" title="CEP com 8 dígitos" name="gerentes[cep]" maxlength="9"
                value="<?= esc_gerente(cep_gerente($gerente['cep'] ?? '')); ?>" required>
            </div>

            <div class="col-12 col-sm-6 col-lg-5">
              <label for="cidade" class="form-label">Município</label>
              <input type="text" class="form-control" id="cidade" name="gerentes[cidade]" maxlength="100"
                value="<?= htmlspecialchars($gerente['cidade'] ?? ''); ?>" required>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
              <label for="estado" class="form-label">UF</label>
              <input type="text" class="form-control" id="estado" data-validar="uf" name="gerentes[estado]" maxlength="2"
                pattern="[A-Za-z]{2}" title="Sigla do estado com 2 letras"
                value="<?= htmlspecialchars($gerente['estado'] ?? ''); ?>" required>
            </div>
          </div>

          <hr class="my-4">

          <h5 class="text-muted mb-3">Contato e trabalho</h5>
          <div class="row g-3">
            <div class="col-12 col-sm-6 col-lg-4">
              <label for="telefone" class="form-label">Telefone (opcional)</label>
              <input type="text" class="form-control" id="telefone" inputmode="tel" data-validar="telefone" pattern="(?:[0-9]{10,11}|\([0-9]{2}\) [0-9]{4,5}\-[0-9]{4})" title="Informe o DDD e 10 ou 11 dígitos" placeholder="(00) 0000-0000" name="gerentes[telefone]" maxlength="15"
                value="<?= esc_gerente(telefone($gerente['telefone'] ?? '')); ?>">
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
              <label for="celular" class="form-label">Celular</label>
              <input type="text" class="form-control" id="celular" inputmode="tel" data-validar="celular" pattern="(?:[0-9]{11}|\([0-9]{2}\) [0-9]{5}\-[0-9]{4})" title="Informe o DDD e 11 dígitos" placeholder="(00) 00000-0000" name="gerentes[celular]" maxlength="15"
                value="<?= esc_gerente(telefone($gerente['celular'] ?? '')); ?>" required>
            </div>

            <div class="col-12 col-lg-4">
              <label for="depto" class="form-label">Departamento</label>
              <input type="text" class="form-control" id="depto" name="gerentes[depto]" maxlength="100"
                value="<?= htmlspecialchars($gerente['depto'] ?? ''); ?>" required>
            </div>

            <div class="col-12 col-sm-6">
              <label for="created" class="form-label">Data de Cadastro</label>
              <input type="text" class="form-control" id="created" disabled
                value="<?= formatadata($gerente['created'], 'd/m/Y H:i:s'); ?>">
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