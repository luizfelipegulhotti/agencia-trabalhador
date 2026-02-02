<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/Database.php';

// Verificar CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Processar foto
    $fotoBase64 = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $fotoTemp = $_FILES['foto']['tmp_name'];
        $fotoData = file_get_contents($fotoTemp);
        $fotoBase64 = base64_encode($fotoData);
    }
    
    // Preparar dados
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $empresasJson = isset($_POST['empresas_json']) ? $_POST['empresas_json'] : null;
    
    // Verificar se email ou CPF já existem
    $stmt = $conn->prepare("SELECT id FROM curriculos WHERE email = ? OR cpf = ?");
    $stmt->bind_param("ss", $email, $cpf);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'E-mail ou CPF já cadastrado']);
        exit;
    }
    
    // Inserir currículo
    $sql = "INSERT INTO curriculos (
        email, senha, foto, nome_completo, cpf, rg, 
        data_nascimento, estado_civil, endereco, 
        escolaridade, formacao, experiencia_profissional, empresas_json
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssssssssssss",
        $email,
        $senha,
        $fotoBase64,
        $_POST['nome_completo'],
        $cpf,
        $_POST['rg'],
        $_POST['data_nascimento'],
        $_POST['estado_civil'],
        $_POST['endereco'],
        $_POST['escolaridade'],
        $_POST['formacao'],
        $_POST['experiencia_profissional'],
        $empresasJson
    );
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Currículo cadastrado com sucesso!'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Erro ao cadastrar currículo'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Erro: ' . $e->getMessage()
    ]);
}