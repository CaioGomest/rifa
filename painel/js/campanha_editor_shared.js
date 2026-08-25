// JS compartilhado pelas 3 variantes novas de criação/edição de campanha
// (campanha_novo.php, campanha_novo2.php, campanha_novo3.php).
// Depende de: window.CSRF_CAMPANHA (token de sessão impresso pela página),
// um <form id="formCampanha"> com os campos das seções, e um
// <iframe id="previewFrame"> apontando pra ../campanha.php?id=X&preview=1.

let _debouncePreview = null;
let _debounceRascunho = null;
let _salvandoRascunho = false;

// ---------- Formatação de campos ----------

function formatPrice(input) {
    let value = input.value.replace(/[^\d.,]/g, '');
    if (value === '') { input.value = ''; return; }
    if (value.includes(',')) {
        let parts = value.split(',');
        if (parts.length > 2) parts = [parts[0], parts.slice(1).join('')];
        if (parts[1] && parts[1].length > 2) parts[1] = parts[1].substring(0, 2);
        if (parts[0]) {
            let inteiro = parts[0].replace(/\D/g, '');
            if (inteiro.length > 3) inteiro = inteiro.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            parts[0] = inteiro;
        }
        input.value = parts.join(',');
    } else if (value.includes('.')) {
        if (value.match(/^\d{1,3}\.\d{1,2}$/)) {
            input.value = value.replace('.', ',');
        } else if (value.match(/^\d{1,3}(\.\d{3})+$/)) {
            input.value = value;
        } else {
            let numeros = value.replace(/\./g, '');
            if (numeros.length > 3) numeros = numeros.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            input.value = numeros;
        }
    } else if (value.length > 3) {
        input.value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    } else {
        input.value = value;
    }
}

function formatNumber(input) {
    let value = input.value.replace(/\D/g, '');
    input.value = value ? value.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
}

function limparFormatacaoNumeros(form) {
    ['quantidade_numeros', 'compra_minima', 'compra_maxima', 'quantidade_ranking', 'numero_sorteio'].forEach(nome => {
        const campo = form.querySelector(`[name="${nome}"]`);
        if (campo && campo.value) campo.value = campo.value.replace(/\./g, '');
    });
    const preco = form.querySelector('[name="preco"]');
    if (preco && preco.value) preco.value = preco.value.replace(/\./g, '').replace(',', '.');
}

// ---------- Imagens ----------

function previewImagem(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.classList.remove('hidden');
            preview.querySelector('img').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function previewGaleria(input) {
    const preview = document.getElementById('preview-galeria');
    preview.innerHTML = '';
    if (!input.files) return;
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'relative group';
            div.innerHTML = `<img src="${e.target.result}" class="w-full h-32 object-cover rounded-xl shadow">`;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}

function removerImagemPrincipal(button) {
    if (!confirm('Remover esta imagem?')) return;
    button.closest('#wrap-imagem-principal').remove();
    document.querySelector('[name="caminho_imagem_atual"]').value = '';
    atualizarPreview();
}

function removerImagemGaleria(button, index) {
    if (!confirm('Remover esta imagem?')) return;
    button.closest('.relative').remove();
    const campo = document.querySelector('[name="galeria_imagens_atual"]');
    if (campo) {
        const imagens = campo.value.split(',');
        imagens.splice(index, 1);
        campo.value = imagens.filter(i => i).join(',');
    }
    atualizarPreview();
}

// ---------- Pacote Promocional / Exclusivo (linhas dinâmicas) ----------

function calcularValorPacotePromocional(input) {
    const linha = input.closest('.ce-linha-dinamica');
    const bilhete = parseFloat(linha.querySelector('[name="valor_bilhete_promocional[]"]').value) || 0;
    const qtd = parseInt(linha.querySelector('[name="quantidade_desconto_promocional[]"]').value) || 0;
    linha.querySelector('[name="valor_desconto_promocional[]"]').value = (bilhete * qtd).toFixed(2);
}

function calcularValorPacoteExclusivo(input) {
    const linha = input.closest('.ce-linha-dinamica');
    const bilheteStr = linha.querySelector('[name="valor_bilhete_exclusivo[]"]').value.replace(/\./g, '').replace(',', '.');
    const qtdStr = linha.querySelector('[name="quantidade_desconto_exclusivo[]"]').value.replace(/\./g, '');
    const bilhete = parseFloat(bilheteStr) || 0;
    const qtd = parseInt(qtdStr) || 0;
    const codigo = linha.querySelector('[name="codigo_desconto_exclusivo[]"]');
    linha.querySelector('[name="valor_desconto_exclusivo[]"]').value = (bilhete * qtd).toFixed(2).replace('.', ',');
    if (codigo && !codigo.value) codigo.value = gerarCodigoAleatorio();
}

function gerarCodigoAleatorio() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let codigo = '';
    for (let i = 0; i < 8; i++) codigo += chars.charAt(Math.floor(Math.random() * chars.length));
    return codigo;
}

