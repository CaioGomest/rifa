// JS compartilhado para páginas de edição por seção
// Reutiliza a mesma lógica de admin/campanhas.php com mínima alteração

let campanhaAtual = null;

// Bases dinâmicas para endpoints quando a página está em admin/ vs admin/
const ajaxBase = (typeof window !== 'undefined' && window.location && window.location.pathname.indexOf('/admin/') !== -1) ? '../ajax/' : 'ajax/';
const functionsBase = (typeof window !== 'undefined' && window.location && window.location.pathname.indexOf('/admin/') !== -1) ? '../functions/' : '../functions/';

function formatPrice(input) {
	let value = input.value.replace(/\D/g, '');
	value = (value / 100).toFixed(2);
	value = value.replace('.', ',');
	let parts = value.split(',');
	parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	input.value = parts.join(',');
}

function formatNumber(input) {
	let value = input.value.replace(/\D/g, '');
	
	if (value === '') {
		input.value = '';
		return;
	}
	
	// Adiciona o separador de milhar (ponto) no valor
	value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	
	input.value = value;
	
	// Atualiza o valor real no atributo data-value para uso no envio do formulário
	input.setAttribute('data-value', input.value.replace(/\./g, ''));
}

// Renderiza o conteúdo da seção dentro dos elementos
// #modalCampoTitulo e #modalCampoConteudo da página
function renderSecao(tipo) {
	const titulo = document.getElementById('modalCampoTitulo');
	const conteudo = document.getElementById('modalCampoConteudo');

	// O switch abaixo foi extraído de admin/campanhas.php (abrirModalCampo)
	switch (tipo) {
		case 'dados':
			titulo.textContent = 'Editar Dados Gerais';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div>
					<label class="block text-sm font-medium mb-1">Nome</label>
					<input type="text" id="nome" value="${campanhaAtual.nome}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Subtítulo</label>
					<input type="text" id="subtitulo" value="${campanhaAtual.subtitulo}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Descrição</label>
					<textarea id="descricao" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">${campanhaAtual.descricao}</textarea>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Preço</label>
					<div class="relative">
						<span class="absolute left-2 top-2 text-gray-500">$</span>
						<input type="text" id="preco" name="preco" value="${campanhaAtual.preco ? campanhaAtual.preco : ''}" 
							class="w-full p-2 pl-8 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white"
							oninput="formatPrice(this)">
					</div>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Tipo de Sorteio</label>
					<select id="tipo_sorteio" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
						<option value="1" ${campanhaAtual.tipo_sorteio == 1 ? 'selected' : ''}>Sorteio</option>
						<option value="2" ${campanhaAtual.tipo_sorteio == 2 ? 'selected' : ''}>Rifa</option>
					</select>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Layout</label>
					<select id="layout" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
						<option value="0" ${campanhaAtual.layout == 0 ? 'selected' : ''}>Rincon</option>
						<option value="1" ${campanhaAtual.layout == 1 ? 'selected' : ''}>Buzeira</option>
					</select>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Quantidade de Números</label>
					<input type="number" id="quantidade_numeros" value="${campanhaAtual.quantidade_numeros}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Compra Mínima</label>
					<input type="number" id="compra_minima" value="${campanhaAtual.compra_minima}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Compra Máxima</label>
					<input type="number" id="compra_maxima" value="${campanhaAtual.compra_maxima}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Status</label>
					<select id="status" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
						<option value="0" ${campanhaAtual.status == 0 ? 'selected' : ''}>Inativo</option>
						<option value="1" ${campanhaAtual.status == 1 ? 'selected' : ''}>Ativo</option>
					</select>
				</div>
				<div class="mb-6">
					<label for="campanha_privada" class="block mb-2 font-medium">Campanha Privada</label>
					<label class="toggle-switch">
						<input type="checkbox" id="campanha_privada" name="campanha_privada" value="1"
							${campanhaAtual.campanha_privada == 1 ? 'checked' : ''}>
						<div class="toggle-switch-background">
							<div class="toggle-switch-handle"></div>
						</div>
					</label>
				</div>
				<div class="mb-6">
					<label for="campanha_destaque" class="block mb-2 font-medium">Campanha em Destaque</label>
					<label class="toggle-switch">
						<input type="checkbox" id="campanha_destaque" name="campanha_destaque" value="1"
							${campanhaAtual.campanha_destaque == 1 ? 'checked' : ''}>
						<div class="toggle-switch-background">
							<div class="toggle-switch-handle"></div>
						</div>
					</label>
				</div>
				<div class="mb-6">
					<label for="habilitar_ranking" class="block mb-2 font-medium">Habilitar Ranking</label>
					<label class="toggle-switch">
						<input type="checkbox" id="habilitar_ranking" name="habilitar_ranking" value="1"
							${campanhaAtual.habilitar_ranking == 1 ? 'checked' : ''}>
						<div class="toggle-switch-background">
							<div class="toggle-switch-handle"></div>
						</div>
					</label>
				</div>
				<div id="div_quantidade_ranking">
					<label class="block text-sm font-medium mb-1">Quantidade no Ranking (1 a 10)</label>
					<input type="number" id="quantidade_ranking" value="${campanhaAtual.quantidade_ranking}" min="1" max="10" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<button onclick="salvarCampo('dados')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>
			`;
			break;

		case 'imagens':
			titulo.textContent = 'Editar Imagens';
			conteudo.innerHTML = `
			<div class="space-y-6">
				<div>
					<label class="block mb-2 font-medium">Imagem de capa (listagem)</label>
					<div class="flex flex-col space-y-4">
						<div class="flex items-center justify-center w-full">
							<label for="imagem_capa" class="flex flex-col items-center justify-center w-full h-64 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 dark:hover:bg-bray-800 dark:bg-[#3F3F46] hover:bg-gray-100 dark:border-gray-600 dark:hover:border-gray-500 dark:hover:bg-gray-600" onclick="document.getElementById('remover_imagem_capa').value='0'">
								<div class="flex flex-col items-center justify-center pt-5 pb-6">
									<svg class="w-8 h-8 mb-4 text-gray-500 dark:text-gray-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
										<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2" />
									</svg>
									<p class="mb-2 text-sm text-gray-500 dark:text-gray-400"><span class="font-semibold">Clique para enviar</span> ou arraste e solte</p>
									<p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG ou GIF (MAX. 2MB)</p>
								</div>
								<input type="file" name="imagem_capa" id="imagem_capa" accept="image/*" class="hidden" onchange="previewImagem(this, 'preview-capa')" />
							</label>
						</div>
						${campanhaAtual.imagem_capa ? `
							<div class="relative inline-block w-fit group imagemAtual">
								<img src="../${campanhaAtual.imagem_capa}" alt="Imagem de capa" class="max-w-[200px] rounded-lg shadow-md">
								<button type="button" onclick="removerImagemCapa(this)" class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
									<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
									</svg>
								</button>
							</div>
						` : ''}
						<div id="preview-capa" class="hidden mt-4">
							<img src="" alt="Preview" class="max-w-[200px] rounded-lg shadow-md">
						</div>
						<input type="hidden" id="imagem_capa_atual" value="${campanhaAtual.imagem_capa || ''}">
						<input type="hidden" id="remover_imagem_capa" value="0">
					</div>
				</div>

				<div>
					<label class="block mb-2 font-medium">Imagem principal</label>
					<div class="flex flex-col space-y-4">
						<div class="flex items-center justify-center w-full">
							<label for="imagem_principal" class="flex flex-col items-center justify-center w-full h-64 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 dark:hover:bg-bray-800 dark:bg-[#3F3F46] hover:bg-gray-100 dark:border-gray-600 dark:hover:border-gray-500 dark:hover:bg-gray-600" onclick="document.getElementById('remover_imagem_principal').value='0'">
								<div class="flex flex-col items-center justify-center pt-5 pb-6">
									<svg class="w-8 h-8 mb-4 text-gray-500 dark:text-gray-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
										<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2" />
									</svg>
									<p class="mb-2 text-sm text-gray-500 dark:text-gray-400"><span class="font-semibold">Clique para enviar</span> ou arraste e solte</p>
									<p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG ou GIF (MAX. 2MB)</p>
								</div>
								<input type="file" name="imagem_principal" id="imagem_principal" accept="image/*" class="hidden" onchange="previewImagem(this, 'preview-principal')" />
							</label>
						</div>
						${campanhaAtual.caminho_imagem ? `
							<div class="relative inline-block w-fit group imagemAtual">
								<img src="../${campanhaAtual.caminho_imagem}" alt="Imagem atual" class="max-w-[200px] rounded-lg shadow-md">
								<button type="button" onclick="removerImagemPrincipal(this)" class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
									<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
									</svg>
								</button>
							</div>
						` : ''}
						<div id="preview-principal" class="hidden mt-4">
							<img src="" alt="Preview" class="max-w-[200px] rounded-lg shadow-md">
						</div>
						<input type="hidden" id="caminho_imagem_atual" value="${campanhaAtual.caminho_imagem || ''}">
						<input type="hidden" id="remover_imagem_principal" value="0">
					</div>
				</div>
				<div>
					<label class="block mb-2 font-medium">Galeria de imagens</label>
					<div class="flex items-center justify-center w-full mb-4">
						<label for="galeria" class="flex flex-col items-center justify-center w-full h-64 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 dark:hover:bg-bray-800 dark:bg-[#3F3F46] hover:bg-gray-100 dark:border-gray-600 dark:hover:border-gray-500 dark:hover:bg-gray-600">
							<div class="flex flex-col items-center justify-center pt-5 pb-6">
								<svg class="w-8 h-8 mb-4 text-gray-500 dark:text-gray-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
									<path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2" />
								</svg>
								<p class="mb-2 text-sm text-gray-500 dark:text-gray-400"><span class="font-semibold">Clique para enviar</span> ou arraste e solte</p>
								<p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG ou GIF (MAX. 2MB)</p>
							</div>
							<input type="file" id="galeria" accept="image/*" multiple class="hidden" onchange="previewGaleria(this)" />
						</label>
					</div>
					<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" id="galeria-atual">
						${campanhaAtual.galeria_imagens ? campanhaAtual.galeria_imagens.split(',').map((img) => `
							<div class="relative group">
								<img src="../${img}" alt="Imagem da galeria" class="w-full h-40 object-cover rounded-lg shadow-md">
								<button type="button" onclick="removerImagemGaleria(this, '${img}')" class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
									<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
									</svg>
								</button>
							</div>
						`).join('') : ''}
					</div>
					<input type="hidden" id="galeria_imagens_atual" name="galeria[]" value="${campanhaAtual.galeria_imagens || ''}">
					<div id="preview-galeria" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mt-4"></div>
				</div>
			</div>
			<button onclick="salvarCampo('imagens')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700 mt-4">Salvar</button>
			`;
			break;

		case 'consultar_cota':
			titulo.textContent = 'Consultar Cota';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div class="bg-gray-100 dark:bg-[#27272A] text-gray-800 dark:text-gray-100 p-4 rounded-lg mb-6">
					<div class="flex flex-col items-center">
						<div class="w-full max-w-md mb-4">
							<img src="../${campanhaAtual.caminho_imagem}" alt="${campanhaAtual.nome}" class="w-full h-auto rounded-lg shadow-lg">
						</div>
						<h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-2">🎲 ${campanhaAtual.nome}</h2>
						<p class="text-gray-600 dark:text-gray-300 text-center">${campanhaAtual.subtitulo || ''}</p>
					</div>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Número da Cota</label>
					<div class="flex space-x-2">
						<input type="number" id="numero_cota" class="flex-1 p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" placeholder="Digite o número da cota">
						<button onclick="consultarCota()" class="bg-purple-600 text-white px-4 py-2 rounded-md hover:bg-purple-500">Consultar</button>
					</div>
				</div>
				<div id="resultado_consulta" class="mt-4 p-4 rounded-md hidden"></div>
			</div>`;
			break;

		case 'desconto':
			titulo.textContent = 'Editar Desconto';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div>
					<label for="habilitar_adicao_rapida" class="block mb-2 font-medium">Habilitar Adição Rápida</label>
					<label class="toggle-switch">
						<input type="checkbox" id="habilitar_adicao_rapida" name="habilitar_adicao_rapida" value="1" ${campanhaAtual.habilitar_adicao_rapida == 1 ? 'checked' : ''} >
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div>
					<label for="habilitar_pacote_promocional" class="block mb-2 font-medium">Habilitar Pacote Promocional</label>
					<label class="toggle-switch">
						<input type="checkbox" id="habilitar_pacote_promocional" name="habilitar_pacote_promocional" class="habilitar_pacote_promocional" value="1" ${campanhaAtual.habilitar_pacote_promocional == 1 ? 'checked' : ''}>
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div class="mb-4">
					<h3 class="text-lg font-semibold mb-2">Pacote Exclusivo</h3>
					<label class="toggle-switch">
						<input type="checkbox" id="habilita_pacote_promocional_exclusivo" name="habilita_pacote_promocional_exclusivo" value="1" ${campanhaAtual.habilita_pacote_promocional_exclusivo == 1 ? 'checked' : ''} >
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div class="mb-4 pacote_promocional">
					<h3 class="text-lg font-semibold mb-2">Pacote Promocional</h3>
					<div id="descontos-container" class="space-y-3"></div>
					<button type="button" onclick="adicionarDescontoPromocional('normal')" class="mt-4 w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Adicionar Novo Pacote Normal</button>
				</div>
				<div class="mb-4" id="pacote_exclusivo">
					<h3 class="text-lg font-semibold mb-2">Pacotes Exclusivos</h3>
					<div id="descontos-exclusivos-container" class="space-y-3"></div>
					<button type="button" onclick="adicionarDescontoExclusivo('exclusivo')" class="mt-4 w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Adicionar Novo Pacote Exclusivo</button>
				</div>
				<button onclick="salvarCampo('desconto')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700 mt-4">Salvar</button>
			</div>`;

			setTimeout(() => {
				validaDescontoPromocial(5);
				validaDescontoExclusivo(5);
				const containerNormal = document.getElementById('descontos-container');
				const containerExclusivo = document.getElementById('descontos-exclusivos-container');
				let pacotesNormais = [];
				let pacotesExclusivos = [];
				try {
					if (campanhaAtual.pacote_promocional) pacotesNormais = JSON.parse(campanhaAtual.pacote_promocional);
					if (campanhaAtual.pacotes_exclusivos) pacotesExclusivos = JSON.parse(campanhaAtual.pacotes_exclusivos);
				} catch (e) { console.error('Erro ao carregar pacotes:', e); }
				if (Array.isArray(pacotesNormais) && pacotesNormais.length > 0) pacotesNormais.forEach((p) => adicionarPacoteExistentePromocional(p, 'normal')); else adicionarDescontoPromocional('normal');
				if (Array.isArray(pacotesExclusivos) && pacotesExclusivos.length > 0) pacotesExclusivos.forEach((p) => adicionarPacoteExistenteExclusivo(p, 'exclusivo')); else adicionarDescontoExclusivo('exclusivo');
			}, 100);
			break;

		case 'ranking':
			titulo.textContent = 'Top Compradores';
			let filtroSalvo = {};
			try { if (campanhaAtual.filtro_periodo_top_ganhadores) filtroSalvo = JSON.parse(campanhaAtual.filtro_periodo_top_ganhadores); } catch (e) {}
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div>
					<label for="selecionar_top_ganhadores" class="block mb-2 font-medium">Selecionar Top Ganhadores</label>
					<label class="toggle-switch">
						<input type="checkbox" id="selecionar_top_ganhadores" name="selecionar_top_ganhadores" value="1" ${campanhaAtual.selecionar_top_ganhadores == 1 ? 'checked' : ''}>
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div id="div_filtro_periodo_top_ganhadores" class="hidden">
					<label class="block text-sm font-medium mb-1">Filtro de Período</label>
					<select id="filtro_periodo_top_ganhadores" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
						<option value="hoje" ${filtroSalvo.filtro === 'hoje' ? 'selected' : ''}>Hoje</option>
						<option value="ontem" ${filtroSalvo.filtro === 'ontem' ? 'selected' : ''}>Ontem</option>
						<option value="ultimo_mes" ${filtroSalvo.filtro === 'ultimo_mes' ? 'selected' : ''}>Último Mês</option>
						<option value="personalizado" ${filtroSalvo.filtro === 'personalizado' ? 'selected' : ''}>Personalizado</option>
					</select>
					<div id="div_datas_personalizadas" class="hidden mt-4 space-y-4">
						<div>
							<label class="block text-sm font-medium mb-1">Data Inicial</label>
							<input type="date" id="data_inicial_personalizada" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" value="${filtroSalvo.filtro === 'personalizado' ? filtroSalvo.valor.split(' até ')[0] : ''}">
						</div>
						<div>
							<label class="block text-sm font-medium mb-1">Data Final</label>
							<input type="date" id="data_final_personalizada" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" value="${filtroSalvo.filtro === 'personalizado' ? filtroSalvo.valor.split(' até ')[1] : ''}">
						</div>
					</div>
				</div>
				<button onclick="salvarCampo('ranking')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>`;
			setTimeout(() => {
				const toggleSwitch = document.getElementById('selecionar_top_ganhadores');
				const divFiltro = document.getElementById('div_filtro_periodo_top_ganhadores');
				const divDatasPersonalizadas = document.getElementById('div_datas_personalizadas');
				const selectFiltro = document.getElementById('filtro_periodo_top_ganhadores');
				if (toggleSwitch.checked) {
					divFiltro.classList.remove('hidden');
					if (selectFiltro.value === 'personalizado') divDatasPersonalizadas.classList.remove('hidden');
				}
				toggleSwitch.addEventListener('change', function () {
					if (this.checked) {
						divFiltro.classList.remove('hidden');
						if (selectFiltro.value === 'personalizado') divDatasPersonalizadas.classList.remove('hidden');
					} else {
						divFiltro.classList.add('hidden');
						divDatasPersonalizadas.classList.add('hidden');
					}
				});
				selectFiltro.addEventListener('change', function () {
					if (this.value === 'personalizado') divDatasPersonalizadas.classList.remove('hidden');
					else divDatasPersonalizadas.classList.add('hidden');
				});
			}, 100);
			break;

		case 'barra':
			titulo.textContent = 'Editar Barra de Progresso';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div>
					<label for="habilitar_barra_progresso" class="block mb-2 font-medium">Habilitar Barra de Progresso</label>
					<label class="toggle-switch">
						<input type="checkbox" id="habilitar_barra_progresso" name="habilitar_barra_progresso" value="1" ${campanhaAtual.habilitar_barra_progresso == 1 ? 'checked' : ''} >
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div id="barra_progresso_ativa" class="hidden">
					<div>
						<label for="ativar_progresso_manual" class="block mb-2 font-medium">Ativar Progresso Manual</label>
						<label class="toggle-switch">
							<input type="checkbox" id="ativar_progresso_manual" name="ativar_progresso_manual" value="1" ${campanhaAtual.ativar_progresso_manual == 1 ? 'checked' : ''} >
							<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
						</label>
					</div>
					<div id="div_progresso_manual" class="hidden">
						<label for="porcentagem_barra_progresso" class="block mb-2 font-medium">Porcentagem da Barra</label>
						<div class="flex items-center space-x-2">
							<input type="text" id="porcentagem_barra_progresso" name="porcentagem_barra_progresso" class="w-24 bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" value="${campanhaAtual.porcentagem_barra_progresso ? Number(campanhaAtual.porcentagem_barra_progresso).toFixed(1) : '0.0'}" oninput="this.value = this.value.replace(/[^0-9.]/g, ''); if(this.value > 100) this.value = '100.0'; if(parseFloat(this.value) < 0) this.value = '0.0';">
							<span class="text-gray-500">%</span>
						</div>
						<p class="text-sm text-gray-500 mt-1">Define a porcentagem atual da barra de progresso (0-100)</p>
					</div>
				</div>
				<button onclick="salvarCampo('barra')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>`;
			setTimeout(() => { validaProgresso(); validaProgressoManual(); }, 100);
			break;

		case 'ganhadores':
			titulo.textContent = 'Editar Ganhadores';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div>
					<label class="block text-sm font-medium mb-1">Vencedor do Sorteio</label>
					<input type="text" id="vencedor_sorteio" value="${campanhaAtual.vencedor_sorteio || ''}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Bilhete do Sorteio</label>
					<input type="text" id="numero_sorteio" value="${campanhaAtual.numero_sorteio || ''}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Data do Sorteio</label>
					<input type="datetime-local" id="data_sorteio" value="${campanhaAtual.data_sorteio || ''}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
				</div>
				<button onclick="salvarCampo('ganhadores')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>`;
			break;

		case 'cotas_premiadas':
			titulo.textContent = 'Editar Cotas Premiadas';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div>
					<label for="mostrar_cotas_premiadas" class="block mb-2 font-medium">Mostrar Cotas Premiadas no Site</label>
					<label class="toggle-switch">
						<input type="checkbox" id="mostrar_cotas_premiadas" name="mostrar_cotas_premiadas" value="1" ${campanhaAtual.mostrar_cotas_premiadas == 1 ? 'checked' : ''}>
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Status das Cotas Premiadas</label>
					<select id="status_cotas_premiadas" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
						<option value="bloqueado" ${campanhaAtual.status_cotas_premiadas === 'bloqueado' ? 'selected' : ''}>Bloqueado</option>
						<option value="disponivel" ${campanhaAtual.status_cotas_premiadas === 'disponivel' ? 'selected' : ''}>Disponível</option>
						<option value="imediato" ${campanhaAtual.status_cotas_premiadas === 'imediato' ? 'selected' : ''}>Imediato</option>
					</select>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Quantidade de Cotas Premiadas</label>
					<input type="number" id="quantidade_cotas_premiadas" min="1" value="${campanhaAtual.quantidade_cotas_premiadas || 0}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
					<p class="text-sm text-gray-500 mt-1">Quantidade de cotas que serão selecionadas automaticamente</p>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Prêmio para este Grupo</label>
					<input type="text" id="premio_cotas_premiadas" value="${campanhaAtual.premio_cotas_premiadas || ''}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" placeholder="Ex: R$ 500 ou AUDI A3">
					<p class="text-sm text-gray-500 mt-1">Prêmio que será associado às cotas deste grupo</p>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Descrição das Cotas Premiadas</label>
					<textarea id="descricao_cotas_premiadas" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" rows="4">${campanhaAtual.descricao_cotas_premiadas || ''}</textarea>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1">Grupos de Cotas Premiadas</label>
					<div id="grupos_premios" class="mt-3 space-y-2">${gerarHTMLGruposPremios(campanhaAtual.premio_cotas_premiadas)}</div>
					<p class="text-sm text-gray-500 mt-1">Total de cotas premiadas: ${campanhaAtual.cotas_premiadas ? campanhaAtual.cotas_premiadas.split(',').length : 0}</p>
					<p class="text-sm text-gray-500">Cotas selecionadas automaticamente pelo sistema</p>
				</div>
				<button onclick="gerarCotasPremiadas()" class="w-full bg-blue-600 text-white p-2 rounded hover:bg-blue-700 mb-2">Gerar Cotas Premiadas</button>
				<button onclick="limparCotasPremiadas()" class="w-full bg-red-600 text-white p-2 rounded hover:bg-red-700 mb-2">Limpar Todas as Cotas</button>
				<button onclick="corrigirGruposPremiados()" class="w-full bg-yellow-600 text-white p-2 rounded hover:bg-yellow-700 mb-2">Corrigir Grupos Corrompidos</button>
				<button onclick="salvarCampo('cotas_premiadas')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>`;
			break;

		case 'cotas_dobro':
			titulo.textContent = 'Editar Cotas em Dobro';
			conteudo.innerHTML = `
			<div class="space-y-4">
				<div class="mb-4">
					<label for="habilitar_cotas_em_dobro" class="block mb-2 font-medium">Cotas em Dobro</label>
					<label class="toggle-switch">
						<input type="checkbox" id="habilitar_cotas_em_dobro" name="habilitar_cotas_em_dobro" value="1" ${campanhaAtual.habilitar_cotas_em_dobro == 1 ? 'checked' : ''} >
						<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
					</label>
				</div>
				<div id="campos_cotas_dobro" class="space-y-4" style="display: ${campanhaAtual.habilitar_cotas_em_dobro == 1 ? 'block' : 'none'}">
					<div>
						<label class="block text-sm font-medium mb-1">Título do Alerta</label>
						<input type="text" id="titulo_cotas_dobro" value="${campanhaAtual.titulo_cotas_dobro || ''}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" placeholder="Ex: COTAS EM DOBRO ATIVADAS!">
					</div>
					<div>
						<label class="block text-sm font-medium mb-1">Subtítulo do Alerta</label>
						<input type="text" id="subtitulo_cotas_dobro" value="${campanhaAtual.subtitulo_cotas_dobro || ''}" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white" placeholder="Ex: Aproveite! Todas as cotas estão valendo em dobro.">
					</div>
				</div>
				<button onclick="salvarCampo('cotas_dobro')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>`;
			setTimeout(() => {
				document.getElementById('habilitar_cotas_em_dobro').addEventListener('change', function () {
					document.getElementById('campos_cotas_dobro').style.display = this.checked ? 'block' : 'none';
				});
			}, 100);
			break;

		case 'sorteios':
			titulo.textContent = 'Realizar Sorteio';
			conteudo.innerHTML = `
			<div class="space-y-4 max-w-full">
				<div class="bg-gray-100 dark:bg-[#27272A] text-gray-800 dark:text-gray-100 p-4 rounded-lg mb-6">
					<div class="flex flex-col items-center">
						<div class="w-full max-w-md mb-4">
							<img src="../${campanhaAtual.caminho_imagem}" alt="${campanhaAtual.nome}" class="w-full h-auto rounded-lg shadow-lg">
						</div>
						<h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-2">🎲 ${campanhaAtual.nome}</h2>
						<p class="text-gray-600 dark:text-gray-300 text-center">${campanhaAtual.subtitulo || ''}</p>
					</div>
				</div>
				<form id="formSorteio" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 bg-gray-100 dark:bg-[#27272A] text-gray-800 dark:text-gray-100 p-4 rounded-lg">
					<div>
						<label class="block text-sm font-medium text-black dark:text-gray-300 mb-1">Data Inicial</label>
						<input type="datetime-local" name="data_inicio" id="data_inicio" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
					</div>
					<div>
						<label class="block text-sm font-medium text-black dark:text-gray-300 mb-1">Data Final</label>
						<input type="datetime-local" name="data_final" id="data_final" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
					</div>
					<div>
						<label class="block text-sm font-medium text-black dark:text-gray-300 mb-1">Quantidade de Sorteados</label>
						<input type="number" name="qtd_sortear" id="qtd_sortear" min="1" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
					</div>
					<div>
						<label class="block text-sm font-medium text-black dark:text-gray-300 mb-1">Tipo de Sorteio</label>
						<select name="tipo" id="tipo" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
							<option value="">SELECIONE</option>
							<option value="por_pedido">Por Pedido</option>
							<option value="soma_pedidos">Soma dos Pedidos</option>
							<option value="maior_cota">Maior Cota</option>
							<option value="menor_cota">Menor Cota</option>
							<option value="qtd_pedidos">Qtd. Pedidos</option>
						</select>
					</div>
					<div>
						<label class="block text-sm font-medium text-black dark:text-gray-300 mb-1">Quantidade Mínima de Cotas</label>
						<input type="number" name="qtd_cotas" id="qtd_cotas" min="0" class="w-full p-2 border rounded dark:bg-[#3F3F46] dark:border-gray-600 dark:text-white">
					</div>
					<div class="md:col-span-4 flex justify-center mt-4">
						<button type="button" id="btnSortear" class="bg-green-600 text-white px-8 py-3 rounded-md hover:bg-green-700 flex items-center text-lg font-semibold">
							<i class="fas fa-random mr-2"></i>
							SORTEAR E VEJA O RESULTADO!
						</button>
					</div>
				</form>
				<div id="animacaoSorteio" class="fixed inset-0 bg-black bg-opacity-90 flex items-center justify-center z-50" style="display: none;">
					<div class="text-center w-full max-w-md mx-auto px-4">
						<div class="roleta-container relative mx-auto mb-8" style="width: 300px; height: 300px;">
							<div class="roleta-outer absolute inset-0 bg-white rounded-full p-4 shadow-lg">
								<div class="roleta-inner absolute inset-0 m-4 bg-purple-600 rounded-full flex items-center justify-center">
									<div id="numeroSorteio" class="text-6xl font-bold text-white transform-none"></div>
								</div>
							</div>
							<div class="pointer absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">
								<div class="w-8 h-8 bg-yellow-500 transform rotate-45"></div>
							</div>
						</div>
						<h2 class="text-4xl font-bold text-white mb-4" id="textoSorteio">Sorteando...</h2>
						<div class="space-y-2"><div class="text-xl text-purple-400" id="infoSorteio"></div></div>
					</div>
				</div>
				<div id="resultadoSorteio" class="bg-gray-100 dark:bg-[#27272A] text-gray-800 dark:text-gray-100" style="display: none;">
					<div class="p-4 border-b border-gray-300 dark:border-gray-700"><h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Resultado do Sorteio</h2></div>
					<div class="overflow-x-auto">
						<table class="w-full">
							<thead class="bg-gray-200 dark:bg-[#3F3F46]">
								<tr>
									<th class="px-4 py-3 text-left text-gray-800 dark:text-gray-100">Nome</th>
									<th class="px-4 py-3 text-left text-gray-800 dark:text-gray-100">Telefone</th>
									<th class="px-4 py-3 text-left text-gray-800 dark:text-gray-100">Cota Premiada</th>
									<th class="px-4 py-3 text-left text-gray-800 dark:text-gray-100">Data da Compra</th>
								</tr>
							</thead>
							<tbody id="resultadoSorteioBody" class="divide-y divide-gray-300 dark:divide-gray-700"></tbody>
						</table>
					</div>
				</div>
			</div>`;
			setTimeout(() => {
				$('#btnSortear').click(function () {
					const btn = $(this);
					const originalText = btn.html();
					if (!$('#data_inicio').val()) { alert('Por favor, selecione uma data!'); return; }
					if (!$('#qtd_sortear').val() || $('#qtd_sortear').val() < 1) { alert('Por favor, informe a quantidade de sorteados!'); return; }
					if (!$('#tipo').val()) { alert('Por favor, selecione um tipo de sorteio!'); return; }
					$('#animacaoSorteio').fadeIn();
					btn.prop('disabled', true);
					const textos = ["Buscando participantes...","Verificando números...","Preparando sorteio...","Quase lá...","Selecionando ganhadores..."];
					let textoAtual = 0;
					const intervaloTexto = setInterval(() => {
						$('#infoSorteio').fadeOut(200, function () {
							$(this).text(textos[textoAtual]).fadeIn(200);
							textoAtual = (textoAtual + 1) % textos.length;
						});
					}, 2000);
					animarNumeros();
					setTimeout(() => {
						$.ajax({
							url: functionsBase + 'realizar_sorteio.php',
							method: 'POST',
							data: $('#formSorteio').serialize() + '&campanha_id=' + campanhaAtual.id,
							success: function (response) {
								try {
									const data = JSON.parse(response);
									if (data.success) {
										$('#textoSorteio').text('Ganhadores Encontrados!');
										setTimeout(() => {
											$('#animacaoSorteio').fadeOut();
											$('#resultadoSorteioBody').html('');
											data.ganhadores.forEach(function (ganhador) {
												$('#resultadoSorteioBody').append(`
													<tr class="hover:bg-gray-100 dark:hover:bg-gray-600">
														<td class="px-4 py-2 text-gray-800 dark:text-gray-300">${ganhador.nome}</td>
														<td class="px-4 py-2 text-gray-800 dark:text-gray-300">${ganhador.telefone}
															<a href="https://wa.me/${ganhador.telefone}" target="_blank" class="text-green-600 hover:text-green-500 ml-2"><i class="fab fa-whatsapp"></i></a>
														</td>
														<td class="px-4 py-2 text-gray-800 dark:text-gray-300">${ganhador.cota_premiada}</td>
														<td class="px-4 py-2 text-gray-800 dark:text-gray-300">${ganhador.data_compra}</td>
													</tr>`);
											});
											$('#resultadoSorteio').slideDown();
										}, 1000);
									} else {
										$('#animacaoSorteio').fadeOut();
										alert(data.message || 'Erro ao realizar o sorteio');
									}
								} catch (e) {
									$('#animacaoSorteio').fadeOut();
									alert('Erro ao processar resposta do servidor');
								}
							},
							error: function () {
								$('#animacaoSorteio').fadeOut();
								alert('Erro ao realizar o sorteio');
							},
							complete: function () {
								clearInterval(intervaloTexto);
								btn.html(originalText);
								btn.prop('disabled', false);
							}
						});
					}, 4000);
				});
			}, 100);
			break;

		case 'roletas_raspadinhas':
			titulo.textContent = 'Editar Roletas e Raspadinhas';
			conteudo.innerHTML = `
			<div class="space-y-6">
				<div class="bg-white dark:bg-[#27272A] p-4 rounded-lg border">
					<h3 class="text-lg font-semibold mb-4">🎰 Configuração da Roleta</h3>
					<div class="mb-4">
						<label for="habilitar_roleta" class="block mb-2 font-medium">Habilitar Roleta</label>
						<label class="toggle-switch">
							<input type="checkbox" id="habilitar_roleta" name="habilitar_roleta" value="1" ${campanhaAtual.habilitar_roleta == 1 ? 'checked' : ''}>
							<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
						</label>
					</div>
					<div id="config_roleta" class="space-y-4" style="display: ${campanhaAtual.habilitar_roleta == 1 ? 'block' : 'none'}">
						<div>
							<label for="titulo_roleta" class="block mb-2 font-medium">Título da Roleta</label>
							<input type="text" id="titulo_roleta" name="titulo_roleta" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" value="${campanhaAtual.titulo_roleta || '🎰 Roleta da Sorte'}" placeholder="Ex: 🎰 Roleta da Sorte">
						</div>
						<div>
							<label for="descricao_roleta" class="block mb-2 font-medium">Descrição da Roleta</label>
							<textarea id="descricao_roleta" name="descricao_roleta" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: Gire a roleta e ganhe prêmios incríveis!">${campanhaAtual.descricao_roleta || ''}</textarea>
						</div>
						<div>
							<label for="itens_roleta" class="block mb-2 font-medium">Itens da Roleta</label>
							<div id="itens_roleta_container" class="space-y-3">${gerarHTMLItensRoleta(campanhaAtual.itens_roleta)}</div>
							<button type="button" onclick="adicionarItemRoleta()" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500">Adicionar Item da Roleta</button>
						</div>
					</div>
				</div>
				<div class="bg-white dark:bg-[#27272A] p-4 rounded-lg border">
					<h3 class="text-lg font-semibold mb-4">🎫 Configuração da Raspadinha</h3>
					<div class="mb-4">
						<label for="habilitar_raspadinha" class="block mb-2 font-medium">Habilitar Raspadinha</label>
						<label class="toggle-switch">
							<input type="checkbox" id="habilitar_raspadinha" name="habilitar_raspadinha" value="1" ${campanhaAtual.habilitar_raspadinha == 1 ? 'checked' : ''}>
							<div class="toggle-switch-background"><div class="toggle-switch-handle"></div></div>
						</label>
					</div>
					<div id="config_raspadinha" class="space-y-4" style="display: ${campanhaAtual.habilitar_raspadinha == 1 ? 'block' : 'none'}">
						<div>
							<label for="titulo_raspadinha" class="block mb-2 font-medium">Título da Raspadinha</label>
							<input type="text" id="titulo_raspadinha" name="titulo_raspadinha" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" value="${campanhaAtual.titulo_raspadinha || '🎫 Raspadinha da Sorte'}" placeholder="Ex: 🎫 Raspadinha da Sorte">
						</div>
						<div>
							<label for="descricao_raspadinha" class="block mb-2 font-medium">Descrição da Raspadinha</label>
							<textarea id="descricao_raspadinha" name="descricao_raspadinha" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: Raspe e descubra prêmios incríveis!">${campanhaAtual.descricao_raspadinha || ''}</textarea>
						</div>
						<div>
							<label for="itens_raspadinha" class="block mb-2 font-medium">Itens da Raspadinha</label>
							<div id="itens_raspadinha_container" class="space-y-3">${gerarHTMLItensRaspadinha(campanhaAtual.itens_raspadinha)}</div>
							<button type="button" onclick="adicionarItemRaspadinha()" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500">Adicionar Item da Raspadinha</button>
						</div>
					</div>
				</div>
				<button onclick="salvarCampo('roletas_raspadinhas')" class="w-full bg-purple-600 text-white p-2 rounded hover:bg-purple-700">Salvar</button>
			</div>`;
			setTimeout(() => {
				const elHabRoleta = document.getElementById('habilitar_roleta');
				if (elHabRoleta) elHabRoleta.addEventListener('change', function () { const cfg = document.getElementById('config_roleta'); if (cfg) cfg.style.display = this.checked ? 'block' : 'none'; });
				const elHabRasp = document.getElementById('habilitar_raspadinha');
				if (elHabRasp) elHabRasp.addEventListener('change', function () { const cfgR = document.getElementById('config_raspadinha'); if (cfgR) cfgR.style.display = this.checked ? 'block' : 'none'; });
			}, 100);
			break;
	}
}

