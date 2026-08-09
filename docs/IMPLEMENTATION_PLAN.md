# Plano de Implementação — Vitrine On-line

**Documento base:** [PRD.md](./PRD.md) (v1.0 — aprovado)  
**Versão deste plano:** 1.9  
**Status:** Aprovado  
**Data:** 1º de agosto de 2026

### Changelog

- **v1.9** — Fase 8 (Polimento de experiência), sem alteração de regras de negócio:
  - Revisão completa painel + vitrine focada em consistência, a11y, espaçamento e microinterações.
  - Painel: título único no mobile, contraste do aviso offline, fade na nav horizontal, ações que quebram linha, loading em submits, empty states com CTA, hierarquia de ações em Usuários, uploads unificados (`.ui-file`).
  - Vitrine: capa mais alta, badge “Esgotado” mais legível, foto/preço com hierarquia, `scroll-padding`/`safe-area`, `prefers-reduced-motion` no scroll-spy, `aria-current` nas abas.
  - Evidências em `docs/screenshots/fase8/`; suíte PHPUnit intacta (149 testes).
- **v1.8** — Fase 7 (Refinamento Visual e UX), sem alteração de regras de negócio:
  - **Identidade oficial da Fada Madrinha** como fonte de verdade visual: paleta do PIV/logos (`brand.ink` `#500010`, `brand.red` `#B00018`, `brand.rose` `#E898B8`, `brand.gold` `#F8C858`), tipografia Plus Jakarta Sans (UI) + Fraunces (display), logos em `public/brand/`.
  - **Design system em componentes Blade** (`resources/views/components/ui/*`) e tokens Tailwind/CSS — painel e vitrine passam a compartilhar botões, inputs, cards, badges e alertas consistentes.
  - **Painel** redesenhado no espírito Linear/Vercel/Stripe, mas com personalidade da marca (sidebar com ícones Heroicons, cards com sombra única, focus rings acessíveis).
  - **Vitrine** com capa full-bleed, sticky header, cards com foto maior e preço em destaque, abas de categoria refinadas (scroll-spy atualizado para classes `category-tab-active`/`idle`).
  - Microinterações 150–180ms e respeito a `prefers-reduced-motion`; sem Alpine/Livewire na vitrine (performance preservada).
- **v1.7** — Decisões técnicas registradas durante a execução da Fase 6 (sem impacto no PRD nem no escopo aprovado):
  - **Dump lógico em SQL puro, sem `mysqldump`/`exec()`:** o comando `backup:database` gera o dump via PDO (`SHOW CREATE TABLE` / `sqlite_master` + `INSERT`s) e comprime em `.sql.gz`. A escolha evita depender do binário `mysqldump` e de `exec()`/`proc_open()` — frequentemente desabilitados em hospedagem compartilhada (Hostinger Premium) — e funciona tanto em MySQL (produção) quanto em SQLite (suíte de testes).
  - **Tabelas transitórias excluídas do dump:** `cache`, `cache_locks`, `sessions`, `jobs`, `job_batches` e `failed_jobs` não entram no backup — são infraestrutura do Laravel sem valor de negócio e regeneráveis; o dump fica menor e focado nos dados que realmente precisam de recuperação.
  - **Retenção automática (`BACKUP_KEEP_DAYS`, padrão 14):** ambos os comandos (`backup:database` e `backup:files`) removem arquivos mais antigos que o período configurado no mesmo request em que geram o novo backup, sem precisar de um cron separado de limpeza.
  - **Agendamento via `schedule:run` (um único cron):** `backup:database` às 03:00 e `backup:files` às 03:10 — a Hostinger precisa apenas de uma entrada `* * * * *` apontando para `php artisan schedule:run`, compatível com hospedagem compartilhada (sem worker persistente).
  - **Cache longo + gzip no `public/.htaccess`:** assets estáticos (CSS/JS com hash do Vite, imagens WebP com UUID) recebem `Cache-Control: public, max-age=31536000, immutable`; respostas textuais passam por `mod_deflate`. Benefício real na Hostinger (Apache) sem alterar o comportamento local do `php artisan serve`.
  - **Otimizações de carregamento na vitrine:** `fetchpriority="high"` + dimensões explícitas na foto de capa (candidata a LCP), `width`/`height` + `decoding="async"` em logo e fotos de produto — reduz CLS e antecipa o download do recurso mais importante.
  - **Publicação em Hostinger fica a cargo do Product Owner:** o código, os testes E2E, os comandos de backup, as otimizações e o `docs/DEPLOY.md` (passo a passo completo, incluindo checklist de aceite do PRD §10, procedimento de carga e manutenção) estão prontos; a execução efetiva em homologação/produção exige acesso ao hPanel, DNS e credenciais Pusher — fora do alcance deste ambiente de desenvolvimento.
- **v1.6** — Decisões técnicas registradas durante a execução da Fase 5 (sem impacto no PRD nem no escopo aprovado):
  - **Tabela `sessions` sempre consultada, independente do driver configurado:** o "Encerramento de sessões" apaga diretamente as linhas de `sessions` cujo `user_id` corresponde ao usuário-alvo. A implementação não verifica `config('session.driver')` antes de executar a exclusão — a tabela é criada incondicionalmente pela migração base (Fase 1), justamente para viabilizar este recurso, e depender do valor momentâneo da configuração introduziria uma falha silenciosa caso o ambiente divergisse do esperado (`database`, usado em homologação/produção). Em ambientes com `SESSION_DRIVER=array` (ex.: testes automatizados), a exclusão continua correta e idempotente, apenas sem efeito prático sobre uma sessão que nunca foi persistida no banco.
  - **Redefinição de senha em fluxo separado da edição de cadastro:** `ResetPasswordRequest` e a ação `resetPassword()` do componente Livewire são independentes de `save()`/`UpdateUserRequest`, evitando exigir a senha atual (inexistente no formulário de edição) sempre que o Administrador altera apenas nome, e-mail ou perfil.
  - **Regra mínima de senha:** adotado `Illuminate\Validation\Rules\Password::defaults()` (padrão do Laravel — mínimo de 8 caracteres) tanto na criação quanto na redefinição manual de senha, por não haver exigência de complexidade adicional no PRD (§5.8: "senha com regras mínimas").
  - **Exclusão (soft delete) de usuário revoga sessões ativas:** apesar de o `SoftDeletes` do Eloquent já impedir `Auth::user()` de resolver um usuário excluído no request seguinte (escopo global exclui registros com `deleted_at`), a ação `delete()` também chama a mesma rotina de encerramento de sessões usada no botão "Encerrar sessões", garantindo efeito imediato mesmo em cenários onde o request já estivesse em andamento.
  - **Proteção do último Administrador aplicada uniformemente:** a mesma verificação (`isLastActiveAdmin`) bloqueia as três ações que removeriam o único Administrador ativo do sistema — desativar, rebaixar a Operador (na edição) e excluir — evitando divergência de regra entre os três fluxos.
