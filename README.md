# Accuracy API

**API REST responsável pela comunicação, processamento de dados e gerenciamento das funcionalidades da plataforma Accuracy.**

A Accuracy API é o backend responsável por intermediar a comunicação entre o aplicativo Android, o website e os serviços externos utilizados pelo projeto.

Desenvolvida em PHP, a API centraliza as regras de negócio, autenticação, validação de dados, operações financeiras simuladas e integração com serviços de terceiros, evitando a comunicação direta entre as interfaces e o banco de dados.

O projeto faz parte do ecossistema **Accuracy**, desenvolvido como Trabalho de Conclusão de Curso (TCC) do curso técnico, com o objetivo de tornar a educação financeira e o conhecimento sobre investimentos mais acessíveis.

## Sobre o Accuracy

O Accuracy é uma plataforma de educação financeira que permite aos usuários aprender sobre o mercado financeiro, organizar suas finanças e realizar simulações de investimentos utilizando saldo fictício.

A plataforma contempla diferentes modalidades de investimento:

- Ações.
- Fundos de Investimento Imobiliário (FIIs).
- Renda Fixa.
- Criptomoedas.
- Moedas estrangeiras.
- Tesouro Direto.

Além das simulações, oferece ferramentas de gerenciamento de carteiras, definição de metas financeiras, acompanhamento de patrimônio, conteúdos educacionais e notícias relacionadas ao mercado financeiro.

O ecossistema é composto por três aplicações principais:

| Projeto | Responsabilidade | Tecnologias |
|---|---|---|
| Aplicativo Android | Interface mobile | Java, Kotlin e XML |
| Website | Interface web | HTML, CSS e JavaScript |
| Accuracy API | Backend e regras de negócio | PHP e PostgreSQL |

## Funcionalidades da API

A API concentra os principais serviços utilizados pelas interfaces da plataforma.

### Autenticação e gerenciamento de usuários

- Cadastro e autenticação de usuários.
- Login utilizando credenciais.
- Autenticação com Google.
- Gerenciamento de sessões.
- Utilização de JWT (JSON Web Token).
- Renovação e gerenciamento de sessões por Refresh Token.
- Recuperação e redefinição de senha.
- Confirmação de e-mail.
- Gerenciamento de perfil e dados do usuário.

### Gerenciamento de investimentos

- Criação e gerenciamento de carteiras.
- Definição de metas financeiras.
- Gerenciamento de saldo fictício.
- Registro de aportes.
- Registro de compras e vendas.
- Atualização das posições dos investimentos.
- Consulta ao histórico de movimentações.
- Cálculo de patrimônio e rentabilidade.
- Gerenciamento de ativos favoritos.

### Integração com o mercado financeiro

A API integra serviços externos para disponibilizar informações relacionadas ao mercado financeiro.

**brapi**

Utilizada para consultar cotações e informações de ativos financeiros, incluindo dados do mercado de ações.

**Outras modalidades**

A API também possui serviços relacionados a criptomoedas, moedas estrangeiras e informações de investimentos, de acordo com as integrações e fontes disponíveis.

### Educação financeira

- Gerenciamento e disponibilização de cursos.
- Integração com a YouTube Data API.
- Organização de conteúdos educacionais.
- Gerenciamento de atividades e progresso de aprendizagem.

### Notícias e notificações

- Consulta e processamento de notícias financeiras.
- Gerenciamento de notificações.
- Integração com Firebase Cloud Messaging (FCM).
- Envio de notificações push para os usuários.

### Automações

A API possui serviços de automação para executar tarefas periódicas, como atualização de informações dos investimentos e processamento de aportes recorrentes.

As automações podem ser acionadas por meio de rotinas agendadas utilizando GitHub Actions.

## Tecnologias utilizadas

### Backend

| Tecnologia | Utilização |
|---|---|
| PHP 8.3 | Linguagem principal do backend |
| Apache | Servidor HTTP |
| PDO | Comunicação com o banco de dados |
| Composer | Gerenciamento de dependências |
| JWT | Autenticação e autorização |
| PHP Dotenv | Gerenciamento de variáveis de ambiente |
| PHPMailer | Recursos de envio de e-mails |
| Google API Client | Integração com serviços Google |

### Banco de dados e serviços

