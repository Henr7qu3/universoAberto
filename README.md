# Universo Aberto

Blog de Henrique Santos Alves para a disciplina ECOT11A, Laboratório de Engenharia de Software I da UNIFEI.

O ciclo 1 permite ler publicações sem conta e, com uma conta ativa, confirmar um telefone por código, criar rascunhos privados e publicar com um tema. O ciclo 2 está concluído: o autor já pode editar e excluir as próprias publicações (RF05 e RF06), quem tem conta pode comentar e gerenciar os próprios comentários (RF07 e RF21), qualquer visitante pode pesquisar publicações e filtrá-las por tema (RF10 e RF11), e o administrador consulta, bloqueia e desbloqueia contas e remove postagens e comentários de qualquer autor, com cada ação registrada (RF17, RF18 e RF20).

A confirmação do telefone (RF12) segue as regras do documento de software: o código tem 6 dígitos, vale por 10 minutos e aceita até 5 tentativas. Um reenvio invalida o código anterior e a troca de número desfaz a confirmação. A entrega do código passa pela interface `EnviadorMensagem`. Como o projeto não usa um provedor de SMS, o adaptador `EnviadorSimulado` exibe o código na própria tela, em um quadro identificado como **Simulação de SMS**. Para usar um provedor real, basta implementar a mesma interface e trocar o retorno de `enviadorMensagens()` em `includes/mensagens.php`.

## Como executar

Você precisa de PHP CLI 8.2 ou superior com as extensões `pdo_pgsql` e `mbstring` e de um servidor PostgreSQL com os comandos `psql` e `createdb` disponíveis no terminal. Execute os comandos dentro da pasta do projeto, com o PostgreSQL iniciado.

Se os comandos do PostgreSQL estiverem fora do `PATH`, acrescente a pasta `bin` da instalação ao terminal. Por exemplo, para a instalação padrão do PostgreSQL 19 no Windows, execute `$env:Path += ';C:\Program Files\PostgreSQL\19\bin'`.

1. Crie o banco local e aplique os scripts do esquema, em ordem. Se o banco `universo_aberto` já existir, pule o `createdb`. Os scripts podem ser reaplicados sem perder dados; um banco já existente só precisa dos scripts que ainda não recebeu.

   ```powershell
   createdb -h localhost -U postgres universo_aberto
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/001_ciclo_1.sql
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/003_verificacao_telefone.sql
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/004_edicao_exclusao.sql
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/005_comentarios.sql
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/006_pesquisa.sql
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/007_administracao.sql
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/008_moderacao.sql
   ```

2. Se quiser começar com quatro artigos fictícios, carregue os dados de demonstração.

   ```powershell
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/002_demonstracao.sql
   ```

