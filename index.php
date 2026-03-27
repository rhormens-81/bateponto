<?php
require_once 'db.php';

// Ação para bater o ponto agora
if (isset($_GET['action']) && $_GET['action'] == 'bater_agora') {
    // Executar o script do node e capturar logs de erro
    // Usamos o redirecionamento 2>&1 para capturar erros e mandamos para um arquivo
    $bot_path = __DIR__ . "\\automacao\\bot.py";
    $log_path = __DIR__ . "\\debug.log";
    $cmd = "python \"$bot_path\" >> \"$log_path\" 2>&1";
    pclose(popen("start /B cmd /c $cmd", "r"));
    header("Location: index.php?msg=Ponto iniciado com sucesso! Aguarde o navegador abrir.");
    exit;
}

// Buscar o próximo agendamento real
$agora = date('H:i');
$stmt_proximo = $db->prepare("SELECT horario FROM agendamentos WHERE horario >= ? AND ativo = 1 ORDER BY horario ASC LIMIT 1");
$stmt_proximo->execute([$agora]);
$proximo_row = $stmt_proximo->fetch(PDO::FETCH_ASSOC);

// Se não houver hoje, pega o primeiro de amanhã (ou do banco)
if (!$proximo_row) {
    $stmt_proximo = $db->query("SELECT horario FROM agendamentos WHERE ativo = 1 ORDER BY horario ASC LIMIT 1");
    $proximo_row = $stmt_proximo->fetch(PDO::FETCH_ASSOC);
}

$proximo = $proximo_row ? $proximo_row['horario'] : "--:--";

// Buscar logs recentes
$stmt = $db->query("SELECT * FROM log_batidas ORDER BY id DESC LIMIT 5");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADP Automation - Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1>ADP Expert Bot</h1>
                <p class="subtitle">Automação de Ponto Inteligente</p>
            </div>
            <a href="agendamentos.php" class="btn" style="background: rgba(255,255,255,0.05); border: 1px solid var(--border);">⚙ Configurar</a>
        </header>

        <div class="grid">
            <!-- Card de Status -->
            <div class="card">
                <h3>Próxima Batida</h3>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 1rem 0; color: var(--primary);">
                    <?php echo $proximo; ?>
                </p>
                <p class="subtitle" style="margin-bottom: 0;">Status: Aguardando horário</p>
            </div>

            <!-- Card de Ações -->
            <div class="card" style="display: flex; flex-direction: column; justify-content: center;">
                <h3>Ação Rápida</h3>
                <p class="subtitle">Execute manualmente se necessário.</p>
                <a href="index.php?action=bater_agora" class="btn btn-large">Bater Ponto Agora</a>
            </div>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <h3>Histórico Recente</h3>
            <?php if (empty($logs)): ?>
                <p class="subtitle" style="margin-top: 1rem;">Nenhum registro encontrado.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Realizado</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($log['data'])); ?></td>
                            <td><?php echo $log['horario_real']; ?></td>
                            <td>
                                <span class="status-badge <?php echo $log['status'] == 'Sucesso' ? 'status-success' : 'status-fail'; ?>">
                                    <?php echo $log['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <div class="card" style="margin-top: 2rem; border-color: rgba(59, 130, 246, 0.3); background: rgba(59, 130, 246, 0.05);">
            <h3 style="color: #60a5fa;">💡 Dica de Automação</h3>
            <p class="subtitle" style="margin-top: 0.5rem; color: #94a3b8;">
                Para que os horários agendados funcionem sozinhos, você deve manter o script de monitoramento rodando no seu computador:
            </p>
            <code style="display: block; background: #000; padding: 1rem; border-radius: 8px; margin-top: 1rem; color: #4ade80; font-family: monospace;">
                python scheduler.py
            </code>
            <p class="subtitle" style="margin-top: 1rem; font-size: 0.85rem;">
                Abra um terminal (CMD ou PowerShell) na pasta do projeto e execute o comando acima.
            </p>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div style="margin-top: 2rem; padding: 1rem; background: rgba(16, 185, 129, 0.1); border: 1px solid var(--success); border-radius: 12px; color: var(--success); text-align: center;">
                <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
