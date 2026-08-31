<?php
// Inputs hidden do #formComprar, idênticos nos 5 layouts.
// Espera em escopo: $id, $campanhas[0] (preco, nome), $compra_minima, $codigo_afiliado.
?>
<input type="hidden" name="campanha_id" value="<?php echo $id; ?>">
<input type="hidden" name="valor_total" id="valor_total" value="<?php echo $campanhas[0]['preco'] * $compra_minima; ?>">
<input type="hidden" name="cliente_id" id="cliente_id" value="">
<input type="hidden" name="quantidade" id="quantidade" value="<?php echo $compra_minima; ?>">
<input type="hidden" name="numeros_solicitados" id="numeros_solicitados" value="">
<input type="hidden" name="nome_produto" value="<?php echo htmlspecialchars($campanhas[0]['nome']); ?>">
<input type="hidden" name="codigo_afiliado" value="<?php echo $codigo_afiliado; ?>">
