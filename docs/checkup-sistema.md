# Checkup do Docflow — fluxos, segurança e implementação

**Data:** 2026-12-05
**Base analisada:** branch `main`, após a Sprint 28
**Método:** leitura estática do código (rotas, controllers, middlewares, policies, models, actions, jobs, `resources/js`), `docs/` e `sprints/`. Os achados usam amostragem dirigida por `grep`, não varredura exaustiva.

## Limites desta análise

- **Os testes não foram executados.** O Sail está parado (`sail ps` vazio). Nenhuma afirmação abaixo foi validada em runtime. Cada achado cita `arquivo:linha` para reprodução.
- **Contagens são aproximadas.** Os números vêm de `grep` e valem como ordem de grandeza.
- **Itens "a verificar".** Marcados com 🔍 quando a evidência é indireta.

## Escala de severidade

| Nível | Significado |
|-------|-------------|
| 🔴 Crítico | Risco real de vazamento, bypass de plano/tenant ou perda de dados. Corrigir antes de novos clientes. |
| 🟠 Alto | Falha relevante de segurança, fluxo ou consistência. Próxima sprint. |
| 🟡 Médio | Dívida técnica ou UX que degrada a operação. Planejar. |
| 🟢 Baixo | Higiene, polimento. |

**Esforço:** P ≤ 1 dia · M 2–4 dias · G > 1 semana.

---

## 1. Resumo executivo

O núcleo é sólido nas barreiras principais:

- Isolamento por organização é consistente nas rotas web.
- O portal confere `client_id` em todas as rotas autenticadas.
- Os webhooks validam token com `hash_equals`.
- Os arquivos são privados e passam por allowlist de MIME.
- O login tem throttle.

Os problemas que você relatou têm **causa estrutural comum: não existe uma camada única de apresentação**. Rótulos, datas, regras de acesso e escopo de cliente são recriados em cada controller e em cada página Vue. Isso explica os três sintomas ao mesmo tempo.

| Dor relatada | Causa raiz | Onde |
|---|---|---|
| Enum aparece como `low`/`high` | Há **4 fontes de rótulo** concorrentes e nenhuma obrigatória | §2 |
| Data aparece como `YYYY-mm-dd` | O backend serializa data em **3 formatos** e o frontend só formata em ~13 de 111 arquivos | §3 |
| Fluxos caminham separados | **Notificações e automações só cobrem ~30%** dos eventos. Faltam rotas de edição e cancelamento. | §4 |

**Top 8 para atacar primeiro**

| # | Achado | Sev. | Esf. |
|---|--------|------|------|
| 1 | S-01 · API do portal ignora plano, suspensão e onboarding, e usa o token do convite como chave permanente | 🔴 | P |
| 2 | S-02 · Impersonação permite alterar cobrança, gateway de pagamento e equipe | 🔴 | P |
| 3 | S-03 · Tokens Sanctum nunca expiram e a API inteira não tem throttle | 🟠 | P |
| 4 | L-01 · Camada única de rótulos (resolve a dor 1) | 🟠 | M |
| 5 | D-01 · Camada única de datas (resolve a dor 2) | 🟠 | M |
| 6 | F-01 · Matriz de notificações: tarefa, prazo, reunião, solicitação, cobrança | 🟠 | M |
| 7 | F-02 · Faltam editar e cancelar em lead, contrato, prazo, evento, automação e despesa | 🟠 | M |
| 8 | S-04 · `.env.testing` não está no `.gitignore` | 🟠 | P |

---

## 2. Dor 1 — Enums mostrando o `value` em vez do rótulo

### 2.1 Diagnóstico

Existem **quatro mecanismos** de tradução, nenhum obrigatório:

| Fonte | Local | Cobertura |
|---|---|---|
| Enums PHP com `label()` | `app/Enums/*` (só 5: `TaskPriority`, `ClientPriority`, `CalendarEventType`, `DocumentSensitivity`, `DocumentVisibility`) | Parcial. A maioria dos domínios usa **constantes string** nos models, não enums. |
| Constantes + `labels()` nos models | `Contract`, `Proposal`, `Lead`… | Cada model tem o seu. |
| `ReportLabels` | `app/Support/ReportLabels.php` | Só relatórios. |
| `STATUSES` no frontend | `resources/js/Components/UI/StatusPill.vue` | ~40 status. **Cai silenciosamente no valor cru** se a chave não existir (`statuses[status] ?? [status]`, linha 62). |

Contagem no backend (payloads de `Http/Controllers/Web` e `Support`):

