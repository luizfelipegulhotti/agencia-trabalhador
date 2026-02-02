<?php
// IMPORTANTE: Não pode ter NADA antes desta linha (nem espaços em branco)

// Iniciar output buffering para capturar qualquer saída indesejada
ob_start();

// Configurar erros
error_reporting(E_ALL);
ini_set('display_errors', 0); // Não mostrar erros na tela (só no log)
ini_set('log_errors', 1);

// Log inicial
error_log("========================================");
error_log("API usuarios.php chamada");
error_log("Método: " . $_SERVER['REQUEST_METHOD']);
error_log("URI: " . $_SERVER['REQUEST_URI']);
error_log("========================================");

// Iniciar sessão
session_start();

// Verificar se está logado e é admin
try {
    // Incluir AuthController
    $authPath = __DIR__ . '/../controllers/AuthController.php';
    
    if (!file_exists($authPath)) {
        throw new Exception("AuthController não encontrado em: $authPath");
    }
    
    require_once $authPath;
    
    // Verificar permissões de admin
    AuthController::verificarAdmin();
    error_log("Permissões de admin verificadas OK");
    
} catch (Exception $e) {
    error_log("ERRO de autenticação: " . $e->getMessage());
    
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Acesso negado: ' . $e->getMessage()
    ]);
    exit;
}

// Incluir UsuarioController
try {
    $controllerPath = __DIR__ . '/../controllers/UsuarioController.php';
    
    if (!file_exists($controllerPath)) {
        throw new Exception("UsuarioController não encontrado em: $controllerPath");
    }
    
    require_once $controllerPath;
    error_log("UsuarioController carregado com sucesso");
    
} catch (Exception $e) {
    error_log("ERRO ao carregar UsuarioController: " . $e->getMessage());
    
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no servidor: ' . $e->getMessage()
    ]);
    exit;
}

// Processar requisição
try {
    $method = $_SERVER['REQUEST_METHOD'];
    error_log("Processando método: $method");
    
    switch ($method) {
        case 'GET':
            error_log("→ Chamando UsuarioController::listar()");
            UsuarioController::listar();
            break;
            
        case 'POST':
            error_log("→ Chamando UsuarioController::criar()");
            UsuarioController::criar();
            break;
            
        case 'PUT':
            error_log("→ Chamando UsuarioController::atualizar()");
            UsuarioController::atualizar();
            break;
            
        case 'DELETE':
            error_log("→ Chamando UsuarioController::excluir()");
            UsuarioController::excluir();
            break;
            
        default:
            error_log("Método não permitido: $method");
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Método não permitido: ' . $method
            ]);
            exit;
    }
    
} catch (Exception $e) {
    error_log("========================================");
    error_log("ERRO FATAL em api/usuarios.php");
    error_log("Mensagem: " . $e->getMessage());
    error_log("Arquivo: " . $e->getFile());
    error_log("Linha: " . $e->getLine());
    error_log("Stack trace:");
    error_log($e->getTraceAsString());
    error_log("========================================");
    
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no servidor',
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
    exit;
}

error_log("API usuarios.php finalizada");
?>