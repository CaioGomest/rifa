<?php

function listaCampanhas($conn, $id = NULL, $autor_id = NULL, $status = NULL, $titulo = NULL, $order_by = NULL, $limite = NULL, $data_inicio = NULL, $data_fim = NULL, $flag_exclusao = 0, $campanha_privada = NULL) {
    // Início da query
   
    $query = "SELECT * FROM campanhas WHERE 1=1";
    
    // Condições adicionais
    if (is_numeric($id))
        $query .= " AND id = " . mysqli_real_escape_string($conn, $id);

    if ($autor_id !== NULL)
        $query .= " AND autor_id = " . mysqli_real_escape_string($conn, $autor_id);

    if (isset($status) && $status >= 0)
        $query .= " AND status = '" . mysqli_real_escape_string($conn, $status) . "'";

    if ($titulo !== NULL)
        $query .= " AND titulo LIKE '%" . mysqli_real_escape_string($conn, $titulo) . "%'";

    if ($data_inicio !== NULL)
        $query .= " AND data_criacao >= '" . mysqli_real_escape_string($conn, $data_inicio) . "'";

    if ($data_fim !== NULL)
        $query .= " AND data_criacao <= '" . mysqli_real_escape_string($conn, $data_fim) . "'";

    if ($campanha_privada !== NULL)
        $query .= " AND campanha_privada = " . mysqli_real_escape_string($conn, $campanha_privada);

    if ($flag_exclusao !== NULL)
        $query .= " AND flag_exclusao = " . mysqli_real_escape_string($conn, $flag_exclusao);

    if ($order_by !== NULL)
        $query .= " ORDER BY " . mysqli_real_escape_string($conn, $order_by);

    if ($limite !== NULL)
        $query .= " LIMIT " . mysqli_real_escape_string($conn, $limite);

    // echo $query;
    // Executa a query
    $result = mysqli_query($conn, $query);

    if ($result) {
        $campanhas = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $campanhas[] = $row;
        }
        return $campanhas; // Retorna o array de campanhas
    } else {
        return "ERRO: " . mysqli_error($conn); // Retorna o erro da query
    }
}


function criaCampanha(
    $conn,
    $autor_id,
    $nome,
    $subtitulo,
    $descricao,
    $caminho_imagem,
    $galeria_imagens,
    $status,
    $data_sorteio,
    $preco,
    $quantidade_numeros,
    $compra_minima,
    $compra_maxima,
    $tipo_sorteio,
    $layout,
    $habilitar_pacote_padrao = 0,
    $habilitar_adicao_rapida = 0,
    $habilitar_desconto_acumulativo = 0
    ) {

    // Trata arrays convertendo para JSON string
    if (is_array($galeria_imagens))
        $galeria_imagens = implode(',', $galeria_imagens);

    $query = "INSERT INTO campanhas (
        autor_id,
        nome,
        subtitulo,
        descricao,
        caminho_imagem,
        galeria_imagens,
        status,
        data_criacao,
        data_atualizacao,
        data_sorteio,
        preco,
        quantidade_numeros,
        compra_minima,
        compra_maxima,
        numeros_pendentes,
        numeros_pagos,
        habilitar_pacote_padrao,
        habilitar_adicao_rapida,
        habilitar_desconto_acumulativo,
        tipo_sorteio,
        layout
    ) VALUES (
        $autor_id,
        '" . mysqli_real_escape_string($conn, $nome) . "',
        '" . mysqli_real_escape_string($conn, $subtitulo) . "',
        '" . mysqli_real_escape_string($conn, $descricao) . "',
        '" . mysqli_real_escape_string($conn, $caminho_imagem) . "',
        '" . mysqli_real_escape_string($conn, $galeria_imagens) . "',
        '" . mysqli_real_escape_string($conn, $status) . "',
        now(),
        now(),
        '" . mysqli_real_escape_string($conn, $data_sorteio) . "',
        '" . mysqli_real_escape_string($conn, $preco) . "',
        '" . mysqli_real_escape_string($conn, $quantidade_numeros) . "',
        '" . mysqli_real_escape_string($conn, $compra_minima) . "',
        '" . mysqli_real_escape_string($conn, $compra_maxima) . "',
        '0',
        '0',
        '" . mysqli_real_escape_string($conn, $habilitar_pacote_padrao) . "',
        '" . mysqli_real_escape_string($conn, $habilitar_adicao_rapida) . "',
        '" . mysqli_real_escape_string($conn, $habilitar_desconto_acumulativo) . "',
        '" . mysqli_real_escape_string($conn, $tipo_sorteio) . "',
        '" . mysqli_real_escape_string($conn, $layout) . "'
    )";
    
    $result = mysqli_query($conn, $query);
    return $result ? mysqli_insert_id($conn) : "ERRO: " . mysqli_error($conn);
}


