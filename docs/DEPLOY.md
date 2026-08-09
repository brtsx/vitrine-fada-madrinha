# Deploy — Vitrine On-line (Fada Madrinha)

**Documento base:** [PRD.md](./PRD.md) · [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)  
**Ambiente-alvo:** Hostinger Premium (hospedagem compartilhada)  
**Aplicação:** um único código Laravel servindo dois subdomínios

| Ambiente | Domínios |
|---|---|
| Homologação | `teste.vitrine.fadamadrinha.com.br` · `teste.painel.fadamadrinha.com.br` |
| Produção | `vitrine.fadamadrinha.com.br` · `painel.fadamadrinha.com.br` |

> Credenciais (banco, Pusher, SSH, painel Hostinger) **nunca** entram neste
> repositório. Mantenha-as em um cofre/gerenciador de senhas da equipe.

---

## 1. Pré-requisitos (uma vez)

### 1.1 Conta Hostinger

- Plano Premium (ou superior) com PHP 8.3+ e extensões: `pdo_mysql`,
  `mbstring`, `gd`, `zip`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `ctype`.
- Acesso SSH (recomendado) ou Gerenciador de Arquivos + Terminal SSH do
  hPanel.
- MySQL criado no hPanel (um banco por ambiente — staging e produção
  separados).

### 1.2 Conta Pusher

1. Criar conta em <https://pusher.com> (plano gratuito cobre o volume
   esperado do MVP — ver seção 8).
2. Criar um app Channels por ambiente (staging e produção).
3. Anotar `app_id`, `key`, `secret` e `cluster`.

### 1.3 DNS

No painel do domínio `fadamadrinha.com.br`, criar os registros DNS
apontando para a Hostinger:

| Tipo | Nome | Destino |
|---|---|---|
| A / CNAME | `vitrine` | IP / host da Hostinger |
| A / CNAME | `painel` | IP / host da Hostinger |
| A / CNAME | `teste.vitrine` | IP / host da Hostinger (homologação) |
| A / CNAME | `teste.painel` | IP / host da Hostinger (homologação) |

Aguarde a propagação (geralmente minutos a poucas horas) antes de
habilitar HTTPS.

### 1.4 Document root

A Hostinger deve apontar o document root de **cada** subdomínio para a
pasta `public/` da aplicação (não para a raiz do projeto). Em um layout
típico:

```
~/domains/fadamadrinha.com.br/
└── vitrine-online/          ← código da aplicação
    ├── app/
    ├── ...
    └── public/              ← document root de TODOS os subdomínios
        ├── index.php
        ├── .htaccess
        └── build/
```

Os quatro subdomínios (dois de staging + dois de produção) podem
apontar para a mesma pasta `public/` de instâncias **separadas** do
código (uma pasta para staging, outra para produção) — nunca misture
`.env` de ambientes diferentes.

---

## 2. Publicação do código

### 2.1 Via Git (recomendado)

```bash
# No servidor (SSH), na pasta do ambiente:
git clone <url-do-repositorio> .
# ou, em atualizações posteriores:
git pull origin main
```

### 2.2 Via upload (alternativa sem Git)

1. No ambiente local, gerar o pacote de produção:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

2. Compactar o projeto **excluindo** `node_modules/`, `.git/`,
   `tests/`, `.env` e `storage/logs/*`.
3. Enviar o zip via Gerenciador de Arquivos / FTP e extrair na pasta do
   ambiente.

> Em ambos os casos, o `vendor/` pode ser gerado no servidor
> (`composer install --no-dev --optimize-autoloader`) se o PHP CLI e o
> Composer estiverem disponíveis via SSH — é a opção preferida.

---

## 3. Configuração do `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Ajuste **obrigatoriamente** as variáveis abaixo (valores de exemplo
para produção; em staging, troque os domínios e use um banco separado):

```env
APP_NAME="Vitrine Fada Madrinha"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://painel.fadamadrinha.com.br

APP_PANEL_DOMAIN=painel.fadamadrinha.com.br
APP_VITRINE_DOMAIN=vitrine.fadamadrinha.com.br
APP_ESTABLISHMENT_NAME="Fada Madrinha"

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=...          # criado no hPanel
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_DOMAIN=.fadamadrinha.com.br   # ponto inicial: compartilha cookie
                                      # entre painel.* e vitrine.* se
                                      # necessário; em geral o painel é
                                      # o único autenticado

BROADCAST_CONNECTION=pusher
PUSHER_APP_ID=...
PUSHER_APP_KEY=...
PUSHER_APP_SECRET=...
PUSHER_APP_CLUSTER=...
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"

BACKUP_DISK=local
BACKUP_KEEP_DAYS=14

ADMIN_NAME="Administrador"
ADMIN_EMAIL=admin@fadamadrinha.com.br
ADMIN_PASSWORD=...       # senha forte; altere após o primeiro login
```

