SET NAMES utf8mb4;

DROP DATABASE IF EXISTS petmatch;
CREATE DATABASE petmatch
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE petmatch;

CREATE TABLE tipo_moradia (
  id_moradia  TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  descricao   VARCHAR(40)      NOT NULL,
  CONSTRAINT pk_tipo_moradia PRIMARY KEY (id_moradia),
  CONSTRAINT uq_tipo_moradia_desc UNIQUE (descricao)
) ENGINE=InnoDB;

CREATE TABLE traco (
  id_traco   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  descricao  VARCHAR(60)       NOT NULL,
  CONSTRAINT pk_traco PRIMARY KEY (id_traco),
  CONSTRAINT uq_traco_desc UNIQUE (descricao)
) ENGINE=InnoDB;

CREATE TABLE feira_adocao (
  id_feira     SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  dia_semana   VARCHAR(20)       NOT NULL,
  hora_inicio  TIME              NOT NULL,
  hora_fim     TIME              NOT NULL,
  local        VARCHAR(80)       NOT NULL,
  CONSTRAINT pk_feira PRIMARY KEY (id_feira),
  CONSTRAINT ck_feira_horario CHECK (hora_fim > hora_inicio)
) ENGINE=InnoDB;

CREATE TABLE vacina (
  id_vacina      SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome           VARCHAR(40)       NOT NULL,
  indicada_para  VARCHAR(20)       NOT NULL,
  valor          DECIMAL(8,2)      NOT NULL,
  CONSTRAINT pk_vacina PRIMARY KEY (id_vacina),
  CONSTRAINT uq_vacina_nome UNIQUE (nome),
  CONSTRAINT ck_vacina_valor CHECK (valor >= 0)
) ENGINE=InnoDB;

CREATE TABLE pet (
  id_pet       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug         VARCHAR(30)  NOT NULL,
  nome         VARCHAR(40)  NOT NULL,
  especie      ENUM('cao','gato')                    NOT NULL,
  sexo         ENUM('M','F')                         NOT NULL,
  idade_anos   TINYINT UNSIGNED                      NOT NULL,
  porte        ENUM('pequeno','medio','grande')      NOT NULL,
  resumo       VARCHAR(160) NOT NULL,
  historia     TEXT         NOT NULL,
  foto         VARCHAR(80)  NULL,
  foto_alt     VARCHAR(160) NULL,
  foto_pos     VARCHAR(30)  NULL,
  vacinado     BOOLEAN      NOT NULL DEFAULT TRUE,
  castrado     BOOLEAN      NOT NULL DEFAULT TRUE,
  status       ENUM('disponivel','em_processo','adotado') NOT NULL DEFAULT 'disponivel',
  criado_em    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_pet PRIMARY KEY (id_pet),
  CONSTRAINT uq_pet_slug UNIQUE (slug),
  CONSTRAINT ck_pet_idade CHECK (idade_anos <= 30),
  INDEX idx_pet_status (status),
  INDEX idx_pet_especie_porte (especie, porte)
) ENGINE=InnoDB;

