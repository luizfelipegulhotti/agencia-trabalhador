<?php
// Garantir que não há output antes dos headers
ob_start();

// Habilitar logs de erro
error_reporting(E_ALL);
ini_set('display_errors', 0); // Não exibir na tela
ini_set('log_errors', 1);

require_once __DIR__ . '/../config/Database.php';

class UsuarioController {
    
    // ========================================
    // LISTAR todos os usuários
    // ========================================
    public static function listar() {
        try {
            error_log("=== UsuarioController::listar() ===");
            
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT id, nome, usuario, tipo, criado_em FROM usuarios ORDER BY criado_em DESC");
            $stmt->execute();
            
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Usuários encontrados: " . count($usuarios));
            
            // Limpar qualquer output indesejado
            ob_clean();
            
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'data' => $usuarios
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em listar(): " . $e->getMessage());
            error_log("Stack: " . $e->getTraceAsString());
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao listar usuários: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
        }
    }
    
    // ========================================
    // CRIAR novo usuário
    // ========================================
    public static function criar() {
        try {
            error_log("=== UsuarioController::criar() ===");
            
            // Ler dados do corpo da requisição
            $input = file_get_contents('php://input');
            error_log("Input recebido: " . $input);
            
            $dados = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON inválido: ' . json_last_error_msg());
            }
            
            error_log("Dados decodificados: " . print_r($dados, true));
            
            // Validações
            if (empty($dados['nome'])) {
                throw new Exception('Nome é obrigatório');
            }
            
            if (empty($dados['usuario'])) {
                throw new Exception('Usuário é obrigatório');
            }
            
            if (empty($dados['senha'])) {
                throw new Exception('Senha é obrigatória');
            }
            
            if (strlen($dados['senha']) < 6) {
                throw new Exception('A senha deve ter no mínimo 6 caracteres');
            }
            
            $db = Database::getInstance();
            error_log("Conexão obtida com sucesso");
            
            // Verificar se o usuário já existe
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE usuario = ?");
            $stmt->execute([$dados['usuario']]);
            
            if ($stmt->fetch()) {
                throw new Exception('Este nome de usuário já está em uso');
            }
            
            error_log("Usuário disponível, criando...");
            
            // Inserir novo usuário
            $senhaHash = password_hash($dados['senha'], PASSWORD_DEFAULT);
            error_log("Hash da senha gerado");
            
            $stmt = $db->prepare("INSERT INTO usuarios (nome, usuario, senha, tipo) VALUES (?, ?, ?, ?)");
            $resultado = $stmt->execute([
                $dados['nome'],
                $dados['usuario'],
                $senhaHash,
                $dados['tipo'] ?? 'usuario'
            ]);
            
            if (!$resultado) {
                $errorInfo = $stmt->errorInfo();
                error_log("Erro PDO: " . print_r($errorInfo, true));
                throw new Exception('Erro ao inserir usuário no banco de dados');
            }
            
            $novoId = $db->lastInsertId();
            error_log("Usuário criado com ID: " . $novoId);
            
            // Limpar output buffer
            ob_clean();
            
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Usuário cadastrado com sucesso!',
                'id' => $novoId
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em criar(): " . $e->getMessage());
            error_log("Linha: " . $e->getLine());
            error_log("Arquivo: " . $e->getFile());
            error_log("Stack: " . $e->getTraceAsString());
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
        }
    }
    
    // ========================================
    // ATUALIZAR usuário
    // ========================================
    public static function atualizar() {
        try {
            error_log("=== UsuarioController::atualizar() ===");
            
            $input = file_get_contents('php://input');
            $dados = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON inválido');
            }
            
            error_log("Dados para atualizar: " . print_r($dados, true));
            
            if (empty($dados['id'])) {
                throw new Exception('ID é obrigatório');
            }
            
            if (empty($dados['nome'])) {
                throw new Exception('Nome é obrigatório');
            }
            
            if (empty($dados['usuario'])) {
                throw new Exception('Usuário é obrigatório');
            }
            
            $db = Database::getInstance();
            
            // Verificar se outro usuário já usa esse nome de usuário
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE usuario = ? AND id != ?");
            $stmt->execute([$dados['usuario'], $dados['id']]);
            
            if ($stmt->fetch()) {
                throw new Exception('Este nome de usuário já está em uso por outro usuário');
            }
            
            // Atualizar dados
            if (empty($dados['senha'])) {
                // Sem alterar senha
                $stmt = $db->prepare("UPDATE usuarios SET nome = ?, usuario = ?, tipo = ? WHERE id = ?");
                $resultado = $stmt->execute([
                    $dados['nome'],
                    $dados['usuario'],
                    $dados['tipo'] ?? 'usuario',
                    $dados['id']
                ]);
            } else {
                // Alterar senha também
                if (strlen($dados['senha']) < 6) {
                    throw new Exception('A senha deve ter no mínimo 6 caracteres');
                }
                
                $senhaHash = password_hash($dados['senha'], PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE usuarios SET nome = ?, usuario = ?, senha = ?, tipo = ? WHERE id = ?");
                $resultado = $stmt->execute([
                    $dados['nome'],
                    $dados['usuario'],
                    $senhaHash,
                    $dados['tipo'] ?? 'usuario',
                    $dados['id']
                ]);
            }
            
            if (!$resultado) {
                throw new Exception('Erro ao atualizar usuário');
            }
            
            error_log("Usuário {$dados['id']} atualizado com sucesso");
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Usuário atualizado com sucesso!'
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em atualizar(): " . $e->getMessage());
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
        }
    }
    
    // ========================================
    // EXCLUIR usuário
    // ========================================
    public static function excluir() {
        try {
            error_log("=== UsuarioController::excluir() ===");
            
            $input = file_get_contents('php://input');
            $dados = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON inválido');
            }
            
            if (empty($dados['id'])) {
                throw new Exception('ID não informado');
            }
            
            error_log("Excluindo usuário ID: " . $dados['id']);
            
            $db = Database::getInstance();
            
            // Verificar se não é o próprio usuário logado
            session_start();
            if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] == $dados['id']) {
                throw new Exception('Você não pode excluir seu próprio usuário');
            }
            
            $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
            $resultado = $stmt->execute([$dados['id']]);
            
            if (!$resultado) {
                throw new Exception('Erro ao excluir usuário');
            }
            
            error_log("Usuário {$dados['id']} excluído com sucesso");
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Usuário excluído com sucesso!'
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em excluir(): " . $e->getMessage());
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            
            exit;
        }
    }
}

// ========================================
// ROTEAMENTO AUTOMÁTICO
// ========================================
if (basename($_SERVER['PHP_SELF']) === 'UsuarioController.php') {
    $method = $_SERVER['REQUEST_METHOD'];
    error_log("Roteamento direto: método $method");
    
    switch ($method) {
        case 'GET':
            UsuarioController::listar();
            break;
        case 'POST':
            UsuarioController::criar();
            break;
        case 'PUT':
            UsuarioController::atualizar();
            break;
        case 'DELETE':
            UsuarioController::excluir();
            break;
        default:
            ob_clean();
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            exit;
    }
}
?>