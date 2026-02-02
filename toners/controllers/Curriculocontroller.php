<?php
require_once __DIR__ . '/../config/Database.php';

class CurriculoController {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    // Listar todos os currículos
    public function listarCurriculos($filtros = []) {
        $sql = "SELECT 
                    id, nome_completo, cpf, data_nascimento, foto, 
                    email, escolaridade, experiencia_profissional,
                    status, situacao, ativo, criado_em
                FROM curriculos WHERE 1=1";
        
        $params = [];
        $types = "";
        
        // Filtro por nome
        if (!empty($filtros['nome'])) {
            $sql .= " AND nome_completo LIKE ?";
            $params[] = "%" . $filtros['nome'] . "%";
            $types .= "s";
        }
        
        // Filtro por situação
        if (!empty($filtros['situacao'])) {
            $sql .= " AND situacao = ?";
            $params[] = $filtros['situacao'];
            $types .= "s";
        }
        
        // Filtro por status ativo/inativo
        if (isset($filtros['ativo'])) {
            $sql .= " AND ativo = ?";
            $params[] = $filtros['ativo'];
            $types .= "i";
        }
        
        // Ordenação
        $ordem = $filtros['ordem'] ?? 'recentes';
        if ($ordem === 'alfabetica') {
            $sql .= " ORDER BY nome_completo ASC";
        } else {
            $sql .= " ORDER BY criado_em DESC";
        }
        
        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $curriculos = [];
        while ($row = $result->fetch_assoc()) {
            // Calcular idade
            $nascimento = new DateTime($row['data_nascimento']);
            $hoje = new DateTime();
            $row['idade'] = $hoje->diff($nascimento)->y;
            
            $curriculos[] = $row;
        }
        
        return $curriculos;
    }
    
    // Buscar currículo por ID
    public function buscarPorId($id) {
        $stmt = $this->conn->prepare("SELECT * FROM curriculos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Calcular idade
            $nascimento = new DateTime($row['data_nascimento']);
            $hoje = new DateTime();
            $row['idade'] = $hoje->diff($nascimento)->y;
            
            // Decodificar empresas JSON
            if ($row['empresas_json']) {
                $row['empresas'] = json_decode($row['empresas_json'], true);
            }
            
            return $row;
        }
        
        return null;
    }
    
    // Atualizar situação do currículo
    public function atualizarSituacao($id, $situacao) {
        $stmt = $this->conn->prepare("UPDATE curriculos SET situacao = ? WHERE id = ?");
        $stmt->bind_param("si", $situacao, $id);
        return $stmt->execute();
    }
    
    // Ativar/Inativar currículo
    public function toggleAtivo($id) {
        $stmt = $this->conn->prepare("UPDATE curriculos SET ativo = NOT ativo WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    // Gerar PDF do currículo
    public function gerarPDF($id) {
        $curriculo = $this->buscarPorId($id);
        
        if (!$curriculo) {
            return null;
        }
        
        return $curriculo;
    }
}