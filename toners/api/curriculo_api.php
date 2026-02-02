<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/CurriculoController.php';

// Verificar se é admin
AuthController::verificarAdmin();

$controller = new CurriculoController();
$acao = $_GET['acao'] ?? '';

try {
    switch ($acao) {
        case 'listar':
            $filtros = [
                'nome' => $_GET['nome'] ?? '',
                'situacao' => $_GET['situacao'] ?? '',
                'ativo' => isset($_GET['ativo']) ? (int)$_GET['ativo'] : null,
                'ordem' => $_GET['ordem'] ?? 'recentes'
            ];
            
            $curriculos = $controller->listarCurriculos($filtros);
            echo json_encode(['success' => true, 'data' => $curriculos]);
            break;
            
        case 'visualizar':
            $id = (int)$_GET['id'];
            $curriculo = $controller->buscarPorId($id);
            
            if ($curriculo) {
                echo json_encode(['success' => true, 'data' => $curriculo]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Currículo não encontrado']);
            }
            break;
            
        case 'atualizar_situacao':
            $id = (int)$_POST['id'];
            $situacao = $_POST['situacao'];
            
            if ($controller->atualizarSituacao($id, $situacao)) {
                echo json_encode(['success' => true, 'message' => 'Situação atualizada']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao atualizar']);
            }
            break;
            
        case 'toggle_ativo':
            $id = (int)$_POST['id'];
            
            if ($controller->toggleAtivo($id)) {
                echo json_encode(['success' => true, 'message' => 'Status alterado']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao alterar status']);
            }
            break;
            
        case 'gerar_pdf':
            $id = (int)$_GET['id'];
            $curriculo = $controller->gerarPDF($id);
            
            if ($curriculo) {
                echo json_encode(['success' => true, 'data' => $curriculo]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Currículo não encontrado']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Ação inválida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
}