# Sprint 33 — Robustez

Origem: `docs/checkup-sistema.md` §5 (S-08, S-09) e §6.

- [ ] Armazenamento em S3; antivírus no upload; cota do plano aplicada no upload
- [ ] Política de senha mais forte; sessão criptografada; bloqueio por tentativas
- [ ] 2FA para admin da plataforma e dono do escritório
- [ ] Ficha do cliente: consultas limitadas, abas sob demanda (props deferred)
- [ ] Paginação e N+1 nas listagens (`preventLazyLoading` em dev)
- [ ] Monitor de fila e agendador; alerta quando `schedule:run` para
- [ ] `ContractController` em `DB::transaction`
- [ ] `TRUSTED_PROXIES` com o CIDR do balanceador em produção
- [ ] Fail-closed quando a tabela `plans` está vazia
