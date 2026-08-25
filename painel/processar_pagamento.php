<?php
require("header.php");
require("../functions/functions_afiliados.php");

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['usuario_tipo'] != 1) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $afiliado_id = intval($_POST['afiliado_id']);
    $valor_pago = floatval($_POST['valor_pago']);
    $data_pagamento = $_POST['data_pagamento'];
    $observacoes = $_POST['observacoes'] ?? '';
    $comprovante_path = null;

    // Processar upload do comprovante se existir
    // CORRIGIDO (2026-08-24): não havia whitelist de extensão nem checagem de
    // conteúdo — a extensão enviada era usada como veio. Comprovante pode ser
    // imagem ou PDF, então valida-se o tipo real do conteúdo (finfo) em vez de
    // depender só da extensão. Ver achado em documentacao/PLANO_REFATORACAO_V2.md.
    if (isset($_FILES['comprovante']) && $_FILES['comprovante']['error'] === UPLOAD_ERR_OK) {
        $file_extension = strtolower(pathinfo($_FILES['comprovante']['name'], PATHINFO_EXTENSION));
        $mime_permitidos = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png', 'gif' => 'image/gif',
            'pdf' => 'application/pdf',
        ];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_real = $finfo ? finfo_file($finfo, $_FILES['comprovante']['tmp_name']) : false;
        if ($finfo) finfo_close($finfo);

        if (isset($mime_permitidos[$file_extension]) && $mime_real === $mime_permitidos[$file_extension]) {
            $upload_dir = '../uploads/comprovantes/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_name = uniqid('comprovante_') . '.' . $file_extension;
            $target_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['comprovante']['tmp_name'], $target_path)) {
                $comprovante_path = '../uploads/comprovantes/' . $file_name;
            }
        }
    }

    // Inserir pagamento no banco de dados
    $sql = "INSERT INTO pagamentos_afiliados (afiliado_id, valor_pago, data_pagamento, comprovante_path, status, observacoes) 
            VALUES (?, ?, ?, ?, 'confirmado', ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("idsss", $afiliado_id, $valor_pago, $data_pagamento, $comprovante_path, $observacoes);
    
    if ($stmt->execute()) {
        $_SESSION['mensagem'] = "Pagamento registrado com sucesso!";
        $_SESSION['tipo_mensagem'] = "success";
    } else {
        $_SESSION['mensagem'] = "Erro ao registrar pagamento: " . $conn->error;
        $_SESSION['tipo_mensagem'] = "error";
    }

    header("Location: afiliado_relatorio.php?id=" . $afiliado_id);
    exit;
} else {
    header("Location: gerenciar_afiliados.php");
    exit;
} 