| Tecnologia/Serviço | Utilização |
|---|---|
| PostgreSQL | Banco de dados relacional |
| Supabase | Hospedagem e serviços de banco de dados |
| brapi | Cotações e informações financeiras |
| Firebase Cloud Messaging | Notificações push |
| YouTube Data API | Conteúdos educacionais |
| Brevo | Serviços de envio de e-mails |

### Infraestrutura e ferramentas

| Tecnologia | Utilização |
|---|---|
| Docker | Containerização da aplicação |
| Docker Hub / Registry | Distribuição de imagens, quando utilizado |
| GitHub Actions | Integração contínua e automações |
| Render | Hospedagem da API |

## Arquitetura do projeto

A API foi desenvolvida seguindo uma organização modular, separando as responsabilidades de cada camada da aplicação.

Essa estrutura facilita a manutenção, a evolução das funcionalidades e a possibilidade de expansão horizontal da infraestrutura.

### Fluxo de comunicação

```text
       APLICATIVO ANDROID
                |
                |
             WEBSITE
                |
                v
         ACCURACY API
                |
        +-------+-------+
        |       |       |
        v       v       v
   CONTROLLERS SERVICES REPOSITORIES
        |       |       |
        +-------+-------+
                |
                v
          POSTGRESQL
           (SUPABASE)

                |
       +--------+---------+
       |        |         |
       v        v         v
     BRAPI   FIREBASE   GOOGLE APIs
```

### Organização dos diretórios

```text
accuracyAppApi/
│
├── config/
│   ├── .env.example
│   ├── cors.php
│   └── email.php
│
├── database/
│   ├── accuracy_db.sql
│   └── conexao.php
│
├── public/
│   └── index.php
│
├── routes/
│   ├── auth.php
│   ├── aportes.php
│   ├── carteira.php
│   ├── brapi.php
│   ├── cursos.php
│   ├── favoritos.php
│   ├── noticias.php
│   ├── notificacoes.php
│   ├── automacao.php
│   ├── saude.php
│   └── ...
│
├── src/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Repositories/
│   └── Services/
│
├── tests/
│   ├── Unit/
│   └── Integracao/
│
├── .github/
│   └── workflows/
│
├── Dockerfile
├── composer.json
├── composer.lock
└── phpunit.xml
```

**Responsabilidade dos principais diretórios:**

- `config/`: configurações gerais, CORS e serviços externos.
- `database/`: conexão e estrutura do banco de dados.
- `public/`: ponto de entrada público da API.
- `routes/`: definição e direcionamento das rotas.
- `src/Controllers/`: recebimento das requisições e controle dos fluxos.
- `src/Middleware/`: autenticação e validações intermediárias.
- `src/Repositories/`: operações de persistência e acesso aos dados.
- `src/Services/`: regras de negócio e integrações.
- `tests/`: testes unitários e de integração.
- `.github/workflows/`: pipelines de integração contínua e automações.

## Docker

O projeto utiliza Docker para padronizar o ambiente de execução da API, permitindo que a aplicação seja executada em um container com suas dependências e configurações de servidor.

O ambiente é construído a partir de um `Dockerfile` baseado na imagem oficial do PHP com Apache.

### Configuração do Dockerfile

A imagem utilizada como base é:

```dockerfile
FROM php:8.3-apache
```

Durante a construção da imagem, são realizadas as seguintes configurações:

1. Instalação das dependências necessárias para a extensão PostgreSQL.
2. Instalação das extensões PHP `pdo` e `pdo_pgsql`.
3. Instalação do Composer 2.
4. Cópia dos arquivos da aplicação para o container.
5. Instalação das dependências PHP utilizando Composer.
6. Habilitação do módulo `mod_rewrite` do Apache.
7. Configuração do diretório `public/` como raiz pública do servidor.
8. Ajuste das permissões dos arquivos para o usuário `www-data`.

A porta 80 é disponibilizada para acesso HTTP.

### Pré-requisitos

Para executar a API utilizando Docker, é necessário possuir:

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) ou Docker Engine.
- Git.
- Credenciais de acesso ao banco PostgreSQL.
- Chaves de acesso aos serviços externos utilizados pela aplicação.

### Executando com Docker

**1. Clonar o repositório**

```bash
git clone https://github.com/Accurancy-tec/accuracyAppApi.git

cd accuracyAppApi
```

**2. Configurar as variáveis de ambiente**

O projeto disponibiliza um arquivo de exemplo em:

```text
config/.env.example
```

