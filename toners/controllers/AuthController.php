<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Usuario.php';

class AuthController {
    private $db;
    private $usuario;

    public function __construct() {
        // CORRIGIDO: Usar getInstance() em vez de getConnection()
        $this->db = Database::getInstance();
        $this->usuario = new Usuario($this->db);
    }

    public function login() {
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Proteção CSRF
            if(!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                $_SESSION['error'] = 'Token de segurança inválido';
                return false;
            }

            // Sanitização de inputs
            $usuario = filter_var(trim($_POST['usuario']), FILTER_SANITIZE_STRING);
            $senha = $_POST['senha'];

            // Validação
            if(empty($usuario) || empty($senha)) {
                $_SESSION['error'] = 'Preencha todos os campos';
                return false;
            }

            // Tentativa de login
            if($this->usuario->login($usuario,$senha)) {
                // Regenerar ID da sessão para prevenir fixação 
                session_regenerate_id(true);

                $_SESSION['user_id'] = $this->usuario->id;
                $_SESSION['user_nome'] = $this->usuario->nome;
                $_SESSION['user_tipo'] = $this->usuario->tipo;
                $_SESSION['logged_in'] = true;
        

                return true;

            } else {
                $_SESSION['error'] = 'Usuário ou senha incorretos';
                return false;
            }
        }
        return false;
    }

    public function logout() {
        session_unset();
        session_destroy();
    }

    public static function verificarAutenticacao() {
        // Iniciar sessão se não estiver iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            header('Location: /index.php');
            exit();
        }
    }

    public static function verificarAdmin() {
        // Iniciar sessão se não estiver iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Verificar se está logado
        if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            error_log("Usuário não autenticado tentando acessar área admin");
            throw new Exception('Usuário não autenticado');
        }
        
        // Verificar se é admin
        if(!isset($_SESSION['user_tipo']) || $_SESSION['user_tipo'] !== 'admin') {
            error_log("Usuário não-admin tentando acessar área admin: " . ($_SESSION['user_nome'] ?? 'desconhecido'));
            throw new Exception('Acesso negado: apenas administradores');
        }
        
        error_log("Acesso admin autorizado para: " . $_SESSION['user_nome']);
        return true;
    }
}
?>