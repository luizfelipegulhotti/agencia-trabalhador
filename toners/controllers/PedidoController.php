<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../config/Database.php';

class PedidoController {
    
    // ========================================
    // LISTAR pedidos do usuário logado
    // ========================================
    public static function listarMeusPedidos() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('Usuário não autenticado');
            }
            
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT id, tipo_item, marca, modelo, quantidade, descricao, 
                       status, local_solicitante, criado_em, atualizado_em 
                FROM pedidos 
                WHERE usuario_id = ? 
                ORDER BY criado_em DESC
            ");
            $stmt->execute([$_SESSION['user_id']]);
            
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'data' => $pedidos
            ], JSON_UNESCAPED_UNICODE);
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em listarMeusPedidos(): " . $e->getMessage());
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    
    // ========================================
    // LISTAR TODOS os pedidos (ADMIN)
    // ========================================
    public static function listarTodosPedidos() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
                throw new Exception('Acesso negado');
            }
            
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT p.*, u.nome as usuario_nome_completo
                FROM pedidos p
                LEFT JOIN usuarios u ON p.usuario_id = u.id
                ORDER BY 
                    CASE p.status 
                        WHEN 'aguardando' THEN 1 
                        WHEN 'em_andamento' THEN 2 
                        WHEN 'entregue' THEN 3 
                        WHEN 'cancelado' THEN 4 
                    END,
                    p.criado_em DESC
            ");
            $stmt->execute();
            
            $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'data' => $pedidos
            ], JSON_UNESCAPED_UNICODE);
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em listarTodosPedidos(): " . $e->getMessage());
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    
    // ========================================
    // CRIAR novo pedido
    // ========================================
    public static function criar() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('Usuário não autenticado');
            }
            
            $input = file_get_contents('php://input');
            $dados = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON inválido');
            }
            
            // Validações
            if (empty($dados['tipo_item'])) {
                throw new Exception('Tipo de item é obrigatório');
            }
            if (empty($dados['marca'])) {
                throw new Exception('Marca é obrigatória');
            }
            if (empty($dados['modelo'])) {
                throw new Exception('Modelo é obrigatório');
            }
            if (empty($dados['quantidade']) || $dados['quantidade'] < 1) {
                throw new Exception('Quantidade deve ser maior que zero');
            }
            if (empty($dados['local_solicitante'])) {
                throw new Exception('Local do solicitante é obrigatório');
            }
            
            $db = Database::getInstance();
            
            // Inserir pedido
            $stmt = $db->prepare("
                INSERT INTO pedidos 
                (usuario_id, usuario_nome, tipo_item, marca, modelo, quantidade, descricao, local_solicitante, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aguardando')
            ");
            
            $resultado = $stmt->execute([
                $_SESSION['user_id'],
                $_SESSION['user_nome'],
                $dados['tipo_item'],
                $dados['marca'],
                $dados['modelo'],
                $dados['quantidade'],
                $dados['descricao'] ?? '',
                $dados['local_solicitante']
            ]);
            
            if (!$resultado) {
                throw new Exception('Erro ao criar pedido');
            }
            
            $pedidoId = $db->lastInsertId();
            
            // Criar notificação para admin
            $mensagem = "{$_SESSION['user_nome']} solicitou {$dados['quantidade']}x {$dados['tipo_item']} {$dados['marca']} {$dados['modelo']}";
            
            $stmt = $db->prepare("
                INSERT INTO notificacoes (pedido_id, tipo, mensagem) 
                VALUES (?, 'novo_pedido', ?)
            ");
            $stmt->execute([$pedidoId, $mensagem]);
            
            error_log("Pedido criado: ID $pedidoId");
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Pedido criado com sucesso!',
                'id' => $pedidoId
            ], JSON_UNESCAPED_UNICODE);
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em criar(): " . $e->getMessage());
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
    // ATUALIZAR pedido
    // ========================================
    public static function atualizar() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('Usuário não autenticado');
            }
            
            $input = file_get_contents('php://input');
            $dados = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON inválido');
            }
            
            if (empty($dados['id'])) {
                throw new Exception('ID do pedido é obrigatório');
            }
            
            $db = Database::getInstance();
            
            // Verificar se o pedido pertence ao usuário
            $stmt = $db->prepare("SELECT status FROM pedidos WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$dados['id'], $_SESSION['user_id']]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$pedido) {
                throw new Exception('Pedido não encontrado ou você não tem permissão');
            }
            
            if ($pedido['status'] === 'entregue' || $pedido['status'] === 'cancelado') {
                throw new Exception('Não é possível editar pedidos entregues ou cancelados');
            }
            
            // Atualizar pedido
            $stmt = $db->prepare("
                UPDATE pedidos 
                SET tipo_item = ?, marca = ?, modelo = ?, quantidade = ?, 
                    descricao = ?, local_solicitante = ?
                WHERE id = ? AND usuario_id = ?
            ");
            
            $resultado = $stmt->execute([
                $dados['tipo_item'],
                $dados['marca'],
                $dados['modelo'],
                $dados['quantidade'],
                $dados['descricao'] ?? '',
                $dados['local_solicitante'],
                $dados['id'],
                $_SESSION['user_id']
            ]);
            
            if (!$resultado) {
                throw new Exception('Erro ao atualizar pedido');
            }
            
            error_log("Pedido atualizado: ID {$dados['id']}");
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Pedido atualizado com sucesso!'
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
    // CANCELAR pedido
    // ========================================
    public static function cancelar() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('Usuário não autenticado');
            }
            
            $input = file_get_contents('php://input');
            $dados = json_decode($input, true);
            
            if (empty($dados['id'])) {
                throw new Exception('ID do pedido é obrigatório');
            }
            
            $db = Database::getInstance();
            
            // Verificar se o pedido pertence ao usuário
            $stmt = $db->prepare("SELECT status FROM pedidos WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$dados['id'], $_SESSION['user_id']]);
            $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$pedido) {
                throw new Exception('Pedido não encontrado ou você não tem permissão');
            }
            
            if ($pedido['status'] === 'entregue') {
                throw new Exception('Não é possível cancelar pedidos já entregues');
            }
            
            if ($pedido['status'] === 'cancelado') {
                throw new Exception('Este pedido já foi cancelado');
            }
            
            // Cancelar pedido
            $stmt = $db->prepare("UPDATE pedidos SET status = 'cancelado' WHERE id = ?");
            $resultado = $stmt->execute([$dados['id']]);
            
            if (!$resultado) {
                throw new Exception('Erro ao cancelar pedido');
            }
            
            // Criar notificação
            $mensagem = "{$_SESSION['user_nome']} cancelou um pedido";
            $stmt = $db->prepare("INSERT INTO notificacoes (pedido_id, tipo, mensagem) VALUES (?, 'pedido_cancelado', ?)");
            $stmt->execute([$dados['id'], $mensagem]);
            
            error_log("Pedido cancelado: ID {$dados['id']}");
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Pedido cancelado com sucesso!'
            ], JSON_UNESCAPED_UNICODE);
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em cancelar(): " . $e->getMessage());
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
    // ATUALIZAR STATUS (apenas ADMIN)
    // ========================================
    public static function atualizarStatus() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
                throw new Exception('Acesso negado');
            }
            
            $input = file_get_contents('php://input');
            $dados = json_decode($input, true);
            
            if (empty($dados['id']) || empty($dados['status'])) {
                throw new Exception('ID e status são obrigatórios');
            }
            
            $db = Database::getInstance();
            
            $stmt = $db->prepare("UPDATE pedidos SET status = ? WHERE id = ?");
            $resultado = $stmt->execute([$dados['status'], $dados['id']]);
            
            if (!$resultado) {
                throw new Exception('Erro ao atualizar status');
            }
            
            error_log("Status atualizado: Pedido {$dados['id']} → {$dados['status']}");
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Status atualizado com sucesso!'
            ], JSON_UNESCAPED_UNICODE);
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em atualizarStatus(): " . $e->getMessage());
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
    // CONTAR notificações não lidas (ADMIN)
    // ========================================
    public static function contarNotificacoes() {
        try {
            session_start();
            
            if (!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
                throw new Exception('Acesso negado');
            }
            
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM notificacoes WHERE lida = FALSE");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'total' => $result['total']
            ], JSON_UNESCAPED_UNICODE);
            exit;
            
        } catch (Exception $e) {
            error_log("ERRO em contarNotificacoes(): " . $e->getMessage());
            ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}
?>