- **v1.5** — Decisões técnicas registradas durante a execução da Fase 4 (sem impacto no PRD nem no escopo aprovado):
  - **Correção crítica — `window.Echo` não deve ser definido como `null`:** o suporte nativo do Livewire 3 ao atributo `#[On('echo:...')]` só verifica `typeof window.Echo === "undefined"` para decidir se ignora o listener; atribuir `window.Echo = null` (retorno de `createEcho()` sem credenciais) passa por essa verificação e faz o Livewire lançar uma exceção ao tentar chamar `null.channel(...)` durante a hidratação do componente — impedindo o registro do componente e, na prática, travando o botão de toggle sem erro visível na tela. Corrigido em `resources/js/app.js`: `window.Echo` só é atribuído quando `createEcho()` retorna uma instância válida; sem credenciais, a variável permanece `undefined` e o Livewire apenas registra um aviso no console. Identificado durante o smoke test visual da fase (ver seção de decisões/erros do relatório de fechamento).
  - **`ShouldBroadcastNow` em vez de `ShouldBroadcast`:** o evento `ProductAvailabilityChanged` é transmitido de forma síncrona, no mesmo request que persiste a mudança, em vez de passar pela fila. Evita depender de um worker de fila em execução contínua — não garantido na hospedagem compartilhada prevista no PRD (Hostinger) — e atende de forma determinística ao requisito "poucos segundos, sem confirmação" (PRD §5.4).
  - **Atualização do card na vitrine em JavaScript puro, sem Alpine.js:** a Fase 3 já havia decidido manter a vitrine sem Alpine.js para reduzir o JS carregado pelo cliente; a Fase 4 mantém essa decisão — o card do produto é atualizado (foto acinzentada + selo) por `resources/js/vitrine.js` com `querySelector`/`classList`, sem introduzir uma dependência de framework só para alternar duas classes CSS. O resultado visual e funcional é idêntico ao descrito no diagrama original do PRD (§3.6).
  - **Sincronização entre operadores via listener nativo do Livewire:** a tela de Disponibilidade usa o atributo `#[On('echo:vitrine,product.availability.changed')]`, suportado nativamente pelo Livewire 3 a partir de `window.Echo` — sem necessidade de código JavaScript adicional no painel além da inicialização do Echo em `app.js`.
  - **Endpoint `GET /status` na vitrine:** criado especificamente para o fallback de polling (30s) — retorna apenas `id` e `is_available` dos produtos ativos de categorias visíveis, o mesmo subconjunto já exibido em `show()`, nunca infere estado localmente.
- **v1.4** — Decisões técnicas registradas durante a execução da Fase 3 (sem impacto no PRD nem no escopo aprovado):
  - **Vitrine sem Livewire:** implementada como controller + Blade tradicional (`App\Http\Controllers\VitrineController`), sem componentes Livewire, conforme exigido pelo item 7 do escopo da Fase 3 ("HTML/CSS/JS mínimos").
  - **Navegação estilo iFood:** o toque na aba e o scroll até a seção usam apenas HTML/CSS nativos (link de âncora + `scroll-smooth` + `scroll-mt-*`), sem JavaScript. Um único arquivo `resources/js/vitrine.js` (bundle final <1&nbsp;KB) cuida apenas do destaque visual da aba ativa durante o scroll, via `IntersectionObserver` — sem Alpine.js nem outra dependência, priorizando o carregamento rápido em conexão móvel.
  - **Identidade visual (logo e capa):** `App\Services\ImageProcessor` estendido com `storeLogo()` (redimensiona proporcionalmente, sem recorte, até 512×512 — preserva o enquadramento original da arte) e `storeCoverPhoto()` (recorte fixo em formato de banner, 1600×600), reaproveitando a mesma infraestrutura de otimização/limpeza já usada nas fotos de produto.
  - **Configuração da vitrine como registro auto-recuperável:** `VitrineSetting::current()` passou de `firstOrFail()` para `firstOrCreate()` com valores padrão — elimina a dependência de rodar o seeder de implantação antes de qualquer acesso (painel, vitrine ou testes automatizados), sem alterar o comportamento em produção (o seeder continua sendo a forma recomendada de definir a mensagem de boas-vindas inicial).
  - **Falha ao carregar a vitrine:** como a página é renderizada no servidor (sem chamadas assíncronas nesta fase), o "botão Tentar novamente" do PRD §4.8 foi implementado como um `try/catch` no controller em torno da consulta ao banco, retornando uma view de erro amigável com um link que recarrega a mesma URL. A resiliência de conexão em tempo real (Pusher/polling) permanece integralmente na Fase 4, como já previsto no escopo.
- **v1.3** — Decisões técnicas registradas durante a execução da Fase 2 (sem impacto no PRD nem no escopo aprovado):
  - **Processamento de imagens:** adotado o pacote `intervention/image` (v4, driver GD) para redimensionar fotos de produto em proporção quadrada padrão (800×800, `cover`) e gerar a versão otimizada em WebP (qualidade 78), encapsulado em `App\Services\ImageProcessor`.
  - **Máscara de preço e drag-and-drop:** adotados os plugins oficiais do Alpine.js `@alpinejs/mask` e `@alpinejs/sort` (registrados em `resources/js/app.js` via evento `alpine:init`, compatível com o Alpine embutido no Livewire 3) em vez de bibliotecas de terceiros, mantendo a stack mínima já aprovada.
  - **Validação em componentes Livewire:** os componentes de Produtos e Categorias reaproveitam as regras centralizadas nos Form Requests através de um método estático `rulesFor()` (chamado via `Validator::make()`), em vez do atalho `$this->validate()`. Isso permite validar o preço já convertido para decimal (a partir do texto mascarado "R$ 12,50") sem sacrificar a formatação exibida no campo em caso de erro. A convenção de "nenhuma regra de validação inline nos componentes Livewire" definida na v1.1 foi mantida integralmente.
  - **Reordenação (drag-and-drop):** cada arraste envia apenas o id movido e sua nova posição; o backend recalcula a ordem completa (remove o id da lista atual, reinsere na nova posição e regrava `position` de 1..N), evitando condições de corrida e mantendo a operação idempotente.
