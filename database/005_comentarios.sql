BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- RF07 e RF21: cada comentário pertence a uma postagem e a um autor.
-- 'excluido' indica exclusão pelo autor; 'removido' fica reservado à moderação (RF18).
CREATE TABLE IF NOT EXISTS comentarios (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    postagem_id bigint NOT NULL REFERENCES postagens (id),
    autor_id bigint NOT NULL REFERENCES usuarios (id),
    conteudo text NOT NULL CHECK (conteudo ~ '\S' AND char_length(conteudo) <= 2000),
    status varchar(10) NOT NULL DEFAULT 'disponivel' CHECK (status IN ('disponivel', 'excluido', 'removido')),
    criado_em timestamptz NOT NULL DEFAULT now(),
    atualizado_em timestamptz NOT NULL DEFAULT now(),
    excluido_em timestamptz,
    CHECK ((status = 'disponivel') = (excluido_em IS NULL))
);

CREATE INDEX IF NOT EXISTS idx_comentarios_postagem
    ON comentarios (postagem_id, criado_em) WHERE status = 'disponivel';
CREATE INDEX IF NOT EXISTS idx_comentarios_autor ON comentarios (autor_id);

COMMIT;
