-- Agiliza: cria o banco, as tabelas e a lista de tipos de negocio.
-- Nao apaga nada: se as tabelas ja existirem, a importacao para com erro.
-- MySQL 8+ / MariaDB 10.4+

CREATE DATABASE IF NOT EXISTS agiliza
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE agiliza;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    telefone VARCHAR(30) NULL,
    foto_perfil_url VARCHAR(500) NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    excluido_em DATETIME NULL,
    email_confirmado_em DATETIME NULL,
    email_token_hash CHAR(64) NULL UNIQUE,
    email_token_em DATETIME NULL,
    cpf_hash CHAR(64) NULL UNIQUE,
    cpf_mascara CHAR(14) NULL
) ENGINE=InnoDB;

CREATE TABLE categorias_negocio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome_categoria VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tipos_negocio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT UNSIGNED NOT NULL,
    nome_tipo VARCHAR(150) NOT NULL,
    UNIQUE KEY uq_tipo_categoria (id_categoria, nome_tipo),
    CONSTRAINT fk_tipo_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias_negocio(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE negocios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_dono INT UNSIGNED NOT NULL,
    nome_negocio VARCHAR(180) NOT NULL,
    id_tipo_negocio INT UNSIGNED NOT NULL,
    endereco_texto VARCHAR(255) NULL,
    ponto_referencia VARCHAR(255) NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    foto_perfil_url VARCHAR(500) NULL,
    capa_url VARCHAR(500) NULL,
    bloquear_feriados_auto TINYINT(1) NOT NULL DEFAULT 0,
    link_maps VARCHAR(500) NULL,
    whatsapp VARCHAR(30) NULL,
    instagram VARCHAR(150) NULL,
    facebook VARCHAR(150) NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    encerrado_em DATETIME NULL,
    suspenso_em DATETIME NULL,
    cnpj CHAR(14) NULL,
    cnpj_dados TEXT NULL,
    verificacao ENUM('pendente', 'verificado', 'recusado') NULL,
    verificacao_em DATETIME NULL,
    KEY idx_negocio_dono (id_dono),
    KEY idx_negocio_tipo (id_tipo_negocio),
    CONSTRAINT fk_negocio_dono FOREIGN KEY (id_dono)
        REFERENCES usuarios(id) ON DELETE RESTRICT,
    CONSTRAINT fk_negocio_tipo FOREIGN KEY (id_tipo_negocio)
        REFERENCES tipos_negocio(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE negocio_membros (
    id_usuario INT UNSIGNED NOT NULL,
    id_negocio INT UNSIGNED NOT NULL,
    funcao ENUM('dono', 'funcionario') NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_negocio, funcao),
    KEY idx_membro_negocio_funcao (id_negocio, funcao),
    CONSTRAINT fk_membro_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_membro_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE convites_equipe (
    id_usuario INT UNSIGNED NOT NULL,
    id_negocio INT UNSIGNED NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_negocio),
    CONSTRAINT fk_convite_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_convite_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tentativas_login (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_tentativa_ip (ip),
    KEY idx_tentativa_data (criado_em)
) ENGINE=InnoDB;

CREATE TABLE recuperacoes_senha (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    id_usuario INT UNSIGNED NULL,
    token_hash CHAR(64) NULL UNIQUE,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_recuperacao_email (email),
    KEY idx_recuperacao_ip (ip),
    KEY idx_recuperacao_data (criado_em),
    CONSTRAINT fk_recuperacao_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE servicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    nome_servico VARCHAR(180) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    duracao_minutos SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    frequencia_retorno_dias SMALLINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_servico_negocio_ativo (id_negocio, ativo),
    CONSTRAINT fk_servico_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE horarios_funcionamento (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    dia_semana TINYINT UNSIGNED NOT NULL,
    aberto TINYINT(1) NOT NULL DEFAULT 0,
    hora_abertura_manha TIME NULL,
    hora_fechamento_manha TIME NULL,
    hora_abertura_tarde TIME NULL,
    hora_fechamento_tarde TIME NULL,
    UNIQUE KEY uq_horario_negocio_dia (id_negocio, dia_semana),
    CONSTRAINT fk_horario_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE feriados_personalizados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    data DATE NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    UNIQUE KEY uq_feriado_negocio_data (id_negocio, data),
    CONSTRAINT fk_feriado_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE horarios_bloqueados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_funcionario INT UNSIGNED NOT NULL,
    id_negocio INT UNSIGNED NOT NULL,
    motivo VARCHAR(255) NULL,
    data_hora_inicio DATETIME NOT NULL,
    data_hora_fim DATETIME NOT NULL,
    KEY idx_bloqueio_funcionario_data (id_funcionario, data_hora_inicio),
    CONSTRAINT fk_bloqueio_funcionario FOREIGN KEY (id_funcionario)
        REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_bloqueio_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE agendamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    id_cliente INT UNSIGNED NOT NULL,
    id_funcionario INT UNSIGNED NOT NULL,
    id_servico INT UNSIGNED NOT NULL,
    preco DECIMAL(10, 2) NOT NULL,
    data_hora_inicio DATETIME NOT NULL,
    data_hora_fim DATETIME NOT NULL,
    status ENUM('confirmado', 'cancelado', 'concluido') NOT NULL DEFAULT 'confirmado',
    aviso_cliente VARCHAR(500) NULL,
    aviso_em DATETIME NULL,
    aviso_lido TINYINT(1) NOT NULL DEFAULT 0,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_agendamento_negocio_data (id_negocio, data_hora_inicio),
    KEY idx_agendamento_funcionario_data (id_funcionario, data_hora_inicio),
    KEY idx_agendamento_cliente (id_cliente),
    KEY idx_agendamento_status_fim (status, data_hora_fim),
    CONSTRAINT fk_agendamento_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE,
    CONSTRAINT fk_agendamento_cliente FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id) ON DELETE RESTRICT,
    CONSTRAINT fk_agendamento_funcionario FOREIGN KEY (id_funcionario)
        REFERENCES usuarios(id) ON DELETE RESTRICT,
    CONSTRAINT fk_agendamento_servico FOREIGN KEY (id_servico)
        REFERENCES servicos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE portfolio_fotos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_funcionario INT UNSIGNED NOT NULL,
    id_negocio INT UNSIGNED NOT NULL,
    url_imagem VARCHAR(500) NOT NULL,
    legenda VARCHAR(255) NULL,
    destaque_popup TINYINT(1) NOT NULL DEFAULT 0,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_portfolio_funcionario (id_funcionario),
    KEY idx_portfolio_negocio (id_negocio),
    CONSTRAINT fk_portfolio_funcionario FOREIGN KEY (id_funcionario)
        REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_portfolio_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favoritos (
    id_cliente INT UNSIGNED NOT NULL,
    id_negocio INT UNSIGNED NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_cliente, id_negocio),
    CONSTRAINT fk_favorito_cliente FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_favorito_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE avaliacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agendamento INT UNSIGNED NOT NULL,
    id_negocio INT UNSIGNED NOT NULL,
    id_cliente INT UNSIGNED NOT NULL,
    nota TINYINT UNSIGNED NOT NULL,
    comentario TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_avaliacao_agendamento (id_agendamento),
    KEY idx_avaliacao_negocio (id_negocio),
    CONSTRAINT fk_avaliacao_agendamento FOREIGN KEY (id_agendamento)
        REFERENCES agendamentos(id) ON DELETE CASCADE,
    CONSTRAINT fk_avaliacao_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE,
    CONSTRAINT fk_avaliacao_cliente FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE denuncias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    id_usuario INT UNSIGNED NOT NULL,
    motivo VARCHAR(20) NOT NULL,
    detalhes VARCHAR(500) NOT NULL DEFAULT '',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolvida_em DATETIME NULL,
    UNIQUE KEY uq_denuncia (id_negocio, id_usuario),
    KEY idx_denuncia_usuario (id_usuario, criado_em),
    CONSTRAINT fk_denuncia_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE,
    CONSTRAINT fk_denuncia_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lista_espera (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    id_cliente INT UNSIGNED NOT NULL,
    id_funcionario INT UNSIGNED NOT NULL DEFAULT 0,
    data_desejada DATE NOT NULL,
    status ENUM('ativo', 'notificado', 'cancelado') NOT NULL DEFAULT 'ativo',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_lista_espera (id_cliente, id_negocio, id_funcionario, data_desejada),
    KEY idx_lista_espera_busca (id_negocio, id_funcionario, data_desejada, status),
    CONSTRAINT fk_lista_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE,
    CONSTRAINT fk_lista_cliente FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE chat_mensagens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_agendamento INT UNSIGNED NOT NULL,
    id_remetente INT UNSIGNED NOT NULL,
    mensagem TEXT NOT NULL,
    status ENUM('unread', 'read') NOT NULL DEFAULT 'unread',
    data_envio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_chat_agendamento_data (id_agendamento, data_envio),
    CONSTRAINT fk_chat_agendamento FOREIGN KEY (id_agendamento)
        REFERENCES agendamentos(id) ON DELETE CASCADE,
    CONSTRAINT fk_chat_remetente FOREIGN KEY (id_remetente)
        REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE anotacoes_clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    id_cliente INT UNSIGNED NOT NULL,
    anotacao TEXT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_anotacao_cliente_negocio (id_negocio, id_cliente),
    CONSTRAINT fk_anotacao_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE,
    CONSTRAINT fk_anotacao_cliente FOREIGN KEY (id_cliente)
        REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE despesas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_negocio INT UNSIGNED NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    valor DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    data_despesa DATE NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_despesa_negocio_data (id_negocio, data_despesa),
    CONSTRAINT fk_despesa_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Catalogo inicial usado no cadastro de negocios.
INSERT IGNORE INTO categorias_negocio (nome_categoria) VALUES
    ('Beleza e estetica'),
    ('Saude'),
    ('Fitness e bem-estar'),
    ('Alimentacao'),
    ('Animais'),
    ('Educacao'),
    ('Casa e manutencao'),
    ('Servicos profissionais');

INSERT IGNORE INTO tipos_negocio (id_categoria, nome_tipo)
SELECT categorias.id, tipos.nome_tipo
FROM categorias_negocio AS categorias
JOIN (
    SELECT 'Beleza e estetica' AS categoria, 'Barbearia' AS nome_tipo
    UNION ALL SELECT 'Beleza e estetica', 'Salao de beleza'
    UNION ALL SELECT 'Beleza e estetica', 'Manicure e pedicure'
    UNION ALL SELECT 'Beleza e estetica', 'Estetica e depilacao'
    UNION ALL SELECT 'Beleza e estetica', 'Massoterapia'
    UNION ALL SELECT 'Saude', 'Clinica medica'
    UNION ALL SELECT 'Saude', 'Clinica odontologica'
    UNION ALL SELECT 'Saude', 'Fisioterapia'
    UNION ALL SELECT 'Saude', 'Psicologia'
    UNION ALL SELECT 'Saude', 'Nutricao'
    UNION ALL SELECT 'Fitness e bem-estar', 'Academia'
    UNION ALL SELECT 'Fitness e bem-estar', 'Personal trainer'
    UNION ALL SELECT 'Fitness e bem-estar', 'Yoga e pilates'
    UNION ALL SELECT 'Alimentacao', 'Restaurante'
    UNION ALL SELECT 'Alimentacao', 'Lanchonete e cafeteria'
    UNION ALL SELECT 'Alimentacao', 'Confeitaria'
    UNION ALL SELECT 'Animais', 'Pet shop'
    UNION ALL SELECT 'Animais', 'Banho e tosa'
    UNION ALL SELECT 'Animais', 'Clinica veterinaria'
    UNION ALL SELECT 'Educacao', 'Aulas particulares'
    UNION ALL SELECT 'Educacao', 'Curso profissionalizante'
    UNION ALL SELECT 'Casa e manutencao', 'Eletricista'
    UNION ALL SELECT 'Casa e manutencao', 'Encanador'
    UNION ALL SELECT 'Casa e manutencao', 'Limpeza e diarista'
    UNION ALL SELECT 'Servicos profissionais', 'Fotografia'
    UNION ALL SELECT 'Servicos profissionais', 'Consultoria'
    UNION ALL SELECT 'Servicos profissionais', 'Assistencia tecnica'
) AS tipos ON tipos.categoria = categorias.nome_categoria;

-- Catalogo ampliado para cobrir negocios mais especificos.
INSERT IGNORE INTO categorias_negocio (nome_categoria) VALUES
    ('Automotivo'),
    ('Moda'),
    ('Eventos'),
    ('Tecnologia'),
    ('Juridico e contabil'),
    ('Imobiliario'),
    ('Turismo'),
    ('Artes e cultura'),
    ('Transporte'),
    ('Comunicacao e marketing'),
    ('Pets e animais'),
    ('Servicos para empresas');

INSERT IGNORE INTO tipos_negocio (id_categoria, nome_tipo)
SELECT categorias.id, tipos.nome_tipo
FROM categorias_negocio AS categorias
JOIN (
    SELECT 'Automotivo' AS categoria, 'Oficina mecanica' AS nome_tipo
    UNION ALL SELECT 'Automotivo', 'Auto eletrica'
    UNION ALL SELECT 'Automotivo', 'Funilaria e pintura'
    UNION ALL SELECT 'Automotivo', 'Centro automotivo'
    UNION ALL SELECT 'Automotivo', 'Lava rapido'
    UNION ALL SELECT 'Automotivo', 'Guincho'
    UNION ALL SELECT 'Moda', 'Loja de roupas'
    UNION ALL SELECT 'Moda', 'Atelie de costura'
    UNION ALL SELECT 'Moda', 'Alfaiataria'
    UNION ALL SELECT 'Moda', 'Brecho'
    UNION ALL SELECT 'Moda', 'Acessorios e bolsas'
    UNION ALL SELECT 'Eventos', 'Cerimonialista'
    UNION ALL SELECT 'Eventos', 'Decoracao de festas'
    UNION ALL SELECT 'Eventos', 'Buffet e catering'
    UNION ALL SELECT 'Eventos', 'Espaco para eventos'
    UNION ALL SELECT 'Eventos', 'DJ e som para eventos'
    UNION ALL SELECT 'Eventos', 'Fotografia de eventos'
    UNION ALL SELECT 'Tecnologia', 'Desenvolvimento de sites'
    UNION ALL SELECT 'Tecnologia', 'Desenvolvimento de aplicativos'
    UNION ALL SELECT 'Tecnologia', 'Assistencia de computadores'
    UNION ALL SELECT 'Tecnologia', 'Manutencao de celulares'
    UNION ALL SELECT 'Tecnologia', 'Instalacao de redes'
    UNION ALL SELECT 'Tecnologia', 'Suporte tecnico'
    UNION ALL SELECT 'Juridico e contabil', 'Advocacia'
    UNION ALL SELECT 'Juridico e contabil', 'Contabilidade'
    UNION ALL SELECT 'Juridico e contabil', 'Consultoria tributaria'
    UNION ALL SELECT 'Juridico e contabil', 'Despachante'
    UNION ALL SELECT 'Imobiliario', 'Imobiliaria'
    UNION ALL SELECT 'Imobiliario', 'Corretor de imoveis'
    UNION ALL SELECT 'Imobiliario', 'Avaliacao de imoveis'
    UNION ALL SELECT 'Imobiliario', 'Administracao de condominios'
    UNION ALL SELECT 'Turismo', 'Agencia de viagens'
    UNION ALL SELECT 'Turismo', 'Guia turistico'
    UNION ALL SELECT 'Turismo', 'Pousada e hospedagem'
    UNION ALL SELECT 'Turismo', 'Aluguel de temporada'
    UNION ALL SELECT 'Turismo', 'Passeios e experiencias'
    UNION ALL SELECT 'Artes e cultura', 'Escola de musica'
    UNION ALL SELECT 'Artes e cultura', 'Aulas de danca'
    UNION ALL SELECT 'Artes e cultura', 'Aulas de teatro'
    UNION ALL SELECT 'Artes e cultura', 'Estudio de tatuagem'
    UNION ALL SELECT 'Artes e cultura', 'Galeria de arte'
    UNION ALL SELECT 'Transporte', 'Motorista particular'
    UNION ALL SELECT 'Transporte', 'Transportadora'
    UNION ALL SELECT 'Transporte', 'Motoboy e entregas'
    UNION ALL SELECT 'Transporte', 'Aluguel de veiculos'
    UNION ALL SELECT 'Comunicacao e marketing', 'Agencia de marketing'
    UNION ALL SELECT 'Comunicacao e marketing', 'Social media'
    UNION ALL SELECT 'Comunicacao e marketing', 'Design grafico'
    UNION ALL SELECT 'Comunicacao e marketing', 'Producao de video'
    UNION ALL SELECT 'Comunicacao e marketing', 'Assessoria de imprensa'
    UNION ALL SELECT 'Pets e animais', 'Adestramento de caes'
    UNION ALL SELECT 'Pets e animais', 'Hospedagem para pets'
    UNION ALL SELECT 'Pets e animais', 'Passeio com pets'
    UNION ALL SELECT 'Pets e animais', 'Criador e cuidador de animais'
    UNION ALL SELECT 'Servicos para empresas', 'Recursos humanos'
    UNION ALL SELECT 'Servicos para empresas', 'Consultoria empresarial'
    UNION ALL SELECT 'Servicos para empresas', 'Seguranca patrimonial'
    UNION ALL SELECT 'Servicos para empresas', 'Terceirizacao de servicos'
    UNION ALL SELECT 'Servicos para empresas', 'Arquitetura corporativa'
) AS tipos ON tipos.categoria = categorias.nome_categoria;

-- Tipos adicionais para servicos que trabalham com horario marcado.
INSERT IGNORE INTO tipos_negocio (id_categoria, nome_tipo)
SELECT categorias.id, tipos.nome_tipo
FROM categorias_negocio AS categorias
JOIN (
    SELECT 'Beleza e estetica' AS categoria, 'Estudio de tatuagem' AS nome_tipo
    UNION ALL SELECT 'Beleza e estetica', 'Piercing'
    UNION ALL SELECT 'Beleza e estetica', 'Micropigmentacao'
    UNION ALL SELECT 'Beleza e estetica', 'Brow designer'
    UNION ALL SELECT 'Beleza e estetica', 'Lash designer'
    UNION ALL SELECT 'Beleza e estetica', 'Nail designer'
    UNION ALL SELECT 'Beleza e estetica', 'Cabeleireiro'
    UNION ALL SELECT 'Beleza e estetica', 'Barbearia infantil'
    UNION ALL SELECT 'Saude', 'Podologia'
    UNION ALL SELECT 'Saude', 'Acupuntura'
    UNION ALL SELECT 'Saude', 'Quiropraxia'
    UNION ALL SELECT 'Saude', 'Terapia ocupacional'
    UNION ALL SELECT 'Saude', 'Fonoaudiologia'
    UNION ALL SELECT 'Saude', 'Clinica de exames'
    UNION ALL SELECT 'Fitness e bem-estar', 'Crossfit'
    UNION ALL SELECT 'Fitness e bem-estar', 'Natacao'
    UNION ALL SELECT 'Fitness e bem-estar', 'Pilates'
    UNION ALL SELECT 'Fitness e bem-estar', 'Boxe e artes marciais'
    UNION ALL SELECT 'Fitness e bem-estar', 'Danca e ritmos'
    UNION ALL SELECT 'Alimentacao', 'Bar e pub'
    UNION ALL SELECT 'Alimentacao', 'Pizzaria'
    UNION ALL SELECT 'Alimentacao', 'Hamburgueria'
    UNION ALL SELECT 'Alimentacao', 'Marmitas e delivery'
    UNION ALL SELECT 'Alimentacao', 'Doces e bolos personalizados'
    UNION ALL SELECT 'Animais', 'Hotel para animais'
    UNION ALL SELECT 'Animais', 'Veterinario a domicilio'
    UNION ALL SELECT 'Animais', 'Fisioterapia animal'
    UNION ALL SELECT 'Educacao', 'Escola de idiomas'
    UNION ALL SELECT 'Educacao', 'Reforco escolar'
    UNION ALL SELECT 'Educacao', 'Preparacao para concursos'
    UNION ALL SELECT 'Educacao', 'Aulas de musica'
    UNION ALL SELECT 'Educacao', 'Aulas de informatica'
    UNION ALL SELECT 'Casa e manutencao', 'Pintor'
    UNION ALL SELECT 'Casa e manutencao', 'Marceneiro'
    UNION ALL SELECT 'Casa e manutencao', 'Pedreiro'
    UNION ALL SELECT 'Casa e manutencao', 'Ar condicionado'
    UNION ALL SELECT 'Casa e manutencao', 'Jardinagem'
    UNION ALL SELECT 'Casa e manutencao', 'Montagem de moveis'
    UNION ALL SELECT 'Servicos profissionais', 'Videomaker'
    UNION ALL SELECT 'Servicos profissionais', 'Traducao e interprete'
    UNION ALL SELECT 'Servicos profissionais', 'Consultoria financeira'
    UNION ALL SELECT 'Servicos profissionais', 'Recrutamento profissional'
    UNION ALL SELECT 'Moda', 'Personal stylist'
    UNION ALL SELECT 'Moda', 'Consultoria de imagem'
    UNION ALL SELECT 'Moda', 'Locacao de vestidos'
    UNION ALL SELECT 'Eventos', 'Maquiagem para eventos'
    UNION ALL SELECT 'Eventos', 'Cabelo para eventos'
    UNION ALL SELECT 'Eventos', 'Aluguel de trajes'
    UNION ALL SELECT 'Tecnologia', 'Conserto de videogames'
    UNION ALL SELECT 'Tecnologia', 'Instalacao de cameras'
    UNION ALL SELECT 'Tecnologia', 'Automacao residencial'
    UNION ALL SELECT 'Artes e cultura', 'Estudio de gravacao'
    UNION ALL SELECT 'Artes e cultura', 'Aulas de pintura'
    UNION ALL SELECT 'Artes e cultura', 'Aulas de desenho'
    UNION ALL SELECT 'Artes e cultura', 'Piercing artistico'
) AS tipos ON tipos.categoria = categorias.nome_categoria;
