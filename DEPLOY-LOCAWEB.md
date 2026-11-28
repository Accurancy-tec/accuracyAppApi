# Publicar a API na Locaweb

Endereço da API: **https://tcc3edsmodetecgr2.websiteseguro.com/accuracyApi/**
(o site usa sem a barra final; o app usa com a barra).

O banco continua no Supabase. A Locaweb só executa o PHP.

## 1. O que enviar

Envie a pasta `accuracyApi` inteira para a pasta `web` da hospedagem (ao lado da pasta `blob`), com:

- `public/`, `src/`, `config/`, `routes/`, `database/`, `user/`
- `vendor/` (as dependências do Composer; sem ela nada funciona)
- `.htaccess` (o da raiz da pasta e o de `public/`)
- `.env` com os valores de **produção**

Não precisa enviar `.git/`, `tests/` nem `.github/`. Envie a versão mais nova do código: a branch
`chore/locaweb-hosting` (ou a `master` depois do merge dela).

O `.htaccess` manda toda requisição para `public/index.php` e responde 404 para `.env`, `vendor/`,
`src/` e os demais arquivos do projeto: nada do código ou das senhas fica acessível pelo navegador.
O nome da pasta pode mudar; a API descobre sozinha em que pasta está.

### Variáveis do `.env`

`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` (Supabase), `SECRET_KEY` (JWT),
`BREVO_API_KEY`, `BREVO_REMETENTE` (e-mails), `BRAPI_BASE_URL`, `BRAPI_TOKEN` (cotações),
`GOOGLE_CLIENT_ID_WEB`, `SUPABASE_URL`, `SUPABASE_SERVICE_KEY`, `CRON_SECRET` (automações).

Na hospedagem compartilhada não há painel de variáveis de ambiente: a API lê esse arquivo `.env`.
Use os mesmos valores que estavam no Render.

## 2. Configurar o PHP no painel da Locaweb

- Versão do PHP: **8.2** (mínimo 8.1).
- Extensões: `pdo_pgsql` (obrigatória, é o driver do PostgreSQL), `curl`, `mbstring`, `openssl`.

## 3. Conferir

Abra **https://tcc3edsmodetecgr2.websiteseguro.com/accuracyApi/saude**. O esperado é:

```json
{"success":true,"php":"8.2.x","pdo_pgsql":true,"banco":true}
```

| Resultado | O que fazer |
|---|---|
| `pdo_pgsql: false` | ativar a extensão `pdo_pgsql` no painel (ou trocar a versão do PHP) |
| `banco: false` | conferir o `.env`; se estiver certo, a hospedagem está bloqueando a saída para o Supabase (porta 5432/6543): pedir ao suporte da Locaweb a liberação para o host do `DB_HOST` |
| erro 500 em tudo | versão do PHP abaixo de 8.1, `vendor/` faltando ou `mod_rewrite` desligado |
| 404 em tudo | a pasta não se chama `accuracyApi` ou o `.htaccess` não foi enviado (arquivos que começam com ponto às vezes ficam ocultos no envio) |
| login funciona mas o resto dá 401 | a hospedagem está descartando o cabeçalho `Authorization`; avisar o time |

## 4. E-mails (Brevo)

O Brevo só envia de IPs autorizados. Depois do primeiro envio bloqueado, ele avisa por e-mail
com o IP da Locaweb: autorize esse IP em **Brevo > Segurança > IPs autorizados** (ou desative a
restrição de IP). Sem isso, a confirmação de e-mail e o "Esqueci minha senha" não chegam.

## 5. Automações (cotações e aportes recorrentes)

O GitHub Actions (`.github/workflows/Automacoes.yaml`) chama, todo dia às 18h,
`POST /accuracyApi/automacao/executar-automacoes` com o cabeçalho `X-Cron-Key` (segredo
`CRON_SECRET` do repositório, igual ao do `.env`). Isso só vale depois do merge na `master`,
porque o GitHub só agenda workflows da branch principal.

O workflow que mantinha o Render acordado foi removido: a Locaweb não "dorme".

Se a rodada passar do limite de tempo do PHP da hospedagem, aumente o `max_execution_time` no
painel; a rodada pode ser repetida sem duplicar aportes.

## 6. Clientes

- Site: `js/config.js` já aponta para `https://tcc3edsmodetecgr2.websiteseguro.com/accuracyApi`.
- App: o build de release (versão 4.2.0) usa `https://tcc3edsmodetecgr2.websiteseguro.com/accuracyApi/`.
  Versões antigas do app continuam apontando para o Render.
