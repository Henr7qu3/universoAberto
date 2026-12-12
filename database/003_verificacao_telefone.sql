BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- RF12: o telefone só libera a escrita depois de confirmado por código.
ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS telefone_verificado boolean NOT NULL DEFAULT false;

CREATE TABLE IF NOT EXISTS codigos_telefone (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    usuario_id bigint NOT NULL REFERENCES usuarios (id),
    telefone varchar(20) NOT NULL,
    codigo_hash varchar(255) NOT NULL,
    tentativas smallint NOT NULL DEFAULT 0 CHECK (tentativas >= 0),
    criado_em timestamptz NOT NULL DEFAULT now(),
    expira_em timestamptz NOT NULL,
    usado_em timestamptz,
    invalidado_em timestamptz
);

-- No máximo um código pendente por conta: um novo envio invalida o anterior (RNF05).
CREATE UNIQUE INDEX IF NOT EXISTS uq_codigos_telefone_pendente
    ON codigos_telefone (usuario_id) WHERE usado_em IS NULL AND invalidado_em IS NULL;

COMMIT;
