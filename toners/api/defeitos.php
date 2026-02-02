<?php
header('Content-Type: application/json');
session_start();

if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Defeito.php';

$database = new Database();
$db = $database->getConnection();
$defeito = new Defeito($db);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            $resultado = $defeito->listar();
            echo json_encode(['success' => true, 'data' => $resultado]);
            break;
            
        case 'POST':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['insumo_id']) || !isset($dados['descricao'])) {
                throw new Exception('Dados incompletos');
            }
            
            if($defeito->criar($dados)) {
                echo json_encode(['success' => true, 'message' => 'Defeito registrado com sucesso']);
            } else {
                throw new Exception('Erro ao registrar defeito');
            }
            break;
            
        case 'PUT':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['id']) || !isset($dados['status'])) {
                throw new Exception('Dados incompletos');
            }
            
            if($defeito->atualizarStatus($dados['id'], $dados['status'])) {
                echo json_encode(['success' => true, 'message' => 'Status atualizado com sucesso']);
            } else {
                throw new Exception('Erro ao atualizar status');
            }
            break;
            
        case 'DELETE':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['id'])) {
                throw new Exception('ID não fornecido');
            }
            
            if($defeito->excluir($dados['id'])) {
                echo json_encode(['success' => true, 'message' => 'Defeito excluído com sucesso']);
            } else {
                throw new Exception('Erro ao excluir defeito');
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
    }
} catch(Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>