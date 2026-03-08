<?php
header('Content-Type: application/json; charset=utf-8');
// simple authorization for setup
$secret = 'please_change_this_secret';
if (!isset($_GET['key']) || $_GET['key'] !== $secret) {
    http_response_code(403);
    echo json_encode(['success'=>false,'error'=>'Forbidden']);
    exit();
}


try {
    require __DIR__ . '/db.php';
    
    // Criar tabela se não existir
    $sql = "CREATE TABLE IF NOT EXISTS notas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL DEFAULT '',
        content LONGTEXT NOT NULL DEFAULT '',
        color INT NOT NULL DEFAULT 0,
        pinned TINYINT(1) NOT NULL DEFAULT 0,
        tags JSON NOT NULL DEFAULT '[]',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_created (created_at),
        INDEX idx_pinned (pinned)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    
    // Verificar estrutura
    $stmt = $pdo->query("DESCRIBE notas");
    $structure = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Contar registros
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM notas");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Tabela criada/verificada com sucesso',
        'records' => (int)$count,
        'structure' => $structure
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
