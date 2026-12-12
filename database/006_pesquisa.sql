BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- RF10: a pesquisa ignora maiúsculas e acentos ("ciencia" encontra "Ciência").
CREATE OR REPLACE FUNCTION sem_acento(texto text) RETURNS text
LANGUAGE sql IMMUTABLE STRICT PARALLEL SAFE
AS $$
    SELECT translate(lower(texto),
        'áàâãäåéèêëíìîïóòôõöúùûüçñý',
        'aaaaaaeeeeiiiiooooouuuucny')
$$;

COMMIT;
