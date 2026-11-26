// Eventos do Bootstrap 5: usando DOM nativo para evitar diferenças entre versões do jQuery.
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("delete-modal");

    if (modal) {
        const titulo = modal.querySelector(".modal-title");
        const mensagem = modal.querySelector(".modal-body");
        const formulario = modal.querySelector("form");
        const campoId = modal.querySelector('input[name="id"]');
        const botaoConfirmar = modal.querySelector("#confirm");
        const tipos = {
            gerente: "Gerente",
            usuario: "Usuário",
            cliente: "Cliente"
        };

        modal.addEventListener("show.bs.modal", function (event) {
            // Bootstrap entrega o botão que abriu o modal em relatedTarget.
            const acionador = event.relatedTarget;
            const id = acionador?.getAttribute("data-delete-id")?.trim() || "";
            const nome = acionador?.getAttribute("data-delete-name")?.trim() || "";
            const tipo = acionador?.getAttribute("data-delete-type") || "";
            const tipoExibicao = tipos[tipo];
            const idValido = /^[1-9]\d*$/.test(id);

            // Nunca manter o ID anterior quando outro modal for aberto.
            if (campoId) campoId.value = "";
            if (botaoConfirmar) botaoConfirmar.disabled = true;

            if (!idValido || !tipoExibicao || !formulario || !campoId) {
                if (titulo) titulo.textContent = "Não foi possível selecionar o registro";
                if (mensagem) mensagem.textContent = "Feche esta janela, atualize a página e tente novamente.";
                return;
            }

            const nomeExibicao = nome || "Nome não informado";
            if (titulo) titulo.textContent = `Excluir ${tipoExibicao}: ${nomeExibicao}`;
            if (mensagem) {
                mensagem.textContent = `Deseja realmente excluir ${nomeExibicao} (ID #${id})? Esta ação não poderá ser desfeita.`;
            }

            campoId.value = id;
            botaoConfirmar.disabled = false;
        });
    }

});

function previewFoto(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview) return;

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (event) {
            preview.src = event.target.result;
            preview.style.display = "block";
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = "";
        preview.style.display = "none";
    }
}

document.addEventListener("error", function (event) {
    const img = event.target;
    if (!(img instanceof HTMLImageElement) || !img.closest(".table")) return;
    const icone = document.createElement("i");
    icone.className = "fa-solid fa-circle-user fa-2x text-secondary";
    icone.title = img.alt || "";
    img.replaceWith(icone);
}, true);

// O perfil mantém a inicial do nome se uma foto falhar ao carregar.
function fallbackFotoPerfil(img) {
    if (img instanceof HTMLImageElement && img.classList.contains("profile-avatar-image")) {
        img.hidden = true;
    }
}
document.addEventListener("error", function (event) {
    fallbackFotoPerfil(event.target);
}, true);
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".profile-avatar-image").forEach(function (img) {
        if (img.complete && img.naturalWidth === 0) fallbackFotoPerfil(img);
    });
});

// Validação dos formulários CRUD, sem depender do CDN de máscaras.
function cpfCadastroValido(d) {
    if (!/^\d{11}$/.test(d) || /^(\d)\1+$/.test(d)) return false;
    for (let pos = 9; pos <= 10; pos++) {
        let soma = 0;
        for (let i = 0; i < pos; i++) soma += Number(d[i]) * (pos + 1 - i);
        const resto = (soma * 10) % 11;
        if ((resto === 10 ? 0 : resto) !== Number(d[pos])) return false;
    }
    return true;
}
function cnpjCadastroValido(d) {
    if (!/^\d{14}$/.test(d) || /^(\d)\1+$/.test(d)) return false;
    return [[5,4,3,2,9,8,7,6,5,4,3,2], [6,5,4,3,2,9,8,7,6,5,4,3,2]].every(pesos => {
        const resto = pesos.reduce((s, p, i) => s + p * Number(d[i]), 0) % 11;
        return (resto < 2 ? 0 : 11 - resto) === Number(d[pesos.length]);
    });
}
function mascaraCadastro(d, tipo) {
    if (tipo === 'cpf' || (tipo === 'documento' && d.length <= 11)) {
        return d.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2').replace(/(\.\d{3})(\d{1,2})$/, '$1-$2');
    }
    if (tipo === 'documento') {
        return d.replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2}\.\d{3})(\d)/, '$1.$2').replace(/^(\d{2}\.\d{3}\.\d{3})(\d)/, '$1/$2').replace(/(\/\d{4})(\d)/, '$1-$2');
    }
    if (tipo === 'cep') return d.replace(/^(\d{5})(\d)/, '$1-$2');
    if (tipo === 'telefone' || tipo === 'celular') {
        if (d.length <= 2) return d;
        const parte = d.slice(2), corte = tipo === 'celular' || d.length > 10 ? 5 : 4;
        return '(' + d.slice(0, 2) + ') ' + parte.slice(0, corte) + (parte.length > corte ? '-' + parte.slice(corte) : '');
    }
    return d;
}