function fecharPagina() { window.location.href = '../campanhas.php'; }

function salvarCampo(tipo) {
	let dados = new FormData();
	dados.append('id', campanhaAtual.id);
	switch (tipo) {
		case 'dados':
			dados.append('nome', document.getElementById('nome').value);
			dados.append('descricao', document.getElementById('descricao').value);
			dados.append('preco', document.getElementById('preco').value);
			dados.append('subtitulo', document.getElementById('subtitulo').value);
			dados.append('tipo_sorteio', document.getElementById('tipo_sorteio').value);
			dados.append('layout', document.getElementById('layout').value);
			dados.append('quantidade_numeros', document.getElementById('quantidade_numeros').value);
			dados.append('compra_minima', document.getElementById('compra_minima').value);
			dados.append('compra_maxima', document.getElementById('compra_maxima').value);
			dados.append('status', document.getElementById('status').value);
			dados.append('campanha_privada', document.getElementById('campanha_privada').checked ? 1 : 0);
			dados.append('campanha_destaque', document.getElementById('campanha_destaque').checked ? 1 : 0);
			dados.append('habilitar_ranking', document.getElementById('habilitar_ranking').checked ? 1 : 0);
			dados.append('quantidade_ranking', document.getElementById('quantidade_ranking').value);
			break;
		case 'ranking':
			dados.append('selecionar_top_ganhadores', document.getElementById('selecionar_top_ganhadores').checked ? 1 : 0);
			const filtroPeriodo = document.getElementById('filtro_periodo_top_ganhadores').value;
			let filtroData = { filtro: filtroPeriodo, valor: '' };
			if (filtroPeriodo === 'personalizado') {
				const dataInicial = document.getElementById('data_inicial_personalizada').value;
				const dataFinal = document.getElementById('data_final_personalizada').value;
				filtroData.valor = `${dataInicial} até ${dataFinal}`;
			}
			dados.append('filtro_periodo_top_ganhadores', JSON.stringify(filtroData));
			break;
		case 'barra':
			dados.append('habilitar_barra_progresso', document.getElementById('habilitar_barra_progresso').checked ? 1 : 0);
			dados.append('ativar_progresso_manual', document.getElementById('ativar_progresso_manual').checked ? 1 : 0);
			dados.append('porcentagem_barra_progresso', document.getElementById('porcentagem_barra_progresso').value);
			break;
		case 'desconto':
			dados.append('habilitar_pacote_promocional', document.getElementById('habilitar_pacote_promocional').checked ? 1 : 0);
			const pacotesNormais = [];
			document.querySelectorAll('#descontos-container > div').forEach(container => {
				const valorBilhete = container.querySelector('input[name="valor_bilhete_normal[]"]').value;
				const quantidadeNumeros = container.querySelector('input[name="quantidade_desconto_normal[]"]').value;
				const valorPacote = container.querySelector('input[name="valor_desconto_normal[]"]').value;
				const beneficioTipo = (container.querySelector('select[name="beneficio_tipo_normal[]"]') || {}).value || '';
				const beneficioQtd = (container.querySelector('input[name="beneficio_quantidade_normal[]"]') || {}).value || 0;
				if (valorBilhete && quantidadeNumeros && valorPacote) {
					pacotesNormais.push({ valor_bilhete: parseFloat(valorBilhete), quantidade_numeros: parseInt(quantidadeNumeros), valor_pacote: parseFloat(valorPacote), beneficio_tipo: beneficioTipo, beneficio_quantidade: parseInt(beneficioQtd) || 0 });
				}
			});
			const pacotesExclusivos = [];
			document.querySelectorAll('#descontos-exclusivos-container > div').forEach(container => {
				const valorBilhete = container.querySelector('input[name="valor_bilhete_exclusivo[]"]').value;
				const quantidadeNumeros = container.querySelector('input[name="quantidade_desconto_exclusivo[]"]').value;
				const valorPacote = container.querySelector('input[name="valor_desconto_exclusivo[]"]').value;
				const codigoPacote = container.querySelector('input[name="codigo_desconto_exclusivo[]"]').value || gerarCodigoAleatorio();
				const beneficioTipo = (container.querySelector('select[name="beneficio_tipo_exclusivo[]"]') || {}).value || '';
				const beneficioQtd = (container.querySelector('input[name="beneficio_quantidade_exclusivo[]"]').value || 0);
				if (valorBilhete && quantidadeNumeros && valorPacote) {
					pacotesExclusivos.push({ valor_bilhete: parseFloat(valorBilhete), quantidade_numeros: parseInt(quantidadeNumeros), valor_pacote: parseFloat(valorPacote), codigo_pacote: codigoPacote, beneficio_tipo: beneficioTipo, beneficio_quantidade: parseInt(beneficioQtd) || 0 });
				}
			});
			dados.append('habilitar_adicao_rapida', document.getElementById('habilitar_adicao_rapida').checked ? 1 : 0);
			dados.append('habilitar_pacote_promocional', document.getElementById('habilitar_pacote_promocional').checked ? 1 : 0);
			dados.append('pacote_promocional', JSON.stringify(pacotesNormais));
			dados.append('habilita_pacote_promocional_exclusivo', document.getElementById('habilita_pacote_promocional_exclusivo').checked ? 1 : 0);
			dados.append('pacotes_exclusivos', JSON.stringify(pacotesExclusivos));
			break;
		case 'ganhadores':
			dados.append('vencedor_sorteio', document.getElementById('vencedor_sorteio').value);
			dados.append('numero_sorteio', document.getElementById('numero_sorteio').value);
			dados.append('data_sorteio', document.getElementById('data_sorteio').value);
			break;
		case 'cotas_premiadas':
			dados.append('quantidade_cotas_premiadas', document.getElementById('quantidade_cotas_premiadas').value);
			dados.append('descricao_cotas_premiadas', document.getElementById('descricao_cotas_premiadas').value);
			dados.append('mostrar_cotas_premiadas', document.getElementById('mostrar_cotas_premiadas').checked ? 1 : 0);
			dados.append('status_cotas_premiadas', document.getElementById('status_cotas_premiadas').value);
			break;
		case 'cotas_dobro':
			dados.append('habilitar_cotas_em_dobro', document.getElementById('habilitar_cotas_em_dobro').checked ? 1 : 0);
			if (document.getElementById('habilitar_cotas_em_dobro').checked) {
				dados.append('titulo_cotas_dobro', document.getElementById('titulo_cotas_dobro').value);
				dados.append('subtitulo_cotas_dobro', document.getElementById('subtitulo_cotas_dobro').value);
			}
			break;
		case 'roletas_raspadinhas':
			dados.append('habilitar_roleta', document.getElementById('habilitar_roleta').checked ? 1 : 0);
			dados.append('titulo_roleta', document.getElementById('titulo_roleta').value);
			dados.append('descricao_roleta', document.getElementById('descricao_roleta').value);
			const itensRoleta = [];
			document.querySelectorAll('#itens_roleta_container > div').forEach(container => {
				const nome = container.querySelector('input[name="nome_item_roleta[]"]').value;
				const status = container.querySelector('select[name="status_item_roleta[]"]').value;
				if (nome) itensRoleta.push({ nome, status });
			});
			dados.append('itens_roleta', JSON.stringify(itensRoleta));
			dados.append('habilitar_raspadinha', document.getElementById('habilitar_raspadinha').checked ? 1 : 0);
			dados.append('titulo_raspadinha', document.getElementById('titulo_raspadinha').value);
			dados.append('descricao_raspadinha', document.getElementById('descricao_raspadinha').value);
			const itensRaspadinha = [];
			document.querySelectorAll('#itens_raspadinha_container > div').forEach(container => {
				const nome = container.querySelector('input[name="nome_item_raspadinha[]"]').value;
				const status = container.querySelector('select[name="status_item_raspadinha[]"]').value;
				if (nome) itensRaspadinha.push({ nome, status });
			});
			dados.append('itens_raspadinha', JSON.stringify(itensRaspadinha));
			break;
		case 'imagens':
			const imagemPrincipalInput = document.getElementById('imagem_principal');
			const imagemPrincipalFile = imagemPrincipalInput.files[0];
			const galeriaFiles = document.getElementById('galeria').files;
			const galeriaAtual = document.getElementById('galeria_imagens_atual').value;
			const caminhoImagemAtual = document.getElementById('caminho_imagem_atual') ? document.getElementById('caminho_imagem_atual').value : '';
			const imagemCapaAtual = document.getElementById('imagem_capa_atual') ? document.getElementById('imagem_capa_atual').value : '';
			const removerPrincipal = document.getElementById('remover_imagem_principal') ? document.getElementById('remover_imagem_principal').value : '0';
			const removerCapa = document.getElementById('remover_imagem_capa') ? document.getElementById('remover_imagem_capa').value : '0';
			dados.append('id', campanhaAtual.id);
			dados.append('tipo', 'imagens');
			dados.append('galeria_imagens_atual', galeriaAtual);
			dados.append('caminho_imagem_atual', removerPrincipal === '1' ? '' : caminhoImagemAtual);
			dados.append('imagem_capa_atual', removerCapa === '1' ? '' : imagemCapaAtual);
			if (imagemPrincipalFile) dados.append('imagem_principal', imagemPrincipalFile);
			for (let i = 0; i < galeriaFiles.length; i++) dados.append('galeria[]', galeriaFiles[i]);
			const imagemCapaInput = document.getElementById('imagem_capa');
			if (imagemCapaInput && imagemCapaInput.files && imagemCapaInput.files[0]) dados.append('imagem_capa', imagemCapaInput.files[0]);
			break;
	}

	let passouValidacaoCampos = true;
	$("input, textarea, select").each(function () {
		if ($(this).prop('required') && $(this).val().trim() == "") {
			const texto_span = $(this).parent().find("label").text().replace("*", "").trim();
			alert("O Campo " + texto_span + " é obrigatório");
			$(this).focus();
			passouValidacaoCampos = false;
			return false;
		}
	});
	if (!passouValidacaoCampos) return false;

	fetch(ajaxBase + 'editar_campanha.php', { method: 'POST', body: dados })
		.then(response => { if (!response.ok) throw new Error('Erro na resposta do servidor'); return response.json(); })
		.then(data => { if (data.success) { alert('Dados atualizados com sucesso!'); location.reload(); } else { alert('Erro ao atualizar: ' + (data.message || 'Erro desconhecido')); } })
		.catch(error => { console.error('Erro:', error); alert('Ocorreu um erro ao salvar: ' + error.message); });
}

