<?php require_once __DIR__ . '/../inc/csrf_exclusao.php'; ?>
<div class="modal fade" id="delete-modal" data-bs-backdrop="static" data-bs-keyboard="false"
     tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="modalLabel">Excluir gerente?</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">Selecione o registro que deseja excluir.</div>
            <div class="modal-footer">
                <form action="delete.php" method="post" class="d-inline">
                    <input type="hidden" name="id" id="delete-record-id" value="">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(token_exclusao(), ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" id="confirm" class="btn btn-custom" disabled>
                        <i class="fa-solid fa-circle-check"></i> Sim
                    </button>
                </form>
                <button type="button" id="cancel" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="fa-solid fa-circle-xmark"></i> Não
                </button>
            </div>
        </div>
    </div>
</div>