| Campo | Enviado cru | Enviado com `_label` |
|---|---|---|
| `status` | ~49 | 6 |
| `channel` | 10 | 1 |
| `type` | 8 | 3 |
| `role` | 5 | 0 |
| `priority` | 4 | 4 |

O cru é aceitável **só quando o front resolve o rótulo**, e isso não é garantido. Quando a UI não passa por `StatusPill`, o `value` vaza.

### 2.2 Vazamentos confirmados na UI

Exibem o `value` direto no template:

| Arquivo:linha | Campo exibido | Aparece como |
|---|---|---|
| `Pages/Clients/Show.vue:470` | `client.priority` | `low`/`normal`/`high` |
| `Pages/Clients/Show.vue:793` | `row.priority` (tarefas) | `critical`… |
| `Pages/Clients/Show.vue:506` | `contact.type` | `financial`/`operational` |
| `Pages/Clients/Show.vue:693` | `message.channel` | `whatsapp`/`email` |
| `Pages/Clients/Show.vue:571,834` | `event.action` (linha do tempo) | `web.client_contact.created` |
| `Components/Clients/ClientTicketDrawer.vue:164` | `ticket.priority` | `low`/`high`… |
| `Pages/Deadlines/Index.vue:130` | `row.type` | valor interno |
| `Pages/Auth/AcceptInvitation.vue:31` | `invitation.role` | `professional`, `readonly` |
| `Pages/Documents/Show.vue:133` | `version.source` | valor interno |
| `Pages/Organizations/Billing.vue:68,103` | `subscription.status`, `invoice.status` | `past_due`, `open` |
| `Pages/Platform/Invoices/Index.vue:47` | `row.status` | `open`/`paid` |
| `Pages/Automations/Show.vue:70` | `row.status` do log | `succeeded`/`failed` |
| `Pages/Platform/Organizations/Show.vue:229` | `row.action` | código de auditoria |
| `Pages/Audit/Index.vue:26` | coluna `action` | código de auditoria |

Origem no backend (payload sem `_label`): `TaskTemplateController.php:141`, `MessageTemplateController.php:111`, `PortalController.php:267-268`, `BuildsTicketHubPayload.php:20-21,57-58`, `ClientController.php:505-511`, `OrganizationMemberController.php:39,55`.

### 2.3 Inconsistências de tradução

Mesma chave, textos diferentes entre as duas tabelas:

| Chave | `StatusPill.vue` | `ReportLabels.php` |
|---|---|---|
| `open` | Aberta | Em aberto |
| `paid` | Paga | Pago |
| `triage` | Em análise | Em triagem |
| `negotiation` | Negociação | Em negociação |

Grafia mista de `cancelled`/`canceled`:

- `Contract` e `Subscription` usam `canceled`.
- `Receivable`, `Deadline`, `CalendarEvent`, `DocumentRequest` e `OrganizationInvitation` usam `cancelled`.
- `StatusPill` só conhece `cancelled`. Um contrato cancelado passado por `StatusPill` aparece como `canceled`.

Chaves ausentes em `StatusPill` (viram texto cru): `draft`, `reviewed`, `released`, `succeeded`, `past_due`, `trialing`, `void`, `won`, `lost`, `no_response`, `first_contact`, `diagnosis`, `proposal`.

### 2.4 Recomendação — **L-01** 🟠 · esforço M

1. **Contrato único:** todo valor enumerável enviado ao Inertia vira `{ value, label }`, ou `x` e `x_label` em par. O front **nunca traduz**.
2. **Backend:** migrar as constantes string para **enums PHP com `label()`** (padrão que já existe em `TaskPriority`). Começar por `status` de Receivable, Task, Ticket, Contract, Lead, Deadline, DocumentRequest e por `channel`, `type`, `role`.
3. **Helper de payload:** `EnumPresenter::pair($enum)` retorna `['value' => …, 'label' => …]`, para os controllers pararem de montar isso à mão.
4. **Frontend:** `StatusPill` deve receber `label` por prop. Remover o dicionário interno ou mantê-lo só como *tom/cor*. Se faltar rótulo, **falhar alto em dev** (`console.error`) em vez de mostrar o cru.
5. **Auditoria:** criar mapa `audit.action → texto PT-BR` (`AuditActionLabels`) e usar na página de auditoria, na linha do tempo do cliente e no admin.
6. **Teste de contrato** (PHPUnit): percorrer todos os enums/constantes de status e falhar se algum não tiver label.
7. **Lint de template:** regra no CI que acusa `{{ x.status }}`, `x.priority`, `x.type` e `x.channel` fora de componentes de rótulo.

---

## 3. Dor 2 — Datas em `YYYY-mm-dd`

### 3.1 Diagnóstico

