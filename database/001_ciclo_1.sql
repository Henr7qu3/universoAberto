BEGIN;
SET LOCAL client_encoding = 'UTF8';

CREATE TABLE IF NOT EXISTS usuarios (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome varchar(100) NOT NULL,
    apelido varchar(30) NOT NULL,
    email varchar(255) NOT NULL,
    senha_hash varchar(255) NOT NULL,
    papel varchar(10) NOT NULL DEFAULT 'usuario' CHECK (papel IN ('usuario', 'admin')),
    situacao varchar(10) NOT NULL DEFAULT 'ativa' CHECK (situacao IN ('ativa', 'bloqueada', 'excluida')),
    telefone varchar(20),
    tentativas_login smallint NOT NULL DEFAULT 0,
    login_bloqueado_ate timestamptz,
    criado_em timestamptz NOT NULL DEFAULT now()
);

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS apelido varchar(30),
    ADD COLUMN IF NOT EXISTS papel varchar(10) NOT NULL DEFAULT 'usuario',
    ADD COLUMN IF NOT EXISTS situacao varchar(10) NOT NULL DEFAULT 'ativa',
    ADD COLUMN IF NOT EXISTS telefone varchar(20),
    ADD COLUMN IF NOT EXISTS tentativas_login smallint NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS login_bloqueado_ate timestamptz;

UPDATE usuarios SET apelido = left(nome, 30) WHERE apelido IS NULL;
ALTER TABLE usuarios ALTER COLUMN apelido SET NOT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS uq_usuarios_email_ciclo1 ON usuarios (lower(email));

CREATE TABLE IF NOT EXISTS temas (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome varchar(50) NOT NULL UNIQUE,
    slug varchar(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS postagens (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    autor_id bigint NOT NULL REFERENCES usuarios (id),
    tema_id integer REFERENCES temas (id),
    titulo varchar(200),
    conteudo text,
    status varchar(10) NOT NULL DEFAULT 'rascunho' CHECK (status IN ('rascunho', 'publicada', 'excluida')),
    criada_em timestamptz NOT NULL DEFAULT now(),
    atualizada_em timestamptz NOT NULL DEFAULT now(),
    publicada_em timestamptz,
    CHECK (status <> 'publicada' OR (
        titulo IS NOT NULL AND btrim(titulo) <> '' AND conteudo IS NOT NULL
        AND btrim(conteudo) <> '' AND tema_id IS NOT NULL AND publicada_em IS NOT NULL
    ))
);

ALTER TABLE postagens
    ADD COLUMN IF NOT EXISTS chave_rascunho varchar(32),
    ADD COLUMN IF NOT EXISTS versao integer NOT NULL DEFAULT 1;

CREATE UNIQUE INDEX IF NOT EXISTS uq_postagens_chave_rascunho ON postagens (chave_rascunho);
CREATE INDEX IF NOT EXISTS idx_postagens_publicadas ON postagens (publicada_em DESC) WHERE status = 'publicada';
CREATE INDEX IF NOT EXISTS idx_postagens_autor ON postagens (autor_id, status);

INSERT INTO temas (nome, slug) VALUES
    ('Ciência', 'ciencia'),
    ('Cotidiano', 'cotidiano'),
    ('Cultura', 'cultura'),
    ('Estudos', 'estudos'),
    ('Tecnologia', 'tecnologia'),
    ('Variedades', 'variedades')
ON CONFLICT DO NOTHING;

COMMIT;

