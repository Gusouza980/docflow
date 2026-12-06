# Sprint 30 — Camada de apresentação

Resolve as dores 1 (enum cru) e 2 (data `YYYY-mm-dd`) e fecha a migração para o design system.
Origem: `docs/checkup-sistema.md` §2, §3 (L-01, D-01).

## Decisões de implementação

- **Rótulos:** em vez de converter dezenas de constantes de model em enums PHP, existe um registro único, `App\Support\Labels`. O Inertia o compartilha como prop `labels` e o front consulta via `useLabels()`. Menos risco de regressão e a mesma garantia: um só lugar traduz.
- **Datas:** o front passou a aceitar os dois formatos (ISO e `dd/mm/aaaa` já formatado pelo backend). Todo campo de data é renderizado por `<DisplayDate>`. Padronizar o payload em ISO fica para quando houver necessidade.
- **`canceled` / `cancelled`:** os valores continuam como estão (migrar dados e integrações com Asaas teria risco). O registro tem os dois rótulos.

## Backend

- [x] Registro `Labels` cobrindo status, prioridade, risco, canal, papel, tipos, etapas e origem de lead, intervalos de cobrança, frequência, filtros de lote, alertas e gatilhos de automação
- [x] `Labels::auditAction()` (código de auditoria → texto); `action_label` em auditoria, ficha do cliente e plataforma
- [x] `ReportLabels::status()` delega ao registro (fim da tabela duplicada)
- [x] Prop compartilhada `labels` em `HandleInertiaRequests`
- [ ] Unificar `canceled` / `cancelled` nos dados — adiado, ver decisões
- [ ] Payloads sempre em ISO — adiado, ver decisões

## Frontend

- [x] `useLabels()`; `StatusPill` usa o registro do servidor (só mantém a cor)
- [x] Vazamentos de enum corrigidos: prioridade, tipo de contato, canal, papel, origem do documento, status de fatura/assinatura/automação, ação de auditoria, risco
- [x] `<DisplayDate>` em todos os campos `*_at` / `*_date` (≈ 45 pontos) e `useDisplayFormat` tolera datas já formatadas
- [x] Dashboard com `DatePicker`
- [x] Flash do Inertia vira toast (`useFlashToasts` em `AppLayout` e `PlatformLayout`); 70 `Alert` de flash removidos
- [x] Remoções e revogações pedem confirmação por `useConfirm()` / `useConfirmedVisit()` (contato, etiqueta, acesso ao portal, convite, suspensão de membro, modelo de mensagem, comunicado, contrato); acabou o `window.confirm`
- [x] Comparações de id após `Select` devolver número: nenhuma comparação estrita encontrada
- [ ] `Tasks/Show` (checklist) com `RepeatableList` — não se aplica: o checklist adiciona um item por vez
- [x] `PageHeader` no lugar do cabeçalho montado à mão nas tabelas (12 telas); títulos de seção dentro de tabelas continuam como estão
- [x] `PlatformLayout` com `Icon`, avatar, trilha e menu no celular

## Guardas de regressão

- [x] `LabelsCoverageTest`: toda constante de model enumerável tem rótulo
- [x] `PresentationLintTest`: nenhum template imprime enum cru nem `*_at` fora de `<DisplayDate>`
- [x] `SharedLabelsTest`: o registro chega às páginas
- [x] `PayloadContractTest`: 12 páginas internas, ficha do cliente e portal entregam datas parseáveis e enums com rótulo

## Decisões pendentes

- [x] Toasts no lugar de `Alert` fixo
- [x] Fonte Inter (`@fontsource-variable/inter`) instalada e carregada no `app.js`