O backend tem `App\Support\DisplayFormat` (`d/m/Y`, `d/m/Y H:i`), usado em ~19 arquivos. O frontend tem `useDisplayFormat` + `<DisplayDate>`, usados em **13 de 111** arquivos Vue. O resto mistura três estilos:

| Estilo | Exemplo | Resultado na tela |
|---|---|---|
| ISO por `toDateString()` | `TaskController.php:200`, `FinanceController.php:437`, `DeadlineController.php:177` | `2026-12-05` |
| ISO8601 por `toIso8601String()` | `OrganizationAccessibility.php:78-80`, `ClientPortalController.php:287` | `2026-12-05T14:00:00+00:00` |
| Já formatado no backend | `DisplayFormat::date()` | `05/12/2026` (correto) |

Isso gera um problema extra: o **mesmo campo** chega em formatos diferentes conforme a tela. `due_at` de tarefa é ISO, mas `due_at` de ticket no portal vem formatado.

### 3.2 Locais onde a data aparece crua (confirmados)

| Arquivo:linha | Campo |
|---|---|
| `Pages/MyDay/Index.vue:55` | `row.due_at` (tela inicial de todo usuário) |
| `Pages/Contracts/Index.vue:128`, `Show.vue:72,104` | `starts_at`, `ends_at`, `end_date` |
| `Pages/Clients/Show.vue:482,619,662,795` | `entered_at`, `starts_at`, `ends_at`, `due_at` |
| `Pages/Clients/Show.vue:572,835` | `event.created_at` |
| `Pages/DocumentRequests/Show.vue:117` | `item.due_at` |
| `Pages/Organizations/Billing.vue:82,89,104` | vencimento e pagamento da fatura |
| `Pages/Platform/Organizations/Show.vue:131,165,168` | `created_at`, `trial_ends_at`, `past_due_at` |
| `Pages/ClientPortal/Finance.vue:92,115` | vencimento (**telas do cliente final**) |
| `Pages/ClientPortal/Documents/Index.vue:27`, `Show.vue:55,75` | prazos |
| `Pages/ClientPortal/Meetings.vue:66,77` | `starts_at`, `ends_at`, `confirmation_deadline_at` |
| `Pages/ClientPortal/More.vue:35,49` | `published_at`, `released_at` |
| `Pages/ClientPortal/Home.vue:84`, `Tickets/Index.vue:87`, `Profile.vue:29` | `updated_at`, `created_at` |
| `Components/Clients/ClientTicketDrawer.vue:166,253` | `due_at`, `rated_at` |
| `Components/ClientPortal/ClientPortalTicketDrawer.vue:219,312` | `updated_at`, `rated_at` |
| `Pages/Leads/Show.vue:121`, `Pages/Messages/BatchShow.vue:45` | `happened_at`, `created_at` |

Parte dessas já chega formatada do backend e está correta. Os casos de ISO confirmados no backend estão listados acima em `file:line`. Os demais exigem conferência 🔍.

**Atenção ao portal:** os dados ISO e as datas cruas aparecem para o **cliente final**. É o ponto de maior impacto comercial.

### 3.3 Recomendação — **D-01** 🟠 · esforço M

1. **Regra de ouro:** o backend envia **ISO** (`2026-12-05` ou ISO8601) e o frontend **sempre formata** via `<DisplayDate>`/`formatDate`. Não misturar, porque o front não consegue formatar string já pronta sem ambiguidade.
2. Eliminar `DisplayFormat::date()` dos payloads e padronizar em `->toDateString()` / `->toIso8601String()`. Os formulários `type="date"` precisam de ISO de qualquer jeito.
3. Dois componentes e nada além disso: `<DisplayDate :value mode="date|datetime">` e o helper `formatDate`. Proibir `{{ x.due_at }}` nos templates.
4. **Fuso:** `parseDisplayDate` trata `YYYY-mm-dd` como data local (correto). Para ISO8601 com hora, confirmar que `config('app.timezone')` é `America/Sao_Paulo`, porque a hora exibida vem do fuso do navegador. 🔍
5. Datas relativas ("há 2 dias") só no sino de notificações. As demais telas usam `dd/mm/aaaa`.
6. Moeda já tem helper (`lib/money.js`) e `Support/Money.php`. Replicar o padrão para datas.
7. **Teste:** snapshot de payloads críticos (`my-day`, `clients.show`, `contracts`, `finance`, portal) verificando que nenhum campo `*_at`/`*_date` chega em formato divergente.

---

## 4. Dor 3 — Fluxos que deveriam estar conectados

### 4.1 Notificações cobrem poucos eventos — **F-01** 🟠 · M

