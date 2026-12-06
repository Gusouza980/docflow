# Sprint 31 — Fluxos conectados

Origem: `docs/checkup-sistema.md` §4 (F-01, F-02, F-04 a F-07).

## Notificações

- [x] `NotificationRouter` decide quem é avisado; observers de model chamam o roteador, então web, API e automações se comportam igual
- [x] Equipe: tarefa atribuída/concluída, revisão de prazo pedida/aprovada/ajuste, participante de evento, proposta aceita/recusada
- [x] Cliente (portal): reunião para confirmar, solicitação de documentos criada, cobrança criada (exceto já vencida), relatório liberado, comunicado publicado (sem e-mail)
- [x] Quem causou o evento não é avisado da própria ação
- [x] Novos tipos de lembrete e textos no presenter do sino

## Editar, cancelar e arquivar

- [x] Prazo: cancelar
- [x] Evento da agenda: cancelar
- [x] Despesa: cancelar (só sem pagamento)
- [x] Recorrência financeira: pausar / retomar
- [x] Contrato: editar valor, vigência e escopo; a mensalidade acompanha
- [x] Lead: editar e excluir (até converter)
- [x] Proposta: editar (rascunho ou enviada)
- [x] Automação: renomear, trocar modelo e excluir
- [x] Template de onboarding: editar e excluir
- [x] Documento: remover (soft delete, arquivos preservados)
- [x] Cliente: arquivar já existe como status "Encerrado"; confirmações no front para tudo que é destrutivo
- [ ] Eliminação de cliente por LGPD — decisão sua, fora desta sprint

## Rotina

- [x] Inadimplência marcada todo dia às 08:30 (era só segunda)
- [x] Meu dia: seção "Reuniões de hoje" e documentos recebidos aguardando conferência
- [x] Gatilhos: tarefa atrasada, prazo se aproximando, solicitação vencida, cobrança criada, contrato ativado
- [x] Presets novos para esses gatilhos; `contract_activated_tasks` cria tarefas do modelo
- [x] Correção: ação "criar tarefas do modelo" falhava quando o gatilho não era de cliente (sem responsável)

## Verificação

- [x] `NotificationRoutingTest` (11), `ManagementActionsTest` (12), `AutomationTriggersTest` (3), `MyDayAgendaTest`
- [x] `CommercialJourneyTest`: lead → cliente → proposta → contrato → cobrança recorrente → pagamento → relatório no portal