function adicionarPacotePromocional() {
    const container = document.getElementById('descontos-container');
    const div = document.createElement('div');
    div.className = 'ce-linha-dinamica';
    div.innerHTML = `
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div><label class="ce-label">Valor do bilhete</label>
                <input type="number" step="0.01" name="valor_bilhete_promocional[]" class="ce-input" onkeyup="calcularValorPacotePromocional(this)"></div>
            <div><label class="ce-label">Qtd. números</label>
                <input type="number" name="quantidade_desconto_promocional[]" class="ce-input" onkeyup="calcularValorPacotePromocional(this)"></div>
            <div><label class="ce-label">Valor do pacote</label>
                <input type="text" name="valor_desconto_promocional[]" class="ce-input" readonly></div>
            <div><label class="ce-label">Benefício</label>
                <select name="beneficio_tipo_promocional[]" class="ce-input">
                    <option value="">Nenhum</option><option value="roleta">Roleta</option><option value="raspadinha">Raspadinha</option>
                </select></div>
            <div><label class="ce-label">Qtd. benefício</label>
                <input type="number" min="0" name="beneficio_quantidade_promocional[]" class="ce-input" value="0"></div>
        </div>
        <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover pacote</button>`;
    container.appendChild(div);
}

function adicionarPacoteExclusivo() {
    const container = document.getElementById('exclusivos-container');
    const div = document.createElement('div');
    div.className = 'ce-linha-dinamica';
    div.innerHTML = `
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div><label class="ce-label">Valor do bilhete</label>
                <input type="text" name="valor_bilhete_exclusivo[]" class="ce-input" oninput="formatPrice(this)" onkeyup="calcularValorPacoteExclusivo(this)"></div>
            <div><label class="ce-label">Qtd. números</label>
                <input type="text" name="quantidade_desconto_exclusivo[]" class="ce-input" oninput="formatNumber(this)" onkeyup="calcularValorPacoteExclusivo(this)"></div>
            <div><label class="ce-label">Valor do pacote</label>
                <input type="text" name="valor_desconto_exclusivo[]" class="ce-input" readonly></div>
            <div><label class="ce-label">Código</label>
                <input type="text" name="codigo_desconto_exclusivo[]" class="ce-input" value="${gerarCodigoAleatorio()}"></div>
        </div>
        <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover pacote</button>`;
    container.appendChild(div);
}

// ---------- Itens de Roleta / Raspadinha (linhas dinâmicas) ----------

