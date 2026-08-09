# PRD — Vitrine On-line

**Produto:** Vitrine On-line  
**Cliente:** Fada Madrinha (confeitaria)  
**Versão do documento:** 1.0  
**Status:** Aguardando aprovação  
**Data:** 30 de julho de 2026

---

## 1. Visão geral

### 1.1 O que é

A Vitrine On-line é uma plataforma interna desenvolvida exclusivamente para a **Fada Madrinha**, que exibe em tempo real os produtos disponíveis no balcão da confeitaria.

Clientes na fila acessam a vitrine via QR Code ou link fixo, visualizam fotos, nomes, preços e disponibilidade, e chegam ao balcão já sabendo o que desejam pedir — reduzindo o tempo de atendimento.

Funcionários atualizam a disponibilidade instantaneamente por meio de um painel administrativo simples.

### 1.2 O que NÃO é (MVP)

- Não é um produto SaaS para múltiplos estabelecimentos
- Não há cadastro público de empresas
- Não há cobrança ou planos no MVP
- Não há montagem de pedido, pagamento ou envio automático para o balcão
- Não há recuperação de senha por e-mail
- Não há barra de busca na vitrine pública
- Não há notificações automáticas

### 1.3 Objetivos do MVP

1. Reduzir o tempo de escolha do cliente na fila
2. Exibir disponibilidade em tempo real
3. Permitir atualização rápida pelo operador (poucos segundos, poucos cliques)
4. Entregar um sistema simples, confiável e bem testado
5. Validar a solução na operação real da Fada Madrinha

### 1.4 Escopo futuro (fora do MVP)

Funcionalidades registradas para versões posteriores (v1.1, v1.2, etc.):

- Lista de favoritos / pré-pedido
- Resumo de pedido para apresentar ao atendente
- Envio de pedido direto para o balcão
- Pagamento online
- Retirada por senha ou chamada
- Descrição, ingredientes, alérgenos, variações, destaques, etiquetas, tempo de preparo, informações nutricionais
- Horário de funcionamento, endereço/mapa, WhatsApp/Instagram, banner promocional, avisos, formas de pagamento, fidelidade
- Escolha entre exibir ou ocultar produtos esgotados (configurável pelo Administrador)
- Recuperação de senha por e-mail
- Cadastro self-service e planos de assinatura (se expandir para SaaS)
- Múltiplas unidades/filiais
- Integração com PDV
- Tela de consulta de logs de alterações
- Relatórios e histórico de alterações na interface

> **Regra de escopo:** Após aprovação deste PRD, nenhuma nova funcionalidade entra no MVP sem revisão formal dos requisitos.

---

## 2. Contexto e usuários

### 2.1 Sobre a Fada Madrinha

Confeitaria que oferece café da manhã, salgados, doces, bolos, tortas e bebidas. Movimento intenso nos horários de pico.

### 2.2 Escala esperada

| Métrica | Valor |
|---|---|
| Produtos ativos | ~50 |
| Categorias | 6–8 (com sazonais ocasionais) |
| Usuários do painel | 5–10 |
| Funcionários simultâneos no painel | 2–4 |
| Estabelecimentos | 1 (Fada Madrinha, uma unidade) |

### 2.3 Personas

#### Cliente (vitrine pública)
- Pessoa na fila ou aguardando atendimento
- Acessa via celular (QR Code)
- Quer decidir rapidamente o que pedir
- Apenas visualiza (sem interação além de navegar)

#### Operador (funcionário)
- Atualiza disponibilidade durante o atendimento
- Precisa de rapidez e simplicidade
- Usa tablet, computador ou celular na loja
- Não altera preços nem cadastra produtos

#### Administrador (dono/gerente)
- Gerencia cardápio completo, categorias, usuários e configurações da vitrine
- Pode ser o Administrador principal criado na implantação

---

## 3. Arquitetura e infraestrutura

