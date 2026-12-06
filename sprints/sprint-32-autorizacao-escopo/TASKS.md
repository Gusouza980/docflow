# Sprint 32 — Autorização e escopo

Origem: `docs/checkup-sistema.md` §5 (S-05, S-06) e pendências da Sprint 29.

- [ ] Teste de vazamento de cliente restrito por listagem (antes de refatorar)
- [ ] `Client::scopeAccessibleBy(member)` substitui as cópias do filtro
- [ ] Policies: Lead, Proposal, Receivable, Payable, Ticket, GeneratedReport, AutomationRule, MessageBatch
- [ ] `share()` do Inertia deriva de `Gate::allows`
- [ ] Decisão sobre Spatie Permission (remover ou adotar)
- [ ] S-02: impersonação por allowlist, com motivo e prazo máximo
- [ ] S-01: token de API próprio do portal com expiração; token do convite de uso único
- [ ] `FormRequest::authorize()` deixa de devolver `true` fixo