function adicionarItemJogo(tipo) {
    const container = document.getElementById(`itens_${tipo}_container`);
    const div = document.createElement('div');
    div.className = 'ce-linha-dinamica';
    div.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div><label class="ce-label">Nome do item</label>
                <input type="text" name="nome_item_${tipo}[]" class="ce-input"></div>
            <div><label class="ce-label">Quantidade disponível</label>
                <input type="number" name="quantidade_item_${tipo}[]" min="0" class="ce-input" value="0"></div>
            <div><label class="ce-label">Status</label>
                <select name="status_item_${tipo}[]" class="ce-input">
                    <option value="disponivel">Disponível</option><option value="bloqueado">Bloqueado</option>
                </select></div>
        </div>
        <button type="button" class="ce-btn-perigo mt-3" onclick="this.closest('.ce-linha-dinamica').remove(); atualizarPreview();">Remover item</button>`;
    container.appendChild(div);
}

// ---------- Montagem dos campos JSON antes de enviar ----------

function montaCamposJson(form) {
    // Pacote promocional
    const pacotes_promocionais = [];
    if (form.querySelector('#habilitar_pacote_promocional')?.checked) {
        form.querySelectorAll('#descontos-container .ce-linha-dinamica').forEach(linha => {
            const bilhete = parseFloat(linha.querySelector('[name="valor_bilhete_promocional[]"]')?.value) || 0;
            const qtd = parseInt(linha.querySelector('[name="quantidade_desconto_promocional[]"]')?.value) || 0;
            const valorPacote = parseFloat(linha.querySelector('[name="valor_desconto_promocional[]"]')?.value) || 0;
            pacotes_promocionais.push({
                valor_bilhete: bilhete,
                quantidade_numeros: qtd,
                valor_pacote: valorPacote,
                beneficio_tipo: linha.querySelector('[name="beneficio_tipo_promocional[]"]')?.value || '',
                beneficio_quantidade: parseInt(linha.querySelector('[name="beneficio_quantidade_promocional[]"]')?.value) || 0
            });
        });
    }

    // Pacote exclusivo
    const pacotes_exclusivos_lista = [];
    if (form.querySelector('#habilita_pacote_promocional_exclusivo')?.checked) {
        form.querySelectorAll('#exclusivos-container .ce-linha-dinamica').forEach(linha => {
            const bilhete = parseFloat((linha.querySelector('[name="valor_bilhete_exclusivo[]"]')?.value || '').replace(/\./g, '').replace(',', '.')) || 0;
            const qtd = parseInt((linha.querySelector('[name="quantidade_desconto_exclusivo[]"]')?.value || '').replace(/\./g, '')) || 0;
            const valorPacote = parseFloat((linha.querySelector('[name="valor_desconto_exclusivo[]"]')?.value || '').replace(/\./g, '').replace(',', '.')) || 0;
            pacotes_exclusivos_lista.push({
                valor_bilhete: bilhete,
                quantidade_numeros: qtd,
                valor_pacote: valorPacote,
                codigo_pacote: linha.querySelector('[name="codigo_desconto_exclusivo[]"]')?.value || ''
            });
        });
    }

    // Itens de roleta / raspadinha
    function coletaItensJogo(tipo) {
        const itens = [];
        document.querySelectorAll(`#itens_${tipo}_container .ce-linha-dinamica`).forEach(linha => {
            const nome = linha.querySelector(`[name="nome_item_${tipo}[]"]`)?.value || '';
            if (!nome.trim()) return;
            itens.push({
                nome,
                quantidade: parseInt(linha.querySelector(`[name="quantidade_item_${tipo}[]"]`)?.value) || 0,
                status: linha.querySelector(`[name="status_item_${tipo}[]"]`)?.value || 'disponivel'
            });
        });
        return itens;
    }

    // Filtro de período do ranking
    let filtro_periodo = { filtro: 'hoje', valor: '' };
    const select_filtro = form.querySelector('#filtro_periodo_top_ganhadores');
    if (select_filtro) {
        try {
            const parsed = JSON.parse(select_filtro.value);
            if (parsed.filtro === 'personalizado') {
                const di = form.querySelector('#data_inicial_personalizada')?.value;
                const df = form.querySelector('#data_final_personalizada')?.value;
                filtro_periodo = (di && df) ? { filtro: 'personalizado', valor: `${di} até ${df}` } : parsed;
            } else {
                filtro_periodo = parsed;
            }
        } catch (e) { /* mantém default */ }
    }

    return {
        pacote_promocional: JSON.stringify(pacotes_promocionais),
        pacotes_exclusivos: JSON.stringify(pacotes_exclusivos_lista),
        itens_roleta: JSON.stringify(coletaItensJogo('roleta')),
        itens_raspadinha: JSON.stringify(coletaItensJogo('raspadinha')),
        filtro_periodo_top_ganhadores: JSON.stringify(filtro_periodo)
    };
}

