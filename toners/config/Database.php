<?php
class Database {
    private static $instance = null;
    private static $conn = null;
    
    private $host = 'localhost';
    private $db_name = 'avancada';
    private $username = 'root';
    private $password = 'Prefeitura112';

    // ========================================
    // Construtor PÚBLICO para compatibilidade
    // ========================================
    public function __construct() {
        // Se já existe conexão, não cria outra
        if (self::$conn !== null) {
            return;
        }
        
        try {
            self::$conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch(PDOException $e) {
            error_log("Erro de conexão Database: " . $e->getMessage());
            throw new Exception("Erro ao conectar ao banco de dados: " . $e->getMessage());
        }
    }

    // ========================================
    // MÉTODO NOVO - Para UsuarioController e código moderno
    // Retorna diretamente a conexão PDO
    // ========================================
    public static function getInstance() {
        if (self::$conn === null) {
            new self(); // Cria a conexão
        }
        return self::$conn;
    }
    
    // ========================================
    // MÉTODO ANTIGO - Para código legado
    // Retorna a conexão PDO
    // ========================================
    public function getConnection() {
        if (self::$conn === null) {
            $this->__construct();
        }
        return self::$conn;
    }
}
?>