Só há dois emissores centrais: `NotifyTeamMembers` (cria `InternalReminder`) e `NotifyPortalClient` (cria `PortalClientAlert`). Eles são chamados por `ClientHubController`, `DocumentRequestItemController`, `ClientPortalController`, `DeliverOutboundClientMessage`, `MarkDelinquentClients`, `NotifyOverdueReceivableToClient` e `ReviewClientProfileUpdate`.

**Eventos sem notificação (nenhuma chamada nos controllers correspondentes):**

| Evento | Quem deveria saber | Hoje |
|---|---|---|
| Tarefa atribuída ou reatribuída | Responsável | Silêncio. Só aparece no Meu dia se ele abrir. |
| Tarefa concluída | Quem criou ou o gestor | Silêncio |
| Prazo: revisão solicitada | Revisor | Silêncio. O fluxo de revisão depende de alguém olhar. |
| Prazo: revisão aprovada ou ajuste | Autor | Silêncio |
| Evento de agenda criado ou alterado | Participantes e **cliente no portal** | Silêncio. O portal tem "confirmar reunião", mas ninguém avisa que ela existe. |
| Solicitação de documentos criada | **Cliente (portal)** | Silêncio. Só vê se entrar. É o fluxo mais importante do produto. |
| Cobrança criada ou gerada por recorrência | Cliente (portal) | Silêncio (só há aviso de **vencida**) |
| Contrato ativado, renovado ou perto de vencer | Responsável | Só por automação opcional (Profissional+) |
| Relatório mensal liberado | Cliente (portal) | 🔍 `ReportController::release` não aparece entre os emissores. |
| Comunicado publicado | Clientes | 🔍 `AnnouncementController` não aparece entre os emissores. |
| Proposta aceita ou recusada | Responsável do lead | Silêncio |
| Cliente enviou documento pelo portal | Responsável | OK (`ClientPortalController`) |

**Proposta:** matriz `evento → destinatário → canal (sino / e-mail / portal)` num único `NotificationRouter`, chamado por *domain events* (`TaskAssigned`, `DeadlineReviewRequested`…) em vez de dentro de cada controller. Respeitar preferências por usuário (`notifications_preferences`).

### 4.2 Faltam ações de edição e cancelamento — **F-02** 🟠 · M

As rotas web (`routes/web.php`) criam, mas **não corrigem**:

| Entidade | Falta |
|---|---|
| Lead | Editar dados, excluir, marcar perdido com motivo (só `stage`) |
| Proposta | Editar valor ou itens depois de criada |
| Contrato | Editar valor, vigência ou escopo (só ativar, renovar e cancelar) |
| Tipo de serviço | Excluir ou arquivar (só criar e atualizar) |
| Cliente | **Arquivar e excluir.** `ClientPolicy::delete` retorna `false` fixo (`ClientPolicy.php`). Não há fluxo LGPD de eliminação. |
| Prazo | Excluir ou cancelar (só concluir e revisão) |
| Evento de agenda | Cancelar ou excluir (só criar, editar e ata) |
| Documento | Excluir ou arquivar (só nova versão) |
| Despesa (payable) | Editar ou cancelar (só criar e pagar). Já o recebível tem cancelar. |
| Recorrência financeira | Pausar, editar ou encerrar (só criar e gerar) |
| Automação | Editar ou excluir (só criar, pausar e retomar) |
| Template de onboarding | Editar ou excluir (só criar e iniciar) |

O efeito prático é o usuário criar errado e não ter como corrigir. Para erro de digitação, o usuário depende de suporte ou de banco.

### 4.3 Paridade Web × API — **F-03** 🟡 · G

A API v1 (`routes/api.php`) cobre clientes, documentos, tarefas, prazos, agenda, comunicação e relatórios. **Não cobre:** CRM, contratos, serviços, financeiro, automações, notificações e Meu dia. Quem integra via API não consegue fechar o ciclo contrato → cobrança. Além disso, `ClientCommunicationController` e `ClientController` do `Api` duplicam regras do Web. A Sprint 28 já corrigiu dois casos de divergência. **Decisão de produto:** a API é pública ou só interna? Se for pública, precisa de versionamento e paridade. Se não, documentar como parcial.

### 4.4 Outras desconexões