CREATE TABLE pet_traco (
  id_pet    INT UNSIGNED      NOT NULL,
  id_traco  SMALLINT UNSIGNED NOT NULL,
  CONSTRAINT pk_pet_traco PRIMARY KEY (id_pet, id_traco),
  CONSTRAINT fk_pt_pet   FOREIGN KEY (id_pet)   REFERENCES pet(id_pet)     ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pt_traco FOREIGN KEY (id_traco) REFERENCES traco(id_traco) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE adotante (
  id_adotante      INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  nome             VARCHAR(120)     NOT NULL,
  email            VARCHAR(120)     NOT NULL,
  cpf              CHAR(11)         NOT NULL,
  data_nascimento  DATE             NOT NULL,
  telefone         VARCHAR(11)      NULL,
  cidade           VARCHAR(80)      NOT NULL,
  id_moradia       TINYINT UNSIGNED NOT NULL,
  ja_teve_pets     BOOLEAN          NOT NULL,
  aceita_contato   BOOLEAN          NOT NULL,
  criado_em        TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_adotante PRIMARY KEY (id_adotante),
  CONSTRAINT uq_adotante_cpf   UNIQUE (cpf),
  CONSTRAINT uq_adotante_email UNIQUE (email),
  CONSTRAINT fk_adotante_moradia FOREIGN KEY (id_moradia)
      REFERENCES tipo_moradia(id_moradia) ON UPDATE CASCADE,
  CONSTRAINT ck_adotante_cpf CHECK (cpf REGEXP '^[0-9]{11}$')
) ENGINE=InnoDB;

CREATE TABLE solicitacao_adocao (
  id_solicitacao    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_adotante       INT UNSIGNED NOT NULL,
  id_pet            INT UNSIGNED NULL,
  motivo            TEXT         NULL,
  status            ENUM('pendente','em_analise','aprovada','recusada') NOT NULL DEFAULT 'pendente',
  data_solicitacao  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  data_atualizacao  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT pk_solicitacao PRIMARY KEY (id_solicitacao),
  CONSTRAINT fk_sol_adotante FOREIGN KEY (id_adotante) REFERENCES adotante(id_adotante)
      ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_sol_pet FOREIGN KEY (id_pet) REFERENCES pet(id_pet)
      ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT uq_sol_adotante_pet UNIQUE (id_adotante, id_pet),
  INDEX idx_sol_status (status),
  INDEX idx_sol_data (data_solicitacao)
) ENGINE=InnoDB;

CREATE VIEW vw_solicitacoes AS
SELECT s.id_solicitacao,
       s.data_solicitacao,
       s.status,
       s.motivo,
       a.id_adotante,
       a.nome   AS adotante,
       a.email,
       a.cpf,
       a.telefone,
       a.cidade,
       m.descricao AS moradia,
       a.ja_teve_pets,
       p.id_pet,
       p.nome   AS pet
  FROM solicitacao_adocao s
  JOIN adotante a       ON a.id_adotante = s.id_adotante
  JOIN tipo_moradia m   ON m.id_moradia  = a.id_moradia
  LEFT JOIN pet p       ON p.id_pet      = s.id_pet;

INSERT INTO tipo_moradia (descricao) VALUES
  ('Casa com quintal'),
  ('Casa sem quintal'),
  ('Apartamento');

INSERT INTO feira_adocao (dia_semana, hora_inicio, hora_fim, local) VALUES
  ('Sábado',        '09:00', '13:00', 'Praça central'),
  ('Domingo',       '10:00', '15:00', 'Parque municipal'),
  ('Quarta-feira',  '16:00', '19:00', 'Sede da ONG');

INSERT INTO vacina (nome, indicada_para, valor) VALUES
  ('V10',         'Cães',         90.00),
  ('Antirrábica', 'Cães e gatos', 40.00),
  ('V4',          'Gatos',        85.00);

INSERT INTO traco (descricao) VALUES
  ('Brincalhão'),
  ('Ótimo com crianças'),
  ('Vacinado'),
  ('Castrado'),
  ('Carinhosa'),
  ('Tranquila'),
  ('Ideal para apartamento'),
  ('Vacinada'),
  ('Calmo'),
  ('Companheiro'),
  ('Bom para quem mora sozinho'),
  ('Independente'),
  ('Curiosa'),
  ('Convive bem com outros gatos'),
  ('Dócil'),
  ('Energético'),
  ('Precisa de espaço'),
  ('Dengoso'),
  ('Sociável'),
  ('Ronrona alto');

INSERT INTO pet (slug, nome, especie, sexo, idade_anos, porte, resumo, historia, foto, foto_alt, foto_pos, vacinado, castrado, status) VALUES
('thor','Thor','cao','M',2,'medio',
 'Brincalhão e ótimo com crianças. Já é vacinado e castrado.',
 'Thor foi encontrado vagando perto da rodoviária, magro e assustado, mas abanando o rabo para todo mundo. Em poucas semanas ganhou peso, aprendeu a dar a pata e virou o queridinho dos voluntários. Adora correr atrás de bolinha e dorme de barriga para cima.',
 'assets/img/thor.jpg','Foto do Thor, cão de porte médio deitado ao ar livre','center 40%',1,1,'disponivel'),
('mel','Mel','gato','F',1,'pequeno',
 'Carinhosa e tranquila, perfeita para apartamento.',
 'Mel nasceu numa ninhada resgatada de um terreno baldio e foi alimentada de mamadeira pelos voluntários. Cresceu mansa, acostumada com colo e com o barulho da ONG. Dorme onde tiver sol e ronrona assim que alguém senta ao lado.',
 'assets/img/mel.jpg','Foto da Mel, gata deitada de barriga para cima',NULL,1,1,'disponivel'),
('bidu','Bidu','cao','M',5,'pequeno',
 'Calmo e companheiro, adora passeios curtos.',
 'Bidu viveu quatro anos com um senhor que precisou se mudar e não pôde levá-lo. Chegou à ONG com o cobertor favorito e muita saudade. Hoje é o mais calmo do canil: gosta de passeios curtos no fim da tarde e de companhia no sofá.',
 'assets/img/bidu.jpg','Foto do Bidu, cão pequeno usando um moletom azul','center 30%',1,1,'disponivel'),
('luna','Luna','gato','F',3,'pequeno',
 'Independente e curiosa. Convive bem com outros gatos.',
 'Luna apareceu na porta da sede num dia de chuva e decidiu que ficaria por ali. É curiosa, vive explorando as prateleiras mais altas e se dá bem com os outros gatos da casa. Gosta de carinho, mas na hora que ela escolhe.',
 'assets/img/luna.jpg','Foto da Luna, gata clara de olhos azuis olhando para cima',NULL,1,1,'disponivel'),
('rex','Rex','cao','M',4,'grande',
 'Grandão e dócil. Precisa de espaço para correr.',
 'Rex foi resgatado de uma obra abandonada, onde passou meses cuidando sozinho do terreno. É grande e forte, mas dócil como um filhote. Precisa de espaço para gastar energia e de uma família com paciência para os passeios longos.',
 'assets/img/rex.jpg','Foto do Rex, cão cinza de porte grande',NULL,1,1,'disponivel'),
('tom','Tom','gato','M',3,'medio',
 'Dengoso e sociável, ronrona alto assim que ganha colo.',
 'Tom é um gato preto que esperou mais que os outros por uma família, só por causa de superstições bobas. Quem convive com ele descobre um gato dengoso, que segue a gente pela casa e ronrona alto assim que ganha colo.',
 'assets/img/tom.jpg','Foto do Tom, gato preto e branco de olhos amarelos',NULL,1,1,'disponivel'),
('pipoca','Pipoca','cao','F',2,'pequeno',
 'Pequena, esperta e cheia de energia.',
 'Pipoca chegou com a ninhada de uma cadela resgatada e foi adotada ainda filhote.',
 NULL,NULL,NULL,1,1,'adotado'),
('bob','Bob','gato','M',6,'medio',
 'Gato sossegado que adora uma janela.',
 'Bob foi entregue por uma família que se mudou para o exterior. Ficou pouco tempo na ONG.',
 NULL,NULL,NULL,1,1,'adotado');

INSERT INTO pet_traco (id_pet, id_traco) VALUES
  (1,1),(1,2),(1,3),(1,4),
  (2,5),(2,6),(2,7),(2,8),
  (3,9),(3,10),(3,11),(3,4),
  (4,12),(4,13),(4,14),(4,8),
  (5,15),(5,16),(5,17),(5,3),
  (6,18),(6,19),(6,20),(6,4);

INSERT INTO adotante (nome, email, cpf, data_nascimento, telefone, cidade, id_moradia, ja_teve_pets, aceita_contato) VALUES
 ('Mariana Souza Lima',   'mariana.lima@exemplo.com',   '52601815906', '1994-03-12', '32991234567', 'Juiz de Fora',      1, 1, 1),
 ('Carlos Eduardo Pires', 'carlos.pires@exemplo.com',   '08301661305', '1988-11-30', '32988776655', 'Juiz de Fora',      3, 0, 1),
 ('Ana Beatriz Rocha',    'ana.rocha@exemplo.com',      '18609139034', '2001-07-08', NULL,          'Matias Barbosa',    3, 1, 1),
 ('João Pedro Alves',     'joao.alves@exemplo.com',     '99603082430', '1979-01-25', '3233221100',  'Santos Dumont',     2, 1, 1),
 ('Fernanda Costa',       'fernanda.costa@exemplo.com', '62819482112', '1996-09-17', '32999887766', 'Juiz de Fora',      1, 0, 1);

INSERT INTO solicitacao_adocao (id_adotante, id_pet, motivo, status, data_solicitacao) VALUES
 (1, 1, 'Tenho quintal e já criei cães de porte médio. Quero um companheiro para caminhadas.', 'em_analise', '2026-10-20 14:10:00'),
 (2, 2, 'Moro em apartamento e procuro uma gata tranquila para fazer companhia.',               'pendente',   '2026-10-27 09:45:00'),
 (3, 4, 'Sempre quis adotar uma gata independente.',                                            'pendente',   '2026-11-03 18:20:00'),
 (4, 5, 'Tenho espaço de sobra e tempo para passeios longos.',                                  'recusada',   '2026-11-05 11:00:00'),
 (5, NULL, 'Ainda não sei qual pet combina mais comigo, aceito sugestões da ONG.',              'pendente',   '2026-11-12 16:30:00'),
 (1, 7, 'Adoção concluída em setembro.',                                                        'aprovada',   '2026-09-14 10:00:00'),
 (4, 8, 'Adoção concluída em agosto.',                                                          'aprovada',   '2026-08-22 15:30:00');