function gerarCodigoAleatorio(input) {
	const caracteres = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
	let codigo = '';
	for (let i = 0; i < 8; i++) codigo += caracteres.charAt(Math.floor(Math.random() * caracteres.length));
	if (input) input.value = codigo;
	return codigo;
}

function calcularValorPacote(input) {
	const container = input.closest('.grid');
	const inputs = container.querySelectorAll('input');
	
	// Converte valor formatado para número
	const valorBilheteText = inputs[0].value.replace(/\./g, '').replace(',', '.'); // Remove formatação e converte vírgula para ponto
	const quantidadeText = inputs[1].value.replace(/\./g, ''); // Remove formatação de número
	
	const valorBilhete = parseFloat(valorBilheteText) || 0;
	const quantidade = parseInt(quantidadeText) || 0;
	const valorPacoteInput = inputs[2];
	const codigoInput = inputs[3];
	
	if (valorBilhete && quantidade) {
		const valorTotal = (valorBilhete * quantidade);
		// Formata o valor do pacote para exibição
		const valorFormatado = valorTotal.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
		valorPacoteInput.value = valorFormatado;
	}
	if (codigoInput && !codigoInput.value) gerarCodigoAleatorio(codigoInput);
}

function adicionarDescontoPromocional(tipo) {
	const container = tipo === 'normal' ? document.getElementById('descontos-container') : document.getElementById('descontos-exclusivos-container');
	const novoDesconto = document.createElement('div');
	novoDesconto.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg border border-gray-200';
	novoDesconto.setAttribute('data-desconto','1');
	novoDesconto.innerHTML = `
	<div class="grid grid-cols-1 md:grid-cols-6 gap-4">
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Bilhete</label>
			<input type="text" name="valor_bilhete_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatPrice(this)" onkeyup="calcularValorPacote(this)">
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Quantidade de números</label>
			<input type="text" name="quantidade_desconto_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)" onkeyup="calcularValorPacote(this)">
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Pacote</label>
			<input type="text" name="valor_desconto_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" readonly>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Código do Pacote</label>
			<input type="text" name="codigo_desconto_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Benefício</label>
			<select name="beneficio_tipo_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
				<option value="">Nenhum</option>
				<option value="roleta">Roleta</option>
				<option value="raspadinha">Raspadinha</option>
			</select>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Qtd. Benefício</label>
			<input type="text" min="0" name="beneficio_quantidade_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)">
		</div>
	</div>
	<button type="button" class="mt-3 text-red-500 hover:text-red-700 text-sm" onclick="removerDesconto(this)">Remover desconto</button>`;
	container.appendChild(novoDesconto);
}

