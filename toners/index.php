<?php
// Configurações de sessão mais seguras
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_lifetime', 0); // Sessão expira ao fechar navegador

session_start();

// Gerar token CSRF
if(!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Se já estiver logado, redirecionar
if(isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if($_SESSION['user_tipo'] === 'admin') {
        header('Location: views/admin_dashboard.php');
    } else {
        header('Location: views/usuario_dashboard.php');
    }
    exit();
}

// Processar login
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/controllers/AuthController.php';
    $auth = new AuthController();
    
    if($auth->login()) {
        // Redirecionar conforme tipo
        if($_SESSION['user_tipo'] === 'admin') {
            header('Location: views/admin_dashboard.php');
        } else {
            header('Location: views/usuario_dashboard.php');
        }
        exit();
    }
}

require_once __DIR__ . '/views/login.php';
?>
