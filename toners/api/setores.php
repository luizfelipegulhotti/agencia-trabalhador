<?php
header('Content-Type: application/json');
session_start();

if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Setor.php';

$database = new Database();
$db = $database->getConnection();
$setor = new Setor($db);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            $resultado = $setor->listar();
            echo json_encode(['success' => true, 'data' => $resultado]);
            break;
            
        case 'POST':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['nome']) || empty($dados['nome'])) {
                throw new Exception('Nome do setor não fornecido');
            }
            
            // Verificar se já existe
            if($setor->buscarPorNome($dados['nome'])) {
                throw new Exception('Setor já existe');
            }
            
            if($setor->criar($dados['nome'])) {
                echo json_encode(['success' => true, 'message' => 'Setor criado com sucesso']);
            } else {
                throw new Exception('Erro ao criar setor');
            }
            break;
            
        case 'DELETE':
            $dados = json_decode(file_get_contents('php://input'), true);
            
            if(!isset($dados['id'])) {
                throw new Exception('ID não fornecido');
            }
            
            if($setor->excluir($dados['id'])) {
                echo json_encode(['success' => true, 'message' => 'Setor excluído com sucesso']);
            } else {
                throw new Exception('Erro ao excluir setor');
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