# Sprint 33 — Robustez

Origem: `docs/checkup-sistema.md` §5 (S-08, S-09) e §6.

## Arquivos (S-09)

- [x] `FileVault`: todo upload passa por cota do plano, antivírus e disco configurável (6 pontos de gravação unificados: documentos web/API, itens de solicitação web/API/portal, anexos de chamado)
- [x] Disco configurável (`DOCFLOW_FILES_DISK`); cada registro guarda o seu disco, então trocar o padrão não orfana arquivos antigos
- [x] Cota passa a contar anexos de chamado e vale também na API e no portal (antes só o upload web de documentos)
- [x] Antivírus ClamAV via `INSTREAM` (`CLAMAV_ENABLED`); falha fechada por padrão se o clamd cair
- [ ] **S3 em produção**: falta instalar `league/flysystem-aws-s3-v3` (bloqueado: dependência nova exige sua aprovação) e preencher `AWS_*`; a config do disco `s3` já existe

## Contas (S-08)

- [x] Verificação em duas etapas (TOTP, RFC 6238) para o escritório e a plataforma: ativar, confirmar, recuperar com 8 códigos de uso único, desativar com senha; sem dependência nova
- [x] Obrigatoriedade por ambiente: `DOCFLOW_REQUIRE_2FA_PLATFORM_ADMIN` e `DOCFLOW_REQUIRE_2FA_OFFICE_ADMIN`
- [x] Código usado não pode ser reaproveitado; segredo e códigos de recuperação criptografados no banco
- [x] Senha forte em produção (10+, maiúsculas, minúsculas, número, fora de vazamentos conhecidos)
- [x] Sessão criptografada por padrão
- [x] Limite de tentativas também por conta (20/hora), de qualquer IP

## Operação

- [x] Batimento do agendador a cada minuto + `GET /health/status` (token no cabeçalho) para monitor externo: 503 se o agendador parou, se há jobs parados na fila ou jobs falhos
- [x] `docflow:health` audita configurações inseguras de produção (debug, cookie seguro, proxies, disco, antivírus, 2FA)
- [x] Planos vazios em produção fecham os recursos pagos (antes abriam tudo)
- [x] `ContractController`: já delegava a Actions com transação (item do checkup era impreciso)

## Desempenho

- [x] Ficha do cliente consulta só os dados da aba aberta
- [x] Aviso em log de N+1 fora de produção (`preventLazyLoading` sem lançar exceção)
- [ ] Props adiadas (`Inertia::defer`) com esqueletos: não necessário depois do corte por aba

## Pendente de decisão sua

- [ ] Instalar `league/flysystem-aws-s3-v3`
- [ ] Remover `spatie/laravel-permission` e suas tabelas (Sprint 32)
- [ ] QR code no cadastro do 2FA: hoje mostra a chave e um link `otpauth://`; QR exige uma biblioteca
