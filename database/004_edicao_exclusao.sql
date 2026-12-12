BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- RF06: a exclusão retira a postagem das consultas públicas, mas mantém o registro.
ALTER TABLE postagens
    ADD COLUMN IF NOT EXISTS excluida_em timestamptz;

UPDATE postagens SET excluida_em = atualizada_em WHERE status = 'excluida' AND excluida_em IS NULL;

ALTER TABLE postagens DROP CONSTRAINT IF EXISTS ck_postagens_excluida_em;
ALTER TABLE postagens ADD CONSTRAINT ck_postagens_excluida_em
    CHECK ((status = 'excluida') = (excluida_em IS NOT NULL));

COMMIT;