- **v1.2** — Decisão técnica tomada durante a execução da Fase 1: o plano original recomendava Laravel 11, porém, na data de implementação, a branch 11.x já estava fora do período de suporte de segurança (todas as versões com CVEs sem correção). Substituído por **Laravel 13** (versão estável mais recente), aprovado pelo Product Owner. Sem impacto no PRD: mesma arquitetura (Livewire 3, Breeze, MySQL, Tailwind).
- **v1.1** — Incorporados ajustes solicitados pelo Product Owner: SoftDeletes (Product, Category, User), Form Requests centralizados, `ProductAvailabilityService`, validações explícitas da Fase 2, fluxo obrigatório de tempo real (Livewire → Laravel → Banco → Broadcast → Frontend), checklist de comandos de deploy, README com fluxo de instalação, teste de carga ampliado (4 operadores + 50 vitrines).
- **v1.0** — Versão inicial submetida para aprovação.

---

## 1. Objetivo deste documento

Detalhar as fases de desenvolvimento do MVP, suas dependências, estratégia de testes e critérios de conclusão de cada fase.

Este plano é derivado exclusivamente do PRD aprovado. Nenhuma funcionalidade fora do PRD será implementada. Novas ideias devem ser registradas para versões futuras (v1.1, v1.2, etc.).

---

## 2. Visão geral das fases

```
Fase 1 ──► Fase 2 ──► Fase 3 ──► Fase 4 ──► Fase 5 ──► Fase 6 ──► Fase 7 ──► Fase 8
Fundação   Admin CRUD  Vitrine    Tempo      Usuários   Deploy      UX/UI       Polimento
                       pública    real
```

| Fase | Nome | Entrega principal |
|---|---|---|
| 1 | Fundação e autenticação | Projeto Laravel funcional, banco, auth, papéis, layout base |
| 2 | Gestão do cardápio (Admin) | CRUD de categorias e produtos com imagens |
| 3 | Vitrine pública | Página do cliente com navegação estilo iFood |
| 4 | Tempo real e operador | Tela de disponibilidade + broadcast Pusher/Echo |
| 5 | Gestão de usuários | CRUD de usuários, senhas e proteções |
| 6 | Qualidade e deploy | Testes finais, backup, homologação e produção |
| 7 | Refinamento visual e UX | Identidade oficial, design system, painel e vitrine |
| 8 | Polimento de experiência | Consistência, a11y, microinterações — pré-deploy |

**Estimativa relativa de esforço:** Fase 1 (15%) → Fase 2 (25%) → Fase 3 (20%) → Fase 4 (20%) → Fase 5 (10%) → Fase 6 (10%) · Fases 7–8 (transversais, pós-MVP funcional)

---

## 3. Mapa de dependências

```mermaid
graph TD
    F1[Fase 1 — Fundação]
    F2[Fase 2 — Cardápio Admin]
    F3[Fase 3 — Vitrine pública]
    F4[Fase 4 — Tempo real]
    F5[Fase 5 — Usuários]
    F6[Fase 6 — Deploy]

    F1 --> F2
    F1 --> F5
    F2 --> F3
    F2 --> F4
    F3 --> F4
    F2 --> F6
    F3 --> F6
    F4 --> F6
    F5 --> F6
```

### Dependências externas (pré-requisitos)

| Item | Responsável | Necessário antes de |
|---|---|---|
| Conta Pusher (plano gratuito) | Desenvolvedor | Fase 4 |
| Acesso ao painel Hostinger | Product Owner | Fase 6 |
| DNS dos subdomínios configurado | Product Owner / Hostinger | Fase 6 |
| Materiais de identidade visual (logo, cores, fontes) | Product Owner | Fase 3 (layout final) |
| Dados reais do cardápio (produtos/fotos) | Product Owner | Homologação (Fase 6) |

---

## 4. Fases detalhadas

---

### Fase 1 — Fundação e autenticação

**Status:** ✅ Concluída e aprovada pelo Product Owner (30/07/2026)

**Objetivo:** Estabelecer a base técnica do projeto — estrutura, banco de dados, autenticação, controle de acesso e layouts compartilhados.

#### Escopo

1. **Inicialização do projeto**
   - Laravel 13 (ver Changelog v1.2 — Laravel 11 estava fora de suporte de segurança na data de implementação)
   - Laravel Breeze (e-mail e senha)
   - Livewire 3
   - Tailwind CSS
   - Configuração de ambiente local (`.env.example` documentado)

2. **Banco de dados — migrations**
   - `users` — campos: nome, e-mail, senha, perfil (`admin` | `operator`), `is_active`, `deleted_at` (soft delete)
   - `categories` — nome, ordem, `is_visible`, `deleted_at` (soft delete), timestamps
   - `products` — nome, preço (decimal), categoria_id, foto, ordem, `is_active`, `is_available`, `deleted_at` (soft delete), timestamps
   - `vitrine_settings` — singleton: nome estabelecimento, logo, capa, mensagem boas-vindas
   - `activity_logs` — user_id, action, entity_type, entity_id, payload (JSON), timestamps

   > **Soft Deletes:** `Product`, `Category` e `User` usam a trait `SoftDeletes`. A ação "Excluir" na interface nunca remove o registro fisicamente — apenas marca `deleted_at`. Isso reduz risco de perda acidental de dados e mantém histórico consistente com o `activity_logs`. Consultas padrão (listagens, vitrine) devem excluir registros com soft delete automaticamente (comportamento padrão do Eloquent).

3. **Models e relacionamentos**
   - `User`, `Category`, `Product`, `VitrineSetting`, `ActivityLog`
   - `Product`, `Category`, `User` implementam `SoftDeletes`
   - Enums: `UserRole`, ações de log

4. **Autorização**
   - Middleware/policies por perfil (Administrador vs Operador)
   - Redirecionamento pós-login:
     - Administrador → gestão de produtos
     - Operador → tela de disponibilidade (placeholder nesta fase)