function adicionarDescontoExclusivo(tipo) {
	const container = tipo === 'normal' ? document.getElementById('descontos-container') : document.getElementById('descontos-exclusivos-container');
	const novoDesconto = document.createElement('div');
	novoDesconto.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg border border-gray-200';
	novoDesconto.setAttribute('data-desconto','1');
	novoDesconto.innerHTML = `
	<div class="grid grid-cols-1 md:grid-cols-6 gap-4">
		<div class="gap-3">
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Bilhete</label>
				<input type="text" name="valor_bilhete_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatPrice(this)" onkeyup="calcularValorPacote(this)">
			</div>
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Quantidade de números</label>
				<input type="text" name="quantidade_desconto_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)" onkeyup="calcularValorPacote(this)">
			</div>
		</div>
		<div class="gap-3">
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Pacote</label>
				<input type="text" name="valor_desconto_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" readonly>
			</div>
		</div>
		<div class="gap-3">
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Código do Pacote</label>
				<input type="text" name="codigo_desconto_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
			</div>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Benefício</label>
			<select name="beneficio_tipo_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
				<option value="">Nenhum</option>
				<option value="roleta">Roleta</option>
				<option value="raspadinha">Raspadinha</option>
			</select>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Qtd. Benefício</label>
			<input type="text" min="0" name="beneficio_quantidade_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)">
		</div>
	</div>
	<button type="button" class="mt-3 text-red-500 hover:text-red-700 text-sm" onclick="removerDesconto(this)">Remover desconto</button>`;
	container.appendChild(novoDesconto);
}

