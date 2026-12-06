# Sprint 30 — Camada de apresentação

Resolve as dores 1 (enum cru) e 2 (data `YYYY-mm-dd`) e fecha a migração para o design system.
Origem: `docs/checkup-sistema.md` §2, §3 (L-01, D-01).

## Backend

- [ ] Enums PHP com `label()` para status de Receivable, Task, Ticket, Contract, Lead, Deadline, DocumentRequest
- [ ] Enums para `channel`, `type`, `role`
- [ ] `EnumPresenter` devolve `{ value, label }`; controllers deixam de montar rótulo à mão
- [ ] Datas no payload sempre ISO (`toDateString` / `toIso8601String`); fim de `DisplayFormat::date` nos payloads
- [ ] Unificar `canceled` / `cancelled` (migração dos dados)
- [ ] `AuditActionLabels` (código de auditoria → texto)

## Frontend

- [ ] Trocar `status`/`priority`/`type`/`channel`/`role` crus por `*_label` (14 pontos do checkup)
- [ ] `<DisplayDate>` em todo `*_at` / `*_date`; portal do cliente primeiro
- [ ] `StatusPill` recebe `label` do servidor; remover dicionário próprio
- [ ] Dashboard: `DatePicker` no lugar de `<input type="date">`
- [ ] `Tasks/Index` e `Tasks/Show` (checklist) com `RepeatableList`
- [ ] Flash do Inertia vira toast (`ToastHost` no `AppLayout`); remover os `Alert` de flash
- [ ] Remoções e revogações pedem confirmação via `useConfirm()`
- [ ] `PageHeader` no lugar das barras de ferramentas montadas à mão
- [ ] Revisar formulários onde `Select` devolve número em vez de texto (comparações com `===`)

## Guardas de regressão

- [ ] Teste PHPUnit: todo enum tem `label()` para todos os casos
- [ ] Script de lint: nenhum template imprime enum cru nem `*_at` fora de `<DisplayDate>`
- [ ] Snapshot de payloads: Meu dia, ficha do cliente, contratos, financeiro, portal

## Decisões pendentes

- [ ] Fonte Inter (`@fontsource-variable/inter`, dependência nova)
- [ ] Toasts no lugar de `Alert` fixo