5. **Roteamento por subdomínio**
   - `vitrine.*` → rotas públicas
   - `painel.*` → rotas autenticadas
   - Fallback local via variável de ambiente (`APP_VITRINE_DOMAIN`, `APP_PANEL_DOMAIN`)

6. **Layouts base**
   - Layout do painel (menu lateral, slots por perfil)
   - Layout da vitrine (shell sem conteúdo final)
   - Variáveis CSS para identidade visual (placeholder até receber assets)

7. **Seeders**
   - Administrador principal
   - Categorias sugeridas (Café da manhã, Doces, Salgados, Bolos, Tortas, Bebidas)
   - Configurações iniciais da vitrine (nome: Fada Madrinha)

8. **Serviço de log de alterações**
   - `ActivityLogger` — interface pronta para uso nas fases seguintes

9. **Form Requests — base da convenção**
   - Estrutura de diretório `app/Http/Requests/` estabelecida nesta fase
   - Convenção adotada para todo o projeto: toda validação de entrada (criação/edição) vive em uma classe `FormRequest` dedicada, nunca em regras inline dentro de componentes Livewire ou controllers
   - Livewire components chamam `->validate()` usando as regras centralizadas do respectivo Form Request (via `rules()` estático ou reaproveitamento das regras)

#### Fora de escopo desta fase

- CRUD funcional de produtos/categorias
- Vitrine pública renderizada
- Tempo real
- Upload de imagens

#### Estratégia de testes

| Tipo | O que testar |
|---|---|
| Unit | Enums, formatação de preço (helper), ActivityLogger |
| Feature | Login/logout, redirecionamento por perfil, bloqueio de rotas por perfil |
| Feature | Usuário desativado não consegue logar |
| Manual | Seeders rodam sem erro; painel acessível localmente |

#### Critérios de conclusão

- [x] Projeto Laravel roda localmente com `php artisan serve`
- [x] Migrations executam sem erro
- [x] Login funciona para Administrador e Operador (seed)
- [x] Operador não acessa rotas de Administrador (403 ou redirect)
- [x] Menu lateral exibe itens corretos por perfil
- [x] Redirecionamento pós-login conforme PRD §5.3
- [x] Testes automatizados da fase passam (`php artisan test`)
- [x] `.env.example` documentado com todas as variáveis necessárias

---

### Fase 2 — Gestão do cardápio (Administrador)

**Status:** ✅ Concluída (30/07/2026) — aguardando validação do Product Owner

**Objetivo:** Permitir que o Administrador gerencie categorias e produtos completos, incluindo upload e processamento de imagens.

**Depende de:** Fase 1

#### Escopo

1. **Gestão de categorias (Livewire)**
   - Criar, editar, ocultar/exibir
   - Reordenar por drag-and-drop
   - Excluir (soft delete; bloqueado se houver produtos vinculados, com mensagem)
   - Log de alterações
   - Validação via `StoreCategoryRequest` e `UpdateCategoryRequest`

2. **Gestão de produtos (Livewire)**
   - Formulário: nome, preço, categoria, foto, ordem
   - Máscara monetária brasileira (digita `1250` → `R$ 12,50`)
   - Preço armazenado como decimal no banco
   - Foto obrigatória para produto ativo
   - Listagem com busca por nome e filtro por categoria
   - Editar, excluir (soft delete), ativar/desativar permanentemente
   - Reordenar por drag-and-drop dentro da categoria
   - Log de alterações (criação, edição, exclusão, preço)
   - Validação via `StoreProductRequest` e `UpdateProductRequest`

3. **Form Requests desta fase**
   - `StoreProductRequest` / `UpdateProductRequest`
   - `StoreCategoryRequest` / `UpdateCategoryRequest`
   - Centralizam todas as regras abaixo; componentes Livewire apenas invocam a validação, sem regras espalhadas

4. **Processamento de imagens**
   - Upload via computador/celular
   - Redimensionamento para proporção padrão
   - Geração de versão otimizada (compressão)
   - Substituir foto → remove anterior
   - Excluir produto → remove foto do storage

5. **Validações de negócio (explícitas)**
   - **Nome do produto:** obrigatório, string, máximo 100 caracteres
   - **Nome da categoria:** obrigatório, string, máximo 60 caracteres
   - **Preço:** obrigatório, numérico, **maior que zero** (`gt:0`)
   - **Foto:** obrigatória para produto ativo; formatos permitidos `jpg`, `jpeg`, `png`, `webp`; tamanho máximo de upload **5 MB**
   - **Categoria:** obrigatória, deve existir e não estar excluída (soft delete)
   - `is_active` (desativado) e `is_available` (esgotado) são flags independentes — nunca inferir uma a partir da outra
   - Exclusão de categoria bloqueada se existirem produtos vinculados (mesmo soft-deletados são desconsiderados na contagem; apenas produtos não excluídos bloqueiam)

#### Fora de escopo desta fase

- Vitrine pública renderizando produtos
- Toggle de disponibilidade pelo Operador
- Tempo real

#### Estratégia de testes

| Tipo | O que testar |
|---|---|
| Unit | Serviço de processamento de imagem (resize, cleanup) |
| Unit | Helper de formatação e parsing de preço BRL |
| Unit | Regras de validação dos Form Requests (nome, preço > 0, formato/tamanho de imagem) |
| Feature | CRUD de categorias (incluindo bloqueio de exclusão) |
| Feature | CRUD de produtos (validação foto obrigatória, preço) |
| Feature | Soft delete de produto/categoria não remove registro do banco (apenas `deleted_at`) |
| Feature | Registro soft-deletado não aparece em listagens nem na vitrine |
| Feature | Ativar/desativar produto |
| Feature | Activity log registrado corretamente |
| Feature | Drag-and-drop persiste ordem |
| Manual | Upload funciona no celular (Chrome/Safari) |
| Manual | Máscara de preço comporta-se conforme PRD |

#### Critérios de conclusão

