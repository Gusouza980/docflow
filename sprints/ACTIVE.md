# Sprint ativa

**Status:** Sprint 33 concluída  
**Última sync:** 2026-12-05  
**Branch:** `feat/design-system` (empilhada sobre `fix/sprint-29-seguranca`)

## Concluído

| Sprint | Foco | Estado |
|--------|------|--------|
| 13–16 | Horizonte 2 | [x] |
| [17](sprint-17-asaas-billing-gateway/TASKS.md) | Gateway Asaas | [x] |
| [18](sprint-18-crm-onboarding/TASKS.md) | CRM + onboarding (Profissional+) | [x] |
| [19](sprint-19-servicos-contratos/TASKS.md) | Serviços e contratos | [x] |
| [20](sprint-20-automacoes-simples/TASKS.md) | Automações simples | [x] |
| [21](sprint-21-dashboard-resultado-valor/TASKS.md) | Dashboard de resultado e valor | [x] |
| [22](sprint-22-roi-docflow/TASKS.md) | ROI Docflow (automações × horas) | [x] |
| [23](sprint-23-contrato-gera-cobranca/TASKS.md) | Contrato gera cobrança | [x] |
| [24](sprint-24-cliente-paga-cobranca/TASKS.md) | Cliente paga (Asaas do tenant) | [x] |
| [25](sprint-25-comunicacao-real/TASKS.md) | Comunicação que sai de verdade | [x] |
| [26](sprint-26-meu-dia-ciclo-mensal/TASKS.md) | Meu dia + pacote documental | [x] |
| [27](sprint-27-separacao-admin-tenant/TASKS.md) | Separação admin/tenant + impersonação | [x] |
| [28](sprint-28-coesao/TASKS.md) | Coesão dos fluxos, rotina e vínculos | [x] |
| [29](sprint-29-seguranca/TASKS.md) | Segurança urgente (API do portal, impersonação, throttle) | [x] |

## Planejadas

| Sprint | Foco | Estado |
|--------|------|--------|
| [30](sprint-30-camada-apresentacao/TASKS.md) | Camada de apresentação (rótulos, datas, design system) | [x] |
| [31](sprint-31-fluxos-conectados/TASKS.md) | Fluxos conectados (notificações, editar/cancelar) | [x] |
| [32](sprint-32-autorizacao-escopo/TASKS.md) | Autorização e escopo | [x] |
| [33](sprint-33-robustez/TASKS.md) | Robustez (armazenamento, 2FA, desempenho) | [x] |

## Em foco

Plano das sprints 29 a 33 concluído (suíte verde: 489 testes). Pendências de decisão no TASKS da Sprint 33.

## Notas

- Cadastro de tenant: só platform admin em `/admin`.
- Impersonação: como o usuário dono, com banner para sair.
- Portal do cliente não muda.
- PHPStan não faz parte deste repositório (somente PHPUnit + Pint).
