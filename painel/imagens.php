<?php
require_once("header.php");
 

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('ID inválido');

$campanha = listaCampanhas($conn, $id);
if (!$campanha || !is_array($campanha)) die('Campanha não encontrada');
$campanha = $campanha[0];

$mensagem_sucesso = '';
$mensagem_erro = '';

// Processar upload de imagens
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload_dir = __DIR__ . '/../uploads/campanhas/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Processar imagem principal
    $caminho_imagem = null;
    if (isset($_POST['remover_imagem_principal']) && $_POST['remover_imagem_principal'] === '1') {
        // Remover imagem atual
        if (!empty($campanha['caminho_imagem'])) {
            $arquivo_antigo = __DIR__ . '/../' . $campanha['caminho_imagem'];
            if (file_exists($arquivo_antigo)) {
                unlink($arquivo_antigo);
            }
        }
        $caminho_imagem = '';
    } elseif (isset($_FILES['imagem_principal']) && $_FILES['imagem_principal']['error'] === UPLOAD_ERR_OK) {
        // Upload nova imagem
        $arquivo = $_FILES['imagem_principal'];
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        
        if (in_array($extensao, ['jpg', 'jpeg', 'png', 'gif']) && @getimagesize($arquivo['tmp_name']) !== false) {
            $nome_arquivo = 'principal_' . $id . '_' . time() . '.' . $extensao;
            $caminho_completo = $upload_dir . $nome_arquivo;

            if (move_uploaded_file($arquivo['tmp_name'], $caminho_completo)) {
                // Remover imagem anterior se existir
                if (!empty($campanha['caminho_imagem'])) {
                    $arquivo_antigo = __DIR__ . '/../' . $campanha['caminho_imagem'];
                    if (file_exists($arquivo_antigo)) {
                        unlink($arquivo_antigo);
                    }
                }
                $caminho_imagem = 'uploads/campanhas/' . $nome_arquivo;
            } else {
                $mensagem_erro = 'Erro ao fazer upload da imagem principal.';
            }
        } else {
            $mensagem_erro = 'Formato inválido para imagem principal. Use JPG, PNG ou GIF.';
        }
    }

    // Processar imagem de capa
    $imagem_capa = null;
    if (isset($_POST['remover_imagem_capa']) && $_POST['remover_imagem_capa'] === '1') {
        // Remover imagem atual
        if (!empty($campanha['imagem_capa'])) {
            $arquivo_antigo = __DIR__ . '/../' . $campanha['imagem_capa'];
            if (file_exists($arquivo_antigo)) {
                unlink($arquivo_antigo);
            }
        }
        $imagem_capa = '';
    } elseif (isset($_FILES['imagem_capa']) && $_FILES['imagem_capa']['error'] === UPLOAD_ERR_OK) {
        // Upload nova imagem
        $arquivo = $_FILES['imagem_capa'];
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        
        if (in_array($extensao, ['jpg', 'jpeg', 'png', 'gif']) && @getimagesize($arquivo['tmp_name']) !== false) {
            $nome_arquivo = 'capa_' . $id . '_' . time() . '.' . $extensao;
            $caminho_completo = $upload_dir . $nome_arquivo;

            if (move_uploaded_file($arquivo['tmp_name'], $caminho_completo)) {
                // Remover imagem anterior se existir
                if (!empty($campanha['imagem_capa'])) {
                    $arquivo_antigo = __DIR__ . '/../' . $campanha['imagem_capa'];
                    if (file_exists($arquivo_antigo)) {
                        unlink($arquivo_antigo);
                    }
                }
                $imagem_capa = 'uploads/campanhas/' . $nome_arquivo;
            } else {
                $mensagem_erro = 'Erro ao fazer upload da imagem de capa.';
            }
        } else {
            $mensagem_erro = 'Formato inválido para imagem de capa. Use JPG, PNG ou GIF.';
        }
    }

    // Processar galeria de imagens
    $galeria_imagens = null;
    $galeria_atual = !empty($campanha['galeria_imagens']) ? explode(',', $campanha['galeria_imagens']) : [];
    
    // Remover imagens da galeria se solicitado
    if (isset($_POST['remover_galeria']) && is_array($_POST['remover_galeria'])) {
        foreach ($_POST['remover_galeria'] as $img_remover) {
            $arquivo_antigo = __DIR__ . '/../' . $img_remover;
            if (file_exists($arquivo_antigo)) {
                unlink($arquivo_antigo);
            }
            $galeria_atual = array_filter($galeria_atual, function($img) use ($img_remover) {
                return trim($img) !== trim($img_remover);
            });
        }
        $galeria_imagens = implode(',', array_filter($galeria_atual));
    }
    
    // Adicionar novas imagens à galeria
    if (isset($_FILES['galeria']) && is_array($_FILES['galeria']['name'])) {
        $novas_imagens_adicionadas = false;
        foreach ($_FILES['galeria']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['galeria']['error'][$key] === UPLOAD_ERR_OK) {
                $extensao = strtolower(pathinfo($_FILES['galeria']['name'][$key], PATHINFO_EXTENSION));
                
                if (in_array($extensao, ['jpg', 'jpeg', 'png', 'gif']) && @getimagesize($tmp_name) !== false) {
                    $nome_arquivo = 'galeria_' . $id . '_' . time() . '_' . $key . '.' . $extensao;
                    $caminho_completo = $upload_dir . $nome_arquivo;

                    if (move_uploaded_file($tmp_name, $caminho_completo)) {
                        $galeria_atual[] = 'uploads/campanhas/' . $nome_arquivo;
                        $novas_imagens_adicionadas = true;
                    }
                }
            }
        }
        if ($novas_imagens_adicionadas || isset($_POST['remover_galeria'])) {
            $galeria_imagens = implode(',', array_filter($galeria_atual));
        }
    }

    // Atualizar banco de dados apenas se houver mudanças
    if (!empty($mensagem_erro)) {
        // Não fazer nada se houver erro
    } else {
        $resultado = editaCampanha(
            $conn, $id,
            null, null, null, // nome, descricao, preco
            $caminho_imagem, // imagem principal
            $galeria_imagens, // galeria
            null, null, null, null, null, null, null, null, null, // posições 6-14
            null, null, null, null, null, null, null, null, null, // posições 15-23
            null, null, null, null, null, null, null, null, // posições 24-31
            null, null, null, null, null, null, null, null, // posições 32-39
            null, null, null, null, null, // posições 40-44
            $imagem_capa, // posição 45 - imagem_capa
            null, null, null, null, null, null, null, null, null // posições 46-54
        );
        
        if ($resultado === true) {
            $mensagem_sucesso = 'Imagens atualizadas com sucesso!';
            // Recarregar dados da campanha
            $campanha = listaCampanhas($conn, $id);
            $campanha = $campanha[0];
        } else {
            $mensagem_erro = 'Erro ao salvar no banco de dados.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <title>Editar Campanha - Imagens</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-900 dark:bg-[#18181B] dark:text-white">
    <div class="flex h-screen">
        <?php require("sidebar.php"); ?>
        <main class="flex-1 p-6 overflow-y-auto max-h-screen">
            <header class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Editar Campanha - Imagens</h1>
                <a href="campanhas.php" class="bg-gray-200 dark:bg-[#3F3F46] px-3 py-2 rounded">Voltar</a>
            </header>
            
            <?php if (!empty($mensagem_sucesso)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?= htmlspecialchars($mensagem_sucesso) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($mensagem_erro)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?= htmlspecialchars($mensagem_erro) ?>
                </div>
            <?php endif; ?>

            <div class="bg-white dark:bg-[#27272A] p-6 rounded-lg shadow-xl">
                <h2 class="text-xl font-bold mb-6">Imagens da Campanha</h2>
                
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    
                    <!-- Imagem Principal -->
                    <div class="border rounded-lg p-4">
                        <h3 class="text-lg font-semibold mb-4">Imagem Principal</h3>
                        
                        <div id="preview-principal" class="mb-4">
                            <?php if (!empty($campanha['caminho_imagem'])): ?>
                                <div class="relative inline-block group">
                                    <img src="<?= obtemUrlImagem($campanha['caminho_imagem']) ?>" 
                                         alt="Imagem principal atual" 
                                         class="max-w-xs rounded-lg shadow-md"
                                         onerror="this.src='../<?= htmlspecialchars($campanha['caminho_imagem']) ?>'; this.onerror=null;">
                                    <button type="button" 
                                            onclick="removerImagemAtual('principal')"
                                            class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-2 opacity-80 hover:opacity-100 transition-all duration-200 shadow-lg">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <label for="imagem_principal" class="block text-sm font-medium mb-2">
                                <?= !empty($campanha['caminho_imagem']) ? 'Substituir imagem principal' : 'Nova imagem principal' ?>
                            </label>
                            <input type="file" 
                                   id="imagem_principal" 
                                   name="imagem_principal" 
                                   accept="image/*" 
                                   onchange="previewImagem(this, 'preview-principal')"
                                 style="cursor:pointe;"  
								   class="block w-full text-lg text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="text-xs text-gray-500 mt-1">JPG, PNG ou GIF (máx. 2MB)</p>
                            <input type="hidden" name="remover_imagem_principal" id="remover_imagem_principal" value="0">
                        </div>
                    </div>

                    <!-- Imagem de Capa -->
                    <div class="border rounded-lg p-4">
                        <h3 class="text-lg font-semibold mb-4">Imagem de Capa (Listagem)</h3>
                        
                        <div id="preview-capa" class="mb-4">
                            <?php if (!empty($campanha['imagem_capa'])): ?>
                                <div class="relative inline-block group">
                                    <img src="<?= obtemUrlImagem($campanha['imagem_capa']) ?>" 
                                         alt="Imagem de capa atual" 
                                         class="max-w-xs rounded-lg shadow-md"
                                         onerror="this.src='../<?= htmlspecialchars($campanha['imagem_capa']) ?>'; this.onerror=null;">
                                    <button type="button" 
                                            onclick="removerImagemAtual('capa')"
                                            class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-2 opacity-80 hover:opacity-100 transition-all duration-200 shadow-lg">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <label for="imagem_capa" class="block text-sm font-medium mb-2">
                                <?= !empty($campanha['imagem_capa']) ? 'Substituir imagem de capa' : 'Nova imagem de capa' ?>
                            </label>
                            <input type="file" 
                                   id="imagem_capa" 
                                   name="imagem_capa" 
                                   accept="image/*" 
                                   onchange="previewImagem(this, 'preview-capa')"
                                 style="cursor:pointe;"  
								   class="block w-full text-lg text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="text-xs text-gray-500 mt-1">JPG, PNG ou GIF (máx. 2MB)</p>
                            <input type="hidden" name="remover_imagem_capa" id="remover_imagem_capa" value="0">
                        </div>
                    </div>

                    <!-- Galeria de Imagens -->
                    <div class="border rounded-lg p-4">
                        <h3 class="text-lg font-semibold mb-4">Galeria de Imagens</h3>
                        
                        <?php if (!empty($campanha['galeria_imagens'])): ?>
                            <div class="mb-4">
                                <h4 class="font-medium mb-2">Imagens atuais:</h4>
                                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mb-4" id="galeria-atual">
                                    <?php foreach (explode(',', $campanha['galeria_imagens']) as $index => $img): ?>
                                        <?php if (!empty(trim($img))): ?>
                                            <div class="relative group galeria-item" data-img="<?= htmlspecialchars(trim($img)) ?>">
                                                <img src="<?= obtemUrlImagem(trim($img)) ?>" 
                                                     alt="Imagem da galeria" 
                                                     class="w-full h-32 object-cover rounded-lg shadow-md"
                                                     onerror="this.src='../<?= htmlspecialchars(trim($img)) ?>'; this.onerror=null;">
                                                <button type="button" 
                                                        onclick="removerImagemGaleria(this, '<?= htmlspecialchars(trim($img)) ?>')"
                                                        class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1.5 opacity-80 hover:opacity-100 transition-all duration-200 shadow-lg">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div style="cursor:pointer;"  >
                            <label for="galeria" class="block text-sm font-medium mb-2">
                                Adicionar novas imagens à galeria
                            </label>
                            <input type="file" 
                                   id="galeria" 
                                   name="galeria[]" 
                                   accept="image/*" 
                                   multiple 
                                   onchange="previewGaleria(this)"
                                   style="cursor:pointer;"  
								   class="block w-full text-lg text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="text-xs text-gray-500 mt-1">JPG, PNG ou GIF (máx. 2MB por imagem). Selecione múltiplas imagens.</p>
                            
                            <!-- Preview das novas imagens -->
                            <div id="preview-galeria" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mt-4"></div>
                        </div>
                        
                        <!-- Campo hidden para armazenar imagens a serem removidas -->
                        <input type="hidden" name="remover_galeria_input" id="remover_galeria_input" value="">
                    </div>

                    <button type="submit" 
                            class="w-full bg-purple-600 text-white py-3 px-4 rounded-lg hover:bg-purple-700 transition-colors">
                        Salvar Imagens
                    </button>
                </form>
            </div>
        </main>
    </div>

    <script>
        let imagensParaRemover = [];

        // Função para preview de imagem única
        function previewImagem(input, previewId) {
            const previewContainer = document.getElementById(previewId);
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validar se é uma imagem
                if (!file.type.startsWith('image/')) {
                    alert('Por favor, selecione apenas arquivos de imagem (JPG, PNG, GIF).');
                    input.value = '';
                    return;
                }
                
                // Validar tamanho (2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('O arquivo é muito grande. O tamanho máximo é de 2MB.');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <div class="relative inline-block group">
                            <img src="${e.target.result}" 
                                 alt="Preview" 
                                 class="max-w-xs rounded-lg shadow-md">
                            <button type="button" 
                                    onclick="cancelarPreview('${input.id}', '${previewId}')"
                                    class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-2 opacity-80 hover:opacity-100 transition-all duration-200 shadow-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                            <div class="absolute bottom-2 left-2 bg-green-500 bg-opacity-75 text-white text-xs px-2 py-1 rounded">
                                Novo
                            </div>
                        </div>
                    `;
                    
                    // Atualizar o label do input
                    const tipo = input.id.includes('principal') ? 'principal' : 'capa';
                    const label = document.querySelector(`label[for="${input.id}"]`);
                    if (label) {
                        label.textContent = `Substituir imagem ${tipo === 'principal' ? 'principal' : 'de capa'}`;
                    }
                };
                
                reader.onerror = function() {
                    alert('Erro ao ler o arquivo. Tente novamente.');
                    input.value = '';
                };
                
                reader.readAsDataURL(file);
            }
        }

        // Função para cancelar preview
        function cancelarPreview(inputId, previewId) {
            const input = document.getElementById(inputId);
            const previewContainer = document.getElementById(previewId);
            
            input.value = '';
            
            // Recarregar a página para restaurar o estado original
            location.reload();
        }

        // Função para preview da galeria
        function previewGaleria(input) {
            const previewContainer = document.getElementById('preview-galeria');
            previewContainer.innerHTML = '';

            if (input.files && input.files.length > 0) {
                Array.from(input.files).forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const div = document.createElement('div');
                            div.className = 'relative group';
                            div.innerHTML = `
                                <img src="${e.target.result}" 
                                     alt="Preview" 
                                     class="w-full h-32 object-cover rounded-lg shadow-md">
                                <button type="button" 
                                        onclick="removerPreviewGaleria(this, ${index})"
                                        class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white rounded-full p-1.5 opacity-80 hover:opacity-100 transition-all duration-200 shadow-lg">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                                <div class="absolute bottom-2 left-2 bg-green-500 bg-opacity-75 text-white text-xs px-2 py-1 rounded">
                                    Novo
                                </div>
                            `;
                            div.setAttribute('data-file-index', index);
                            previewContainer.appendChild(div);
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        }

        // Função para remover preview da galeria
        function removerPreviewGaleria(button, index) {
            const previewItem = button.closest('.relative');
            if (previewItem) {
                previewItem.remove();
            }
            
            // Limpar o input para evitar problemas
            const input = document.getElementById('galeria');
            input.value = '';
            
            // Recriar preview sem o item removido
            const remaining = document.querySelectorAll('#preview-galeria .relative');
            if (remaining.length === 0) {
                document.getElementById('preview-galeria').innerHTML = '';
            }
        }

        // Função para remover imagem atual (principal ou capa)
        function removerImagemAtual(tipo) {
            if (confirm('Tem certeza que deseja remover esta imagem?')) {
                const previewContainer = document.getElementById('preview-' + tipo);
                const hiddenInput = document.getElementById('remover_imagem_' + tipo);
                
                previewContainer.innerHTML = '';
                hiddenInput.value = '1';
                
                // Atualizar o label do input
                const label = document.querySelector(`label[for="imagem_${tipo}"]`);
                if (label) {
                    label.textContent = `Nova imagem ${tipo === 'principal' ? 'principal' : 'de capa'}`;
                }
            }
        }

        // Função para remover imagem da galeria
        function removerImagemGaleria(button, imagemPath) {
            if (confirm('Tem certeza que deseja remover esta imagem da galeria?')) {
                const item = button.closest('.galeria-item');
                
                // Aplicar efeito visual
                item.style.opacity = '0.5';
                item.style.filter = 'grayscale(100%)';
                item.style.pointerEvents = 'none';
                
                // Adicionar overlay de "removido"
                const overlay = document.createElement('div');
                overlay.className = 'absolute inset-0 bg-red-500 bg-opacity-75 flex items-center justify-center rounded-lg';
                overlay.innerHTML = `
                    <div class="text-white text-center">
                        <svg class="w-8 h-8 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        <div class="text-xs">Será removida</div>
                        <button type="button" onclick="cancelarRemocaoGaleria(this, '${imagemPath}')" class="mt-1 text-xs underline hover:no-underline">
                            Cancelar
                        </button>
                    </div>
                `;
                item.appendChild(overlay);
                
                // Adicionar à lista de remoção
                if (!imagensParaRemover.includes(imagemPath)) {
                    imagensParaRemover.push(imagemPath);
                    updateRemoverGaleriaInput();
                }
            }
        }

        // Função para cancelar remoção da galeria
        function cancelarRemocaoGaleria(button, imagemPath) {
            const item = button.closest('.galeria-item');
            const overlay = button.closest('.absolute.inset-0');
            
            // Restaurar visual
            item.style.opacity = '1';
            item.style.filter = 'none';
            item.style.pointerEvents = 'auto';
            
            // Remover overlay
            if (overlay) {
                overlay.remove();
            }
            
            // Remover da lista de remoção
            const index = imagensParaRemover.indexOf(imagemPath);
            if (index > -1) {
                imagensParaRemover.splice(index, 1);
                updateRemoverGaleriaInput();
            }
        }

        // Atualizar campo hidden com imagens para remover
        function updateRemoverGaleriaInput() {
            document.getElementById('remover_galeria_input').value = imagensParaRemover.join(',');
        }

        // Submeter formulário com validações
        document.querySelector('form').addEventListener('submit', function(e) {
            // Adicionar imagens marcadas para remoção ao formulário
            if (imagensParaRemover.length > 0) {
                imagensParaRemover.forEach(img => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'remover_galeria[]';
                    input.value = img;
                    this.appendChild(input);
                });
            }
        });
    </script>
</body>
</html>


