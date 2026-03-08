<?php
header('Content-Type: application/json; charset=utf-8');
// only allow same origin for security
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = ['http://localhost', 'http://127.0.0.1'];
if (in_array($origin, $allowed)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin:');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Log para debug
$logFile = __DIR__ . '/api.log';
function logError($msg) {
    global $logFile;
    file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] " . $msg . "\n", FILE_APPEND);
}

// Responder OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Conectar ao banco
    require __DIR__ . '/db.php';
    
    $method = $_SERVER['REQUEST_METHOD'];
    $id = $_GET['id'] ?? null;

    // enforce JSON content-type for requests that actually send a body
    if (in_array($method, ['POST','PUT'])) {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($ct, 'application/json') === false) {
            throw new Exception('Content-Type must be application/json');
        }
    }

    // read and decode body only when present (GET typically has none)
    $body = [];
    $raw = file_get_contents('php://input');
    if ($raw !== '') {
        $body = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON body');
        }
    }

    logError("REQUEST: $method " . $_SERVER['REQUEST_URI'] . " | Body: " . json_encode($body));
    
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query('SELECT * FROM notas ORDER BY pinned DESC, created_at DESC');
            $notas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($notas as &$nota) {
                $nota['tags'] = !empty($nota['tags']) ? json_decode($nota['tags'], true) : [];
                if ($nota['tags'] === null) {
                    $nota['tags'] = [];
                }
            }
            echo json_encode($notas);
            break;

        case 'POST':
            logError("INSERT: Tentando inserir nota");
            
            // sanitize and validate inputs
            $title = trim(substr($body['title'] ?? '', 0, 255));
            $content = trim($body['content'] ?? '');
            $color = filter_var($body['color'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>10]]) ?: 0;
            $pinned = !empty($body['pinned']) ? 1 : 0;
            $tagsArray = is_array($body['tags']) ? $body['tags'] : [];
            $tags = json_encode($tagsArray);
            
            $stmt = $pdo->prepare('INSERT INTO notas (title, content, color, pinned, tags, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $result = $stmt->execute([$title, $content, $color, $pinned, $tags]);
            
            if (!$result) {
                throw new Exception('Erro ao executar INSERT: ' . json_encode($stmt->errorInfo()));
            }
            
            $id = $pdo->lastInsertId();
            logError("INSERT: Nota criada com ID $id");
            
            $stmt = $pdo->prepare("SELECT * FROM notas WHERE id = ?");
            $stmt->execute([$id]);
            $nota = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$nota) {
                throw new Exception('Nota não encontrada após inserção');
            }
            
            $nota['tags'] = !empty($nota['tags']) ? json_decode($nota['tags'], true) : [];
            if ($nota['tags'] === null) {
                $nota['tags'] = [];
            }
            
            echo json_encode($nota);
            break;

        case 'PUT':
            if (!$id) {
                throw new Exception('ID não fornecido');
            }
            
            logError("UPDATE: Atualizando nota ID $id");
            
            // sanitize/validate update inputs
            $title = trim(substr($body['title'] ?? '', 0, 255));
            $content = trim($body['content'] ?? '');
            $color = filter_var($body['color'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>10]]) ?: 0;
            $pinned = !empty($body['pinned']) ? 1 : 0;
            $tagsArray = is_array($body['tags']) ? $body['tags'] : [];
            $tags = json_encode($tagsArray);
            
            $stmt = $pdo->prepare('UPDATE notas SET title=?, content=?, color=?, pinned=?, tags=? WHERE id=?');
            $result = $stmt->execute([$title, $content, $color, $pinned, $tags, $id]);
            
            if (!$result) {
                throw new Exception('Erro ao executar UPDATE: ' . json_encode($stmt->errorInfo()));
            }
            
            logError("UPDATE: Nota ID $id atualizada");
            echo json_encode(['success' => true, 'id' => $id]);
            break;

        case 'DELETE':
            if (!$id) {
                throw new Exception('ID não fornecido');
            }
            
            logError("DELETE: Deletando nota ID $id");
            
            $stmt = $pdo->prepare('DELETE FROM notas WHERE id=?');
            $result = $stmt->execute([$id]);
            
            if (!$result) {
                throw new Exception('Erro ao executar DELETE: ' . json_encode($stmt->errorInfo()));
            }
            
            logError("DELETE: Nota ID $id deletada");
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
            break;
    }
    
} catch (Exception $e) {
    logError("ERRO: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
