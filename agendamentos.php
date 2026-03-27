<?php
require_once 'db.php';

// Adicionar Agendamento
if (isset($_POST['add_agendamento'])) {
    $horario = $_POST['horario'];
    $segunda = isset($_POST['segunda']) ? 1 : 0;
    $terca = isset($_POST['terca']) ? 1 : 0;
    $quarta = isset($_POST['quarta']) ? 1 : 0;
    $quinta = isset($_POST['quinta']) ? 1 : 0;
    $sexta = isset($_POST['sexta']) ? 1 : 0;
    $sabado = isset($_POST['sabado']) ? 1 : 0;
    $domingo = isset($_POST['domingo']) ? 1 : 0;

    $stmt = $db->prepare("INSERT INTO agendamentos (horario, segunda, terca, quarta, quinta, sexta, sabado, domingo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$horario, $segunda, $terca, $quarta, $quinta, $sexta, $sabado, $domingo]);
    header("Location: agendamentos.php");
    exit;
}

// Alternar Status Ativo/Inativo
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $db->query("UPDATE agendamentos SET ativo = 1 - ativo WHERE id = $id");
    header("Location: agendamentos.php");
    exit;
}

// Remover Agendamento
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM agendamentos WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: agendamentos.php");
    exit;
}

$stmt = $db->query("SELECT * FROM agendamentos ORDER BY horario ASC");
$agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>ADP Automation - Agendamentos</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-group { margin-bottom: 1.5rem; }
        input[type="time"] {
            padding: 0.8rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.05);
            color: white;
            font-size: 1rem;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Configurar Horários</h1>
            <p class="subtitle">Defina quando o robô deve trabalhar.</p>
        </header>

        <a href="index.php" class="btn" style="margin-bottom: 2rem; background: transparent; border: 1px solid var(--border);">← Voltar Dashboard</a>

        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label>Novo Horário:</label>
                    <div style="display: flex; gap: 1rem; margin-top: 0.5rem; margin-bottom: 1rem;">
                        <input type="time" name="horario" required style="max-width: 150px;">
                        <button type="submit" name="add_agendamento" class="btn">Adicionar Agendamento</button>
                    </div>
                    
                    <label>Dias da Semana:</label>
                    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-top: 0.5rem;">
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="segunda" checked> Seg</label>
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="terca" checked> Ter</label>
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="quarta" checked> Qua</label>
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="quinta" checked> Qui</label>
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="sexta" checked> Sex</label>
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="sabado"> Sáb</label>
                        <label style="font-size: 0.9rem;"><input type="checkbox" name="domingo"> Dom</label>
                    </div>
                </div>
            </form>

            <table style="margin-top: 2rem;">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Horário</th>
                        <th>Dias</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agendamentos as $ag): ?>
                    <tr>
                        <td>
                            <a href="agendamentos.php?toggle=<?php echo $ag['id']; ?>" class="status-badge <?php echo $ag['ativo'] ? 'status-success' : 'status-fail'; ?>" style="text-decoration: none;">
                                <?php echo $ag['ativo'] ? 'Ativo' : 'Inativo'; ?>
                            </a>
                        </td>
                        <td style="font-size: 1.2rem; font-weight: 600;"><?php echo $ag['horario']; ?></td>
                        <td style="font-size: 0.85rem; color: #aaa;">
                            <?php 
                                $dias = [];
                                if ($ag['segunda']) $dias[] = "Seg";
                                if ($ag['terca']) $dias[] = "Ter";
                                if ($ag['quarta']) $dias[] = "Qua";
                                if ($ag['quinta']) $dias[] = "Qui";
                                if ($ag['sexta']) $dias[] = "Sex";
                                if ($ag['sabado']) $dias[] = "Sáb";
                                if ($ag['domingo']) $dias[] = "Dom";
                                echo implode(", ", $dias);
                            ?>
                        </td>
                        <td>
                            <a href="agendamentos.php?delete=<?php echo $ag['id']; ?>" style="color: var(--danger); text-decoration: none; font-size: 0.9rem;" onclick="return confirm('Excluir este horário?')">Excluir</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
