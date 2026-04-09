DROP DATABASE IF EXISTS lanchonete;
CREATE DATABASE lanchonete CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lanchonete;

CREATE TABLE produtos (
    id INT AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    preco DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE pedidos (
    id INT AUTO_INCREMENT,
    nome_cliente VARCHAR(100) NOT NULL,
    data_pedido DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('em_preparo','pronto','entregue') DEFAULT 'em_preparo',
    PRIMARY KEY (id)
);

CREATE TABLE pedido_itens (
    id INT AUTO_INCREMENT,
    pedido_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    preco_unitario DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE RESTRICT
);

INSERT INTO produtos (nome, descricao, preco) VALUES
('X-Burguer', 'Pão brioche, hambúrguer 150g, queijo prato, alface e tomate', 22.90),
('X-Bacon', 'Pão brioche, hambúrguer 150g, bacon crocante, queijo cheddar e maionese da casa', 28.90),
('X-Frango', 'Pão brioche, filé de frango grelhado, queijo prato, alface, tomate e maionese', 24.90),
('Cachorro-Quente', 'Pão francês, salsicha grelhada, purê de batata, milho, ervilha e batata palha', 16.90),
('Porção de Batata Frita', 'Batatas fritas crocantes temperadas, servidas com maionese e ketchup (300g)', 19.90),
('Porção de Onion Rings', 'Anéis de cebola empanados e fritos, crocantes por fora e macios por dentro (250g)', 21.90),
('Coca-Cola Lata', 'Coca-Cola gelada lata 350ml', 7.90),
('Suco de Laranja Natural', 'Suco de laranja espremido na hora, sem adição de açúcar (400ml)', 12.90);