- [x] Administrador gerencia categorias completas (CRUD + ocultar + ordem)
- [x] Exclusão de categoria com produtos é bloqueada com mensagem clara
- [x] Administrador gerencia produtos completos (CRUD + ativar/desativar + ordem)
- [x] Foto obrigatória impede salvar produto ativo sem imagem
- [x] Upload rejeita formatos fora de jpg/jpeg/png/webp e arquivos acima de 5 MB
- [x] Preço rejeita valores zero ou negativos
- [x] Nome de produto/categoria respeita limite máximo de caracteres
- [x] Todas as validações centralizadas em Form Requests (nenhuma regra inline nos componentes Livewire)
- [x] Exclusão de produto/categoria é soft delete (registro preservado com `deleted_at`)
- [x] Máscara de preço funciona conforme PRD §5.5
- [x] Imagens redimensionadas e otimizadas automaticamente
- [x] Fotos antigas removidas ao substituir ou excluir produto
- [x] Logs registrados no banco para ações de produtos e categorias
- [x] Testes automatizados da fase passam

---

### Fase 3 — Vitrine pública

**Objetivo:** Entregar a página que o cliente acessa via QR Code — leve, mobile-first, com navegação estilo iFood.

**Depende de:** Fase 2 (produtos e categorias no banco)

#### Escopo

1. **Página pública da vitrine (`vitrine.fadamadrinha.com.br`)**
   - Logo, nome, foto de capa (opcional), mensagem de boas-vindas (opcional)
   - Produtos agrupados por categoria visível
   - Apenas produtos `is_active = true`
   - Categorias ocultas ou sem produtos ativos não aparecem

2. **Card de produto**
   - Foto, nome, preço (`R$ 12,50`)
   - Esgotado: foto em cinza, selo "Esgotado", preço visível

3. **Navegação estilo iFood**
   - Abas horizontais fixas no topo (categorias)
   - Toque na aba → scroll suave até a seção
   - Scroll livre por todas as categorias
   - Destaque visual da aba ativa conforme scroll (scroll-spy)

4. **Configurações da vitrine (Admin — Livewire)**
   - Upload logo e capa
   - Edição mensagem de boas-vindas (máx. 150 caracteres)
   - Pré-visualização em tempo real antes de salvar

5. **Situações limite**
   - Nenhum produto ativo → mensagem amigável + identidade visual mantida
   - Erro de carregamento → mensagem + botão "Tentar novamente"

6. **Identidade visual Fada Madrinha**
   - Aplicar logo, cores e tipografia fornecidos
   - Layout responsivo, fontes legíveis, bom contraste

7. **Performance**
   - Imagens servidas na versão otimizada
   - HTML/CSS/JS mínimos (sem Livewire na vitrine)
   - Meta tags básicas

#### Fora de escopo desta fase

- Atualização em tempo real (Fase 4)
- Polling fallback (Fase 4)

#### Estratégia de testes

| Tipo | O que testar |
|---|---|
| Feature | Vitrine exibe apenas produtos ativos de categorias visíveis |
| Feature | Produto esgotado renderiza com selo (assert HTML) |
| Feature | Categoria oculta/vazia não aparece |
| Feature | Estado vazio (sem produtos) exibe mensagem correta |
| Feature | Configurações salvam e refletem na vitrine |
| Manual | Navegação por abas com scroll funciona em iPhone e Android |
| Manual | Carregamento < 3s em conexão móvel (4G simulado) |
| Manual | Layout correto em Chrome, Safari, Firefox, Edge |
| Manual | Pré-visualização em tempo real no painel de configurações |

#### Critérios de conclusão

- [x] Vitrine acessível em `vitrine.*` localmente
- [x] Exibe identidade visual da Fada Madrinha
- [x] Navegação estilo iFood funcional (abas + scroll)
- [x] Produtos esgotados visíveis em cinza com selo "Esgotado"
- [x] Categorias vazias/ocultas não aparecem
- [x] Mensagem amigável quando não há produtos ativos
- [x] Configurações da vitrine com pré-visualização em tempo real
- [x] Carregamento rápido em mobile (imagens otimizadas)
- [x] Testes automatizados da fase passam

---

### Fase 4 — Tempo real e tela do Operador

**Objetivo:** Entregar a funcionalidade crítica do MVP — atualização instantânea de disponibilidade pelo Operador, refletida na vitrine sem reload.

**Depende de:** Fase 2 (produtos), Fase 3 (vitrine renderizada)

#### Escopo

1. **`ProductAvailabilityService` (nova classe de serviço)**
   - Único ponto responsável por alterar disponibilidade de um produto
   - Responsabilidades: persistir a mudança no banco, registrar no `ActivityLogger`, disparar o evento de broadcast
   - Assinatura conceitual: `toggle(Product $product, User $actor): Product` ou `setAvailability(Product $product, bool $isAvailable, User $actor): Product`
   - Componentes Livewire **nunca** alteram `is_available` diretamente no model — sempre chamam o serviço
   - Facilita reuso futuro (ex: alteração em massa, API, integração PDV) sem duplicar lógica

2. **Tela do Operador — disponibilidade (Livewire)**
   - Página inicial do Operador após login
   - Produtos agrupados por categoria
   - Cada item: foto pequena, nome, status, botão toggle
   - Um toque → chama `ProductAvailabilityService` → salva imediatamente (sem confirmação)
   - Busca por nome
   - Feedback visual de sucesso/erro

3. **Broadcast de eventos**
   - Evento `ProductAvailabilityChanged` (`ShouldBroadcast`), disparado exclusivamente pelo `ProductAvailabilityService`
   - Canal público Pusher: `vitrine`
   - Payload: product_id, is_available, dados visuais mínimos

4. **Fluxo obrigatório de alteração de disponibilidade**

   ```
   Livewire (Operador toca no botão)
           ↓
   ProductAvailabilityService (Laravel)
           ↓
   Persistência no Banco de Dados
           ↓
   ActivityLogger (registro da ação)
           ↓
   Broadcast do evento (Pusher)
           ↓
   Frontend (Echo + Alpine.js atualiza a UI)
   ```

   > **Regra arquitetural inegociável:** o frontend (vitrine ou painel) **nunca** altera estado visual de disponibilidade de forma otimista/local sem confirmação do backend. Toda mudança exibida na tela é consequência de um evento recebido após persistência real no banco. Isso evita divergência entre o que o cliente vê e o que realmente está disponível no balcão.

5. **Vitrine pública — tempo real**
   - Laravel Echo + Pusher no frontend
   - Alpine.js atualiza card do produto (cinza/selo/normal) **somente ao receber o evento broadcast**
   - Sem reload de página