function editaCampanha(
    $conn,
    $id,
   
    $nome = null,
    $subtitulo = null,
    $descricao = null,
    $caminho_imagem = null,
    $galeria_imagens = null,
    $status = null,
    
    
    $data_sorteio = null,
    
   
    $preco = null,
    
    
    $quantidade_numeros = null,
    $compra_minima = null,
    $compra_maxima = null,
    $numeros_pendentes = null,
    $numeros_pagos = null,
    
    
    
        $habilitar_pacote_padrao = null,
    $pacote_padrao = null,
    
    $habilitar_adicao_rapida = null,
    $adicao_rapida = null,
    
    $habilitar_pacote_promocional = null,
    $pacote_promocional = null,
    
    $habilitar_desconto_acumulativo = null,
    
    $habilita_pacote_promocional_exclusivo = null,
    $pacotes_exclusivos = null,
    
   
    $habilitar_ranking = null,
    $mensagem_ranking = null,
    $exibir_ranking = null,
    $quantidade_ranking = null,

    $habilitar_barra_progresso = null,
	$ativar_progresso_manual = null,
    $porcentagem_barra_progresso = null,
    
    
    $numero_sorteio = null,
    $tipo_sorteio = null,
    $campanha_destaque = null,
    $campanha_privada = null,
    $vencedor_sorteio = null,

	$habilitar_cotas_em_dobro = null,
    $cotas_premiadas = null,
        
        $premio_cotas_premiadas = null,
    $descricao_cotas_premiadas = null,
  
    $selecionar_top_ganhadores = null,
    $filtro_periodo_top_ganhadores = null,

    $mostrar_cotas_premiadas = null,
    $status_cotas_premiadas = null,

    $titulo_cotas_dobro = null,
    $subtitulo_cotas_dobro = null,
    
    $imagem_capa = null,
    $layout = null,
    
    // Novos parâmetros para Roletas e Raspadinhas
    $habilitar_roleta = null,
    $titulo_roleta = null,
    $descricao_roleta = null,
    $itens_roleta = null,
    $habilitar_raspadinha = null,
    $titulo_raspadinha = null,
    $descricao_raspadinha = null,
    $itens_raspadinha = null
    
) {
    if (!is_numeric($id))
        return "ERRO: ID inválido.";

    // Inicializa o array de campos
    $campos = array();

    // Normaliza campos JSON para sempre gravar JSON válido
    // Evita violar constraints do banco (JSON_VALID, NOT NULL etc.)
    $jsonNormalize = function($value) {
        if ($value === null) {
            return null; // não atualiza o campo quando null
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (!is_string($value)) {
            return '[]';
        }
        $trimmed = trim($value);
        if ($trimmed === '' || strtolower($trimmed) === 'null') {
            return '[]';
        }
        $decoded = json_decode($trimmed, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return '[]';
        }
        return json_encode($decoded, JSON_UNESCAPED_UNICODE);
    };

    if($nome != null)
        $campos[] = "nome = '" . mysqli_real_escape_string($conn, $nome) . "'";
    if($subtitulo != null)
        $campos[] = "subtitulo = '" . mysqli_real_escape_string($conn, $subtitulo) . "'";
    if($descricao != null)
        $campos[] = "descricao = '" . mysqli_real_escape_string($conn, $descricao) . "'";
    
    if($caminho_imagem !== NULL)
        $campos[] = "caminho_imagem = '" . mysqli_real_escape_string($conn, $caminho_imagem) . "'";

    if($imagem_capa!== NULL)
        $campos[] = "imagem_capa = '" . mysqli_real_escape_string($conn, $imagem_capa) . "'";

    if($galeria_imagens !== NULL) {
        if(is_array($galeria_imagens)) {
            $galeria_imagens = implode(',', $galeria_imagens);
        }
        $campos[] = "galeria_imagens = '" . mysqli_real_escape_string($conn, $galeria_imagens) . "'";
    }
    if($status != null)
        $campos[] = "status = '" . mysqli_real_escape_string($conn, $status) . "'";
    
    
    if($data_sorteio !== null)
        $campos[] = "data_sorteio = '" . mysqli_real_escape_string($conn, $data_sorteio) . "'";
    
    if($preco != null)
        $campos[] = "preco = '" . mysqli_real_escape_string($conn, $preco) . "'";
    
    
    if($quantidade_numeros != null)
        $campos[] = "quantidade_numeros = '" . mysqli_real_escape_string($conn, $quantidade_numeros) . "'";
    if($compra_minima != null)
        $campos[] = "compra_minima = '" . mysqli_real_escape_string($conn, $compra_minima) . "'";
    if($compra_maxima != null)
        $campos[] = "compra_maxima = '" . mysqli_real_escape_string($conn, $compra_maxima) . "'";
    if($numeros_pendentes != null)
        $campos[] = "numeros_pendentes = '" . mysqli_real_escape_string($conn, $numeros_pendentes) . "'";
    if($numeros_pagos != null)
        $campos[] = "numeros_pagos = '" . mysqli_real_escape_string($conn, $numeros_pagos) . "'";
    
    
    
    if($habilitar_pacote_padrao != null)
        $campos[] = "habilitar_pacote_padrao = '" . mysqli_real_escape_string($conn, $habilitar_pacote_padrao) . "'";
    if($pacote_padrao != null)
        $campos[] = "pacote_padrao = '" . mysqli_real_escape_string($conn, $pacote_padrao) . "'";
    
    if($habilitar_adicao_rapida !== null) {
        $valor_hab_adicao = ((string)$habilitar_adicao_rapida === '1' || $habilitar_adicao_rapida === 1) ? '1' : '0';
        $campos[] = "habilitar_adicao_rapida = '" . mysqli_real_escape_string($conn, $valor_hab_adicao) . "'";
    }
    if($adicao_rapida != null)
        $campos[] = "adicao_rapida = '" . mysqli_real_escape_string($conn, $adicao_rapida) . "'";
    
    if($habilitar_pacote_promocional !== null) {
        $valor_hab_promo = ((string)$habilitar_pacote_promocional === '1' || $habilitar_pacote_promocional === 1) ? '1' : '0';
        $campos[] = "habilitar_pacote_promocional = '" . mysqli_real_escape_string($conn, $valor_hab_promo) . "'";
    }
    if($pacote_promocional !== null) {
        $pacote_promocional = $jsonNormalize($pacote_promocional);
        $campos[] = "pacote_promocional = '" . mysqli_real_escape_string($conn, $pacote_promocional) . "'";
    }
    
    if($habilitar_desconto_acumulativo != null)
        $campos[] = "habilitar_desconto_acumulativo = '" . mysqli_real_escape_string($conn, $habilitar_desconto_acumulativo) . "'";
    
    if($habilita_pacote_promocional_exclusivo !== null) {
        $valor_hab_exclusivo = ((string)$habilita_pacote_promocional_exclusivo === '1' || $habilita_pacote_promocional_exclusivo === 1) ? '1' : '0';
        $campos[] = "habilita_pacote_promocional_exclusivo = '" . mysqli_real_escape_string($conn, $valor_hab_exclusivo) . "'";
    }
    
    if($pacotes_exclusivos !== null) {
        $pacotes_exclusivos = $jsonNormalize($pacotes_exclusivos);
        $campos[] = "pacotes_exclusivos = '" . mysqli_real_escape_string($conn, $pacotes_exclusivos) . "'";
    }
    
    // Trata arrays para Roletas e Raspadinhas
    if($itens_roleta !== null) {
        $itens_roleta = $jsonNormalize($itens_roleta);
        $campos[] = "itens_roleta = '" . mysqli_real_escape_string($conn, $itens_roleta) . "'";
    }
    
    
    if($itens_raspadinha !== null) {
        $itens_raspadinha = $jsonNormalize($itens_raspadinha);
        $campos[] = "itens_raspadinha = '" . mysqli_real_escape_string($conn, $itens_raspadinha) . "'";
    }
    
    
    
    
    if(is_numeric($habilitar_ranking))
        $campos[] = "habilitar_ranking = '" . mysqli_real_escape_string($conn, $habilitar_ranking) . "'";
    if($mensagem_ranking != null)
        $campos[] = "mensagem_ranking = '" . mysqli_real_escape_string($conn, $mensagem_ranking) . "'";
    if(is_numeric($exibir_ranking))
        $campos[] = "exibir_ranking = '" . mysqli_real_escape_string($conn, $exibir_ranking) . "'";
    if($quantidade_ranking != null)
        $campos[] = "quantidade_ranking = '" . mysqli_real_escape_string($conn, $quantidade_ranking) . "'";

    if(is_numeric($habilitar_barra_progresso))
        $campos[] = "habilitar_barra_progresso = '" . mysqli_real_escape_string($conn, $habilitar_barra_progresso) . "'";
    if(is_numeric($ativar_progresso_manual))
        $campos[] = "ativar_progresso_manual = '" . mysqli_real_escape_string($conn, $ativar_progresso_manual) . "'";
    if($porcentagem_barra_progresso != null)
        $campos[] = "porcentagem_barra_progresso = '" . mysqli_real_escape_string($conn, $porcentagem_barra_progresso) . "'";
    
    
    if($numero_sorteio !== null)
        $campos[] = "numero_sorteio = '" . mysqli_real_escape_string($conn, $numero_sorteio) . "'";
    if(is_numeric($tipo_sorteio))
        $campos[] = "tipo_sorteio = '" . mysqli_real_escape_string($conn, $tipo_sorteio) . "'";
    if(is_numeric($campanha_destaque))
        $campos[] = "campanha_destaque = '" . mysqli_real_escape_string($conn, $campanha_destaque) . "'";
    if(is_numeric($campanha_privada))
        $campos[] = "campanha_privada = '" . mysqli_real_escape_string($conn, $campanha_privada) . "'";
    if($vencedor_sorteio !== null)
        $campos[] = "vencedor_sorteio = '" . mysqli_real_escape_string($conn, $vencedor_sorteio) . "'";
		
    if(is_numeric($habilitar_cotas_em_dobro))   
        $campos[] = "habilitar_cotas_em_dobro = '" . mysqli_real_escape_string($conn, $habilitar_cotas_em_dobro) . "'";
    if($titulo_cotas_dobro != null)
        $campos[] = "titulo_cotas_dobro = '" . mysqli_real_escape_string($conn, $titulo_cotas_dobro) . "'";
    if($subtitulo_cotas_dobro != null)
        $campos[] = "subtitulo_cotas_dobro = '" . mysqli_real_escape_string($conn, $subtitulo_cotas_dobro) . "'";
    
    if($cotas_premiadas !== null)
        $campos[] = "cotas_premiadas = '" . mysqli_real_escape_string($conn, $cotas_premiadas) . "'";

    if($premio_cotas_premiadas !== null)
        $campos[] = "premio_cotas_premiadas = '" . mysqli_real_escape_string($conn, $premio_cotas_premiadas) . "'";
    if($descricao_cotas_premiadas != null)
        $campos[] = "descricao_cotas_premiadas = '" . mysqli_real_escape_string($conn, $descricao_cotas_premiadas) . "'";

    // Usa comparação estrita para permitir atualizar com valor 0
    if($selecionar_top_ganhadores !== null)
        $campos[] = "selecionar_top_ganhadores = '" . mysqli_real_escape_string($conn, $selecionar_top_ganhadores) . "'";
    // Permite limpar/atualizar o JSON mesmo quando string vazia foi enviada
    if($filtro_periodo_top_ganhadores !== null)
        $campos[] = "filtro_periodo_top_ganhadores = '" . mysqli_real_escape_string($conn, $filtro_periodo_top_ganhadores) . "'";

    if(is_numeric($mostrar_cotas_premiadas))
        $campos[] = "mostrar_cotas_premiadas = '" . mysqli_real_escape_string($conn, $mostrar_cotas_premiadas) . "'";
    if($status_cotas_premiadas != null)
        $campos[] = "status_cotas_premiadas = '" . mysqli_real_escape_string($conn, $status_cotas_premiadas) . "'";

    if($layout != null)
        $campos[] = "layout = '" . mysqli_real_escape_string($conn, $layout) . "'";

    // Campos para Roletas e Raspadinhas
    if($habilitar_roleta !== null)
        $campos[] = "habilitar_roleta = '" . mysqli_real_escape_string($conn, $habilitar_roleta) . "'";
    if($titulo_roleta != null)
        $campos[] = "titulo_roleta = '" . mysqli_real_escape_string($conn, $titulo_roleta) . "'";
    if($descricao_roleta != null)
        $campos[] = "descricao_roleta = '" . mysqli_real_escape_string($conn, $descricao_roleta) . "'";
    if($habilitar_raspadinha !== null)
        $campos[] = "habilitar_raspadinha = '" . mysqli_real_escape_string($conn, $habilitar_raspadinha) . "'";
    if($titulo_raspadinha != null)
        $campos[] = "titulo_raspadinha = '" . mysqli_real_escape_string($conn, $titulo_raspadinha) . "'";
    if($descricao_raspadinha != null)
        $campos[] = "descricao_raspadinha = '" . mysqli_real_escape_string($conn, $descricao_raspadinha) . "'";

    // Verifica se há campos para atualizar
    if (empty($campos)) {
        return true; // Retorna sucesso quando não há campos para atualizar
    }
    
    $query = "UPDATE campanhas SET " . implode(", ", $campos) . " WHERE id = " . (int)$id;
    
    // echo $query;
    // die();

    $result = mysqli_query($conn, $query);

    if ($result)
        return true;
    else
        return "ERRO: " . mysqli_error($conn);
    
}

function deletaCampanha($conn, $id) {
    if (!is_numeric($id)) {
        return "ERRO: O ID fornecido não é válido.";
    }

    $query = "UPDATE campanhas SET flag_exclusao = 1 WHERE id = " . mysqli_real_escape_string($conn, $id);

    $result = mysqli_query($conn, $query);
    if ($result !== FALSE) {
        return true;
    } else {
        return "ERRO: " . mysqli_error($conn);
    }
}

function finalizarCampanha($conn, $id) {
    if (!is_numeric($id)) {
        return "ERRO: O ID fornecido não é válido.";
    }

    $query = "UPDATE campanhas SET status = 2 WHERE id = " . mysqli_real_escape_string($conn, $id);

    $result = mysqli_query($conn, $query);
    if ($result !== FALSE) {
        return true;
    } else {
        return "ERRO: " . mysqli_error($conn);
    }
}

function getTotalNumerosVendidos($conn, $campanha_id) {
    $sql = "SELECT SUM(CAST(quantidade as UNSIGNED)) as total 
            FROM lista_pedidos 
            WHERE campanha_id = ? AND status = 2";
            
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Erro na preparação da query: " . $conn->error);
            return 0;
        }

        $stmt->bind_param("i", $campanha_id);

        if (!$stmt->execute()) {
            error_log("Erro ao executar query: " . $stmt->error);
            return 0;
        }

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return intval($row['total']) ?? 0;
    } catch (Exception $e) {
        error_log("Erro ao buscar total de números vendidos: " . $e->getMessage());
        return 0;
    }
}
function obterNumerosDisponiveis($conn, $campanha_id, $limite = 10) {
    
    try {
            $t_inicio_func = microtime(true);
            if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
                registrar_debug('obterNumerosDisponiveis inicio limite=' . intval($limite));
            }
            // Primeiro busca os números já comprados (pendentes ou pagos)
        $sql = "SELECT numeros_pedido FROM lista_pedidos 
                WHERE campanha_id = ? AND (status = 0 OR status = 1)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Erro na preparação da query: " . $conn->error);
            return [];
        }

        $stmt->bind_param("i", $campanha_id);
        
        if (!$stmt->execute()) {
            error_log("Erro ao executar query: " . $stmt->error);
            return [];
        }

        $result = $stmt->get_result();
        // Constrói mapa diretamente para evitar cópias repetidas e array_unique custoso
        $mapa_bloqueados = [];
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['numeros_pedido'])) {
                $csv = str_replace(' ', '', $row['numeros_pedido']);
                $partes = explode(',', $csv);
                foreach ($partes as $p) {
                    if ($p === '' || $p === null) continue;
                    $n = intval($p);
                    if ($n > 0) $mapa_bloqueados[$n] = true;
                }
            }
        }

        if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
            registrar_debug('obterNumerosDisponiveis numeros_comprados=' . count($mapa_bloqueados));
        }



        //adicionado para verificar cotas premiadas usadas (por causa do status pendente)
        // 🔹 NOVO: Busca cotas premiadas já utilizadas (para evitar duplicação)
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
                $csvc = str_replace(' ', '', $row['cota_premiada']);
                $partes = explode(',', $csvc);
                foreach ($partes as $p) {
                    if ($p === '' || $p === null) continue;
                    $n = intval($p);
                    if ($n > 0) $mapa_bloqueados[$n] = true;
                }
            }
        }

        if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
            registrar_debug('obterNumerosDisponiveis numeros_bloqueados_unicos=' . count($mapa_bloqueados));
        }

        // Pega a quantidade total da campanha
        $sql_campanha = "SELECT quantidade_numeros FROM campanhas WHERE id = ?";
        $stmt_campanha = $conn->prepare($sql_campanha);
        $stmt_campanha->bind_param("i", $campanha_id);
        $stmt_campanha->execute();
        $result_campanha = $stmt_campanha->get_result();
        $campanha = $result_campanha->fetch_assoc();
        
        $quantidade_total = !empty($campanha['quantidade_numeros']) ? intval($campanha['quantidade_numeros']) : 0;
        
        $total_disponivel = max(0, $quantidade_total - count($mapa_bloqueados));
        if ($total_disponivel <= 0) {
            if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
                $dur = (microtime(true) - $t_inicio_func) * 1000;
                registrar_debug('obterNumerosDisponiveis sem_disponiveis total=' . $quantidade_total . ' duracao_ms=' . number_format($dur, 2, '.', ''));
            }
            return [];
        }
        if ($limite > $total_disponivel) {
            $limite = $total_disponivel;
        }
        // $mapa_bloqueados já montado

        // Estratégia rápida: amostragem aleatória sem construir toda a lista
        $vistos = [];
        $disponiveis = [];
        $tentativas = 0;
        $limite_tentativas = max($limite * 25, 200);

        while (count($disponiveis) < $limite && $tentativas < $limite_tentativas) {
            $sorteado = random_int(1, $quantidade_total);
            if (!isset($mapa_bloqueados[$sorteado]) && empty($vistos[$sorteado])) {
                $disponiveis[] = $sorteado;
                $vistos[$sorteado] = true;
            }
            $tentativas++;
        }

        // Se ainda faltar, varre sequencialmente a partir de um ponto aleatório,
        // adicionando apenas o necessário (evita laço de 1..N)
        if (count($disponiveis) < $limite) {
            $inicio = random_int(1, $quantidade_total);
            $percorridos = 0;
            while (count($disponiveis) < $limite && $percorridos < $quantidade_total) {
                $n = $inicio + $percorridos;
                if ($n > $quantidade_total) $n -= $quantidade_total;
                if (!isset($mapa_bloqueados[$n]) && empty($vistos[$n])) {
                    $disponiveis[] = $n;
                    $vistos[$n] = true;
                }
                $percorridos++;
            }
        }

        if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
            $dur = (microtime(true) - $t_inicio_func) * 1000;
            registrar_debug('obterNumerosDisponiveis retorno_sorteado qtd=' . count($disponiveis) . ' total_disponivel=' . $total_disponivel . ' duracao_ms=' . number_format($dur, 2, '.', ''));
        }
        return $disponiveis;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar números disponíveis: " . $e->getMessage());
        return [];
    }
}

