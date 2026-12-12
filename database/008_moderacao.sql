BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- RF18: a remoção pela moderação ganha uma situação própria ('removida'),
-- separada da exclusão feita pelo autor ('excluida'). As duas tiram a postagem do ar.
DO $$
DECLARE
    restricao record;
BEGIN
    FOR restricao IN
        SELECT conname FROM pg_constraint
        WHERE conrelid = 'postagens'::regclass AND contype = 'c'
          AND pg_get_constraintdef(oid) LIKE '%''rascunho''%'
    LOOP
        EXECUTE format('ALTER TABLE postagens DROP CONSTRAINT %I', restricao.conname);
    END LOOP;
END $$;

ALTER TABLE postagens ADD CONSTRAINT postagens_status_check
    CHECK (status IN ('rascunho', 'publicada', 'excluida', 'removida'));

ALTER TABLE postagens DROP CONSTRAINT IF EXISTS ck_postagens_excluida_em;
ALTER TABLE postagens ADD CONSTRAINT ck_postagens_excluida_em
    CHECK ((status IN ('excluida', 'removida')) = (excluida_em IS NOT NULL));

COMMIT;
