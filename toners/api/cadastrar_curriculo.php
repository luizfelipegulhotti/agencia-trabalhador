<?php
require_once __DIR__ . '/../config/Database.php';

$db = Database::getInstance();

try {
    // CRIAR USUÁRIO
    $senhaHash = password_hash($_POST['senha'], PASSWORD_DEFAULT);

    $stmt = $db->prepare(
        "INSERT INTO usuarios (nome, usuario, senha, tipo)
         VALUES (?, ?, ?, 'usuario')"
    );
    $stmt->execute([
        $_POST['nome_completo'],
        $_POST['email'],
        $senhaHash
    ]);

    $usuario_id = $db->lastInsertId();

    // UPLOAD FOTO
    $foto = null;
    if (!empty($_FILES['foto']['name'])) {
        $foto = uniqid() . "_" . $_FILES['foto']['name'];
        move_uploaded_file(
            $_FILES['foto']['tmp_name'],
            __DIR__ . "/../uploads/fotos/" . $foto
        );
    }

    // SALVAR CURRÍCULO
    $stmt = $db->prepare("
        INSERT INTO curriculos
        (usuario_id, foto, nome_completo, cpf, rg, data_nascimento,
         estado_civil, endereco, formacao, escolaridade, experiencia_profissional, empresa, atividades)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmt->execute([
        $usuario_id,
        $foto,
        $_POST['nome_completo'],
        $_POST['cpf'],
        $_POST['rg'],
        $_POST['data_nascimento'],
        $_POST['estado_civil'],
          $_POST['endereco'],
        $_POST['formacao'],
        $_POST['escolaridade'],
          $_POST['experiencia_profissional'],
        $_POST['empresa'],
        $_POST['atividades']
    ]);

    header("Location: index.php");

} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