function obterNumerosDisponiveisSequencial($conn, $campanha_id, $limite = 10, $inicio = 1) {
    try {
        // Busca os números já comprados
        $sql = "SELECT numeros_pedido FROM lista_pedidos 
                WHERE campanha_id = ? AND (status = 0 OR status = 1)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Erro na preparação da query: " . $conn->error);
            return [];
        }

        $stmt->bind_param("i", $campanha_id);
        
        if (!$stmt->execute()) {
            error_log("Erro ao executar query: " . $stmt->error);
            return [];
        }

        $result = $stmt->get_result();
        $numeros_comprados = [];
        
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['numeros_pedido'])) {
                $numeros = array_map('intval', explode(',', $row['numeros_pedido']));
                $numeros_comprados = array_merge($numeros_comprados, $numeros);
            }
        }

        // Pega a quantidade total da campanha
        $sql_campanha = "SELECT quantidade_numeros FROM campanhas WHERE id = ?";
        $stmt_campanha = $conn->prepare($sql_campanha);
        $stmt_campanha->bind_param("i", $campanha_id);
        $stmt_campanha->execute();
        $result_campanha = $stmt_campanha->get_result();
        $campanha = $result_campanha->fetch_assoc();
        
        $quantidade_total = !empty($campanha['quantidade_numeros']) ? intval($campanha['quantidade_numeros']) : 0;
        
        // Busca números sequenciais disponíveis a partir do início especificado
        $numeros_disponiveis = [];
        $numero_atual = $inicio;
        
        while (count($numeros_disponiveis) < $limite && $numero_atual <= $quantidade_total) {
            if (!in_array($numero_atual, $numeros_comprados)) {
                $numeros_disponiveis[] = $numero_atual;
            }
            $numero_atual++;
        }

        return $numeros_disponiveis;
        
    } catch (Exception $e) {
        error_log("Erro ao buscar números disponíveis sequenciais: " . $e->getMessage());
        return [];
    }
}



