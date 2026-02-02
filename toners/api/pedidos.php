<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

error_log("========================================");
error_log("API pedidos.php chamada");
error_log("Método: " . $_SERVER['REQUEST_METHOD']);
error_log("========================================");

session_start();

// Verificar autenticação
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

// Incluir PedidoController
try {
    $controllerPath = __DIR__ . '/../controllers/PedidoController.php';
    
    if (!file_exists($controllerPath)) {
        throw new Exception("PedidoController não encontrado");
    }
    
    require_once $controllerPath;
    
} catch (Exception $e) {
    error_log("ERRO ao carregar PedidoController: " . $e->getMessage());
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro no servidor']);
    exit;
}

// Processar requisição
try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? null;
    
    error_log("Processando: $method - Action: $action");
    
    // Rotas
    if ($method === 'GET') {
        if ($action === 'meus-pedidos') {
            PedidoController::listarMeusPedidos();
        } elseif ($action === 'todos' && $_SESSION['user_tipo'] === 'admin') {
            PedidoController::listarTodosPedidos();
        } elseif ($action === 'notificacoes' && $_SESSION['user_tipo'] === 'admin') {
            PedidoController::contarNotificacoes();
        } else {
            // Padrão: listar pedidos do usuário
            PedidoController::listarMeusPedidos();
        }
    } elseif ($method === 'POST') {
        PedidoController::criar();
    } elseif ($method === 'PUT') {
        if ($action === 'status' && $_SESSION['user_tipo'] === 'admin') {
            PedidoController::atualizarStatus();
        } else {
            PedidoController::atualizar();
        }
    } elseif ($method === 'DELETE') {
        PedidoController::cancelar();
    } else {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método não permitido']);
        exit;
    }
    
} catch (Exception $e) {
    error_log("ERRO FATAL: " . $e->getMessage());
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro no servidor']);
    exit;
}
?>