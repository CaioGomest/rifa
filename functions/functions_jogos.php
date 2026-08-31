<?php
// Lógica de sorteio da roleta/raspadinha (gamificação), server-side.
// Antes desta correção, o resultado (ganhou/perdeu, qual item) era decidido no
// navegador do cliente e o servidor só confiava no que era enviado de volta —
// um POST forjado conseguia reivindicar qualquer prêmio. Agora o sorteio inteiro
// acontece aqui; o cliente só pede "sorteie" e recebe o resultado já decidido.

if (!function_exists('obtemItensJogoDisponiveis')) {
    function obtemItensJogoDisponiveis($conn, $campanha_id, $tipo) {
        $campo = $tipo === 'roleta' ? 'itens_roleta' : 'itens_raspadinha';
        $stmt = $conn->prepare("SELECT {$campo} FROM campanhas WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $campanha_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row || empty($row[$campo])) return [];

        $itens = json_decode($row[$campo], true);
        if (!is_array($itens)) return [];

        return array_values(array_filter($itens, function ($item) {
            return is_array($item)
                && ($item['status'] ?? '') === 'disponivel'
                && (int)($item['quantidade'] ?? 0) > 0;
        }));
    }
}

if (!function_exists('obtemLimitePremiosCampanha')) {
    // Regra "10% dos números vendidos = 1 prêmio, 20% = 2, ..." — mesma fórmula que
    // já existia duplicada em registrar_resultado_jogo.php e relatorio_quantidades_jogos.php.
    function obtemLimitePremiosCampanha($conn, $campanha_id, $tipo) {
        $total_numeros = 0;
        $qCamp = $conn->prepare("SELECT quantidade_numeros FROM campanhas WHERE id = ? LIMIT 1");
        $qCamp->bind_param('i', $campanha_id);
        $qCamp->execute();
        $rCamp = $qCamp->get_result()->fetch_assoc();
        if ($rCamp) $total_numeros = intval($rCamp['quantidade_numeros'] ?? 0);

        $vendidos = 0;
        $qVend = $conn->prepare("SELECT COALESCE(SUM(quantidade),0) AS vendidos FROM lista_pedidos WHERE campanha_id = ? AND status = 1");
        $qVend->bind_param('i', $campanha_id);
        $qVend->execute();
        $rVend = $qVend->get_result()->fetch_assoc();
        $vendidos = intval($rVend['vendidos'] ?? 0);

        $premios_distribuidos = 0;
        $qPed = $conn->prepare("SELECT jogos FROM lista_pedidos WHERE campanha_id = ? AND jogos IS NOT NULL AND jogos != ''");
        $qPed->bind_param('i', $campanha_id);
        $qPed->execute();
        $resPed = $qPed->get_result();
        while ($row = $resPed->fetch_assoc()) {
            $j = json_decode($row['jogos'], true);
            if (!is_array($j) || !isset($j['jogos'][$tipo]['premios']) || !is_array($j['jogos'][$tipo]['premios'])) continue;
            foreach ($j['jogos'][$tipo]['premios'] as $p) {
                $nome = is_array($p) ? ($p['nome'] ?? '') : (string)$p;
                if (trim($nome) !== '') $premios_distribuidos++;
            }
        }

        $max_permitidos = $total_numeros > 0 ? (int)floor(($vendidos / $total_numeros) * 10) : 0;

        return [
            'total_numeros' => $total_numeros,
            'vendidos' => $vendidos,
            'premios_distribuidos' => $premios_distribuidos,
            'max_permitidos' => $max_permitidos,
            'pode_ganhar' => $premios_distribuidos < $max_permitidos,
        ];
    }
}

if (!function_exists('sorteiaResultadoJogo')) {
    // Reproduz fielmente o algoritmo que antes rodava em JS: universo = itens
    // premiáveis disponíveis + mensagens fixas de derrota (só entram no sorteio
    // quando ainda há vaga dentro do limite de 10%); sorteio uniforme no universo.
    function sorteiaResultadoJogo($conn, $campanha_id, $tipo) {
        $itens_disponiveis = obtemItensJogoDisponiveis($conn, $campanha_id, $tipo);
        $limite = obtemLimitePremiosCampanha($conn, $campanha_id, $tipo);
        $pode_ganhar = $limite['pode_ganhar'] && !empty($itens_disponiveis);

        if ($tipo === 'roleta') {
            $mensagens_derrota = ['Tente novamente!', 'Quase!', 'Faltou pouco', 'Não desista!'];
        } else {
            $textos = ['Tente novamente!', 'Quase lá!', 'Faltou pouco!', 'Continue tentando!'];
            $qtd_derrotas = max(1, count($itens_disponiveis));
            $mensagens_derrota = [];
            for ($i = 0; $i < $qtd_derrotas; $i++) {
                $mensagens_derrota[] = $textos[$i % count($textos)];
            }
        }

        $universo = [];
        if ($pode_ganhar) {
            foreach ($itens_disponiveis as $item) {
                $universo[] = ['tipo' => 'premio', 'nome' => (string)$item['nome']];
            }
        }
        foreach ($mensagens_derrota as $msg) {
            $universo[] = ['tipo' => 'derrota', 'nome' => $msg];
        }

        $indice = random_int(0, count($universo) - 1);
        return $universo[$indice];
    }
}

if (!function_exists('resolveBeneficioJogoPacote')) {
    // Acha, entre os pacotes REALMENTE configurados na campanha (pacote_promocional
    // e pacotes_exclusivos), aquele que bate com a quantidade de números e o valor
    // que o cliente está pagando — e devolve o benefício (giro/raspadinha) daquele
    // pacote. Nunca confia em quantidade_giros_roleta/quantidade_raspadinhas vindos
    // direto do POST do cliente.
    function resolveBeneficioJogoPacote($campanha, $quantidade, $valor_total) {
        $listas = [];
        if (!empty($campanha['pacote_promocional'])) {
            $decoded = json_decode($campanha['pacote_promocional'], true);
            if (is_array($decoded)) $listas[] = $decoded;
        }
        if (!empty($campanha['pacotes_exclusivos'])) {
            $decoded = json_decode($campanha['pacotes_exclusivos'], true);
            if (is_array($decoded)) $listas[] = $decoded;
        }

        foreach ($listas as $lista) {
            foreach ($lista as $pacote) {
                if (!is_array($pacote)) continue;
                $qtd_numeros = (int)($pacote['quantidade_numeros'] ?? -1);
                $valor_pacote = (float)($pacote['valor_pacote'] ?? -1);
                if ($qtd_numeros === (int)$quantidade && abs($valor_pacote - (float)$valor_total) < 0.01) {
                    $beneficio_tipo = $pacote['beneficio_tipo'] ?? '';
                    $beneficio_quantidade = (int)($pacote['beneficio_quantidade'] ?? 0);
                    if (in_array($beneficio_tipo, ['roleta', 'raspadinha'], true) && $beneficio_quantidade > 0) {
                        return ['tipo' => $beneficio_tipo, 'quantidade' => $beneficio_quantidade];
                    }
                }
            }
        }

        return null;
    }
}
