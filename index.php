<?php
require_once 'db.php';

// 🔥 DEFINA SEU PYTHON CORRETO AQUI
$python = "C:\\Python311\\python.exe"; // AJUSTE SE NECESSÁRIO

// Ação para bater o ponto agora
if (isset($_GET['action']) && $_GET['action'] == 'bater_agora') {

    $bot_path = __DIR__ . "\\automacao\\bot.py";
    $log_path = __DIR__ . "\\debug.log";

    // 🔥 COMANDO CORRETO (sem depender de "python" genérico)
    $cmd = "\"$python\" \"$bot_path\" >> \"$log_path\" 2>&1";

    // Executa em background (não trava o PHP)
    pclose(popen("start /B " . $cmd, "r"));

    header("Location: index.php?msg=Ponto iniciado com sucesso!");
    exit;
}

// Buscar o próximo agendamento real
$agora = date('H:i');
$stmt_proximo = $db->prepare("SELECT horario FROM agendamentos WHERE horario >= ? AND ativo = 1 ORDER BY horario ASC LIMIT 1");
$stmt_proximo->execute([$agora]);
$proximo_row = $stmt_proximo->fetch(PDO::FETCH_ASSOC);

// Se não houver hoje, pega o primeiro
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
    <title>ADP Automation</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h1>ADP Bot</h1>

    <h2>Próxima batida: <?php echo $proximo; ?></h2>

    <a href="index.php?action=bater_agora" class="btn">Bater Agora</a>

    <h3>Histórico</h3>

    <?php if (empty($logs)): ?>
        <p>Nenhum registro</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Data</th>
                <th>Hora</th>
                <th>Status</th>
            </tr>

            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['data']; ?></td>
                    <td><?php echo $log['horario_real']; ?></td>
                    <td><?php echo $log['status']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if (isset($_GET['msg'])): ?>
        <p style="color: green;"><?php echo $_GET['msg']; ?></p>
    <?php endif; ?>

</div>

</body>
</html>