Crie um arquivo `.env` na raiz do projeto, utilizando o arquivo de exemplo como referência.

No Windows:

```powershell
Copy-Item config/.env.example .env
```

No Linux:

```bash
cp config/.env.example .env
```

Configure as credenciais necessárias antes de executar a aplicação.

**3. Construir a imagem Docker**

```bash
docker build -t accuracy-api .
```

**4. Executar o container**

```bash
docker run -d \
  --name accuracy-api \
  --env-file .env \
  -p 8080:80 \
  accuracy-api
```

No Windows PowerShell, o comando pode ser executado em uma única linha:

```powershell
docker run -d --name accuracy-api --env-file .env -p 8080:80 accuracy-api
```

**5. Verificar a execução**

A API estará disponível localmente em:

```text
http://localhost:8080
```

Para verificar se a aplicação está funcionando e se consegue acessar o banco de dados, utilize a rota:

```text
http://localhost:8080/saude
```

Uma resposta esperada é semelhante a:

```json
{
  "success": true,
  "php": "8.3.x",
  "pdo_pgsql": true,
  "banco": true
}
```

### Gerenciamento do container

Consultar os containers em execução:

```bash
docker ps
```

Consultar os logs da API:

```bash
docker logs -f accuracy-api
```

Parar o container:

```bash
docker stop accuracy-api
```

Iniciar novamente:

```bash
docker start accuracy-api
```

Remover o container:

```bash
docker rm -f accuracy-api
```

Para reconstruir a imagem após alterações no código:

```bash
docker build -t accuracy-api .
```

Caso o container anterior esteja em execução, remova-o e execute novamente com a imagem atualizada.

> **Observação:** o repositório possui um Dockerfile, mas não possui atualmente um arquivo `docker-compose.yml`. A execução documentada utiliza diretamente os comandos Docker.

## Variáveis de ambiente

A aplicação utiliza variáveis de ambiente para armazenar credenciais, configurações e informações necessárias para a comunicação com serviços externos.

O gerenciamento dessas configurações é realizado com a biblioteca PHP Dotenv.

As principais variáveis são:

| Variável | Finalidade |
|---|---|
| `DB_HOST` | Endereço do servidor PostgreSQL |
| `DB_PORT` | Porta de conexão do banco |
| `DB_NAME` | Nome do banco de dados |
| `DB_USER` | Usuário do banco |
| `DB_PASSWORD` | Senha do banco |
| `SECRET_KEY` | Chave de assinatura dos tokens JWT |
| `SUPABASE_URL` | Endereço do projeto Supabase |
| `SUPABASE_SERVICE_KEY` | Chave de serviço do Supabase |
| `BRAPI_BASE_URL` | Endereço base da API brapi |
| `BRAPI_TOKEN` | Token de autenticação da brapi |
| `GOOGLE_CLIENT_ID_WEB` | Identificador do cliente Google |
| `YOUTUBE_API_KEY` | Chave de acesso à YouTube Data API |
| `FIREBASE_PROJECT_ID` | Identificador do projeto Firebase |
| `FIREBASE_CREDENTIALS_PATH` | Caminho das credenciais Firebase |
| `FIREBASE_SERVICE_ACCOUNT_JSON` | Credenciais Firebase em formato JSON |
| `BREVO_API_KEY` | Chave de acesso ao Brevo |
| `BREVO_REMETENTE` | Endereço de envio de e-mails |
| `CRON_SECRET` | Segredo utilizado para autenticar automações |

Algumas integrações são opcionais dependendo das funcionalidades utilizadas e da configuração do ambiente.

**Segurança:** nunca publique o arquivo `.env`, tokens, chaves privadas ou credenciais de serviços externos no GitHub.

No ambiente Docker, as variáveis são disponibilizadas ao container por meio do parâmetro `--env-file`.

Para utilizar credenciais Firebase armazenadas em arquivo, também é necessário disponibilizar esse arquivo dentro do container e configurar `FIREBASE_CREDENTIALS_PATH` com o caminho correspondente.

## Banco de dados

O Accuracy utiliza PostgreSQL como sistema de gerenciamento de banco de dados, com infraestrutura disponibilizada pelo Supabase.

A conexão é realizada por meio do PDO e da extensão `pdo_pgsql`.

As configurações de conexão são carregadas através das variáveis de ambiente.

O arquivo com a estrutura do banco de dados está disponível em:

