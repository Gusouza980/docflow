# Manual do plano Escritório

Este manual cobre apenas o que o plano Escritório acrescenta. A operação do dia a dia está no manual Essencial. Portal, financeiro avançado, agendamento de relatórios, CRM, onboarding e automações estão no manual Profissional.

O plano custa R$ 499,00 por mês e amplia os tetos:

| Limite | Teto |
| --- | --- |
| Membros da equipe | 50 |
| Clientes | Ilimitado |
| Armazenamento | 102.400 MB |
| Acessos ao portal | Ilimitado |

O recurso novo é a auditoria de ações, com o painel de rotinas que rodaram em segundo plano. A tela fica em Auditoria e abre para administrador e gerente.

![Plano Escritório, com clientes e acessos ilimitados](imagens/escritorio/plano.png)

## Auditoria de ações

**O que é.** O registro de quem fez o quê na organização: a ação, a pessoa e a data. Não é a tela onde se opera o cliente, a cobrança ou o documento. Serve para consultar depois.

**Como usar.** Em Auditoria, "Eventos recentes" lista a ação, o usuário e quando aconteceu. "Filtrar por ação" reduz a lista ao tipo escolhido, por exemplo `document.approved`. "Todas" volta ao conjunto. A lista é paginada.

A ação usa o nome interno do sistema (`document.approved`, lançamento de pagamento, cancelamento, recorrência, execução de relatório). O usuário é o membro que estava logado. A data é o momento do registro.

![Eventos de auditoria](imagens/escritorio/auditoria.png)

**Com o que se comunica.** Cada linha aponta para uma ação já feita nos módulos dos outros manuais. Aprovar um documento, baixar ou cancelar uma cobrança, criar uma recorrência e executar um relatório agendado deixam rastro aqui. A auditoria não desfaz a ação. Para corrigir, volte à ficha de origem (documento, financeiro, relatório).

**Dicas.**

- Filtre pela ação quando a pergunta for "quem aprovou este tipo de documento", não percorra a lista inteira.
- O nome da ação é técnico de propósito. Combine com a equipe o que cada uma significa: aprovação de documento, pagamento, cancelamento, renegociação, agendamento.
- Somente leitura, assistente, profissional e financeiro não abrem esta tela. Quem investiga é administrador ou gerente.
- A auditoria é da organização ativa. Trocar o escritório no topo troca o histórico.

## Rotinas e falhas

**O que é.** Na mesma tela, o resumo do que o sistema executa sozinho: cobrança recorrente, relatório agendado e rotinas parecidas.

**Como usar.** "Jobs com falha" conta processamentos que não concluíram. "Comandos agendados" explica que ali estão as últimas execuções de rotinas financeiras e de relatórios. A tabela "Execuções recentes" mostra o comando, o resultado, a duração e quando rodou. Lista vazia significa que ainda não houve execução registrada, não que a recorrência esteja desligada.

**Com o que se comunica.** A recorrência do financeiro avançado e o agendamento de relatório do plano Profissional são as rotinas que aparecem aqui quando rodam. Uma falha nesta tabela não cancela a cobrança nem o relatório já gerado; ela avisa que aquela passagem não completou. O histórico da automação continua na própria regra, em Automações. Este painel é o olhar de conjunto.

**Dicas.**

- Zero em "Jobs com falha" é o estado esperado. Número crescente pede olhar a execução recente antes de cobrar o cliente de novo na mão.
- Se a mensalidade não nasceu no dia, confira esta tabela e, em seguida, a recorrência no financeiro.
- Se o relatório agendado não chegou, confira a execução aqui e o agendamento em Relatórios.

## Como ler um caso

1. Alguém pergunta quem aprovou um documento ou quem baixou uma cobrança.
2. Abra Auditoria e filtre pela ação, ou percorra os eventos do dia.
3. Anote usuário e data.
4. Abra a ficha correspondente no módulo de origem para ver o estado atual. A auditoria guarda o fato; a ficha guarda o registro.

O mesmo caminho vale para rotina automática: execução recente diz se a rotina passou; o financeiro ou o relatório dizem o que ela produziu.

## Dicas de governança

- Use a auditoria para responder "quem fez", não para refazer o trabalho. Corrigir continua na tela do módulo.
- Com até 50 membros, papel de somente leitura evita alteração acidental. A auditoria mostra o que mesmo assim foi feito por quem pode escrever.
- Clientes e acessos de portal ilimitados não dispensam cadastro completo. Cliente sem responsável segue bloqueado, como no Essencial.
- Revise "Jobs com falha" junto com o fechamento do mês, no mesmo dia em que alguém olha o relatório agendado.
- Plano e uso continua em Organizações. As barras de clientes e de acessos ao portal não enchem; membros e armazenamento continuam com teto.