function count_obterNumerosDisponiveis($conn, $campanha_id) {
    try {
        $t_inicio = microtime(true);
        if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
            registrar_debug('count_obterNumerosDisponiveis inicio');
        }
        // Conta o total de números reservados/pagos sem explodir CSV (rápido)
        // total_numeros = (commas+1) por linha, ignorando vazios
        $sql_vendidos = "
            SELECT
              SUM(
                CASE
                  WHEN numeros_pedido IS NULL OR TRIM(numeros_pedido) = '' THEN 0
                  ELSE 1 + LENGTH(REPLACE(numeros_pedido, ' ', '')) - LENGTH(REPLACE(REPLACE(numeros_pedido, ' ', ''), ',', ''))
                END
              ) AS total_vendidos
            FROM lista_pedidos
            WHERE campanha_id = ? AND (status = 0 OR status = 1)";
        $stmt = $conn->prepare($sql_vendidos);
        if (!$stmt) { error_log("Erro na preparação da query vendidos: " . $conn->error); return 0; }
        $stmt->bind_param("i", $campanha_id);
        if (!$stmt->execute()) { error_log("Erro ao executar query vendidos: " . $stmt->error); return 0; }
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $total_vendidos = intval($row['total_vendidos'] ?? 0);

        // Soma de cotas_premiadas usadas (se existirem) – também via contagem de tokens
        $sql_cotas = "
            SELECT
              SUM(
                CASE
                  WHEN cota_premiada IS NULL OR TRIM(cota_premiada) = '' THEN 0
                  ELSE 1 + LENGTH(REPLACE(cota_premiada, ' ', '')) - LENGTH(REPLACE(REPLACE(cota_premiada, ' ', ''), ',', ''))
                END
              ) AS total_cotas
            FROM lista_pedidos
            WHERE campanha_id = ? AND (status = 0 OR status = 1)";
        $stmt2 = $conn->prepare($sql_cotas);
        if ($stmt2) {
            $stmt2->bind_param("i", $campanha_id);
            if ($stmt2->execute()) {
                $res2 = $stmt2->get_result();
                $row2 = $res2->fetch_assoc();
                $total_vendidos += intval($row2['total_cotas'] ?? 0);
            }
        }

        // Busca o total de números da campanha
        $sql_campanha = "SELECT quantidade_numeros FROM campanhas WHERE id = ?";
        $stmt_campanha = $conn->prepare($sql_campanha);
        $stmt_campanha->bind_param("i", $campanha_id);
        $stmt_campanha->execute();
        $result_campanha = $stmt_campanha->get_result();
        $campanha = $result_campanha->fetch_assoc();
        
        $quantidade_total = !empty($campanha['quantidade_numeros']) ? intval($campanha['quantidade_numeros']) : 0;

        // Retorna apenas a contagem de números disponíveis
        $ret = $quantidade_total - $total_vendidos;
        if (function_exists('registrar_debug') && function_exists('debug_esta_ativo') && debug_esta_ativo()) {
            $dur = (microtime(true) - $t_inicio) * 1000;
            registrar_debug('count_obterNumerosDisponiveis total=' . $quantidade_total . ' vendidos=' . $total_vendidos . ' disponiveis=' . $ret . ' duracao_ms=' . number_format($dur, 2, '.', ''));
        }
        return $ret;

    } catch (Exception $e) {
        error_log("Erro ao buscar contagem de números disponíveis: " . $e->getMessage());
        return 0;
    }
}