### 3.1 Stack recomendada

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 11¹ |
| Banco de dados | MySQL |
| Painel admin/operador | Livewire 3 |
| Vitrine pública | Blade + Alpine.js |
| Tempo real | Laravel Echo + Pusher |
| Autenticação | Laravel Breeze (e-mail e senha) |
| Upload de imagens | Laravel Storage (disco Hostinger) |

¹ Atualizado para **Laravel 13** durante a implementação da Fase 1 — a branch 11.x estava fora do período de suporte de segurança na data de desenvolvimento. Decisão registrada no Changelog v1.2 do `IMPLEMENTATION_PLAN.md`; sem impacto nos requisitos funcionais deste documento.

### 3.2 Hospedagem

- **Provedor:** Hostinger (plano Premium — hospedagem compartilhada)
- **Sem VPS** no MVP
- Site existente: WordPress no mesmo domínio

### 3.3 Subdomínios

| Ambiente | URL |
|---|---|
| Produção — vitrine | `vitrine.fadamadrinha.com.br` |
| Produção — painel | `painel.fadamadrinha.com.br` |
| Homologação | `teste.vitrine.fadamadrinha.com.br` (sugestão) |

Ambos os subdomínios de produção apontam para a mesma aplicação Laravel, com rotas separadas.

### 3.4 QR Code

- QR Code **fixo e permanente**, impresso no balcão, mesas e fila
- Sempre aponta para `vitrine.fadamadrinha.com.br`
- Gerado uma única vez (externamente ou pela plataforma)
- Não requer regeneração

### 3.5 Ambientes de deploy

```
Desenvolvimento local → Homologação → Produção
```

1. Desenvolvimento e testes locais
2. Publicação em homologação para validação pela equipe
3. Implantação em produção após aprovação

### 3.6 Tempo real — arquitetura

```
Operador altera status (Livewire)
        ↓
Laravel salva no MySQL
        ↓
Evento ProductAvailabilityChanged (ShouldBroadcast)
        ↓
Pusher distribui
        ↓
Laravel Echo (vitrine pública) recebe
        ↓
Alpine.js atualiza interface
```

**Fallback:** Se Pusher ficar indisponível, a vitrine atualiza via polling a cada 30 segundos até reconexão.

**Canal Pusher (MVP):** canal público único (ex: `vitrine`).

**Evolução futura:** migrar para Laravel Reverb em VPS, sem reescrever a aplicação.

### 3.7 Escalabilidade e manutenção

- Arquitetura organizada, sem complexidade multi-tenant desnecessária
- Código preparado para evolução (pedidos, PDV, múltiplas unidades)
- Foco em estabilidade e facilidade de manutenção

---

## 4. Vitrine pública (cliente)

### 4.1 Acesso

- URL fixa: `vitrine.fadamadrinha.com.br`
- Disponível continuamente (sem horário programado offline)
- HTTPS obrigatório
- Interface 100% em português brasileiro

### 4.2 Conteúdo exibido (MVP)

| Elemento | Obrigatório | Observação |
|---|---|---|
| Logo do estabelecimento | Sim | Pré-configurada no lançamento |
| Nome do estabelecimento | Sim | |
| Foto de capa | Não | Opcional |
| Mensagem de boas-vindas | Não | Máx. ~150 caracteres |
| Produtos por categoria | Sim | |
| Indicador "Esgotado" | Sim | Produto visível, foto em cinza, selo |

### 4.3 Dados do produto (MVP)

| Campo | Descrição |
|---|---|
| Nome | Texto |
| Foto | Obrigatória para publicação |
| Preço | Formato `R$ 12,50` |
| Categoria | Uma categoria por produto |
| Status | Disponível ou Esgotado |
| Ordem | Dentro da categoria |

### 4.4 Comportamento — produto esgotado

- Produto **permanece visível**
- Foto em tons de cinza (ou levemente escurecida)
- Selo "Esgotado"
- Preço exibido normalmente
- Retorno ao estado normal em tempo real quando disponível novamente

### 4.5 Comportamento — produto desativado (Administrador)

- Produto **não aparece** na vitrine
- Diferente de "Esgotado" (indisponibilidade temporária)

### 4.6 Navegação

Estilo **iFood**:

- Categorias como **abas horizontais fixas** no topo
- Toque em uma categoria → página **rola automaticamente** até a seção correspondente
- Scroll livre por todas as categorias em sequência
- Sem barra de busca no MVP

### 4.7 Categorias sugeridas (iniciais)

- Café da manhã
- Doces
- Salgados
- Bolos
- Tortas
- Bebidas

Categorias sazonais (Páscoa, Natal, Festa Junina) podem ser criadas pelo Administrador.

### 4.8 Situações limite

| Situação | Comportamento |
|---|---|
| Categoria sem produtos ativos | Ocultada automaticamente |
| Todos os produtos de uma categoria esgotados | Categoria visível, produtos em cinza com selo |
| Nenhum produto ativo no sistema | Mensagem: "Nossa vitrine está sendo atualizada no momento. Em instantes teremos produtos disponíveis." + identidade visual mantida |
| Falha ao carregar | Mensagem amigável + botão "Tentar novamente" |
| Pusher indisponível | Polling a cada 30s + reconexão automática |

### 4.9 UX e compatibilidade

- Otimizada para celular (uso na fila)
- Fontes legíveis, bom contraste
- Carregamento rápido em conexões móveis
- Imagens otimizadas
- Compatível com Chrome, Edge, Safari, Firefox (versões atuais)
- Android, iPhone e tablets

---

## 5. Painel administrativo

### 5.1 Acesso

- URL: `painel.fadamadrinha.com.br`
- Login: e-mail e senha
- Autenticação obrigatória para qualquer acesso
- Dispositivos da loja podem permanecer logados
- Administrador pode encerrar sessões e redefinir senhas
- Redefinição de senha: manual pelo Administrador (sem e-mail no MVP)

### 5.2 Perfis de acesso

#### Administrador

- Cadastrar, editar e excluir produtos
- Alterar preços
- Gerenciar categorias
- Gerenciar usuários
- Configurar vitrine (logo, capa, mensagem)
- Ativar/desativar produtos permanentemente
- Redefinir senhas

#### Operador

- Marcar produtos como disponíveis ou esgotados
- Buscar produto por nome
- Sem acesso a preços, cadastro, categorias, usuários ou configurações

### 5.3 Navegação do painel

Interface única, adaptada por perfil:

| Seção | Administrador | Operador |
|---|---|---|
| Produtos (gestão) | ✅ Página inicial | ❌ |
| Disponibilidade | ✅ | ✅ Página inicial |
| Categorias | ✅ | ❌ |
| Usuários | ✅ | ❌ |
| Configurações | ✅ | ❌ |

- Menu lateral
- Identidade visual consistente com a Fada Madrinha

### 5.4 Tela do Operador — disponibilidade

**Requisito crítico:** atualização em poucos segundos, sem telas de confirmação.

Layout:
- Produtos agrupados por categoria
- Cada item exibe: foto pequena, nome, status atual
- **Um único botão** para alternar Disponível ↔ Esgotado
- Toque → salva imediatamente (sem "Salvar")
- Campo de busca por nome
- Atualização em tempo real para clientes e outros operadores

### 5.5 Tela do Administrador — produtos

Formulário de cadastro:
- Nome
- Preço (máscara monetária: digita `1250` → exibe `R$ 12,50`)
- Categoria
- Foto (obrigatória)
- Ordem de exibição

Listagem:
- Busca por nome
- Filtro por categoria
- Editar / Excluir
- Ativar / Desativar permanentemente
- Reordenação por drag-and-drop dentro da categoria

**Preços:**
- Armazenados como valor numérico no banco
- Formatados como `R$ 12,50` na interface
- Todos os produtos têm preço definido (sem "Consulte" ou valor zero)

### 5.6 Tela do Administrador — categorias

- Criar, editar, reordenar (drag-and-drop), ocultar e excluir
- **Ocultar:** some da vitrine, produtos permanecem, reativável
- **Excluir:** remoção definitiva; bloqueada se houver produtos vinculados (com mensagem explicativa)