document.addEventListener('DOMContentLoaded', function () {
    const ufs = new Set('AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'.split(' '));
    const mascaras = {cpf: 11, documento: 14, cep: 8, telefone: 11, celular: 11};
    document.querySelectorAll('form.crud-form').forEach(form => {
        const campos = Array.from(form.querySelectorAll('input:not([type="hidden"]):not(:disabled), select:not(:disabled)'));
        campos.forEach(campo => {
            const tipo = campo.dataset.validar;
            const erro = document.createElement('div');
            erro.id = 'erro-cadastro-' + campo.id;
            erro.className = 'field-error';
            erro.hidden = true;
            erro.setAttribute('aria-live', 'polite');
            campo.insertAdjacentElement('afterend', erro);
            campo.setAttribute('aria-describedby', [campo.getAttribute('aria-describedby'), erro.id].filter(Boolean).join(' '));
            let tocado = false;
            function validar(exibir) {
                campo.setCustomValidity('');
                let mensagem = '';
                const v = campo.value.trim();
                const d = v.replace(/\D/g, '');
                if (campo.required && !v) mensagem = 'Preencha este campo obrigatório.';
                else if (v && tipo === 'cpf' && !cpfCadastroValido(d)) mensagem = 'Informe um CPF válido.';
                else if (v && tipo === 'documento' && !cpfCadastroValido(d) && !cnpjCadastroValido(d)) mensagem = 'Informe um CPF ou CNPJ numérico válido.';
                else if (v && tipo === 'cep' && d.length !== 8) mensagem = 'Informe os 8 dígitos do CEP.';
                else if (v && tipo === 'telefone' && ![10,11].includes(d.length)) mensagem = 'Informe o DDD e 10 ou 11 dígitos.';
                else if (v && tipo === 'celular' && d.length !== 11) mensagem = 'Informe o DDD e os 11 dígitos.';
                else if (v && tipo === 'uf' && !ufs.has(v.toUpperCase())) mensagem = 'Informe uma UF brasileira válida.';
                else if (v && tipo === 'login' && !/^[a-zA-Z0-9._-]{3,50}$/.test(v)) mensagem = 'Use de 3 a 50 letras, números, pontos, hífens ou sublinhados.';
                else if (tipo === 'senha' && campo.value !== '' && (!v || new TextEncoder().encode(campo.value).length < 8 || new TextEncoder().encode(campo.value).length > 72)) mensagem = 'A senha deve conter de 8 a 72 bytes e não pode ter apenas espaços.';
                else if (tipo === 'foto' && campo.files?.length) {
                    const arquivo = campo.files[0];
                    if (arquivo.size > 5 * 1024 * 1024) mensagem = 'A foto deve ter no máximo 5 MB.';
                    else if (arquivo.type && !['image/jpeg','image/png','image/gif','image/webp'].includes(arquivo.type)) mensagem = 'Envie JPG, PNG, GIF ou WEBP.';
                }
                if (!mensagem && !campo.validity.valid) {
                    if (tipo === 'data' && campo.validity.rangeOverflow) mensagem = 'A data não pode estar no futuro.';
                    else mensagem = campo.validationMessage || 'Confira o valor informado.';
                }
                campo.setCustomValidity(mensagem);
                erro.hidden = !(exibir && mensagem);
                erro.textContent = exibir ? mensagem : '';
                if (exibir && mensagem) campo.setAttribute('aria-invalid', 'true');
                else campo.removeAttribute('aria-invalid');
            }
            campo.addEventListener('input', () => {
                if (tipo in mascaras) {
                    const original = campo.value;
                    const pos = campo.selectionStart;
                    const antes = original.slice(0, pos).replace(/\D/g, '').length;
                    campo.value = mascaraCadastro(original.replace(/\D/g, '').slice(0, mascaras[tipo]), tipo);
                    // Preserve a posição do cursor durante edições no meio do texto.
                    if (pos !== null && pos < original.length) {
                        let p = 0, n = 0;
                        while (p < campo.value.length && n < antes) if (/\d/.test(campo.value[p++])) n++;
                        campo.setSelectionRange(p, p);
                    }
                } else if (tipo === 'uf') campo.value = campo.value.toUpperCase();
                validar(tocado);
            });
            campo.addEventListener('blur', () => { tocado = true; validar(true); });
            campo.addEventListener('change', () => { tocado = true; validar(true); });
            campo.addEventListener('invalid', () => { tocado = true; validar(true); });
            validar(false);
        });
        // Também cobre preenchimento automático que não disparou input/change.
        form.addEventListener('submit', e => {
            campos.forEach(campo => campo.dispatchEvent(new Event('change')));
            if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); }
        });
    });
});
