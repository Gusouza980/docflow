# Sprint 32 — Autorização e escopo

Origem: `docs/checkup-sistema.md` §5 (S-05, S-06) e pendências da Sprint 29.

## Escopo de cliente restrito (S-06)

- [x] `RestrictedClientLeakTest` (22 casos): web (11 páginas), API (8 endpoints), busca global e acesso direto
- [x] Vazamento real corrigido: listas de clientes nos filtros de tarefas, prazos, agenda, documentos e solicitações mostravam o nome do cliente restrito
- [x] `Client::accessibleBy()` e `isAccessibleBy()` são a única definição da regra; `VisibleThroughClient` (+ `Document::visibleTo`) para quem pende de cliente
- [x] ~24 cópias do filtro substituídas (web, API, relatórios, Meu dia, política de cliente)

## Policies (S-05)

- [x] Lead, Receivable, Payable, Ticket, GeneratedReport, AutomationRule e MessageBatch
- [x] Controllers e flags de permissão do Inertia consultam as mesmas policies (`share()` deixou de ter cópia das regras)
- [x] Correção: liberar relatório ao portal (web e API) não tinha checagem de papel; agora só admin/gestor
- [x] `PolicyMatrixTest`: papel × habilidade
- [x] `FormRequest::authorize()` real em leads, propostas, contratos, automações, comunicados, onboarding, lotes, modelos de mensagem e serviços
- [ ] Ainda `return true` (a checagem está no controller): requests do portal do cliente, hub do cliente, relatórios, acesso ao portal, filtros e agendamentos

## Spatie Permission

- [x] Decisão: remover. O código deixou de usar (trait, `assignRole`, `setPermissionsTeamId`, middlewares, seeder, `Gate::before`)
- [ ] Remover o pacote (`composer remove spatie/laravel-permission`) e as tabelas: precisa da sua aprovação, por mexer em dependência e no banco

## Impersonação (S-02)

- [x] Somente leitura: só GET/HEAD passam; escrita apenas `impersonation.stop` e `logout`
- [x] Motivo obrigatório (gravado na auditoria da plataforma) e expiração automática em 30 min (`DOCFLOW_IMPERSONATION_MAX_MINUTES`)
- [x] Banner mostra "somente leitura" e a hora de expirar

## API do portal (S-01)

- [x] `POST /api/v1/portal/auth/login` troca e-mail e senha por token Sanctum com ability `portal` e validade (`DOCFLOW_PORTAL_API_TOKEN_MINUTES`, 8 h)
- [x] O token do convite não abre mais a API (nem `X-Portal-Token` nem Bearer)
- [x] Plano, suspensão, revogação e onboarding são reavaliados a cada requisição
- [x] Token do portal não entra na API interna e vice-versa
- [x] Logout revoga o token
