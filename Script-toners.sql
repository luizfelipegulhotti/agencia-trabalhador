CREATE DATABASE IF NOT EXISTS avancada;
USE avancada;


CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('admin','usuario') NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE setores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE insumos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(100) NOT NULL UNIQUE,
    tipo ENUM('Toner','Tinta') NOT NULL,
    marca VARCHAR(100) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    descricao TEXT,
    imagem LONGTEXT, -- base64 ou caminho do arquivo
    quantidade INT NOT NULL CHECK (quantidade >= 0),
    estoque_minimo INT NOT NULL DEFAULT 5,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE retiradas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    insumo_id INT NOT NULL,
    quantidade INT NOT NULL CHECK (quantidade > 0),
    responsavel VARCHAR(100) NOT NULL,
    setor_id INT NOT NULL,
    data_retirada DATE NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_retirada_insumo 
        FOREIGN KEY (insumo_id) REFERENCES insumos(id),

    CONSTRAINT fk_retirada_setor 
        FOREIGN KEY (setor_id) REFERENCES setores(id)
);

CREATE TABLE defeitos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    insumo_id INT NOT NULL,
    setor_id INT NOT NULL,
    status ENUM('aguardando','manutencao','concluido') DEFAULT 'aguardando',
    descricao TEXT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_defeito_insumo 
        FOREIGN KEY (insumo_id) REFERENCES insumos(id),

    CONSTRAINT fk_defeito_setor 
        FOREIGN KEY (setor_id) REFERENCES setores(id)
);

CREATE TABLE auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    acao VARCHAR(255) NOT NULL,
    ip VARCHAR(45),
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_auditoria_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

INSERT INTO usuarios (nome, usuario, senha, tipo)
VALUES (
 'Administrador',
 'admin',
 'paçoquinhafrita',
 'admin'
);

CREATE TABLE solicitacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nome VARCHAR(100),
    setor VARCHAR(100),
    impressora VARCHAR(100),
    toner VARCHAR(100),
    urgencia ENUM('baixa','media','alta'),
    status VARCHAR(50) DEFAULT 'Aguardando',
    data_solicitacao DATE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);


UPDATE usuarios SET senha = 'paçoquinhafrita' WHERE usuario = 'admin';

