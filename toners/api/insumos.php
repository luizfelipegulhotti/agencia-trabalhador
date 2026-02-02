<?php
header('Content-Type: application/json');
session_start();

// Verificar autenticação
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Insumo.php';

$database = new Database();
$db = $database->getConnection();
$insumo = new Insumo($db);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            $resultado = $insumo->listar();
            echo json_encode(['success' => true, 'data' => $resultado]);
            break;
            
        case 'POST':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            // Validar dados
            if(!isset($dados['codigo_barras']) || !isset($dados['tipo']) || 
               !isset($dados['marca']) || !isset($dados['modelo'])) {
                throw new Exception('Dados incompletos');
            }
            
            // Verificar se código já existe
            if($insumo->buscarPorCodigo($dados['codigo_barras'])) {
                throw new Exception('Código de barras já cadastrado');
            }
            
            if($insumo->criar($dados)) {
                echo json_encode(['success' => true, 'message' => 'Item cadastrado com sucesso']);
            } else {
                throw new Exception('Erro ao cadastrar item');
            }
            break;
            
        case 'PUT':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['id']) || !isset($dados['quantidade'])) {
                throw new Exception('Dados incompletos');
            }
            
            if($insumo->atualizar($dados['id'], $dados)) {
                echo json_encode(['success' => true, 'message' => 'Item atualizado com sucesso']);
            } else {
                throw new Exception('Erro ao atualizar item');
            }
            break;
            
        case 'DELETE':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['id'])) {
                throw new Exception('ID não fornecido');
            }
            
            if($insumo->excluir($dados['id'])) {
                echo json_encode(['success' => true, 'message' => 'Item excluído com sucesso']);
            } else {
                throw new Exception('Erro ao excluir item');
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