function removerDesconto(button) {
	const descontoElement = button.closest('[data-desconto]') || button.closest('.bg-white');
	if (descontoElement) {
		// Remove o link correspondente se existir
		const linkCorrespondente = descontoElement.nextElementSibling;
		if (linkCorrespondente && linkCorrespondente.classList.contains('link-pacote-exclusivo')) {
			linkCorrespondente.remove();
		}
		// Remove o próprio elemento do desconto
		descontoElement.remove();
	}
}

function adicionarPacoteExistentePromocional(pacote, tipo) {
	const container = tipo === 'normal' ? document.getElementById('descontos-container') : document.getElementById('descontos-exclusivos-container');
	const novoDesconto = document.createElement('div');
	novoDesconto.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg border border-gray-200';
	novoDesconto.setAttribute('data-desconto','1');
	
	// Formatar valores para exibição
	const valorBilheteFormatado = pacote.valor_bilhete ? parseFloat(pacote.valor_bilhete).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
	const quantidadeFormatada = pacote.quantidade_numeros ? parseInt(pacote.quantidade_numeros).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
	const valorPacoteFormatado = pacote.valor_pacote ? parseFloat(pacote.valor_pacote).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
	const beneficioQuantidadeFormatada = pacote.beneficio_quantidade ? parseInt(pacote.beneficio_quantidade).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '0';
	
	novoDesconto.innerHTML = `
	<div class="grid grid-cols-1 md:grid-cols-6 gap-4">
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Bilhete</label>
			<input type="text" name="valor_bilhete_${tipo}[]" value="${valorBilheteFormatado}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatPrice(this)" onkeyup="calcularValorPacote(this)">
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Quantidade de números</label>
			<input type="text" name="quantidade_desconto_${tipo}[]" value="${quantidadeFormatada}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)" onkeyup="calcularValorPacote(this)">
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Pacote</label>
			<input type="text" name="valor_desconto_${tipo}[]" value="${valorPacoteFormatado}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" readonly>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Código do Pacote</label>
			<input type="text" name="codigo_desconto_${tipo}[]" value="${pacote.codigo_pacote || ''}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Benefício</label>
			<select name="beneficio_tipo_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
				<option value="" ${!pacote.beneficio_tipo ? 'selected' : ''}>Nenhum</option>
				<option value="roleta" ${pacote.beneficio_tipo === 'roleta' ? 'selected' : ''}>Roleta</option>
				<option value="raspadinha" ${pacote.beneficio_tipo === 'raspadinha' ? 'selected' : ''}>Raspadinha</option>
			</select>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Qtd. Benefício</label>
			<input type="text" min="0" name="beneficio_quantidade_${tipo}[]" value="${beneficioQuantidadeFormatada}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)">
		</div>
	</div>
	<button type="button" class="mt-3 text-red-500 hover:text-red-700 text-sm" onclick="removerDesconto(this)">Remover desconto</button>`;
	container.appendChild(novoDesconto);
}

