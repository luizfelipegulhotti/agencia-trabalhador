<?php
class Retirada {
    private $conn;
    private $table = "retiradas";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function criar($dados) {
        $query = "INSERT INTO " . $this->table . " 
                  (insumo_id, quantidade, responsavel, setor_id, data_retirada) 
                  VALUES (:insumo_id, :quantidade, :responsavel, :setor_id, :data_retirada)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':insumo_id', $dados['insumo_id']);
        $stmt->bindParam(':quantidade', $dados['quantidade']);
        $stmt->bindParam(':responsavel', $dados['responsavel']);
        $stmt->bindParam(':setor_id', $dados['setor_id']);
        $stmt->bindParam(':data_retirada', $dados['data_retirada']);
        
        return $stmt->execute();
    }

    public function listar() {
        $query = "SELECT r.*, i.tipo, i.marca, i.modelo, i.codigo_barras, s.nome as setor_nome
                  FROM " . $this->table . " r
                  INNER JOIN insumos i ON r.insumo_id = i.id
                  INNER JOIN setores s ON r.setor_id = s.id
                  ORDER BY r.criado_em DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