function validarNumerosSolicitados($conn, $campanha_id, $numeros_solicitados) {
    try {
        // Se há poucos números para validar, busca apenas os já comprados
        $sql = "SELECT numeros_pedido FROM lista_pedidos 
                WHERE campanha_id = ? AND (status = 0 OR status = 1)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Erro na preparação da query: " . $conn->error);
            return [
                'valido' => false,
                'mensagem' => "Erro interno do sistema."
            ];
        }

        $stmt->bind_param("i", $campanha_id);
        
        if (!$stmt->execute()) {
            error_log("Erro ao executar query: " . $stmt->error);
            return [
                'valido' => false,
                'mensagem' => "Erro interno do sistema."
            ];
        }

        $result = $stmt->get_result();
        $numeros_comprados = [];
        
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['numeros_pedido'])) {
                $numeros = array_map('intval', explode(',', $row['numeros_pedido']));
                $numeros_comprados = array_merge($numeros_comprados, $numeros);
            }
        }

        // Verifica se todos os números solicitados estão disponíveis
        foreach ($numeros_solicitados as $numero) {
            if (in_array($numero, $numeros_comprados)) {
                return [
                    'valido' => false,
                    'mensagem' => "O bilhete $numero não está disponível para compra."
                ];
            }
        }
        
        return [
            'valido' => true,
            'mensagem' => "Todos os bilhetes estão disponíveis para compra."
        ];
        
    } catch (Exception $e) {
        error_log("Erro ao validar números solicitados: " . $e->getMessage());
        return [
            'valido' => false,
            'mensagem' => "Erro interno do sistema."
        ];
    }
}

