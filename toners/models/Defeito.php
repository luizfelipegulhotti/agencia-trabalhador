<?php
class Defeito {
    private $conn;
    private $table = "defeitos";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function criar($dados) {
        $query = "INSERT INTO " . $this->table . " 
                  (insumo_id, setor_id, status, descricao) 
                  VALUES (:insumo_id, :setor_id, :status, :descricao)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':insumo_id', $dados['insumo_id']);
        $stmt->bindParam(':setor_id', $dados['setor_id']);
        $stmt->bindParam(':status', $dados['status']);
        $stmt->bindParam(':descricao', $dados['descricao']);
        
        return $stmt->execute();
    }

    public function listar() {
        $query = "SELECT d.*, i.tipo, i.marca, i.modelo, s.nome as setor_nome
                  FROM " . $this->table . " d
                  INNER JOIN insumos i ON d.insumo_id = i.id
                  INNER JOIN setores s ON d.setor_id = s.id
                  ORDER BY d.criado_em DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function atualizarStatus($id, $status) {
        $query = "UPDATE " . $this->table . " SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function excluir($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>