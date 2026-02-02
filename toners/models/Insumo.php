<?php
class Insumo {
    private $conn;
    private $table = "insumos";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function criar($dados) {
        $query = "INSERT INTO " . $this->table . " 
                  (codigo_barras, tipo, marca, modelo, descricao, imagem, quantidade, estoque_minimo) 
                  VALUES (:codigo_barras, :tipo, :marca, :modelo, :descricao, :imagem, :quantidade, :estoque_minimo)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':codigo_barras', $dados['codigo_barras']);
        $stmt->bindParam(':tipo', $dados['tipo']);
        $stmt->bindParam(':marca', $dados['marca']);
        $stmt->bindParam(':modelo', $dados['modelo']);
        $stmt->bindParam(':descricao', $dados['descricao']);
        $stmt->bindParam(':imagem', $dados['imagem']);
        $stmt->bindParam(':quantidade', $dados['quantidade']);
        $stmt->bindParam(':estoque_minimo', $dados['estoque_minimo']);
        
        return $stmt->execute();
    }

    public function listar() {
        $query = "SELECT * FROM " . $this->table . " WHERE ativo = TRUE ORDER BY criado_em DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorCodigo($codigo) {
        $query = "SELECT * FROM " . $this->table . " WHERE codigo_barras = :codigo AND ativo = TRUE LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':codigo', $codigo);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function atualizar($id, $dados) {
        $query = "UPDATE " . $this->table . " 
                  SET quantidade = :quantidade 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantidade', $dados['quantidade']);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }

    public function excluir($id) {
        $query = "UPDATE " . $this->table . " SET ativo = FALSE WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>