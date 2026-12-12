BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- RF20 e RNF14: toda ação administrativa fica registrada com administrador, ação, alvo, motivo e data.
-- Senha, código de telefone e CPF nunca entram neste registro.
CREATE TABLE IF NOT EXISTS eventos_administrativos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    administrador_id bigint NOT NULL REFERENCES usuarios (id),
    acao varchar(30) NOT NULL CHECK (acao IN (
        'bloquear_conta', 'desbloquear_conta', 'remover_postagem', 'remover_comentario'
    )),
    alvo_tipo varchar(20) NOT NULL CHECK (alvo_tipo IN ('usuario', 'postagem', 'comentario')),
    alvo_id bigint NOT NULL,
    motivo text NOT NULL CHECK (motivo ~ '\S' AND char_length(motivo) <= 500),
    criado_em timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_eventos_alvo ON eventos_administrativos (alvo_tipo, alvo_id, criado_em DESC);
CREATE INDEX IF NOT EXISTS idx_eventos_data ON eventos_administrativos (criado_em DESC);

COMMIT;