6. **Fallback e resiliência**
   - Pusher indisponível → polling a cada 30s (busca estado real no backend, nunca infere estado)
   - Reconexão automática ao Pusher
   - Painel: detecção de offline (`navigator.onLine` + feedback Livewire)
   - Falha ao salvar → `ProductAvailabilityService` não persiste, evento não é disparado, Livewire informa erro claro + permite retry
   - Vitrine: botão "Tentar novamente" em falha de carregamento

7. **Sincronização entre operadores**
   - Operadores com painel aberto recebem atualizações (via Livewire reativo ou Echo)

8. **Log de alterações**
   - Registrado pelo `ProductAvailabilityService` via `ActivityLogger`, com user_id e timestamp

#### Fora de escopo desta fase

- Gestão de usuários (Fase 5)
- Encerramento de sessões remotas (tratado na Fase 5, junto com o restante da gestão de usuários)

#### Estratégia de testes

| Tipo | O que testar |
|---|---|
| Unit | `ProductAvailabilityService` persiste, loga e dispara evento corretamente |
| Feature | Operador altera disponibilidade e persiste no banco via serviço |
| Feature | Evento broadcast é disparado ao alterar disponibilidade |
| Feature | Falha de persistência não dispara evento (nenhuma atualização "fantasma" no frontend) |
| Feature | Operador não consegue alterar preços ou cadastrar produtos |
| Feature | Activity log registra mudança de disponibilidade |
| Manual | Alteração reflete na vitrine em < 2s (Pusher ativo) |
| Manual | Dois operadores simultâneos veem status correto |
| Manual | Fallback polling funciona com Pusher desligado |
| Manual | Aviso de offline aparece ao desconectar internet |
| Manual | Toggle funciona em tablet e celular durante simulação de pico |

#### Critérios de conclusão

- [x] Operador acessa tela de disponibilidade como página inicial
- [x] Toggle disponível/esgotado funciona em um toque, sem confirmação
- [x] Toda alteração de disponibilidade passa pelo `ProductAvailabilityService` (nenhuma escrita direta no model a partir do Livewire)
- [x] Fluxo Livewire → Laravel → Banco → Broadcast → Frontend verificado nos testes (nenhuma atualização client-side sem persistência prévia)
- [x] Busca por nome funcional
- [x] Vitrine atualiza em tempo real via Pusher + Echo + JavaScript (ver decisão v1.5 sobre Alpine.js)
- [x] Fallback de polling a cada 30s quando Pusher indisponível
- [x] Reconexão automática ao restabelecer conexão
- [x] Aviso claro quando painel está offline
- [x] Logs de disponibilidade registrados no banco
- [x] Testes automatizados da fase passam

---

### Fase 5 — Gestão de usuários

**Status:** ✅ Concluída (31/07/2026) — aguardando validação do Product Owner

**Objetivo:** Permitir que o Administrador gerencie contas de operadores e outros administradores.

**Depende de:** Fase 1 (auth e roles)

> **Nota:** Esta fase pode ser desenvolvida em paralelo com as Fases 3 e 4, desde que a Fase 1 esteja concluída. A integração final ocorre na Fase 6.

#### Escopo

1. **CRUD de usuários (Livewire)**
   - Criar: nome, e-mail, senha, perfil
   - Editar: nome, e-mail, perfil
   - Desativar (`is_active = false`, mantém login bloqueado, sem soft delete)
   - Excluir (soft delete — reservado para casos excepcionais; o fluxo padrão de remoção de acesso é "desativar", conforme PRD §5.8)
   - Listagem de usuários
   - Validação via `StoreUserRequest` e `UpdateUserRequest` (nome, e-mail único, senha com regras mínimas, perfil válido)

2. **Redefinição de senha**
   - Administrador define nova senha para qualquer usuário
   - Sem fluxo "Esqueci minha senha" por e-mail

3. **Proteções de negócio**
   - Não desativar último Administrador ativo
   - Não rebaixar último Administrador ativo para Operador
   - Usuário desativado não consegue logar

4. **Encerramento de sessões**
   - Administrador pode invalidar sessões de um usuário (forçar novo login)

#### Fora de escopo desta fase

- Recuperação de senha por e-mail
- Self-registration

#### Estratégia de testes

| Tipo | O que testar |
|---|---|
| Feature | CRUD de usuários |
| Feature | Usuário desativado bloqueado no login |
| Feature | Proteção do último administrador (desativar) |
| Feature | Proteção do último administrador (rebaixar perfil) |
| Feature | Redefinição de senha funcional |
| Feature | Encerramento de sessão invalida acesso |
| Manual | Fluxo completo: criar operador → operador loga → vê apenas suas telas |

#### Critérios de conclusão

- [x] Administrador cria, edita e desativa usuários
- [x] Perfis Administrador/Operador atribuíveis corretamente
- [x] Redefinição manual de senha funcional
- [x] Último Administrador ativo protegido contra desativação e rebaixamento
- [x] Encerramento de sessões funcional
- [x] Testes automatizados da fase passam

---

### Fase 6 — Qualidade, backup e deploy

**Status:** ✅ Entregáveis de desenvolvimento concluídos (01/08/2026) — publicação em Hostinger e validação em condições reais aguardam o Product Owner (ver `docs/DEPLOY.md`)

**Objetivo:** Validar o MVP completo contra os critérios de aceite do PRD, configurar backup e publicar em homologação e produção.

**Depende de:** Fases 1–5 concluídas

#### Escopo

1. **Testes de integração end-to-end**
   - Fluxo completo: Admin cadastra produto → aparece na vitrine
   - Fluxo completo: Operador marca esgotado → vitrine atualiza em tempo real
   - Fluxo completo: Admin desativa produto → some da vitrine

2. **Checklist de aceite do PRD (§10)**
   - Verificar cada item manualmente
   - Documentar evidências (screenshots, notas)

3. **Performance**
   - Auditar tamanho de imagens e tempo de carregamento
   - Ajustes finais se necessário para meta de < 3s

4. **Backup**
   - Script/comando Artisan para backup do banco
   - Documentar backup de arquivos (`storage/app/public`)
   - Instruções para cron na Hostinger

5. **Deploy — homologação**
   - Publicar em `teste.vitrine.fadamadrinha.com.br`
   - Configurar `.env` de staging (Pusher, banco, domínios)
   - Executar checklist de comandos de deploy (ver 6.1)
   - Validar HTTPS
   - Popular com dados reais do cardápio (Product Owner)

#### 6.1 Checklist de comandos padrão de deploy

Executar em homologação e produção, nesta ordem, após publicar o código:

```bash
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **Nota:** ao aplicar qualquer alteração de código após o cache estar ativo, é necessário rodar `php artisan optimize:clear` (ou os `*:clear` equivalentes) antes de recachear, para evitar configuração/rotas/views obsoletas em produção.

6. **Validação pela equipe Fada Madrinha**
   - Teste em condições reais de uso (celular na loja, operador no balcão)
   - Coletar feedback e corrigir bugs críticos

7. **Deploy — produção**
   - Publicar em `vitrine.fadamadrinha.com.br` e `painel.fadamadrinha.com.br`
   - Configurar `.env` de produção
   - Executar checklist de comandos de deploy (ver 6.1)
   - Verificar HTTPS
   - Gerar QR Code definitivo apontando para vitrine

8. **Documentação operacional**
   - `README.md` — deve incluir obrigatoriamente o fluxo de instalação local, na ordem:
     ```bash
     composer install
     npm install
     cp .env.example .env
     php artisan key:generate
     php artisan migrate --seed
     npm run build
     php artisan serve
     ```
   - `docs/DEPLOY.md` — passo a passo Hostinger, incluindo o checklist de comandos da seção 6.1
   - Credenciais e acessos documentados de forma segura (não no repositório)

#### Estratégia de testes

| Tipo | O que testar |
|---|---|
| E2E manual | Checklist completo do PRD §10 |
| Manual | Teste em homologação com equipe Fada Madrinha |
| Manual | Compatibilidade cross-browser (Chrome, Safari, Firefox, Edge) |
| Carga | Teste de carga: **4 operadores atualizando disponibilidade simultaneamente + 50 vitrines abertas** recebendo broadcast em tempo real, simulando margem de segurança para horário de pico |
| Manual | Backup e restore de banco |
| Manual | QR Code escaneado em iPhone e Android |

> **Detalhe do teste de carga:** validar que (1) o canal Pusher entrega o evento a todas as 50 conexões sem atraso perceptível (meta: poucos segundos), (2) o plano gratuito do Pusher suporta o número de conexões simultâneas sem throttling, e (3) o fallback de polling a cada 30s não sobrecarrega o servidor caso o broadcast falhe durante o teste.

#### Critérios de conclusão

- [x] Critérios de aceite do PRD §10 verificáveis por código/testes automatizados/smoke tests das fases anteriores — checklist completo e procedimento de validação em produção documentados em `docs/DEPLOY.md` §10 (itens que exigem Hostinger/Pusher/QR Code ficam pendentes da publicação)
- [x] Zero bugs críticos abertos
- [ ] Teste de carga com 4 operadores + 50 vitrines simultâneas aprovado *(procedimento documentado em `docs/DEPLOY.md` §8; execução requer Pusher configurado em staging)*
- [ ] Homologação validada pelo Product Owner *(passo a passo em `docs/DEPLOY.md` §7)*
- [x] Backup implementado, coberto por testes automatizados (incluindo restore) e validado manualmente contra MySQL local; cron e retenção documentados *(ativação do cron na Hostinger ocorre no deploy)*
- [ ] Checklist de comandos de deploy (§6.1) executado em homologação e produção sem erros *(comandos prontos em `docs/DEPLOY.md` §4)*
- [ ] Produção no ar com HTTPS
- [ ] QR Code gerado e testado
- [x] `README.md` com fluxo de instalação local completo (composer, npm, key:generate, migrate --seed, build, serve)
- [x] `docs/DEPLOY.md` entregue com passo a passo Hostinger
- [ ] Administrador principal e operadores reais criados em produção

---

### Fase 7 — Refinamento visual e UX

**Status:** ✅ Concluída (01/08/2026)

**Objetivo:** Elevar painel e vitrine à identidade oficial da Fada Madrinha e a um padrão visual moderno, **sem alterar regras de negócio**, rotas, Form Requests, services ou contratos de API/tempo real.

**Depende de:** Fases 1–6 (MVP funcional)

#### Escopo entregue

1. **Identidade oficial** — paleta do PIV/logos (`brand.ink` `#500010`, `brand.red` `#B00018`, `brand.rose` `#E898B8`, `brand.gold` `#F8C858`), tipografia Plus Jakarta Sans + Fraunces, assets em `public/brand/`.
2. **Design system** — tokens Tailwind/CSS + componentes Blade (`resources/views/components/ui/*`).
3. **Painel** — layouts panel/guest, nav com Heroicons, managers (produtos, categorias, disponibilidade, usuários, configurações) e login.
4. **Vitrine** — capa full-bleed, sticky header, cards com foto/preço em destaque, abas com scroll-spy (`category-tab-active`/`idle`), estados vazios/erro.
5. **A11y / motion** — focus rings, `prefers-reduced-motion`, `wire:loading`, labels `sr-only` onde necessário.
6. **Evidências** — screenshots em `docs/screenshots/fase7/`; suíte PHPUnit verde (149 testes).

#### Critérios de conclusão

- [x] Identidade oficial aplicada (cores, fontes, logos)
- [x] Painel e vitrine refinados sem mudança de regras de negócio
- [x] Microinterações e reduced-motion
- [x] Smoke visual (desktop + mobile) e screenshots
- [x] `php artisan test` + `npm run build` + Pint

---

### Fase 8 — Polimento de experiência

**Status:** ✅ Concluída (01/08/2026)

**Objetivo:** Elevar a qualidade percebida do MVP com ajustes de UI/UX, acessibilidade e consistência — **sem** alterar regras de negócio, banco, rotas, APIs ou contratos de tempo real.

**Depende de:** Fase 7

#### Escopo entregue

1. **Painel** — título único no mobile; nav com fade + `aria-label`; cards com ações responsivas; loading em Salvar/Entrar; empty states com ícone/CTA; Usuários com ações primárias vs secundárias; uploads `.ui-file`; contraste do banner offline.
2. **Vitrine** — capa e tipografia de preço reforçadas; badge esgotado; scroll/safe-area; reduced-motion no JS; empty state alinhado ao erro.
3. **Sistema** — `font-display` nos títulos desktop; badges/alertas com tokens de marca; `role="alert"` em warnings.

#### Critérios de conclusão

- [x] Melhorias apenas de apresentação (MVP funcional intacto)
- [x] Screenshots before/after em `docs/screenshots/fase8/`
- [x] `php artisan test` + `npm run build` + Pint