### 5.7 Tela do Administrador — configurações da vitrine

- Upload de logo
- Upload de foto de capa
- Edição da mensagem de boas-vindas (máx. ~150 caracteres)
- **Pré-visualização em tempo real** da vitrine antes de salvar
- Identidade pré-configurada no lançamento

### 5.8 Tela do Administrador — usuários

- Criar, editar, desativar (sem excluir)
- Redefinir senha
- Definir perfil (Administrador ou Operador)
- Campos: nome, e-mail, senha, perfil
- Usuários desativados não acessam o sistema
- **Proteção:** não permitir desativar ou rebaixar o último Administrador ativo
- **Implantação:** primeiro usuário (Administrador principal) criado na implantação; só ele cria os demais inicialmente

### 5.9 Resiliência do painel

| Situação | Comportamento |
|---|---|
| Internet da loja cai | Aviso claro de sem conexão; alterações não enviadas |
| Internet retorna | Reconexão automática |
| Perda de conexão durante atualização | Informar que alteração não foi salva; permitir retry |
| Pusher indisponível | Reconexão automática + polling fallback na vitrine |

---

## 6. Gestão de imagens

### 6.1 Regras (MVP)

- Apenas Administrador faz upload
- Upload via computador ou celular
- **Uma foto por produto**
- Foto obrigatória para produto ativo na vitrine

### 6.2 Processamento automático

- Redimensionamento para proporção padrão única
- Geração de versão otimizada (menor tamanho, qualidade perceptível)
- Sem edição manual de tamanho/resolução pelo usuário

### 6.3 Limpeza

- Substituir foto → imagem anterior removida do servidor
- Excluir produto → foto removida do armazenamento

---

## 7. Identidade visual

- Logo, paleta de cores e tipografia da Fada Madrinha
- Consistente com site e redes sociais
- Aplicada na vitrine e no painel
- MVP: layout simples e funcional, sem animações ou elementos decorativos excessivos
- Prioridade: funcionalidade e velocidade
- Materiais disponibilizados durante o desenvolvimento

---

## 8. Segurança

- Autenticação e autorização por perfil em todas as áreas administrativas
- HTTPS em todas as comunicações
- Painel não acessível ao público
- Sessões gerenciáveis pelo Administrador

---

## 9. Logs, backup e operação

### 9.1 Registro de alterações (log)

Registrar no banco de dados (sem tela de consulta no MVP):

- Criação, edição e exclusão de produtos
- Criação, edição e exclusão de categorias
- Alterações de preço
- Mudanças de disponibilidade

Campos sugeridos: usuário, ação, entidade, dados relevantes, timestamp.

### 9.2 Backup

- Rotina simples de backup do banco de dados
- Backup dos arquivos enviados (imagens)
- Aproveitar recursos disponíveis na Hostinger

### 9.3 Disponibilidade

- Vitrine disponível continuamente
- Sem horário programado offline
- Mensagens apropriadas quando loja fechada ou sem produtos

---

## 10. Critérios de aceite do MVP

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
- [ ] Backup configurado
- [ ] Logs de alterações registrados no banco

---

## 11. Cronograma

- **Sem data fixa de lançamento**
- Prioridade: qualidade e estabilidade sobre velocidade
- Fluxo: desenvolvimento → homologação → validação → produção

---

## 12. Glossário

| Termo | Definição |
|---|---|
| **Disponível** | Produto visível na vitrine, pronto para venda |
| **Esgotado** | Produto temporariamente indisponível; visível com selo (Operador) |
| **Desativado** | Produto oculto da vitrine permanentemente (Administrador) |
| **Categoria oculta** | Não aparece na vitrine, mas permanece no sistema |
| **Categoria excluída** | Removida definitivamente (somente sem produtos vinculados) |

---

## 13. Aprovação

| Papel | Nome | Data | Assinatura |
|---|---|---|---|
| Product Owner | | | |
| Desenvolvedor | | | |

---

*Documento gerado a partir do levantamento de requisitos realizado em 30/07/2026. Versões futuras: v1.1, v1.2, etc.*