| ID | Achado | Sev. | Esf. |
|---|---|---|---|
| F-04 | **Inadimplência semanal:** `finance:mark-delinquent-clients` roda toda segunda 08:30 (`bootstrap/app.php:133`). Um cliente pode ficar até 7 dias com cobrança vencida sem ser marcado, enquanto o restauro é imediato. Assimetria. | 🟡 | P |
| F-05 | **Automações limitadas:** 5 gatilhos e 4 ações. Faltam tarefa atrasada, prazo próximo, solicitação vencida, cobrança criada, contrato ativado e proposta aceita. O gatilho "documento a vencer" só roda por varredura diária. | 🟡 | M |
| F-06 | **Portal sem retorno do que o cliente fez:** quando o cliente confirma reunião ou envia ticket, o time é notificado só em alguns casos. 🔍 Confirmar `confirmMeeting`. | 🟡 | P |
| F-07 | **Meu dia não mostra** reuniões do dia, solicitações recebidas aguardando conferência nem tickets atribuídos. 🔍 Conferir `BuildsMyDayPayload`. | 🟡 | P |
| F-08 | **Redirecionamentos legados** (`routes/web.php`, `Route::any` + 301): POST/PATCH antigos viram GET e perdem o corpo. Clientes que salvaram links em `/clients` funcionam; integrações que dão POST em `/documents` não. | 🟢 | P |

---

## 5. Segurança

### 5.1 Achados

#### S-01 🔴 · API do portal não respeita plano, suspensão nem onboarding — esforço P

`PortalApiController::access()` (`Api/V1/PortalApiController.php:126-137`) autentica por `findUsableByToken()` e mais nada. Compare com `EnsurePortalAuthenticated`, que a versão web usa:

| Verificação | Web (`EnsurePortalAuthenticated`) | API do portal |
|---|---|---|
| `status = active` | ✅ | ✅ (`findUsableByToken`) |
| Onboarding concluído | ✅ | ❌ |
| Organização acessível (suspensa ou sem assinatura) | ✅ | ❌ |
| Feature `portal` no plano | ✅ | ❌ |
| Rate limit | — | ❌ |

Além disso, o **token do convite vira credencial permanente de API** (`expires_at` nulo é permitido). Um escritório no plano Essencial, suspenso ou inadimplente continua expondo dados via API. `last_used_at` é gravado a cada requisição (escrita no banco em cada GET).
**Correção:** extrair as checagens de `EnsurePortalAuthenticated` para `PortalAccessGuard` e aplicá-lo na API. Emitir um token de API próprio (Sanctum `abilities:portal`) após o onboarding, com expiração. O token do convite deve ser de uso único. Adicionar `throttle`.

#### S-02 🔴 · Impersonação alcança ações sensíveis — esforço P

`deny.impersonation` está aplicado em **2 rotas** (`routes/web.php:262,275`: aceitar convite e trocar de organização). Quem entra como dono ainda pode:

- Trocar a chave de API do gateway: `PUT /organizations/{org}/payment-gateway`.
- Cancelar ou trocar o plano: `/organizations/billing/*`.
- Convidar, suspender e reativar membros.
- Alterar e-mail de contato ou dados da organização.

O `RecordAuditLog` já marca `impersonator_id`, o que ajuda na rastreabilidade, mas não impede. **Correção:** aplicar `deny.impersonation` em billing, gateway, convites, membros e exportações. Fazer o inverso (allowlist de rotas de suporte) é mais seguro. Exigir motivo e tempo máximo de sessão (ex.: 30 min), e avisar o dono.

#### S-03 🟠 · Tokens da API sem expiração e API sem rate limit — esforço P

- `config/sanctum.php:50` → `'expiration' => null`. Token de login nunca vence.
- `bootstrap/app.php` não chama `$middleware->throttleApi()`. Só `login/forgot/reset` têm `throttle:login`. As demais rotas `/api/v1/*` e as rotas de portal (upload, mensagens, tickets) não têm limite.
- `RateLimiter::for('login')` limita **só por IP** (5/min, `AppServiceProvider.php:58`). Em NAT/escritório compartilhado, uma pessoa bloqueia todas. Um atacante com muitos IPs não é barrado por conta. Usar chave `ip|email`.

**Correção:** expiração de 8–12 h com refresh, `throttleApi('120,1')`, limites específicos para upload e mensagens do portal, e chave composta no login.

#### S-04 🟠 · `.env.testing` fora do `.gitignore` — esforço P

O `git status` mostra `?? .env.testing` e `git check-ignore` confirma que **não é ignorado**. Contém `APP_KEY` e `DB_PASSWORD`. Um `git add .` acidental o publica. **Correção:** adicionar ao `.gitignore`, versionar só `.env.testing.example`, e rotacionar valores se algum dia foi commitado (`git log --all -- .env.testing`).

#### S-05 🟠 · Autorização espalhada e sem política central — esforço G

Quatro mecanismos convivem:

1. **Policies** (`app/Policies`, 18 arquivos). Não existem para Lead, Proposal, Receivable, Payable, Ticket, GeneratedReport, AutomationRule, MessageBatch nem ClientMessage.
2. **`abort_unless($membership->isAdmin() …)`** inline em dezenas de controllers.
3. **`canAccessFinance`, `canManageCrm`** como métodos privados em controllers.
4. **Spatie Permission:** `HasRoles` está no `User`, o `PermissionSeeder` cria permissões, mas **nada as consulta** (`hasPermissionTo`, `permission:` ou `role:` nas rotas). É código morto e confunde quem auditar.

Há ainda `HandleInertiaRequests::share()` (`:60-83`) com **outra cópia** das regras (`can_access_finance`, `can_access_crm`…). Se a regra mudar num lugar, UI e backend divergem. **Consequência concreta:** a UI pode mostrar um botão que o backend nega, ou o contrário. O backend continua sendo a barreira real.
**Correção:** uma `Gate`/Policy por entidade, e `share()` derivando de `Gate::allows`. Decidir sobre o Spatie: **remover** ou **adotar**.

#### S-06 🟠 · O escopo de "cliente restrito" é duplicado em ≥ 9 lugares — esforço M

O filtro `access_policy = all_members OR responsável OR liberado` é copiado em `TaskController:180`, `DeadlineController:159`, `DocumentController:192`, `DocumentRequestController:151`, `CalendarEventController:181`, `ClientController:467`, `MessageBatchController:82`, `SearchController:45,73`, `BuildsMyDayPayload:198` e `ReportMetrics::clientQuery`. Uma tela nova que esquecer o filtro **vaza clientes restritos**. 🔍 Verificar também: `FinanceController` (listagens de cobrança e despesa) e `AuditController` não aparecem na lista. O perfil financeiro pode ver cobranças de clientes restritos (pode ser decisão de produto, mas precisa estar documentada).
**Correção:** `Client::scopeAccessibleBy(OrganizationMember)` e `global scope` opcional. Testes de vazamento por listagem.

#### S-07 🟠 · Webhook de billing sem throttle e com provedor `manual` — esforço P

`webhooks/billing/{provider}` (`routes/web.php:204`) não tem `throttle`. O `tenant/asaas` tem. O provedor `manual` aceita `X-Billing-Webhook-Secret` e pode marcar fatura como paga. Se `docflow.billing.webhook_secret` for definido em produção, vira porta de baixa manual. `trustProxies(at: '*')` (`bootstrap/app.php`) confia em qualquer proxy, então `X-Forwarded-For` é forjável, o que enfraquece o throttle por IP e o log de IP da auditoria. 🔍 Confirmar o `.env` de produção.
**Correção:** `throttle:60,1`, desabilitar `manual` fora de `local/testing`, restringir `trustProxies` ao CIDR do balanceador.

#### S-08 🟡 · Sessão, senha e cookies

- `SESSION_ENCRYPT=false`, `SESSION_LIFETIME=120` (padrão). A sessão guarda `active_organization_id`, `impersonator_id` e `portal_invite_token` (**token de convite em texto claro na sessão**, `ClientPortalInviteController.php`).
- Nenhum `Password::defaults()` configurado no `AppServiceProvider`, então vale o padrão do Laravel (mín. 8). Para um produto que guarda documentos sensíveis, exigir mínimo 10–12 e verificação contra vazamentos.
- Não há **2FA** para usuários internos nem para o admin da plataforma. É o maior risco para a conta que tem impersonação.
- `SESSION_SECURE_COOKIE` depende do `.env`. 🔍 Confirmar em produção.
- Sem política de bloqueio de conta após falhas (só throttle).

#### S-09 🟡 · Armazenamento e uploads

- `Storage::disk('local')` fixo em 5 lugares (`ReceiveDocumentRequestItemUpload:76`, `StoreTicketMessageAttachment:22`, `DocumentController:302`, `Api/DocumentController:154`, `Api/DocumentRequestItemController:137`). Sem S3, **o disco local da instância é o único repositório** (perda de dados em redeploy sem volume) e não escala horizontalmente. O deploy está em `compose.prod.yaml`.
- `$file->getContent()` carrega o arquivo inteiro em memória (10 MB OK, mas multiplica sob carga). Preferir `putFile`/stream.
- A allowlist `mimes` + `mimetypes` é boa. Faltam **antivírus** (ClamAV) e limite de cota (`max_storage_mb` existe no plano; confirmar se é aplicado no upload 🔍).
- Visualização inline (`response()`) usa o MIME armazenado. Servir com `Content-Disposition` e `X-Content-Type-Options: nosniff` por padrão.

