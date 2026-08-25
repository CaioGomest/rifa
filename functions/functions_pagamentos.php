<?php

function listarPagamentos($conn, $afiliado_id = null) {
    $query = "SELECT p.*, u.usuario_nome, u.usuario_sobrenome 
              FROM pagamentos_afiliados p 
              JOIN usuarios u ON u.usuario_id = p.afiliado_id";
    
    if ($afiliado_id) {
        $query .= " WHERE p.afiliado_id = ?";
    }
    
    $query .= " ORDER BY p.data_pagamento DESC";
    
    $stmt = $conn->prepare($query);
    
    if ($afiliado_id) {
        $stmt->bind_param("i", $afiliado_id);
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function obtemTotalPagamentos($conn, $afiliado_id) {
    $query = "SELECT 
                SUM(CASE WHEN status = 'confirmado' THEN valor_pago ELSE 0 END) as total_pago,
                SUM(CASE WHEN status = 'pendente' THEN valor_pago ELSE 0 END) as total_pendente
              FROM pagamentos_afiliados 
              WHERE afiliado_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $afiliado_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
} 