function validaObrigatorios(form) {
    let ok = true;
    form.querySelectorAll('[required]').forEach(campo => {
        const vazio = !campo.value || !campo.value.trim();
        const erro = document.getElementById('erro-' + campo.name);
        if (erro) erro.style.display = vazio ? 'block' : 'none';
        if (vazio) ok = false;
    });
    return ok;
}

// ---------- Preview ao vivo ----------

function atualizarPreview() {
    clearTimeout(_debouncePreview);
    _debouncePreview = setTimeout(_enviaPreview, 600);
}

function _enviaPreview() {
    const form = document.getElementById('formCampanha');
    const id = form.querySelector('[name="id"]').value;
    if (!id) return; // sem campanha (nem rascunho) ainda criada — nada pra prever

    const campos = montaCamposJson(form);
    const dados = new FormData(form);
    Object.entries(campos).forEach(([k, v]) => dados.set(k, v));
    dados.set('csrf_token', window.CSRF_CAMPANHA || '');

    const loading = document.getElementById('previewCarregando');
    if (loading) loading.style.opacity = '1';

    fetch('ajax/preview_campanha.php', { method: 'POST', body: dados })
        .then(r => r.json())
        .then(resp => {
            if (resp.success) {
                const frame = document.getElementById('previewFrame');
                if (frame) frame.contentWindow.location.reload();
            }
        })
        .finally(() => { if (loading) loading.style.opacity = '0'; });
}

// ---------- Rascunho automático (modo criar) ----------

function agendarCriacaoRascunho() {
    clearTimeout(_debounceRascunho);
    _debounceRascunho = setTimeout(_criarRascunho, 1200);
}

function _criarRascunho() {
    const form = document.getElementById('formCampanha');
    const idCampo = form.querySelector('[name="id"]');
    const nome = form.querySelector('[name="nome"]')?.value?.trim();
    if (idCampo.value || !nome || _salvandoRascunho) return;

    _salvandoRascunho = true;
    const dados = new FormData();
    dados.set('id', '');
    dados.set('nome', nome);
    dados.set('status', '0');
    dados.set('rascunho', '1');
    dados.set('csrf_token', window.CSRF_CAMPANHA || '');

    fetch('ajax/salvar_campanha.php', { method: 'POST', body: dados })
        .then(r => r.json())
        .then(resp => {
            if (resp.success && resp.id) {
                idCampo.value = resp.id;
                const frame = document.getElementById('previewFrame');
                if (frame) frame.src = `../campanha.php?id=${resp.id}&preview=1`;
            }
        })
        .finally(() => { _salvandoRascunho = false; });
}

// ---------- Salvar de verdade ----------

function salvarCampanha(event) {
    event.preventDefault();
    const form = document.getElementById('formCampanha');
    limparFormatacaoNumeros(form);
    if (!validaObrigatorios(form)) {
        alert('Preencha todos os campos obrigatórios.');
        return false;
    }

    const campos = montaCamposJson(form);
    const dados = new FormData(form);
    Object.entries(campos).forEach(([k, v]) => dados.set(k, v));
    dados.set('csrf_token', window.CSRF_CAMPANHA || '');

    const botao = document.getElementById('btnSalvarCampanha');
    if (botao) { botao.disabled = true; botao.textContent = 'Salvando...'; }

    fetch('ajax/salvar_campanha.php', { method: 'POST', body: dados })
        .then(r => r.json())
        .then(resp => {
            if (resp.success) {
                window.location.href = 'campanhas.php?msg=salvo';
            } else {
                alert(resp.message || 'Erro ao salvar campanha.');
            }
        })
        .catch(() => alert('Erro de conexão ao salvar.'))
        .finally(() => { if (botao) { botao.disabled = false; botao.textContent = 'Salvar campanha'; } });

    return false;
}

// ---------- Inicialização comum ----------

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formCampanha');
    if (!form) return;

    form.addEventListener('input', atualizarPreview);
    form.addEventListener('change', atualizarPreview);

    const campo_nome = form.querySelector('[name="nome"]');
    if (campo_nome) campo_nome.addEventListener('input', agendarCriacaoRascunho);
});
