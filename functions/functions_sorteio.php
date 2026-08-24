<?php
if (!function_exists('selecionar_numeros_disponiveis')) {
    function selecionar_numeros_disponiveis($quantidade, $numeros_disponiveis, $campanha_id = null, $conn = null, $cota_imediata_forcada = null)
    {
        $numeros_selecionados = [];

        // 🔹 Se houver uma cota imediata, ela entra automaticamente
        if ($cota_imediata_forcada !== null && in_array($cota_imediata_forcada, $numeros_disponiveis)) {
            $numeros_selecionados[] = $cota_imediata_forcada;
            $numeros_disponiveis = array_values(array_diff($numeros_disponiveis, [$cota_imediata_forcada]));
            $quantidade--;
        }

        // 🔸 Mantém o filtro de campanha, mas corrigido
        if ($campanha_id && $conn) {
            $sql_total = "SELECT quantidade_numeros FROM campanhas WHERE id = ?";
            $stmt_total = $conn->prepare($sql_total);
            $stmt_total->bind_param("i", $campanha_id);
            $stmt_total->execute();
            $result_total = $stmt_total->get_result();
            $campanha_info = $result_total->fetch_assoc();

            if ($campanha_info) {
                $quantidade_total = (int) $campanha_info['quantidade_numeros'];

                // ✅ Corrigido: usa o limite real
                $numeros_disponiveis = array_filter($numeros_disponiveis, function($numero) use ($quantidade_total) {
                    return $numero <= $quantidade_total;
                });
            }
        }

        // 🔹 Sorteia os números restantes normalmente
        for ($i = 0; $i < $quantidade; $i++) {
            if (empty($numeros_disponiveis)) break;
            $indice = array_rand($numeros_disponiveis);
            $numeros_selecionados[] = $numeros_disponiveis[$indice];
            unset($numeros_disponiveis[$indice]);
        }

        return $numeros_selecionados;
    }
}

 function obter_numeros_com_premiadas($quantidade, $numeros_disponiveis, $lista_cotas_premiadas_raw, $status_cotas, $json_premios_itens = null, $campanha_id = null, $conn = null)
{
    $cota_imediata_forcada = null;
    $cotas_bloqueadas = [];

    // Obtém o status de cada cota (ex: 'bloqueado', 'imediato', etc)
    $status_por_cota = obter_status_individual_cotas($json_premios_itens);

    // 🔹 NOVO: Buscar cotas premiadas já usadas em outros pedidos (pendentes ou pagos)
    $cotas_ja_usadas = [];
    if ($campanha_id && $conn) {
        $sql_cotas_usadas = "SELECT cota_premiada FROM lista_pedidos 
                            WHERE campanha_id = ? 
                            AND cota_premiada IS NOT NULL 
                            AND cota_premiada != '' 
                            AND (status = 0 OR status = 1)";
        $stmt_cotas = $conn->prepare($sql_cotas_usadas);
        $stmt_cotas->bind_param("i", $campanha_id);
        $stmt_cotas->execute();
        $result_cotas = $stmt_cotas->get_result();
        
        while ($row = $result_cotas->fetch_assoc()) {
            if (!empty($row['cota_premiada'])) {
                $cotas_usadas_pedido = array_map('trim', explode(',', $row['cota_premiada']));
                $cotas_ja_usadas = array_merge($cotas_ja_usadas, $cotas_usadas_pedido);
            }
        }
        // Remove duplicatas e converte para inteiros
        $cotas_ja_usadas = array_map('intval', array_unique($cotas_ja_usadas));
    }

    // 1️⃣ Identifica cotas bloqueadas e remove dos disponíveis
    foreach ($status_por_cota as $cota => $status) {
        if ($status === 'bloqueado' || in_array($cota, $cotas_ja_usadas)) {
            $cotas_bloqueadas[] = $cota;
        }
    }

    // Remove bloqueadas e já usadas dos disponíveis
    $numeros_disponiveis = array_values(array_diff($numeros_disponiveis, $cotas_bloqueadas));

    // 2️⃣ Se houver uma cota imediata, adiciona somente uma (e só se ainda não estiver usada)
    foreach ($status_por_cota as $cota => $status) {
        if ($status === 'imediato' && !in_array($cota, $cotas_ja_usadas)) {
            $cota_imediata_forcada = $cota;
            break; // só a primeira imediata disponível
        }
    }

    if ($cota_imediata_forcada !== null) {
        if (!in_array($cota_imediata_forcada, $numeros_disponiveis)) {
            $numeros_disponiveis[] = $cota_imediata_forcada;
        }
    }
    // 4️⃣ Seleciona números disponíveis
   $numeros_selecionados = selecionar_numeros_disponiveis(
    $quantidade,
    $numeros_disponiveis,
    $campanha_id,
    $conn,
    $cota_imediata_forcada // novo parâmetro
);


    return $numeros_selecionados;
}

