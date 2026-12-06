# Sprint 29 — Segurança urgente

Origem: `docs/checkup-sistema.md` (S-01, S-02, S-03, S-04, S-07).

- [x] S-01 API do portal exige onboarding, organização operante e feature `portal` (`PortalAccessGuard`)
- [x] S-01 `last_used_at` do token do portal grava no máximo a cada 5 minutos
- [x] S-02 `deny.impersonation` em billing, gateway, organização, convites, membros e exportação
- [x] S-03 Tokens Sanctum expiram (`SANCTUM_EXPIRATION`, padrão 720 min)
- [x] S-03 `throttleApi()` e limitadores `api`, `portal-api`, `portal-write`
- [x] S-03 Login limitado por IP + e-mail
- [x] S-04 `.env.testing` fora do Git; `.env.testing.example`
- [x] S-07 Webhook de billing com throttle; provedor `manual` só com driver `manual`
- [x] S-07 `TRUSTED_PROXIES` configurável (padrão `*` mantido)

## Ficou para a Sprint 32

- [ ] S-01 token de API próprio do portal, com expiração; token do convite de uso único
- [ ] S-02 impersonação por allowlist de rotas, com motivo e prazo máximo
