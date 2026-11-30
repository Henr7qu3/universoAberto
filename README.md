# Universo Aberto

Blog colaborativo de Henrique Santos Alves para a disciplina ECOT11A, Laboratório de Engenharia de Software I da UNIFEI.

O ciclo 1 permite ler publicações sem conta e, com uma conta ativa, informar um telefone, criar rascunhos privados e publicar com um tema. Informar o número libera o editor na hora. O fluxo dispensa SMS e código de confirmação.

## Como executar

Você precisa de PHP CLI 8.2 ou superior com as extensões `pdo_pgsql` e `mbstring` e de um servidor PostgreSQL com os comandos `psql` e `createdb` disponíveis no terminal. Execute os comandos dentro da pasta do projeto, com o PostgreSQL iniciado.

Se os comandos do PostgreSQL estiverem fora do `PATH`, acrescente a pasta `bin` da instalação ao terminal. Por exemplo, para a instalação padrão do PostgreSQL 19 no Windows, execute `$env:Path += ';C:\Program Files\PostgreSQL\19\bin'`.

1. Crie o banco local e aplique o esquema. Se o banco `universo_aberto` já existir, comece no segundo comando. O script inclui os temas iniciais.

   ```powershell
   createdb -h localhost -U postgres universo_aberto
   psql -h localhost -U postgres -d universo_aberto -v ON_ERROR_STOP=1 -f database/001_ciclo_1.sql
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
3. Digite um título ou parte do texto. Aguarde **Rascunho salvo.** e reabra o rascunho em **Meu perfil**.
4. Preencha título e conteúdo, selecione um tema e publique. Em uma janela anônima, abra a página inicial e confira a postagem com o apelido do autor, o tema e a data.

## Organização do projeto

- As páginas PHP na raiz atendem as rotas de início, leitura, cadastro, login, perfil, telefone e editor.
- `includes/` reúne cabeçalho, rodapé, card de postagem, conexão com o PostgreSQL e funções de autenticação e publicação.
- `css/style.css` concentra os estilos. As classes `.navbar`, `.logo`, `.menu`, `.container`, `.linha` e `.rodape` seguem a organização da referência de frontend.
- `js/editor.js` envia alterações pendentes ao servidor a cada 10 segundos. O botão **Salvar rascunho** também funciona com JavaScript desativado.

