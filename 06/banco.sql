CREATE DATABASE IF NOT EXISTS controle_emprestimos;
USE controle_emprestimos;

CREATE TABLE IF NOT EXISTS equipamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    categoria VARCHAR(100) NOT NULL,
    patrimonio VARCHAR(100) NOT NULL,
    estado VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    tipo VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS emprestimos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    equipamento_id INT NOT NULL,
    data_emprestimo DATE NOT NULL,
    data_prevista DATE NOT NULL,
    data_devolucao DATE NULL,
    status VARCHAR(50) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    FOREIGN KEY (equipamento_id) REFERENCES equipamentos(id) ON DELETE RESTRICT
);

INSERT INTO equipamentos (nome, categoria, patrimonio, estado) VALUES
    ('Notebook Dell Inspiron', 'Informática', 'PAT-1001', 'Ótimo'),
    ('Projetor Epson', 'Audiovisual', 'PAT-1002', 'Bom'),
    ('Caixa de Som JBL', 'Áudio', 'PAT-1003', 'Com marcas de uso'),
    ('Câmera Canon DSLR', 'Fotografia', 'PAT-1004', 'Excelente'),
    ('Microfone Lapela', 'Áudio', 'PAT-1005', 'Bom');

INSERT INTO usuarios (nome, email, telefone, tipo) VALUES
    ('Ana Clara', 'ana@email.com', '11988887777', 'aluno'),
    ('Carlos Eduardo', 'carlos@email.com', '11977776666', 'professor'),
    ('Beatriz Souza', 'beatriz@email.com', '11966665555', 'aluno');

INSERT INTO emprestimos (usuario_id, equipamento_id, data_emprestimo, data_prevista, data_devolucao, status) VALUES
    (1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'devolvido'),
    (2, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL, 'emprestado'),
    (3, 4, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, 'atrasado');