---

## 5. Estratégia de testes (geral)

### 5.1 Pirâmide de testes

```
         ┌─────────────┐
         │  Manual/E2E │  ← Fase 6 + validação homologação
         ├─────────────┤
         │   Feature   │  ← Cada fase (HTTP, Livewire, policies)
         ├─────────────┤
         │    Unit     │  ← Helpers, services, enums
         └─────────────┘
```

### 5.2 Ferramentas

| Ferramenta | Uso |
|---|---|
| PHPUnit (built-in Laravel) | Unit e Feature tests |
| Livewire Testing | Componentes Livewire |
| Laravel Fakes | Events, Storage, Queue |
| Browser manual | Vitrine mobile, cross-browser |
| Chrome DevTools | Throttling 4G, offline simulation |
| Pusher Debug Console | Verificar eventos broadcast |

### 5.3 Convenções

- Testes rodam com `php artisan test` (SQLite in-memory ou MySQL de teste)
- Cada fase só avança quando seus testes passam
- Bugs encontrados em fase N corrigidos antes de iniciar fase N+1
- Regressões: suite completa roda antes do deploy (Fase 6)

### 5.4 Cobertura mínima por área

| Área | Cobertura mínima |
|---|---|
| Autenticação e autorização | Feature tests para todos os cenários de perfil |
| Form Requests (produtos, categorias, usuários) | Unit/Feature tests de todas as regras de validação |
| Soft deletes (produtos, categorias, usuários) | Feature tests garantindo exclusão lógica e ausência em listagens/vitrine |
| CRUD produtos/categorias | Feature tests + validações de negócio |
| Processamento de imagens | Unit tests do serviço |
| `ProductAvailabilityService` | Unit tests (persistência, log, disparo de evento) + Feature test do fluxo completo |
| Broadcast / tempo real | Feature test (evento disparado) + manual (entrega na vitrine) + carga (Fase 6) |
| Gestão de usuários | Feature tests incluindo proteção último admin |
| Vitrine pública | Feature tests de renderização + manual mobile |

---

## 6. Estrutura de diretórios prevista

```
vitrine-online/
├── app/
│   ├── Enums/
│   ├── Events/
│   ├── Http/
│   │   ├── Middleware/
│   │   └── Requests/
│   │       ├── StoreProductRequest.php
│   │       ├── UpdateProductRequest.php
│   │       ├── StoreCategoryRequest.php
│   │       ├── UpdateCategoryRequest.php
│   │       ├── StoreUserRequest.php
│   │       └── UpdateUserRequest.php
│   ├── Livewire/
│   │   ├── Admin/          # Produtos, categorias, config, usuários
│   │   └── Operator/       # Disponibilidade
│   ├── Models/             # Product, Category, User usam SoftDeletes
│   ├── Policies/
│   └── Services/
│       ├── ActivityLogger.php
│       ├── ImageProcessor.php
│       └── ProductAvailabilityService.php
├── database/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── livewire/
│   │   └── vitrine/        # Vitrine pública (Blade + Alpine)
│   ├── css/
│   └── js/
│       └── vitrine.js      # Echo + Alpine helpers
├── routes/
│   ├── vitrine.php
│   └── panel.php
├── tests/
│   ├── Feature/
│   └── Unit/
└── docs/
    ├── PRD.md
    ├── IMPLEMENTATION_PLAN.md
    └── DEPLOY.md           # Criado na Fase 6
```

---

## 7. Variáveis de ambiente necessárias

```env
# Aplicação
APP_NAME="Vitrine Fada Madrinha"
APP_URL=https://vitrine.fadamadrinha.com.br
APP_VITRINE_DOMAIN=vitrine.fadamadrinha.com.br
APP_PANEL_DOMAIN=painel.fadamadrinha.com.br

# Banco
DB_CONNECTION=mysql
DB_HOST=...
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

# Pusher (tempo real)
BROADCAST_CONNECTION=pusher
PUSHER_APP_ID=...
PUSHER_APP_KEY=...
PUSHER_APP_SECRET=...
PUSHER_APP_CLUSTER=...

# Vite (frontend assets)
VITE_PUSHER_APP_KEY=...
VITE_PUSHER_APP_CLUSTER=...
```

---

## 8. Riscos e mitigações

| Risco | Impacto | Mitigação |
|---|---|---|
| Pusher indisponível | Vitrine desatualizada | Fallback polling 30s (PRD §4.8) |
| Hostinger compartilhada limita processos | Deploy falha | Stack 100% PHP, sem workers persistentes |
| Imagens grandes degradam performance | Vitrine lenta | Processamento automático na Fase 2 |
| Assets de marca indisponíveis | Layout incompleto | Placeholders na Fase 1–2; identidade final na Fase 3 |
| Drag-and-drop instável no mobile | Admin frustrado | Testar cedo; fallback com campo numérico de ordem |
| Conexão instável na loja | Operador perde alteração | Feedback offline + retry (Fase 4) |

---

## 9. Registro de funcionalidades futuras

Funcionalidades identificadas durante o planejamento que **não** entram no MVP (conforme PRD §1.4):

| Item | Versão sugerida |
|---|---|
| Tela de consulta de logs | v1.1 |
| Recuperação de senha por e-mail | v1.1 |
| Escolha exibir/ocultar esgotados | v1.1 |
| Descrição, ingredientes, alérgenos | v1.2 |
| Pré-pedido / favoritos | v1.2 |
| Integração PDV | v2.0 |
| Multi-unidade / SaaS | v2.0 |

---

## 10. Critérios de aprovação deste plano

Este plano será considerado aprovado quando o Product Owner confirmar:

1. A divisão em 6 fases está adequada
2. As dependências fazem sentido
3. A estratégia de testes é suficiente
4. Os critérios de conclusão de cada fase são claros
5. Nenhuma funcionalidade do PRD ficou de fora

**Após aprovação:** iniciar Fase 1 — Fundação e autenticação.

---

## 11. Aprovação

| Papel | Nome | Data | Status |
|---|---|---|---|
| Product Owner | | 30/07/2026 | **Aprovado (v1.1)** |
| Desenvolvedor | | 30/07/2026 | Elaborado |

---

*Plano derivado do [PRD v1.0](./PRD.md). Qualquer alteração de escopo exige revisão formal do PRD. Este plano (v1.1) está aprovado e a implementação segue a partir da Fase 1.*
