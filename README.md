# Vitrine On-line — Fada Madrinha

Sistema interno da confeitaria **Fada Madrinha** para exibir, em tempo real, os
produtos disponíveis no balcão. Os clientes veem o cardápio disponível pelo
celular (QR Code) enquanto aguardam na fila; os funcionários atualizam a
disponibilidade dos produtos por um painel administrativo simples.

Este projeto é exclusivo para a Fada Madrinha — não é uma plataforma SaaS
multiempresa. Consulte `docs/PRD.md` para os requisitos completos e
`docs/IMPLEMENTATION_PLAN.md` para o plano de fases.

## Stack técnica

- **Laravel 13** (PHP 8.3+)
- **Livewire 3** + **Volt** — componentes interativos do painel
- **Laravel Breeze** — scaffolding de autenticação (login apenas; sem
  cadastro público, verificação de e-mail ou recuperação de senha por
  e-mail, que estão fora do escopo do MVP — PRD §5.1, §9.7)
- **MySQL** — banco de dados (mesmo motor da hospedagem de produção)
- **Tailwind CSS** + **Vite** — estilos e build de assets
- **Alpine.js** (embutido no Livewire) + plugins oficiais `@alpinejs/mask`
  (máscara de preço em reais) e `@alpinejs/sort` (reordenação por
  arrastar e soltar)
- **Intervention Image** — redimensionamento (proporção quadrada padrão)
  e otimização (WebP) das fotos de produto
- **Pusher** + **Laravel Echo** — tempo real para atualização de
  disponibilidade na vitrine pública, com fallback de polling (30s)
  quando o Pusher está indisponível ou sem credenciais configuradas

## Arquitetura de domínios

A aplicação é servida por dois subdomínios a partir do mesmo código:

| Domínio (local)         | Domínio (produção)                 | Conteúdo                              |
|--------------------------|-------------------------------------|----------------------------------------|
| `painel.localhost`       | `painel.fadamadrinha.com.br`       | Painel administrativo (autenticado)   |
| `vitrine.localhost`      | `vitrine.fadamadrinha.com.br`      | Vitrine pública (sem autenticação)    |

Em desenvolvimento local, `.localhost` resolve automaticamente para
`127.0.0.1` (RFC 6761) — não é necessário editar `/etc/hosts`.

As rotas de cada subdomínio ficam em `routes/panel.php` e `routes/vitrine.php`
respectivamente; `routes/web.php` serve apenas como página informativa de
fallback para acessos sem subdomínio.

## Requisitos locais

- PHP 8.3+ com extensões `pdo_mysql`, `mbstring`, `gd`
- Composer 2
- Node.js 20+ e npm
- MySQL 8+ (ou compatível)

## Instalação local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edite o `.env` com as credenciais do seu banco MySQL local (crie o banco
antes, ex.: `CREATE DATABASE vitrine_online;`), depois:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

O comando `migrate --seed` cria:

- O Administrador principal (`admin@fadamadrinha.com.br` / `password` por
  padrão — customizável via `ADMIN_EMAIL`, `ADMIN_NAME` e `ADMIN_PASSWORD`
  no `.env` antes de rodar o seed). **Altere a senha padrão antes de usar
  em homologação ou produção.**
- As categorias sugeridas (Café da manhã, Doces, Salgados, Bolos, Tortas,
  Bebidas).
- A configuração inicial da vitrine (nome do estabelecimento e mensagem de
  boas-vindas).
- Em ambiente `local`, também cria um usuário Operador de conveniência
  (`operador@fadamadrinha.com.br` / `password`) para facilitar testes
  manuais do fluxo de disponibilidade.

Acesse `http://painel.localhost:8000/login` para o painel e
`http://vitrine.localhost:8000` para a vitrine pública.

### Desenvolvimento com hot-reload

```bash
composer run dev
```

Sobe o servidor PHP, a fila, os logs (`pail`) e o Vite em modo watch, tudo em
paralelo.

## Testes

```bash
php artisan test
```

Os testes usam SQLite em memória por padrão (`phpunit.xml`), independente do
banco configurado no `.env`.

## Idioma

A interface é 100% em português brasileiro (PRD §9.5). Não há suporte a
múltiplos idiomas no MVP.

## Estado do projeto

- ✅ **Fase 1 — Fundação**: projeto Laravel, autenticação, controle de
  acesso por perfil, roteamento por subdomínio, layouts base, seeders,
  log de auditoria.
- ✅ **Fase 2 — Gestão do cardápio (Admin)**: CRUD completo de categorias
  e produtos, upload com processamento automático de imagem (resize +
  WebP), máscara de preço em reais, busca/filtro, ativar/desativar e
  reordenação por arrastar e soltar.
- ✅ **Fase 3 — Vitrine pública**: página pública sem autenticação e sem
  Livewire (`vitrine.*`), produtos agrupados por categoria visível,
  navegação estilo iFood (abas + scroll-spy), produto esgotado com selo
  visível, estados-limite (vitrine vazia, falha de carregamento) e tela
  de Configurações da vitrine (logo, capa, mensagem de boas-vindas) com
  pré-visualização em tempo real.
- ✅ **Fase 4 — Tempo real e tela do Operador**: `ProductAvailabilityService`
  como único ponto de alteração de disponibilidade (persiste, loga e
  transmite via Pusher), tela de Disponibilidade (Operador/Admin) com
  toggle em um toque, atualização da vitrine sem reload (Echo, com
  fallback de polling a cada 30s), sincronização entre operadores e
  aviso de conexão offline no painel.
- ✅ **Fase 5 — Gestão de usuários**: CRUD de usuários pelo Administrador
  (criar, editar, desativar, excluir em casos excepcionais), redefinição
  manual de senha, encerramento forçado de sessões e proteção do último
  Administrador ativo contra desativação, rebaixamento ou exclusão.
- ✅ **Fase 6 — Qualidade, backup e deploy**: testes E2E dos fluxos
  críticos, comandos Artisan de backup/restauração (banco + arquivos)
  com retenção e cron, auditoria/otimizações de performance e
  documentação operacional completa em `docs/DEPLOY.md`. A publicação
  efetiva em homologação/produção depende do acesso Hostinger do
  Product Owner — o passo a passo está pronto para execução.
- ✅ **Fase 7 — Refinamento visual e UX**: identidade oficial da Fada
  Madrinha (paleta PIV, tipografia, logos), design system compartilhado,
  painel e vitrine redesenhados sem alterar regras de negócio.
- ✅ **Fase 8 — Polimento de experiência**: revisão completa de UI/UX
  (consistência, a11y, microinterações, responsividade) sem alterar
  funcionalidades do MVP. Tipografia da vitrine em Montserrat + contraste
  da mensagem institucional. **UI Freeze** aprovado — interface congelada
  para deploy (só bugs críticos em homologação, sem mudanças estéticas
  sem aprovação).

## Backups

```bash
php artisan backup:database   # dump comprimido do MySQL/SQLite
php artisan backup:files      # zip de storage/app/public (fotos/logo/capa)
php artisan backup:list
php artisan backup:restore backups/database/backup-….sql.gz --force
```

Agendados diariamente via `php artisan schedule:run` (ver
`docs/DEPLOY.md`).

## Deploy (produção / homologação)

Passo a passo completo (DNS, `.env`, HTTPS, cron, QR Code, checklist
de aceite do PRD §10 e procedimento de atualização): **`docs/DEPLOY.md`**.

Comandos padrão após publicar o código:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
