-- =====================================================================
-- Banco de dados: Sistema de Agendamento para Barbearia
-- =====================================================================

CREATE DATABASE IF NOT EXISTS barbearia_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barbearia_db;

-- ---------------------------------------------------------------------
-- Tabela: configuracoes (dados gerais do site, chave/valor)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS configuracoes (
    chave VARCHAR(60) PRIMARY KEY,
    valor VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

INSERT INTO configuracoes (chave, valor) VALUES
('nome_barbearia', 'Barbearia Exemplo'),
('slogan', 'Estilo, tradição e precisão em cada corte'),
('telefone', '(00) 90000-0000'),
('whatsapp', '5500900000000'),
('email', ''),
('endereco', 'Rua Exemplo, 100, Centro, Sua Cidade - UF, 00000-000, Brasil'),
('instagram', 'https://instagram.com/suabarbearia'),
('facebook', ''),
('intervalo_slot_min', '30'),
('antecedencia_minima_min', '30'),
('dias_agenda_futura', '30')
ON DUPLICATE KEY UPDATE valor = VALUES(valor);

-- ---------------------------------------------------------------------
-- Tabela: admins (usuários do painel administrativo)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- usuario: admin | senha: admin123
INSERT INTO admins (nome, usuario, senha_hash) VALUES
('Administrador', 'admin', '$2y$10$v62aXyo.J4fIvpDnVVlhYetlDBuJKGwoJSFCKwwdLBk6WCC0dCU3C')
ON DUPLICATE KEY UPDATE usuario = usuario;

-- ---------------------------------------------------------------------
-- Tabela: servicos
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao VARCHAR(255) DEFAULT NULL,
    duracao_min INT NOT NULL DEFAULT 30,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0,
    icone VARCHAR(40) NOT NULL DEFAULT 'fa-scissors',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO servicos (nome, descricao, duracao_min, preco, icone, ordem) VALUES
('Corte Clássico', 'Corte tradicional com acabamento na navalha e finalização.', 40, 45.00, 'fa-scissors', 1),
('Corte + Barba', 'Combo completo: corte na tesoura/máquina e barba desenhada.', 60, 75.00, 'fa-user-tie', 2),
('Barba Terapia', 'Toalha quente, navalha e produtos premium para a barba.', 30, 40.00, 'fa-fire', 3),
('Degradê (Fade)', 'Degradê moderno com acabamento perfeito e nítido.', 45, 55.00, 'fa-wind', 4),
('Sobrancelha', 'Design e alinhamento de sobrancelha na navalha.', 15, 20.00, 'fa-eye', 5),
('Pacote Premium', 'Corte + barba + sobrancelha + finalização com produtos especiais.', 80, 120.00, 'fa-crown', 6);

-- ---------------------------------------------------------------------
-- Tabela: barbeiros
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS barbeiros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    especialidade VARCHAR(120) DEFAULT NULL,
    instagram VARCHAR(150) DEFAULT NULL,
    cor VARCHAR(20) NOT NULL DEFAULT '#c9a04d',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO barbeiros (nome, especialidade, instagram, cor, ordem) VALUES
('Barbeiro Exemplo', 'Cortes modernos, degradê e barba', '@barbeiro.exemplo', '#d4af37', 1);

-- ---------------------------------------------------------------------
-- Tabela: horarios_trabalho (agenda semanal de cada barbeiro)
-- dia_semana: 0=domingo ... 6=sábado
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios_trabalho (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barbeiro_id INT NOT NULL,
    dia_semana TINYINT NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    FOREIGN KEY (barbeiro_id) REFERENCES barbeiros(id) ON DELETE CASCADE,
    UNIQUE KEY uk_barbeiro_dia (barbeiro_id, dia_semana)
) ENGINE=InnoDB;

-- Segunda a sábado, 09:00-19:00, para os 3 barbeiros (domingo fechado)
INSERT INTO horarios_trabalho (barbeiro_id, dia_semana, hora_inicio, hora_fim)
SELECT b.id, d.dia, '09:00:00', '19:00:00'
FROM barbeiros b
JOIN (SELECT 1 AS dia UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) d;

-- ---------------------------------------------------------------------
-- Tabela: bloqueios (folgas, feriados, intervalos pontuais por barbeiro)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bloqueios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barbeiro_id INT NOT NULL,
    data DATE NOT NULL,
    hora_inicio TIME DEFAULT NULL,
    hora_fim TIME DEFAULT NULL,
    motivo VARCHAR(150) DEFAULT NULL,
    FOREIGN KEY (barbeiro_id) REFERENCES barbeiros(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabela: agendamentos
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_nome VARCHAR(120) NOT NULL,
    cliente_telefone VARCHAR(20) NOT NULL,
    cliente_email VARCHAR(150) DEFAULT NULL,
    servico_id INT NOT NULL,
    barbeiro_id INT NOT NULL,
    data DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    observacoes VARCHAR(255) DEFAULT NULL,
    status ENUM('pendente','confirmado','concluido','cancelado') NOT NULL DEFAULT 'pendente',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (servico_id) REFERENCES servicos(id),
    FOREIGN KEY (barbeiro_id) REFERENCES barbeiros(id),
    INDEX idx_barbeiro_data (barbeiro_id, data)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabela: pagamentos
-- Um registro de pagamento por agendamento. Hoje a confirmação é manual
-- (o admin marca "pago" depois de receber via Pix/dinheiro/cartão), mas as
-- colunas `gateway` e `transacao_id` já deixam o caminho pronto para uma
-- futura integração automática (Mercado Pago, Stripe, etc.) sem precisar
-- alterar a estrutura da tabela.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    forma_pagamento ENUM('pix','dinheiro','cartao','outro') NOT NULL DEFAULT 'pix',
    status ENUM('pendente','pago','estornado') NOT NULL DEFAULT 'pendente',
    gateway VARCHAR(30) DEFAULT NULL,
    transacao_id VARCHAR(100) DEFAULT NULL,
    observacoes VARCHAR(255) DEFAULT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    pago_em DATETIME DEFAULT NULL,
    FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id) ON DELETE CASCADE,
    UNIQUE KEY uk_agendamento (agendamento_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabela: push_subscriptions
-- Aparelhos do dono que ativaram as notificações do aplicativo (Web Push).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS push_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    endpoint_hash CHAR(64) NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh VARCHAR(255) NOT NULL,
    auth VARCHAR(255) NOT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    UNIQUE KEY uk_endpoint (endpoint_hash)
) ENGINE=InnoDB;