#### S-10 🟡 · Validação e dados sensíveis

- ~22 `FormRequest` têm `authorize(): true` e delegam ao controller (`StoreContractRequest`, `StoreLeadRequest`, `StoreAnnouncementRequest`, `StoreAutomationRuleRequest`, `ExportReportRequest`…). Funciona hoje, mas é frágil: um controller novo que esqueça a checagem fica aberto.
- `ClientPolicy::create()` retorna `true` incondicional. O `ClientController::store` compensa com `abort_if readonly`.
- `reset_url` é enviado ao front por flash (`HandleInertiaRequests:125`) para o admin copiar o link de convite. Aceitável, mas é um segredo trafegando em props. Mostrar uma vez e não persistir.
- Campos pessoais sensíveis (CPF/CNPJ, RG, dados de PF) sem criptografia em repouso nem mascaramento na UI. 🔍

#### S-11 🟢 · Higiene

- `/style-guide` e `/docs` públicos, sem autenticação (`routes/web.php:7,11`).
- Auditoria só existe no plano Escritório, mas **a ação sensível mais crítica (impersonação, troca de gateway) precisa ser auditada em todos os planos**.
- Respostas de erro 404 vs 403 divergem entre rotas, o que permite enumerar IDs em alguns pontos.

### 5.2 O que está bom (manter)

- Todas as rotas tenant ficam atrás de `org.accessible`, e as de plataforma atrás de `auth:admin` + `platform.admin`. A separação admin/tenant da Sprint 27 está correta.
- Tokens de portal e de convite guardados com `hash('sha256')`.
- Chaves do gateway do tenant com cast `encrypted` e `$hidden`.
- Webhooks comparam com `hash_equals` e são idempotentes por `event_id`.
- Todos os endpoints do portal conferem `client_id` e `visible_to_client`. Não encontrei IDOR.
- Upload com allowlist dupla (extensão + MIME) e limite de 10 MB.
- Limites de plano aplicados no servidor (`PlanLimitChecker`).
- Auditoria registra `impersonator_id`.

---

## 6. Implementação e arquitetura

| ID | Achado | Sev. | Esf. |
|----|--------|------|------|
| I-01 | **Controllers gordos.** `ClientController` (596 linhas) monta ~15 consultas `->get()` sem limite na ficha do cliente (`:153-356`). `FinanceController` (536) e `BuildsClientPortalDashboard` (711, uma classe "Builds…" com muitas responsabilidades) concentram regra e apresentação. | 🟠 | G |
| I-02 | **Sem camada de apresentação.** Controllers montam arrays à mão (`toArray` manual). Nenhum `JsonResource`/DTO no Web, enquanto a API usa Resources. É a raiz de L-01 e D-01. | 🟠 | G |
| I-03 | **Paginação e N+1.** 57 `->get()` contra 10 `paginate` nos controllers web. Listas de tarefas (`TaskController:236`), documentos (`DocumentController:52`) e finanças (`FinanceController:91,103`) carregam sem limite. 🔍 Medir com Telescope/`preventLazyLoading`. | 🟠 | M |
| I-04 | **Custo por requisição no `share()`.** `HandleInertiaRequests` faz `Plan::query()->exists()` várias vezes, conta notificações e resolve `PlanLimitChecker` em toda página. Cachear por requisição. | 🟡 | P |
| I-05 | **Falha aberta sem planos.** Várias checagens usam `! Plan::query()->exists() \|\| hasFeature(...)`. Se a tabela `plans` esvaziar por erro de seed ou migração, **todos os recursos pagos liberam**. Usar fail-closed em produção. | 🟡 | P |
| I-06 | **Strings mágicas de status.** `PortalApiController` usa `'pending'`, `'open'`, `'partial'` e `'paid'` literais, e `'asaas'` em vários pontos. Substituir por constantes/enums. | 🟡 | M |
| I-07 | **`ContractController` sem `DB::transaction`** (único controller de escrita multi-registro sem ela; `activate` cria recorrência, `renew` cria contrato). Uma falha parcial deixa contrato ativo sem cobrança. 🔍 `ActivateContract` pode já ter transação. Confirmar. | 🟡 | P |
| I-08 | **Dados de teste e produção misturados:** `DemoWorkspaceSeeder` e `PlatformAdminSeeder` rodam no `DatabaseSeeder`? 🔍 Garantir que seeds de demo não rodem em produção. | 🟡 | P |
| I-09 | **Docs desatualizadas.** `docs/guia_uso_sistema.md` para na Sprint 07. `docs/documento_tecnico…` precisa de revisão após a 28. `README.md` é o template do Laravel. | 🟡 | P |
| I-10 | **Cobertura de teste desigual.** Há 44 arquivos de teste de feature, mas sem testes de: vazamento de cliente restrito por listagem, API do portal com plano/suspensão, impersonação em rotas sensíveis, formato de data/label nos payloads. A suíte não foi executada nesta análise. | 🟠 | M |
| I-11 | **Filas e agendador** (`QUEUE_CONNECTION=database`, 11 comandos agendados). Sem monitor de falha de job nem *dead-letter*. `SchedulerRunLog` só cobre `automations:dispatch-due`. Se `schedule:run` parar, ninguém é avisado. | 🟡 | M |
| I-12 | **`Clients/Show.vue` com 956 linhas** e abas carregadas de uma vez. Dividir em componentes por aba e carregar sob demanda (props *deferred* do Inertia v3). | 🟡 | M |
| I-13 | **Lógica de plano duplicada** entre `PlanLimitChecker`, `OrganizationAccessibility` e o `share()` do Inertia. | 🟢 | M |
| I-14 | **Dependências de documentação de API:** `dedoc/scramble` e `wotz/laravel-swagger-ui` coexistem com anotações `@OA` manuais gigantes no `routes/api.php`. Escolher um. | 🟢 | P |

