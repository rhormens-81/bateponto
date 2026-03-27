<?php
// Este script deve ser executado pelo Agendador de Tarefas do Windows (cada 1 minuto)
// php c:\projetos\bate-ponto\runner.php

require_once __DIR__ . '/db.php';

$agora = date('H:i');
$hoje = date('Y-m-d');
$dia_semana_num = date('w'); // 0 (dom) a 6 (sab)

// Mapear dia da semana para a coluna do banco
$dias_map = [
    0 => 'domingo',
    1 => 'segunda',
    2 => 'terca',
    3 => 'quarta',
    4 => 'quinta',
    5 => 'sexta',
    6 => 'sabado'
];
$coluna_dia = $dias_map[$dia_semana_num];

echo "[".date('Y-m-d H:i:s')."] Verificando agendamentos para $agora...\n";

// Buscar agendamento para AGORA que esteja ativo e para o dia de hoje
$stmt = $db->prepare("SELECT * FROM agendamentos WHERE horario = ? AND ativo = 1 AND $coluna_dia = 1");
$stmt->execute([$agora]);
$agendamento = $stmt->fetch(PDO::FETCH_ASSOC);

if ($agendamento) {
    echo "Agendamento encontrado!\n";

    // Verificar se já bateu HOJE para este horário específico
    $stmt_check = $db->prepare("SELECT id FROM log_batidas WHERE data = ? AND horario_previsto = ? AND status = 'Sucesso'");
    $stmt_check->execute([$hoje, $agora]);
    if ($stmt_check->fetch()) {
        echo "Ponto já batido hoje para este horário ($agora). Pulando...\n";
        exit;
    }

    echo "Iniciando robô...\n";
    
    // Registrar início no log para evitar execuções paralelas no mesmo minuto
    $stmt_log = $db->prepare("INSERT INTO log_batidas (data, horario_previsto, status, mensagem) VALUES (?, ?, ?, ?)");
    $stmt_log->execute([$hoje, $agora, 'Iniciado', 'Execução agendada']);

    // Executar o bot em Python (sincrono para garantir registro sequencial se houver falha de log)
    $cmd = "cd " . __DIR__ . "\\automacao && python bot.py";
    system($cmd);
} else {
    echo "Nenhum agendamento para este minuto.\n";
}
?>