```text
database/accuracy_db.sql
```

O banco armazena informações relacionadas aos usuários, carteiras, ativos, aportes, movimentações e demais funcionalidades da plataforma.

## Rotas da API

As rotas são centralizadas no arquivo:

```text
public/index.php
```

O sistema direciona as requisições para os arquivos correspondentes dentro do diretório `routes/`.

Os principais grupos de rotas são:

| Prefixo | Responsabilidade |
|---|---|
| `/saude` | Verificação da aplicação e conexão com o banco |
| `/auth` | Autenticação e gerenciamento de usuários |
| `/aportes` | Operações e histórico de aportes |
| `/carteiras` | Gerenciamento de carteiras |
| `/favoritos` | Ativos favoritos |
| `/brapi` | Integrações com dados financeiros |
| `/vico` | Dados para gráficos de evolução |
| `/automacao` | Execução de tarefas automatizadas |
| `/cursos` | Conteúdos e atividades educacionais |
| `/notificacoes` | Gerenciamento de notificações |
| `/noticias` | Notícias financeiras |
| `/relatorios` | Relatórios e resumos financeiros |

As rotas específicas, parâmetros, métodos HTTP e regras de autenticação estão definidos nos respectivos arquivos dentro de `routes/`.

## Autenticação e segurança

A API utiliza JWT para autenticar as requisições dos usuários.

Após a autenticação, o token é enviado pelas interfaces através do cabeçalho HTTP:

```http
Authorization: Bearer SEU_TOKEN
```

O middleware de autenticação realiza a validação do token e permite identificar o usuário responsável pela requisição.

Também são utilizados Refresh Tokens para o gerenciamento da continuidade das sessões.

Outros mecanismos de segurança incluem:

- Validação das informações recebidas.
- Proteção das credenciais por variáveis de ambiente.
- Controle de origens através de CORS.
- Separação entre as interfaces e o banco de dados.
- Autenticação específica para tarefas automatizadas.
- Controle de acesso às operações dos usuários.

## Integração contínua — GitHub Actions

O projeto utiliza GitHub Actions para automatizar verificações durante o desenvolvimento.

O workflow de integração contínua está localizado em:

```text
.github/workflows/ci.yaml
```

O pipeline executa as seguintes etapas:

1. Checkout do repositório.
2. Configuração do PHP 8.3.
3. Instalação do Composer 2.
4. Validação do `composer.json`.
5. Instalação das dependências.
6. Execução dos testes unitários com PHPUnit.
7. Verificação da sintaxe dos arquivos PHP.
8. Construção da imagem Docker.

Essas verificações ajudam a identificar problemas antes que as alterações sejam integradas à branch principal.

O projeto também possui workflows específicos para execução de automações periódicas.

## Testes

A API utiliza PHPUnit para a execução de testes automatizados.

Os testes estão organizados em:

```text
tests/
├── Unit/
└── Integracao/
```

Para instalar as dependências de desenvolvimento:

```bash
composer install
```

Para executar a suíte de testes unitários:

```bash
vendor/bin/phpunit --testsuite unit
```

A configuração do PHPUnit está disponível em:

```text
phpunit.xml
```

Alguns testes de integração dependem de configurações adicionais, como acesso ao banco de dados.

## Considerações sobre escalabilidade

A arquitetura do Accuracy foi planejada para permitir a evolução independente das interfaces e do backend.

A utilização de uma API própria possibilita centralizar as regras de negócio e facilitar a integração de novos clientes, serviços e funcionalidades.

A containerização com Docker também contribui para a padronização dos ambientes e permite utilizar a mesma imagem da aplicação em diferentes infraestruturas.

Com essa organização, a API pode ser executada em ambientes distintos e preparada para estratégias futuras de escalabilidade horizontal, utilizando múltiplas instâncias da aplicação conforme a necessidade.

---

## Projeto relacionado

**Accuracy Android**

https://github.com/Accurancy-tec/accuracyApp

## Objetivo do projeto

O Accuracy foi desenvolvido como projeto de conclusão de curso técnico, reunindo conhecimentos de desenvolvimento de software, integração de sistemas, bancos de dados, APIs e infraestrutura.

A API representa uma parte fundamental dessa arquitetura, sendo responsável por conectar as interfaces, processar as operações e disponibilizar os serviços necessários para o funcionamento da plataforma.

**Accuracy — Educação financeira ao alcance de todos.**