---

## 7. Roadmap sugerido

Cada bloco cabe numa sprint. A ordem prioriza risco e depois dores relatadas.

**Sprint 29 — Segurança urgente (≈ 3–4 dias)**
S-01, S-02, S-03, S-04, S-07 + testes de regressão (I-10 parcial).

**Sprint 30 — Camada de apresentação (≈ 1 semana)** · *resolve dores 1 e 2*
L-01 (enums com label + `EnumPresenter` + `StatusPill` sem dicionário), D-01 (ISO no backend, formatação só no front, `<DisplayDate>` em toda a UI), mapa de ações de auditoria. Testes de contrato.

**Sprint 31 — Fluxos conectados (≈ 1–2 semanas)** · *resolve dor 3*
F-01 (`NotificationRouter` + eventos), F-02 (editar/cancelar/arquivar), F-04, F-06, F-07, ajustes do Meu dia.

**Sprint 32 — Autorização e escopo (≈ 1 semana)**
S-05, S-06 (`scopeAccessibleBy` + policies faltantes + `share()` derivado). Decidir Spatie.

**Sprint 33 — Robustez (≈ 1 semana)**
S-08, S-09 (S3 + antivírus + cota), I-03, I-11, I-12, 2FA para admin e dono.

**Backlog:** F-03 (paridade da API), F-05 (novos gatilhos), I-01 e I-02 (refatoração gradual para Actions/Resources), I-13 e I-14.

### Critérios de aceite sugeridos

- **Dor 1:** nenhum template Vue imprime `status`/`priority`/`type`/`channel`/`role` cru, verificado por lint. Teste PHPUnit percorre todos os enums e exige `label()`.
- **Dor 2:** `grep` por `{{ .*_at }}` e `{{ .*_date }}` fora de `<DisplayDate>` retorna zero. Snapshot de payloads valida o formato.
- **Dor 3:** matriz de notificações implementada e testada. Toda entidade com `create` tem `update` ou `cancel`. Teste de fluxo ponta a ponta: lead → proposta → contrato → cobrança → pagamento → relatório.
- **Segurança:** teste automatizado por rota sensível sob impersonação e por API de portal com plano sem `portal`.

---

## 8. Apêndice

### 8.1 Inventário rápido

- **Modelos Eloquent:** ~70. **Controllers Web:** ~46 (fora subpastas Auth/Admin/Platform). **Controllers API v1:** 24. **Policies:** 18. **Enums PHP:** 5.
- **Páginas Vue:** 111 arquivos (Pages + Components). **Migrations:** 89. **Testes de feature:** 44 arquivos.
- **Agendador:** 11 comandos (financeiro, relatórios, assinaturas, cobrança SaaS, automações, pacotes mensais).

### 8.2 Não coberto (próxima rodada)

- Execução da suíte (`sail artisan test`) e cobertura.
- Análise dinâmica: DAST, *fuzzing* de upload e teste de IDOR automatizado por rota.
- Revisão de índices e plano de execução no MySQL.
- Revisão de e-mails transacionais, filas em produção e infra (`compose.prod.yaml`, `Dockerfile`).
- Acessibilidade (WCAG), responsividade e desempenho no navegador.
- Conformidade LGPD: base legal, retenção, eliminação e portabilidade (§4.2 já indica a lacuna de exclusão).