if (!function_exists('normalizar_e_filtrar_premiadas')) {
    function normalizar_e_filtrar_premiadas($lista_cotas_premiadas_raw, $numeros_disponiveis)
    {
        if (is_string($lista_cotas_premiadas_raw)) {
            $itens = array_map('trim', explode(',', $lista_cotas_premiadas_raw));
        } elseif (is_array($lista_cotas_premiadas_raw)) {
            $itens = $lista_cotas_premiadas_raw;
        } else {
            $itens = [];
        }

        $itens = array_filter($itens, function ($v) {
            if ($v === null || $v === '') return false;
            if (!is_numeric($v)) return false;
            return true;
        });

        $itens = array_map(function ($v) { return intval($v); }, $itens);
        $itens = array_values(array_unique($itens));

        $premiadas_validas = array_values(array_intersect($itens, $numeros_disponiveis));
        return $premiadas_validas;
    }
}

if (!function_exists('preencher_ate_quantidade')) {
    function preencher_ate_quantidade($numeros_selecionados, $numeros_disponiveis, $quantidade, $campanha_id = null, $conn = null)
    {
        $numeros_selecionados = array_values(array_unique($numeros_selecionados));
        $numeros_selecionados = array_values(array_intersect($numeros_selecionados, $numeros_disponiveis));

        if (count($numeros_selecionados) < $quantidade) {
            $faltam = $quantidade - count($numeros_selecionados);
            $restantes = array_values(array_diff($numeros_disponiveis, $numeros_selecionados));
            if ($faltam > 0 && !empty($restantes)) {
                $complemento = selecionar_numeros_disponiveis($faltam, $restantes, $campanha_id, $conn);
                $numeros_selecionados = array_merge($numeros_selecionados, $complemento);
            }
        }

        return $numeros_selecionados;
    }
}

if (!function_exists('obter_status_individual_cotas')) {
    // Recebe JSON de itens (string) e retorna mapas de status por cota
    function obter_status_individual_cotas($json_itens)
    {
        $status_por_cota = [];
        if (!is_string($json_itens) || trim($json_itens) === '') return $status_por_cota;
        $dados = json_decode($json_itens, true);
        if (!is_array($dados) || empty($dados)) return $status_por_cota;
        // Se for formato antigo (grupos), não há status por item
        if (isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
            return $status_por_cota;
        }
        foreach ($dados as $item) {
            if (!isset($item['cota'])) continue;
            $status = isset($item['status']) ? strtolower(trim((string)$item['status'])) : '';
            // Só considera cotas que não estão resgatadas
            if (in_array($status, ['bloqueado','disponivel','imediato'], true) && $status !== 'resgatada') {
                $status_por_cota[(int)$item['cota']] = $status;
            }
        }
        return $status_por_cota;
    }
}


function is_cota_disponivel($conn, $campanha_id, $numero) {
    $sql = "SELECT COUNT(*) as total FROM lista_pedidos 
            WHERE campanha_id = ? AND FIND_IN_SET(?, numeros_pedido) 
            AND (status = 0 OR status = 1)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $campanha_id, $numero);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return ($result['total'] == 0);
}

?>


