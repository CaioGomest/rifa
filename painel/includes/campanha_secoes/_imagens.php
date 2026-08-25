<?php
/** Seção "Imagens". Espera $campanha (array). */
?>
<div class="ce-card">
    <h2 class="ce-secao-titulo"><span class="ce-secao-icone">🖼️</span> Imagens</h2>
    <input type="hidden" name="caminho_imagem_atual" value="<?= htmlspecialchars($campanha['caminho_imagem'] ?? '') ?>">
    <input type="hidden" name="galeria_imagens_atual" value="<?= htmlspecialchars($campanha['galeria_imagens'] ?? '') ?>">

    <div class="mb-8">
        <label class="ce-label">Imagem principal</label>
        <div class="flex flex-col gap-4">
            <?php if (!empty($campanha['caminho_imagem'])): ?>
                <div class="relative group w-fit" id="wrap-imagem-principal">
                    <img src="<?= htmlspecialchars(obtemUrlImagem($campanha['caminho_imagem'])) ?>" alt="Imagem atual" class="max-w-[220px] rounded-xl shadow">
                    <button type="button" onclick="removerImagemPrincipal(this)"
                        class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            <?php endif; ?>
            <label for="imagem_principal" class="flex flex-col items-center justify-center w-full h-48 border-2 border-dashed rounded-xl cursor-pointer bg-gray-50 dark:bg-[#3F3F46] hover:bg-gray-100 dark:hover:bg-[#45454c] border-gray-300 dark:border-gray-600">
                <div class="flex flex-col items-center pt-5 pb-6">
                    <span class="text-2xl mb-2">📤</span>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><span class="font-semibold">Clique para enviar</span> ou arraste e solte</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG ou GIF (máx. 2MB)</p>
                </div>
                <input type="file" name="imagem_principal" id="imagem_principal" accept="image/*" class="hidden"
                    onchange="document.querySelector('input[name=caminho_imagem_atual]').value=''; previewImagem(this,'preview-principal'); atualizarPreview();">
            </label>
            <div id="preview-principal" class="hidden">
                <img src="" alt="Preview" class="max-w-[220px] rounded-xl shadow">
            </div>
        </div>
    </div>

    <div>
        <label class="ce-label">Galeria de imagens</label>
        <div id="galeria-atual" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
            <?php if (!empty($campanha['galeria_imagens'])):
                foreach (explode(',', $campanha['galeria_imagens']) as $index => $img):
                    if (empty($img)) continue; ?>
                    <div class="relative group">
                        <img src="<?= htmlspecialchars(obtemUrlImagem($img)) ?>" alt="Imagem da galeria" class="w-full h-32 object-cover rounded-xl shadow">
                        <button type="button" onclick="removerImagemGaleria(this, <?= (int)$index ?>)"
                            class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                <?php endforeach; endif; ?>
        </div>
        <label for="galeria" class="flex flex-col items-center justify-center w-full h-48 border-2 border-dashed rounded-xl cursor-pointer bg-gray-50 dark:bg-[#3F3F46] hover:bg-gray-100 dark:hover:bg-[#45454c] border-gray-300 dark:border-gray-600">
            <div class="flex flex-col items-center pt-5 pb-6">
                <span class="text-2xl mb-2">🖼️</span>
                <p class="text-sm text-gray-500 dark:text-gray-400"><span class="font-semibold">Clique para enviar</span> várias imagens</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG ou GIF (máx. 2MB cada)</p>
            </div>
            <input type="file" name="galeria[]" id="galeria" accept="image/*" multiple class="hidden" onchange="previewGaleria(this); atualizarPreview();">
        </label>
        <div id="preview-galeria" class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4"></div>
    </div>
</div>