> **Atenção:** `VITE_PUSHER_*` é embutida no JS no momento do
> `npm run build`. Se as credenciais mudarem depois do build, é
> necessário rodar `npm run build` de novo e republicar `public/build/`.

---

## 4. Checklist de comandos padrão de deploy (§6.1)

Executar **nessa ordem**, em homologação e em produção, após publicar
o código e configurar o `.env`:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan db:seed --force          # apenas na primeira implantação
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> Em atualizações posteriores **não** rode `db:seed` de novo (ele é
> idempotente para o Administrador, mas as categorias e a mensagem de
> boas-vindas já terão sido personalizadas). Após qualquer alteração
> de código com cache ativo, limpe e recacheie:
>
> ```bash
> php artisan optimize:clear
> php artisan optimize
> php artisan config:cache
> php artisan route:cache
> php artisan view:cache
> ```

### 4.1 Permissões

```bash
chmod -R ug+rwx storage bootstrap/cache
```

O usuário do PHP-FPM / Apache precisa conseguir escrever em
`storage/` e `bootstrap/cache/`.

---

## 5. HTTPS

1. No hPanel da Hostinger → **SSL** → ativar Let's Encrypt para cada
   subdomínio (`vitrine`, `painel`, `teste.vitrine`, `teste.painel`).
2. Forçar HTTPS (opção "Force HTTPS" no hPanel, ou regra no
   `.htaccess` da Hostinger — o `public/.htaccess` do Laravel não
   redireciona HTTP→HTTPS por padrão, deixando essa responsabilidade
   para o painel da hospedagem).
3. Validar: abrir cada URL com `https://` e confirmar cadeado verde
   sem avisos mistos (mixed content).

---

## 6. Cron de backups (obrigatório)

No hPanel → **Cron Jobs**, criar **uma única** entrada:

| Campo | Valor |
|---|---|
| Frequência | A cada minuto (`* * * * *`) |
| Comando | `cd /caminho/absoluto/da/aplicacao && php artisan schedule:run >> /dev/null 2>&1` |

O Laravel decide internamente quando cada tarefa realmente executa
(hoje: `backup:database` às 03:00 e `backup:files` às 03:10 — ver
`routes/console.php`). Não é necessário um worker persistente.

### 6.1 Comandos manuais úteis

```bash
php artisan backup:database          # dump comprimido do MySQL
php artisan backup:files             # zip de storage/app/public
php artisan backup:list              # lista o que existe
php artisan backup:restore {file} --force
```

Os arquivos ficam em `storage/app/private/backups/{database,files}/`
e são limpos automaticamente após `BACKUP_KEEP_DAYS` dias (padrão: 14).

> **Recomendação:** periodicamente (ex.: 1× por semana) baixe uma cópia
> do dump mais recente para fora da Hostinger (computador local ou
> nuvem pessoal). Um backup só no mesmo servidor não protege contra
> falha do próprio servidor.

### 6.2 Procedimento de restauração

1. Coloque a aplicação em manutenção:

```bash
php artisan down
```

2. Identifique o arquivo:

```bash
php artisan backup:list
```

3. Restaure o banco (operação destrutiva — substitui o conteúdo atual):

```bash
php artisan backup:restore backups/database/backup-AAAA-MM-DD_HHMMSS.sql.gz --force
```

4. Se necessário, restaure também os arquivos (fotos/logo/capa):

```bash
# extrair o zip sobre storage/app/public/
unzip -o storage/app/private/backups/files/files-AAAA-MM-DD_HHMMSS.zip -d storage/app/public/
```

5. Limpe caches e saia da manutenção:

```bash
php artisan optimize:clear
php artisan up
```

---

## 7. Homologação (staging)

1. Publicar o código na pasta de staging (seção 2).
2. Configurar `.env` com os domínios `teste.*`, banco e Pusher de
   staging (seção 3).
3. Executar o checklist §6.1 (seção 4), incluindo o seed na primeira
   vez.
4. Validar HTTPS (seção 5).
5. Configurar o cron (seção 6) — o mesmo comando serve para staging e
   produção, cada um na sua pasta.
6. Popular o cardápio real (Product Owner) e validar o checklist de
   aceite do PRD §10 (ver relatório da Fase 6 / seção 10 deste
   documento).
7. Teste de carga resumido (seção 8) antes de promover para produção.

---

## 8. Teste de carga (Pusher + polling)

Meta do Plano de Implementação: **4 operadores atualizando
disponibilidade simultaneamente + 50 vitrines abertas** recebendo o
broadcast.

### 8.1 Procedimento