function adicionarPacoteExistenteExclusivo(pacote, tipo) {
	const container = tipo === 'normal' ? document.getElementById('descontos-container') : document.getElementById('descontos-exclusivos-container');
	const novoDesconto = document.createElement('div');
	novoDesconto.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg border border-gray-200';
	novoDesconto.setAttribute('data-desconto','1');
	
	// Formatar valores para exibição
	const valorBilheteFormatado = pacote.valor_bilhete ? parseFloat(pacote.valor_bilhete).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
	const quantidadeFormatada = pacote.quantidade_numeros ? parseInt(pacote.quantidade_numeros).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
	const valorPacoteFormatado = pacote.valor_pacote ? parseFloat(pacote.valor_pacote).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
	const beneficioQuantidadeFormatada = pacote.beneficio_quantidade ? parseInt(pacote.beneficio_quantidade).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '0';
	
	novoDesconto.innerHTML = `
	<div class="grid grid-cols-1 md:grid-cols-6 gap-4">
		<div class="gap-3">
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Bilhete</label>
				<input type="text" name="valor_bilhete_${tipo}[]" value="${valorBilheteFormatado}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatPrice(this)" onkeyup="calcularValorPacote(this)">
			</div>
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Quantidade de números</label>
				<input type="text" name="quantidade_desconto_${tipo}[]" value="${quantidadeFormatada}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)" onkeyup="calcularValorPacote(this)">
			</div>
		</div>
		<div class="gap-3">
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Valor do Pacote</label>
				<input type="text" name="valor_desconto_${tipo}[]" value="${valorPacoteFormatado}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" readonly>
			</div>
		</div>
		<div class="gap-3">
			<div>
				<label class="text-sm text-gray-600 dark:text-gray-400">Código do Pacote</label>
				<input type="text" name="codigo_desconto_${tipo}[]" value="${pacote.codigo_pacote || ''}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
			</div>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Benefício</label>
			<select name="beneficio_tipo_${tipo}[]" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600">
				<option value="" ${!pacote.beneficio_tipo ? 'selected' : ''}>Nenhum</option>
				<option value="roleta" ${pacote.beneficio_tipo === 'roleta' ? 'selected' : ''}>Roleta</option>
				<option value="raspadinha" ${pacote.beneficio_tipo === 'raspadinha' ? 'selected' : ''}>Raspadinha</option>
			</select>
		</div>
		<div>
			<label class="text-sm text-gray-600 dark:text-gray-400">Qtd. Benefício</label>
			<input type="text" min="0" name="beneficio_quantidade_${tipo}[]" value="${beneficioQuantidadeFormatada}" class="mt-1 w-full bg-gray-50 dark:bg-[#3F3F46] text-gray-800 dark:text-white p-2 rounded border border-gray-300 dark:border-gray-600" oninput="formatNumber(this)">
		</div>
	</div>
	<button type="button" class="mt-3 text-red-500 hover:text-red-700 text-sm" onclick="removerDesconto(this)">Remover desconto</button>`;
	container.appendChild(novoDesconto);
}