3. No PowerShell 7, informe a senha do seu usuário PostgreSQL e inicie o servidor de desenvolvimento.

   ```powershell
   $env:PGPASSWORD = Read-Host -MaskInput 'Senha do PostgreSQL'
   php -S 127.0.0.1:8000
   ```

   Abra [Universo Aberto no navegador](http://127.0.0.1:8000). Se a sua configuração usa outro endereço, porta, banco ou usuário, ajuste `PGHOST`, `PGPORT`, `PGDATABASE` e `PGUSER` e adapte os comandos acima. Os valores padrão são `localhost`, `5432`, `universo_aberto` e `postgres`.

## Demonstração do ciclo 1

1. Abra a página inicial como visitante e leia um dos artigos de exemplo, se os tiver carregado.
2. Crie uma conta e entre com e-mail e senha. Selecione **Escrever** e informe um telefone fictício da sua escolha.
3. Copie o código mostrado no quadro **Simulação de SMS** e confirme. Para ver as regras em ação, digite um código errado, use **Reenviar código** ou espere 10 minutos.
4. Digite um título ou parte do texto. Aguarde **Rascunho salvo.** e reabra o rascunho em **Meu perfil**, onde também aparece a situação do telefone.
5. Preencha título e conteúdo, selecione um tema e publique. Em uma janela anônima, abra a página inicial e confira a postagem com o apelido do autor, o tema e a data.

## Demonstração do ciclo 2

1. Abra uma publicação sua. Os botões **Editar** e **Excluir** aparecem só para o autor; também estão na lista **Minhas publicações** do perfil.
2. Em **Editar**, altere o texto e selecione **Cancelar**: a postagem continua igual. Edite de novo e selecione **Salvar alterações** para substituir a versão pública. Um título vazio é recusado e a versão anterior continua no ar.
3. Em **Excluir**, selecione **Cancelar** e confira que nada mudou. Exclua de novo e confirme: a postagem some da página inicial e o endereço dela passa a mostrar *Postagem não encontrada*.
4. Entre com outra conta e tente abrir `editar.php?id=` ou `excluir.php?id=` com o número de uma postagem que não é sua. O acesso é negado.
5. Como visitante, abra uma postagem: os comentários aparecem abaixo do texto, com um convite para entrar na conta. Já com a conta aberta, tente enviar um comentário vazio (é recusado) e depois um válido.
6. No seu comentário, use **Editar** e **Excluir**. A exclusão pede confirmação, e **Cancelar** mantém o comentário. Com outra conta, os links não aparecem e `editar-comentario.php?id=` responde *Comentário não encontrado*.
7. Exclua uma postagem que tenha comentários: eles deixam de ser exibidos junto com ela.
8. Use a busca no topo da página. Com os artigos de exemplo, pesquise `caderno` e depois `ATENCAO`: a busca ignora maiúsculas e acentos. Uma palavra sem correspondência mostra *Nenhuma postagem encontrada*.
9. Na página de pesquisa, escolha um tema na lista ao lado da busca ou em um dos atalhos de tema. Combine `caderno` com **Estudos** (encontra) e com **Cultura** (não encontra). O tema de uma postagem também leva às outras publicações do mesmo tema.

### Administração

O cadastro público nunca cria administradores (RN08). Para dar esse papel a uma conta já cadastrada, rode no terminal, dentro da pasta do projeto:

```bash
php ferramentas/promover-admin.php email@da.conta
```

O comando só funciona pelo terminal; aberto pelo navegador, responde *não encontrado*.

10. Com a conta administradora, o menu mostra **Administração**. Filtre as contas por nome, apelido, e-mail ou situação.
11. Abra uma conta comum e bloqueie-a sem motivo (é recusado) e depois com motivo. Se essa conta estiver aberta em outra janela, ela perde o acesso na próxima página e não consegue entrar de novo.
12. Desbloqueie a conta e confira as duas ações em **Ações recentes** e no histórico da conta, com administrador, motivo e data.
13. Com uma conta comum, abra `admin.php` direto pelo endereço: a resposta é *Acesso negado*.
14. Com a conta administradora, abra uma postagem de outra pessoa. Abaixo do título aparece **Remover (moderação)**, e cada comentário de outra pessoa tem um link **Remover (moderação)**. O administrador não tem como editar o texto de terceiros.
15. Remova um comentário: a remoção pede motivo e confirmação, e **Cancelar** não muda nada. Depois remova a postagem: ela some da página inicial e da pesquisa, junto com os comentários.
16. Confira em **Ações recentes** as remoções, com administrador, conteúdo removido, autor, motivo e data.

## Testes automatizados

Os testes usam PHPUnit, instalado pelo [Composer](https://getcomposer.org).

```powershell
composer install
vendor/bin/phpunit --testsuite unidade
```

Os testes de integração precisam de um banco separado, com os scripts `001` e `003` a `008` aplicados. Indique esse banco em `PGDATABASE_TESTE`. Sem essa variável, eles aparecem como ignorados.

```powershell
createdb -h localhost -U postgres universo_aberto_teste
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/001_ciclo_1.sql
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/003_verificacao_telefone.sql
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/004_edicao_exclusao.sql
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/005_comentarios.sql
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/006_pesquisa.sql
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/007_administracao.sql
psql -h localhost -U postgres -d universo_aberto_teste -v ON_ERROR_STOP=1 -f database/008_moderacao.sql
$env:PGDATABASE_TESTE = 'universo_aberto_teste'
vendor/bin/phpunit
```

- `tests/Unidade` cobre a validação de postagens, de telefone e de identificadores, o formato do código e o escape de HTML.
- `tests/Integracao/AutenticacaoTest.php` cobre o T01: login, bloqueio por 10 minutos após 5 senhas erradas, conta bloqueada e e-mail duplicado.
- `tests/Integracao/VerificacaoTelefoneTest.php` cobre o T02: código certo, errado e expirado, sexta tentativa, reenvio, troca de número e armazenamento do código apenas como hash.
- `tests/Integracao/EdicaoExclusaoTest.php` cobre o T03: listagem só com publicações, edição pelo autor, bloqueio de terceiros, edição desatualizada, falha de gravação que preserva a versão pública e exclusão.
- `tests/Integracao/ComentariosTest.php` cobre a parte de comentários do T04: comentário vazio recusado, vínculo com autor e postagem, edição e exclusão só pelo autor e comentários ocultos quando a postagem é excluída.
- `tests/Integracao/PesquisaTest.php` cobre a parte de pesquisa do T05: busca no título e no conteúdo, sem diferenciar maiúsculas e acentos, todas as palavras obrigatórias, rascunhos e excluídas fora dos resultados, filtro por tema combinado com a palavra e curingas tratados como texto.
- `tests/Integracao/AdministracaoTest.php` cobre a parte de contas do T06: acesso restrito ao papel de administrador, bloqueio com motivo e evento registrado, perda de sessão e de login, desbloqueio, motivo obrigatório, conta comum sem poderes, autobloqueio recusado e administrador bloqueado sem poderes.
- `tests/Integracao/ModeracaoTest.php` cobre a parte de moderação do T06: remoção de postagem e de comentário de terceiros, comentários ocultos com a postagem, evento com autor, administrador, data e motivo, motivo obrigatório, conta comum e administrador bloqueado sem poderes, e administrador sem edição de textos de terceiros.

## Organização do projeto

- As páginas PHP na raiz atendem as rotas de início, leitura, cadastro, login, perfil, telefone, editor de rascunhos, edição (`editar.php`) e exclusão (`excluir.php`) de publicações e edição (`editar-comentario.php`) e exclusão (`excluir-comentario.php`) de comentários. Os comentários são enviados pela própria página da postagem. `buscar.php` faz a pesquisa e o filtro por tema. `admin.php` e `admin-conta.php` formam o painel administrativo, e `moderar-postagem.php` e `moderar-comentario.php` fazem a remoção pela moderação.
- `includes/` reúne cabeçalho, rodapé, card de postagem, conexão com o PostgreSQL e as regras de autenticação, publicação, comentários, pesquisa e verificação de telefone. `includes/mensagens.php` contém o adaptador de envio do código, e `includes/administracao.php`, as regras de bloqueio, de moderação e o registro de eventos.
- `ferramentas/` guarda comandos de terminal, como o que dá o papel de administrador.
- `database/` guarda os scripts SQL versionados do esquema e os dados de demonstração.
- `css/style.css` concentra os estilos. As classes `.navbar`, `.logo`, `.menu`, `.container`, `.linha` e `.rodape` seguem a organização da referência de frontend.
- `js/editor.js` envia alterações pendentes ao servidor a cada 10 segundos. O botão **Salvar rascunho** também funciona com JavaScript desativado.
- `tests/` contém os testes PHPUnit, configurados em `phpunit.xml`.
