<?php
// Script para monitorar o status do sistema de verificação de pagamentos
// Uso: php monitor_status.php

$pid_file = '/tmp/verifica_status_pagamentos.pid';
$log_file = __DIR__ . '/logs/verifica_status_pagamentos.log';
$status_file = __DIR__ . '/logs/status_verificacao.json';

echo "=== MONITOR DE STATUS - VERIFICAÇÃO DE PAGAMENTOS ===\n\n";

// Verifica se o processo está rodando
if (file_exists($pid_file)) {
    $pid = file_get_contents($pid_file);
    if (posix_kill($pid, 0)) {
        $started_time = filemtime($pid_file);
        $running_time = time() - $started_time;
        
        echo "✅ PROCESSO ATIVO\n";
        echo "   PID: $pid\n";
        echo "   Iniciado em: " . date('Y-m-d H:i:s', $started_time) . "\n";
        echo "   Tempo rodando: " . gmdate('H:i:s', $running_time) . "\n";
        
        // Verifica se está rodando há muito tempo (mais de 10 minutos)
        if ($running_time > 600) {
            echo "   ⚠️  ATENÇÃO: Processo rodando há mais de 10 minutos!\n";
        }
    } else {
        echo "❌ PROCESSO INATIVO (PID inválido)\n";
        echo "   PID encontrado: $pid\n";
        echo "   Status: Processo não está rodando\n";
    }
} else {
    echo "❌ PROCESSO INATIVO\n";
    echo "   Arquivo PID não encontrado\n";
}

echo "\n";

// Verifica arquivo de status
if (file_exists($status_file)) {
    $status_data = json_decode(file_get_contents($status_file), true);
    echo "📊 ÚLTIMA EXECUÇÃO\n";
    echo "   Data/Hora: " . $status_data['ultima_execucao'] . "\n";
    echo "   Status: " . $status_data['status'] . "\n";
    echo "   PID: " . $status_data['pid'] . "\n";
    
    // Calcula tempo desde última execução
    $last_exec = strtotime($status_data['ultima_execucao']);
    $time_since = time() - $last_exec;
    echo "   Tempo desde última execução: " . gmdate('H:i:s', $time_since) . "\n";
    
    // Verifica se está atualizado (menos de 5 minutos)
    if ($time_since < 300) {
        echo "   ✅ Sistema atualizado\n";
    } else {
        echo "   ⚠️  Sistema pode estar com problema (última execução há mais de 5 min)\n";
    }
} else {
    echo "📊 ÚLTIMA EXECUÇÃO\n";
    echo "   Arquivo de status não encontrado\n";
}

echo "\n";

// Verifica arquivo de log
if (file_exists($log_file)) {
    $log_size = filesize($log_file);
    $log_lines = count(file($log_file));
    $log_modified = filemtime($log_file);
    
    echo "📝 ARQUIVO DE LOG\n";
    echo "   Arquivo: " . basename($log_file) . "\n";
    echo "   Tamanho: " . number_format($log_size / 1024, 2) . " KB\n";
    echo "   Linhas: " . number_format($log_lines) . "\n";
    echo "   Última modificação: " . date('Y-m-d H:i:s', $log_modified) . "\n";
    
    // Mostra últimas 5 linhas do log
    if ($log_lines > 0) {
        echo "\n   ÚLTIMAS 5 LINHAS DO LOG:\n";
        $log_content = file($log_file);
        $last_lines = array_slice($log_content, -5);
        foreach ($last_lines as $line) {
            echo "   " . trim($line) . "\n";
        }
    }
} else {
    echo "📝 ARQUIVO DE LOG\n";
    echo "   Arquivo de log não encontrado\n";
}

echo "\n";

// Verifica diretório de logs
$logs_dir = __DIR__ . '/logs';
if (is_dir($logs_dir)) {
    $files = scandir($logs_dir);
    $log_files = array_filter($files, function($file) {
        return pathinfo($file, PATHINFO_EXTENSION) === 'log';
    });
    
    echo "📁 DIRETÓRIO DE LOGS\n";
    echo "   Caminho: $logs_dir\n";
    echo "   Arquivos de log encontrados: " . count($log_files) . "\n";
    
    foreach ($log_files as $file) {
        $file_path = $logs_dir . '/' . $file;
        $file_size = filesize($file_path);
        $file_modified = filemtime($file_path);
        echo "   - $file (" . number_format($file_size / 1024, 2) . " KB, " . date('Y-m-d H:i:s', $file_modified) . ")\n";
    }
} else {
    echo "📁 DIRETÓRIO DE LOGS\n";
    echo "   Diretório de logs não encontrado\n";
}

echo "\n=== FIM DO MONITOR ===\n";

// Função para verificar se o cron está configurado (Linux/Unix)
if (PHP_OS_FAMILY === 'Linux' || PHP_OS_FAMILY === 'Unix') {
    echo "\n💡 DICA: Para verificar se o cron está rodando:\n";
    echo "   crontab -l | grep verifica_status_pagamentos\n";
    echo "   systemctl status cron\n";
}
?>
