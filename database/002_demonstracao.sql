BEGIN;
SET LOCAL client_encoding = 'UTF8';

-- Contas fictícias apenas para atribuir autoria aos artigos de demonstração.
INSERT INTO usuarios (nome, apelido, email, senha_hash) VALUES
    ('Lia Martins', 'Lia Martins', 'lia.demo@example.test', '!'),
    ('Rafael Nunes', 'Rafael Nunes', 'rafael.demo@example.test', '!'),
    ('Marina Lopes', 'Marina Lopes', 'marina.demo@example.test', '!'),
    ('Caio Reis', 'Caio Reis', 'caio.demo@example.test', '!')
ON CONFLICT DO NOTHING;

INSERT INTO postagens (autor_id, tema_id, titulo, conteudo, status, publicada_em)
SELECT u.id, t.id, p.titulo, p.conteudo, 'publicada', now() - p.idade
FROM (VALUES
    ('lia.demo@example.test', 'cotidiano', 'O tempo das coisas lentas',
     E'No fim da tarde a luz entra de lado e alcança a mesa. É quando costumo preparar um café, abrir um livro e deixar o telefone em outro cômodo. Leio até a luz mudar de lugar.\n\nDemorei um tempo para perceber que não precisava terminar o capítulo. A leitura passou a caber em quinze minutos, ou em duas páginas. Já era suficiente para notar uma frase que eu teria deixado passar num dia mais apressado.\n\nTer um hábito pequeno é um jeito de decidir onde a atenção pousa. Pode ser caminhar pela mesma rua e procurar uma árvore que ainda não se conhece. Pode ser fazer café enquanto a casa ainda está quieta.',
     interval '1 hour'),
    ('rafael.demo@example.test', 'estudos', 'Um caderno para ideias inacabadas',
     E'Na última página do meu caderno há uma lista de perguntas sem resposta. Algumas nasceram em aula. Outras vieram quando eu tentei explicar o assunto para alguém.\n\nToda sexta-feira escolho uma pergunta da lista. Volto às anotações, abro um livro ou converso com um colega. Às vezes encontro uma resposta. Outras vezes saio com uma pergunta mais precisa.',
     interval '1 day'),
    ('marina.demo@example.test', 'cultura', 'O que a cidade conta quando a gente anda',
     E'No caminho que faço a pé até a feira, uma antiga padaria mantém o letreiro de quando abriu. Perguntei a quem mora ali há mais tempo e descobri que a loja já foi ponto de encontro depois do cinema.\n\nPassei a reparar nos nomes e nas datas gravados nas fachadas. Caminhar com atenção revelou um bairro cheio de histórias que eu conhecia apenas como atalhos.',
     interval '2 days'),
    ('caio.demo@example.test', 'tecnologia', 'A atenção em modo avião',
     E'Durante uma semana anotei quando uma notificação interrompia minha leitura. O som durava um segundo, mas retomar o raciocínio levava bem mais tempo.\n\nAgora deixo um intervalo curto sem alertas no início da manhã. É o período em que reviso o que escrevi na véspera. Quando volto às mensagens, já tenho algo pronto para compartilhar.',
     interval '3 days')
) AS p(email, tema, titulo, conteudo, idade)
JOIN usuarios u ON u.email = p.email
JOIN temas t ON t.slug = p.tema
WHERE NOT EXISTS (
    SELECT 1 FROM postagens existente WHERE existente.autor_id = u.id AND existente.titulo = p.titulo
);

COMMIT;