function processarCompraNumeros($conn, $campanha_id, $numeros_solicitados, $cliente_id) {
    // Valida os números solicitados
    $validacao = validarNumerosSolicitados($conn, $campanha_id, $numeros_solicitados);
    if (!$validacao['valido']) {
        return $validacao;
    }

    try {
        // Inicia a transação
        $conn->beginTransaction();

        // Insere os números na tabela lista_pedidos
        $sql = "INSERT INTO lista_pedidos (campanha_id, numero, cliente_id, status) VALUES (?, ?, ?, 1)";
        $stmt = $conn->prepare($sql);

        foreach ($numeros_solicitados as $numero) {
            $stmt->execute([$campanha_id, $numero, $cliente_id]);
        }

        // Confirma a transação
        $conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => "Compra realizada com sucesso!"
        ];

    } catch (Exception $e) {
        // Desfaz a transação em caso de erro
        $conn->rollBack();
        
        return [
            'sucesso' => false,
            'mensagem' => "Erro ao processar a compra: " . $e->getMessage()
        ];
    }
} 

function editaVencedorCampanha($conn, $id_pedido, $cotas_premiadas)
{
    // Atualiza o pedido com as cotas premiadas ganhas
    $sql = "UPDATE lista_pedidos SET cota_premiada = '{$cotas_premiadas}' WHERE id = '{$id_pedido}'";
    $result = $conn->query($sql);

    if (!$result) {
        return "ERRO: " . mysqli_error($conn);
    }

    // Busca a campanha_id do pedido e marca as cotas como resgatadas
    $sql_pedido = "SELECT campanha_id FROM lista_pedidos WHERE id = '{$id_pedido}'";
    $result_pedido = $conn->query($sql_pedido);
    
    if ($result_pedido && $result_pedido->num_rows > 0) {
        $pedido = $result_pedido->fetch_assoc();
        $campanha_id = $pedido['campanha_id'];
        
        // Busca a campanha para atualizar o JSON de cotas premiadas
        $sql_campanha = "SELECT premio_cotas_premiadas FROM campanhas WHERE id = '{$campanha_id}'";
        $result_campanha = $conn->query($sql_campanha);
        
        if ($result_campanha && $result_campanha->num_rows > 0) {
            $campanha = $result_campanha->fetch_assoc();
            $premio_json = $campanha['premio_cotas_premiadas'];
            
            if (!empty($premio_json)) {
                $dados = json_decode($premio_json, true);
                
                // Decodifica as cotas ganhas
                $cotas_ganhas = json_decode($cotas_premiadas, true);
                if (!is_array($cotas_ganhas)) {
                    $cotas_ganhas = [];
                }
                
                // Processa os itens e marca como resgatada
                $itens = [];
                if (is_array($dados) && !empty($dados)) {
                    // Formato antigo (grupos)
                    if (isset($dados[0]) && is_array($dados[0]) && array_key_exists('cotas', $dados[0])) {
                        foreach ($dados as $grupo) {
                            if (!isset($grupo['premio']) || !isset($grupo['cotas']) || !is_array($grupo['cotas'])) continue;
                            foreach ($grupo['cotas'] as $c) {
                                $itens[] = [
                                    'cota' => (int)$c,
                                    'premio' => (string)$grupo['premio'],
                                    'status' => in_array((string)$c, $cotas_ganhas) ? 'resgatada' : 'disponivel'
                                ];
                            }
                        }
                    } else {
                        // Formato novo (itens)
                        foreach ($dados as $item) {
                            if (isset($item['cota']) && isset($item['premio'])) {
                                $cota_str = (string)$item['cota'];
                                $status_atual = isset($item['status']) ? $item['status'] : 'disponivel';
                                
                                // Se já estava resgatada, mantém. Se foi ganha agora, marca como resgatada
                                if ($status_atual === 'resgatada' || in_array($cota_str, $cotas_ganhas)) {
                                    $status_novo = 'resgatada';
                                } else {
                                    $status_novo = $status_atual;
                                }
                                
                                $itens[] = [
                                    'cota' => (int)$item['cota'],
                                    'premio' => (string)$item['premio'],
                                    'status' => $status_novo
                                ];
                            }
                        }
                    }
                    
                    // Atualiza o JSON no banco
                    if (!empty($itens)) {
                        $json_atualizado = json_encode($itens, JSON_UNESCAPED_UNICODE);
                        $json_escaped = mysqli_real_escape_string($conn, $json_atualizado);
                        $sql_update = "UPDATE campanhas SET premio_cotas_premiadas = '{$json_escaped}' WHERE id = '{$campanha_id}'";
                        $conn->query($sql_update);
                    }
                }
            }
        }
    }

    return true;
}