$(document).ready(function () {
	$(document).on("click", "#habilitar_pacote_promocional", function () { validaDescontoPromocial(); });
	$(document).on("click", "#habilita_pacote_promocional_exclusivo", function () { validaDescontoExclusivo(); });
	$(document).on("click", "#habilitar_ranking", function () { validaRanking(); });
	$(document).on("click", '#habilitar_barra_progresso', function () { validaProgresso(); });
	$(document).on("click", "#ativar_progresso_manual", function () { validaProgressoManual(); });
	validaProgressoManual();
});

function validaDescontoPromocial(velocidade) {
	if (velocidade == undefined) {
		if ($("#habilitar_pacote_promocional").is(":checked")) $(".pacote_promocional").show("fast"); else $(".pacote_promocional").hide("slow");
	} else {
		if ($("#habilitar_pacote_promocional").is(":checked")) $(".pacote_promocional").show(velocidade); else $(".pacote_promocional").hide(velocidade);
	}
}

function validaDescontoExclusivo(velocidade) {
	if (velocidade == undefined) {
		if ($("#habilita_pacote_promocional_exclusivo").is(":checked")) $("#pacote_exclusivo").show("fast"); else $("#pacote_exclusivo").hide("slow");
	} else {
		if ($("#habilita_pacote_promocional_exclusivo").is(":checked")) $("#pacote_exclusivo").show(velocidade); else $("#pacote_exclusivo").hide(velocidade);
	}
}

function validaRanking(velocidade) {
	if (velocidade == undefined) {
		if ($("#habilitar_ranking").is(":checked")) $("#div_quantidade_ranking").show("fast"); else $("#div_quantidade_ranking").hide("slow");
	} else {
		if ($("#habilitar_ranking").is(":checked")) $("#div_quantidade_ranking").show(velocidade); else $("#div_quantidade_ranking").hide(velocidade);
	}
}

function validaProgresso() {
	if ($("#habilitar_barra_progresso").is(':checked')) { $('#barra_progresso_ativa').show("fast"); validaProgressoManual(); } else { $('#barra_progresso_ativa').hide("slow"); $('#div_progresso_manual').hide("slow"); }
}

function validaProgressoManual() {
	if ($("#ativar_progresso_manual").is(":checked") && $("#habilitar_barra_progresso").is(":checked")) { $("#div_progresso_manual").show("fast"); } else { $("#div_progresso_manual").hide("slow"); }
}

