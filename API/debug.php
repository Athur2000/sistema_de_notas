<?php
header('Content-Type: application/json');
// protect debug output
$secret = 'please_change_this_secret';
if (!isset($_GET['key']) || $_GET['key'] !== $secret) {
    http_response_code(403);
    echo json_encode(['error'=>'Forbidden']);
    exit();
}

try {
    // Verificar conexão
    $pdo = new PDO('mysql:host=localhost;dbname=notas;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo json_encode([
        'database' => 'Conectado com sucesso',
        'php_version' => phpversion(),
        'tables' => [],
        'notas_structure' => []
    ]);
    
    // Verificar tabelas
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Verificar estrutura da tabela notas
    if (in_array('notas', $tables)) {
        $stmt = $pdo->query("DESCRIBE notas");
        $structure = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'OK',
            'database' => 'Conectado',
            'tables' => $tables,
            'notas_structure' => $structure
        ]);
    } else {
        echo json_encode([
            'status' => 'ERRO',
            'message' => 'Tabela notas não existe',
            'tables' => $tables
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'ERRO',
        'message' => $e->getMessage()
    ]);
}
?>