/**
 * Decrementa a quantidade de um item específico da roleta ou raspadinha quando alguém ganha
 */
function decrementarQuantidadeItem($conn, $campanha_id, $tipo, $nome_item) {
    $campanha_id = intval($campanha_id);
    $tipo = in_array($tipo, ['roleta', 'raspadinha']) ? $tipo : null;
    
    if (!$tipo || !$nome_item) {
        return ['success' => false, 'message' => 'Parâmetros inválidos'];
    }
    
    // Buscar a campanha atual
    $campanhas = listaCampanhas($conn, $campanha_id);
    if (empty($campanhas)) {
        return ['success' => false, 'message' => 'Campanha não encontrada'];
    }
    
    $campanha = $campanhas[0];
    $campo_itens = ($tipo === 'roleta') ? 'itens_roleta' : 'itens_raspadinha';
    
    $itens_json = $campanha[$campo_itens];
    if (!$itens_json) {
        return ['success' => false, 'message' => 'Sem itens configurados'];
    }

    // Tentar fazer operação atômica dentro de transação para reduzir race conditions
    mysqli_begin_transaction($conn);
    try {
        // Recarrega a linha com LOCK
        $sql_lock = "SELECT {$campo_itens} FROM campanhas WHERE id = ? FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql_lock);
        if (!$stmt) throw new Exception('Falha ao preparar SELECT FOR UPDATE: ' . mysqli_error($conn));
        mysqli_stmt_bind_param($stmt, 'i', $campanha_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if (!$res || mysqli_num_rows($res) === 0) throw new Exception('Campanha não encontrada ao tentar decrementar');
        $row = mysqli_fetch_assoc($res);
        $itens_json_atual = $row[$campo_itens];
        $itens_atual = json_decode($itens_json_atual, true);
        if (!is_array($itens_atual)) throw new Exception('Erro ao decodificar itens atuais');

        $item_encontrado = false;
        for ($i = 0; $i < count($itens_atual); $i++) {
            if (isset($itens_atual[$i]['nome']) && $itens_atual[$i]['nome'] === $nome_item) {
                $quantidade_atual = isset($itens_atual[$i]['quantidade']) ? (int)$itens_atual[$i]['quantidade'] : 0;
                if ($quantidade_atual > 0) {
                    $itens_atual[$i]['quantidade'] = $quantidade_atual - 1;
                    $item_encontrado = true;
                    break;
                } else {
                    // Nenhuma unidade disponível
                    mysqli_rollback($conn);
                    return ['success' => false, 'message' => 'Item sem quantidade disponível'];
                }
            }
        }

        if (!$item_encontrado) {
            mysqli_rollback($conn);
            return ['success' => false, 'message' => 'Item não encontrado'];
        }

        $itens_json_novo = json_encode($itens_atual, JSON_UNESCAPED_UNICODE);
        $itens_json_escaped = mysqli_real_escape_string($conn, $itens_json_novo);
        $sql_upd = "UPDATE campanhas SET {$campo_itens} = '{$itens_json_escaped}' WHERE id = {$campanha_id}";
        $resultado = mysqli_query($conn, $sql_upd);
        if (!$resultado) throw new Exception('Erro ao atualizar no banco: ' . mysqli_error($conn));

        mysqli_commit($conn);
        return ['success' => true, 'message' => 'Quantidade decrementada com sucesso'];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
