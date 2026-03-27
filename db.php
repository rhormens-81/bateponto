<?php
$db_path = __DIR__ . '/database/ponto.db';
$init_sql = __DIR__ . '/database/init.sql';

try {
    $db = new PDO('sqlite:' . $db_path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Inicializar tabelas se não existirem
    if (file_exists($init_sql)) {
        $sql = file_get_contents($init_sql);
        $db->exec($sql);
    }
} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}
?>