1. Com Pusher configurado no ambiente de staging, abrir o
   [Debug Console](https://dashboard.pusher.com/) do app.
2. Em 50 abas/janelas (ou dispositivos), abrir a vitrine pública.
3. Em 4 sessões autenticadas como Operador (navegadores / abas
   anônimas distintas), marcar produtos como esgotados/disponíveis
   em sequência rápida.
4. Verificar:
   - O Debug Console registra um evento
     `product.availability.changed` por toque.
   - As 50 vitrines atualizam o selo "Esgotado" em poucos segundos,
     sem reload.
   - O plano gratuito do Pusher não entra em throttling (conexões
     simultâneas e mensagens/dia dentro da cota).
5. Simular falha do Pusher (desligar a key no `.env` temporariamente,
   rebuild, republicar) e confirmar que o fallback de polling
   (`GET /status` a cada 30s) mantém a vitrine atualizada sem
   sobrecarregar o servidor.

### 8.2 Critérios de aprovação

- Latência percebida &lt; poucos segundos (PRD §5.4).
- Zero erros 5xx no servidor durante o teste.
- Fallback de polling funcional quando o broadcast não está disponível.

---

## 9. Produção

1. Repetir as seções 2–6 na pasta de produção, com `.env` de produção.
2. Criar o Administrador principal via seed (já feito no §6.1) e
   **alterar a senha padrão imediatamente** no painel
   (`/usuarios` → Redefinir senha).
3. Criar os operadores reais da loja pela tela de Usuários.
4. Popular o cardápio (ou restaurar a partir do dump de staging, se
   o Product Owner preferir).
5. Gerar o **QR Code definitivo** apontando para
   `https://vitrine.fadamadrinha.com.br` (qualquer gerador confiável;
   imprimir e afixar no balcão).
6. Validar o QR Code em iPhone e Android (câmera nativa).
7. Rodar o checklist de aceite do PRD §10 em condições reais (celular
   na loja, operador no balcão).

---

## 10. Checklist de aceite (PRD §10) — produção

### Vitrine pública
- [ ] Carrega em menos de 3 segundos em conexão móvel típica
- [ ] Exibe logo, nome, produtos por categoria
- [ ] Navegação por abas com scroll até seção (estilo iFood)
- [ ] Produto esgotado visível em cinza com selo "Esgotado"
- [ ] Atualização em tempo real sem recarregar página
- [ ] Fallback de polling quando Pusher indisponível
- [ ] Mensagem amigável em falha de carregamento
- [ ] Funciona em Chrome, Safari, Firefox, Edge (mobile e desktop)

### Painel — Operador
- [ ] Login e redirecionamento direto para tela de disponibilidade
- [ ] Toggle disponível/esgotado em um toque, sem confirmação
- [ ] Busca por nome funcional
- [ ] Atualização refletida na vitrine em tempo real
- [ ] Aviso quando sem conexão

### Painel — Administrador
- [ ] CRUD completo de produtos com foto obrigatória
- [ ] Máscara de preço brasileiro
- [ ] Drag-and-drop para reordenar produtos
- [ ] Ativar/desativar produto (diferente de esgotado)
- [ ] CRUD de categorias com ocultar/excluir e proteção
- [ ] Configurações da vitrine com pré-visualização em tempo real
- [ ] Gestão de usuários com perfis e proteção do último admin
- [ ] Redefinição manual de senhas

### Infraestrutura
- [ ] Ambiente local funcional
- [ ] Homologação em subdomínio de teste
- [ ] Produção em `vitrine.fadamadrinha.com.br` e `painel.fadamadrinha.com.br`
- [ ] HTTPS ativo
- [ ] Backup configurado (cron + restore verificado)
- [ ] Logs de alterações registrados no banco

---

## 11. Atualizações futuras (manutenção)

Sempre que houver uma nova versão do código:

```bash
# 1. Manutenção (evita requests no meio do deploy)
php artisan down

# 2. Atualizar o código
git pull origin main
# (ou reenviar o pacote via FTP e extrair)

# 3. Dependências e assets
composer install --no-dev --optimize-autoloader
# Se houver alteração de front-end:
npm ci && npm run build

# 4. Banco e caches
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Voltar ao ar
php artisan up
```

### Cuidados recorrentes

| Tarefa | Frequência |
|---|---|
| Verificar se o cron está rodando (`php artisan backup:list` deve mostrar dumps recentes) | Semanal |
| Baixar uma cópia do dump mais recente para fora da Hostinger | Semanal |
| Rodar `php artisan test` localmente antes de cada deploy | A cada alteração |
| Revisar `storage/logs/laravel.log` após um deploy | A cada deploy |
| Confirmar cota do plano gratuito do Pusher (mensagens/dia e conexões) | Mensal |
| Atualizar dependências (`composer update` / `npm update`) com cautela e suite de testes verde | Sob demanda |

### O que **não** fazer

- Não editar arquivos em produção pelo Gerenciador de Arquivos
  (exceto `.env` em emergências).
- Não rodar `db:seed` de novo após a primeira implantação (pode
  sobrescrever personalizações).
- Não commitar `.env`, dumps de backup nem fotos reais no repositório.
- Não desligar `APP_DEBUG=false` em produção — em caso de investigação,
  use `storage/logs/laravel.log` e o modo manutenção (`php artisan down`).
