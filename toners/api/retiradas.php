<?php
header('Content-Type: application/json');
session_start();

if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Retirada.php';
require_once __DIR__ . '/../models/Insumo.php';

$database = new Database();
$db = $database->getConnection();
$retirada = new Retirada($db);
$insumo = new Insumo($db);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            $resultado = $retirada->listar();
            echo json_encode(['success' => true, 'data' => $resultado]);
            break;
            
        case 'POST':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['insumo_id']) || !isset($dados['quantidade'])) {
                throw new Exception('Dados incompletos');
            }
            
            // Iniciar transação
            $db->beginTransaction();
            
            // Buscar insumo para verificar estoque
            $stmt = $db->prepare("SELECT quantidade FROM insumos WHERE id = :id");
            $stmt->bindParam(':id', $dados['insumo_id']);
            $stmt->execute();
            $itemEstoque = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$itemEstoque) {
                throw new Exception('Item não encontrado');
            }
            
            if($itemEstoque['quantidade'] < $dados['quantidade']) {
                throw new Exception('Quantidade insuficiente em estoque');
            }
            
            // Atualizar estoque
            $novaQuantidade = $itemEstoque['quantidade'] - $dados['quantidade'];
            $insumo->atualizar($dados['insumo_id'], ['quantidade' => $novaQuantidade]);
            
            // Criar retirada
            if($retirada->criar($dados)) {
                $db->commit();
                echo json_encode(['success' => true, 'message' => 'Retirada registrada com sucesso']);
            } else {
                throw new Exception('Erro ao registrar retirada');
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
    }
} catch(Exception $e) {
    if($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>