function consultarCota() {
	const numeroCota = document.getElementById('numero_cota').value;
	const resultadoDiv = document.getElementById('resultado_consulta');
	if (!numeroCota) { alert('Por favor, digite um número de cota para consultar.'); return; }
	fetch(ajaxBase + 'consultar_cota.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `campanha_id=${campanhaAtual.id}&numero_cota=${numeroCota}` })
		.then(response => response.json())
		.then(data => {
			resultadoDiv.classList.remove('hidden');
			if (data.success) {
				if (data.disponivel) { resultadoDiv.className = 'mt-4 p-4 rounded-md bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200'; resultadoDiv.innerHTML = `<p>✅ A cota ${numeroCota} está disponível!</p>`; }
				else { resultadoDiv.className = 'mt-4 p-4 rounded-md bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200'; resultadoDiv.innerHTML = `<p>⚠️ A cota ${numeroCota} já foi Comprada</p><p class="mt-2"><strong>Comprador:</strong> ${data.comprador || 'Não informado'}</p><p><strong>Data da compra:</strong> ${data.data_compra || 'Não informada'}</p><p><strong>Status:</strong> ${data.status || 'Não informado'}</p>`; }
			} else {
				resultadoDiv.className = 'mt-4 p-4 rounded-md bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200';
				resultadoDiv.innerHTML = `<p>❌ Erro ao consultar a cota: ${data.message}</p>`;
			}
		})
		.catch(error => { resultadoDiv.classList.remove('hidden'); resultadoDiv.className = 'mt-4 p-4 rounded-md bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200'; resultadoDiv.innerHTML = `<p>❌ Erro ao consultar a cota: ${error.message}</p>`; });
}

function animarNumeros(callback) {
	let contador = 0; const maxIteracoes = 30; const intervalo = 100;
	function gerarNumeroAleatorio() { return Math.floor(Math.random() * 999) + 1; }
	function atualizarNumero() {
		const numero = gerarNumeroAleatorio();
		$('#numeroSorteio').text(numero.toString().padStart(3, '0'));
		$('#numeroSorteio').addClass('number-animation');
		setTimeout(() => { $('#numeroSorteio').removeClass('number-animation'); }, 200);
		contador++;
		if (contador < maxIteracoes) setTimeout(atualizarNumero, intervalo); else { if (callback) callback(); }
	}
	atualizarNumero();
}

function gerarHTMLGruposPremios(premiosJson) {
	if (!premiosJson) return '';
	try {
		const grupos = JSON.parse(premiosJson);
		if (!Array.isArray(grupos)) return '';
		return grupos.map((grupo, index) => {
			if (!grupo || typeof grupo !== 'object' || !Array.isArray(grupo.cotas) || !grupo.premio) return '';
			return `
				<div class="bg-blue-50 dark:bg-blue-900 p-3 rounded border">
					<div class="font-medium text-blue-800 dark:text-blue-200 mb-2">Grupo ${index + 1}: ${grupo.premio}</div>
					<div class="flex flex-wrap gap-1">${(() => { const largura = String(campanhaAtual.quantidade_numeros || 1).length; const pad = (n) => String(parseInt(String(n).trim()||'0',10)).padStart(largura, '0'); return grupo.cotas.map(cota => `<span class="inline-block bg-blue-600 text-white px-2 py-1 rounded text-sm">${pad(cota)}</span>`).join(''); })()}</div>
					<div class="text-xs text-blue-600 dark:text-blue-400 mt-1">${grupo.cotas.length} cotas neste grupo</div>
				</div>`;
		}).join('');
	} catch (e) { console.error('Erro ao processar grupos de prêmios:', e, 'JSON:', premiosJson); return ''; }
}

function gerarCotasPremiadas() {
	const quantidade = document.getElementById('quantidade_cotas_premiadas').value;
	const premio = document.getElementById('premio_cotas_premiadas').value;
	const campanhaId = campanhaAtual.id;
	if (!quantidade || quantidade < 1) { alert('Por favor, insira uma quantidade válida maior que 0.'); return; }
	if (!premio || premio.trim() === '') { alert('Por favor, insira um prêmio para este grupo de cotas.'); return; }
	const btnGerar = document.querySelector('button[onclick="gerarCotasPremiadas()"]');
	const textoOriginal = btnGerar.textContent; btnGerar.textContent = 'Gerando...'; btnGerar.disabled = true;
	fetch(ajaxBase + 'gerar_cotas_premiadas.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `campanha_id=${campanhaId}&quantidade=${quantidade}&premio=${encodeURIComponent(premio)}` })
		.then(response => response.json())
		.then(data => {
			if (data.success) {
				const gruposElement = document.getElementById('grupos_premios');
				if (gruposElement && data.grupos_premios) {
					gruposElement.innerHTML = data.grupos_premios.map((grupo, index) => `
						<div class="bg-blue-50 dark:bg-blue-900 p-3 rounded border">
							<div class="font-medium text-blue-800 dark:text-blue-200 mb-2">Grupo ${index + 1}: ${grupo.premio}</div>
							<div class="flex flex-wrap gap-1">${(() => { const largura = String(campanhaAtual.quantidade_numeros || 1).length; const pad = (n) => String(parseInt(String(n).trim()||'0',10)).padStart(largura, '0'); return grupo.cotas.map(cota => `<span class="inline-block bg-blue-600 text-white px-2 py-1 rounded text-sm">${pad(cota)}</span>`).join(''); })()}</div>
							<div class="text-xs text-blue-600 dark:text-blue-400 mt-1">${grupo.cotas.length} cotas neste grupo</div>
						</div>`).join('');
				}
				alert('Cotas premiadas geradas com sucesso!');
			} else {
				alert('Erro ao gerar cotas premiadas: ' + data.message);
			}
		})
		.catch(error => { alert('Erro ao gerar cotas premiadas: ' + error.message); })
		.finally(() => { btnGerar.textContent = textoOriginal; btnGerar.disabled = false; });
}

function limparCotasPremiadas() {
	const campanhaId = campanhaAtual.id;
	if (!confirm('Tem certeza que deseja limpar todas as cotas premiadas? Esta ação não pode ser desfeita.')) return;
	const btnLimpar = document.querySelector('button[onclick="limparCotasPremiadas()"]');
	const textoOriginal = btnLimpar.textContent; btnLimpar.textContent = 'Limpando...'; btnLimpar.disabled = true;
	fetch(ajaxBase + 'limpar_cotas_premiadas.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `campanha_id=${campanhaId}` })
		.then(response => response.json())
		.then(data => { if (data.success) { const gruposElement = document.getElementById('grupos_premios'); if (gruposElement) gruposElement.innerHTML = ''; alert('Todas as cotas premiadas foram removidas com sucesso!'); } else { alert('Erro ao limpar cotas premiadas: ' + data.message); } })
		.catch(error => { alert('Erro ao limpar cotas premiadas: ' + error.message); })
		.finally(() => { btnLimpar.textContent = textoOriginal; btnLimpar.disabled = false; });
}

function corrigirGruposPremiados() {
	const campanhaId = campanhaAtual.id;
	if (!confirm('Esta função irá tentar corrigir grupos corrompidos. Deseja continuar?')) return;
	const btnCorrigir = document.querySelector('button[onclick="corrigirGruposPremiados()"]');
	const textoOriginal = btnCorrigir.textContent; btnCorrigir.textContent = 'Corrigindo...'; btnCorrigir.disabled = true;
	fetch(ajaxBase + 'corrigir_grupos_premiados.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: `campanha_id=${campanhaId}` })
		.then(response => response.json())
		.then(data => { if (data.success) { const gruposElement = document.getElementById('grupos_premios'); if (gruposElement && data.grupos_premios) { gruposElement.innerHTML = data.grupos_premios.map((g, i) => `<div class="bg-blue-50 dark:bg-blue-900 p-3 rounded border"><div class="font-medium text-blue-800 dark:text-blue-200 mb-2">Grupo ${i + 1}: ${g.premio}</div><div class="flex flex-wrap gap-1">${g.cotas.map(cota => `<span class=\"inline-block bg-blue-600 text-white px-2 py-1 rounded text-sm\">${cota}</span>`).join('')}</div><div class="text-xs text-blue-600 dark:text-blue-400 mt-1">${g.cotas.length} cotas neste grupo</div></div>`).join(''); } alert('Grupos corrigidos com sucesso!'); } else { alert('Erro ao corrigir grupos: ' + data.message); } })
		.catch(error => { alert('Erro ao corrigir grupos: ' + error.message); })
		.finally(() => { btnCorrigir.textContent = textoOriginal; btnCorrigir.disabled = false; });
}

// Geradores de itens (raspadinha e roleta)
function gerarHTMLItensRaspadinha(itensJson) {
	if (!itensJson) return '';
	try {
		const itens = JSON.parse(itensJson);
		if (!Array.isArray(itens)) return '';
		return itens.map((item) => `
			<div class="bg-white dark:bg-[#27272A] p-4 rounded-lg shadow border">
				<div class="grid grid-cols-2 gap-4">
					<div>
						<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Nome do Item</label>
						<input type="text" name="nome_item_raspadinha[]" value="${item.nome || ''}" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: R$ 100,00">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Status</label>
						<select name="status_item_raspadinha[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600">
							<option value="disponivel" ${item.status == 'disponivel' ? 'selected' : ''}>Disponível</option>
							<option value="bloqueado" ${item.status == 'bloqueado' ? 'selected' : ''}>Bloqueado</option>
						</select>
					</div>
				</div>
				<button type="button" class="mt-2 text-red-600 hover:text-red-800 text-sm" onclick="removerItemRaspadinha(this)">Remover Item</button>
			</div>`).join('');
	} catch (e) { console.error('Erro ao processar itens da raspadinha:', e); return ''; }
}

function adicionarItemRaspadinha() {
	const container = document.getElementById('itens_raspadinha_container');
	const novoItem = document.createElement('div');
	novoItem.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg shadow border';
	novoItem.innerHTML = `
	<div class="grid grid-cols-2 gap-4">
		<div>
			<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Nome do Item</label>
			<input type="text" name="nome_item_raspadinha[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: R$ 100,00">
		</div>
		<div>
			<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Status</label>
			<select name="status_item_raspadinha[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600">
				<option value="disponivel">Disponível</option>
				<option value="bloqueado">Bloqueado</option>
			</select>
		</div>
	</div>
	<button type="button" class="mt-2 text-red-600 hover:text-red-800 text-sm" onclick="removerItemRaspadinha(this)">Remover Item</button>`;
	container.appendChild(novoItem);
}

function removerItemRaspadinha(button) {
	const itemElement = button.closest('.bg-white.dark\\:bg-gray-800');
	if (itemElement) itemElement.remove();
}

function gerarHTMLItensRoleta(itensJson) {
	if (!itensJson) return '';
	try {
		const itens = JSON.parse(itensJson);
		if (!Array.isArray(itens)) return '';
		return itens.map((item) => `
			<div class="bg-white dark:bg-[#27272A] p-4 rounded-lg shadow border">
				<div class="grid grid-cols-2 gap-4">
					<div>
						<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Nome do Item</label>
						<input type="text" name="nome_item_roleta[]" value="${item.nome || ''}" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: R$ 50,00">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Status</label>
						<select name="status_item_roleta[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600">
							<option value="disponivel" ${item.status == 'disponivel' ? 'selected' : ''}>Disponível</option>
							<option value="bloqueado" ${item.status == 'bloqueado' ? 'selected' : ''}>Bloqueado</option>
						</select>
					</div>
				</div>
				<button type="button" class="mt-2 text-red-600 hover:text-red-800 text-sm" onclick="removerItemRoleta(this)">Remover Item</button>
			</div>`).join('');
	} catch (e) { console.error('Erro ao processar itens da roleta:', e); return ''; }
}

function adicionarItemRoleta() {
	const container = document.getElementById('itens_roleta_container');
	const novoItem = document.createElement('div');
	novoItem.className = 'bg-white dark:bg-[#27272A] p-4 rounded-lg shadow border';
	novoItem.innerHTML = `
	<div class="grid grid-cols-2 gap-4">
		<div>
			<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Nome do Item</label>
			<input type="text" name="nome_item_roleta[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600" placeholder="Ex: R$ 50,00">
		</div>
		<div>
			<label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">Status</label>
			<select name="status_item_roleta[]" class="w-full bg-gray-50 text-gray-800 dark:bg-[#3F3F46] dark:text-white p-2 rounded-md border border-gray-300 dark:border-gray-600">
				<option value="disponivel">Disponível</option>
				<option value="bloqueado">Bloqueado</option>
			</select>
		</div>
	</div>
	<button type="button" class="mt-2 text-red-600 hover:text-red-800 text-sm" onclick="removerItemRoleta(this)">Remover Item</button>`;
	container.appendChild(novoItem);
}

function removerItemRoleta(button) {
	const itemElement = button.closest('.bg-white.dark\\:bg-gray-800');
	if (itemElement) itemElement.remove();
}

