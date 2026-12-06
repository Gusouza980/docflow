<?php

namespace App\Support;

/**
 * Single source of truth for user-facing Portuguese labels of enumerable values
 * (status, priority, channel, role…). The frontend receives `all()` as the shared
 * Inertia prop `labels` and never translates on its own.
 *
 * Add a value here when a new constant is introduced; LabelsCoverageTest fails
 * for any model constant that has no label.
 */
final class Labels
{
    /**
     * @var array<string, array<string, string>>
     */
    private const GROUPS = [
        'status' => [
            'draft' => 'Rascunho',
            'published' => 'Publicado',
            'running' => 'Em execução',
            'succeeded' => 'Concluída',
            'failed' => 'Falhou',
            'skipped' => 'Ignorada',
            'scheduled' => 'Agendado',
            'confirmed' => 'Confirmado',
            'cancelled' => 'Cancelado',
            'canceled' => 'Cancelado',
            'done' => 'Realizado',
            'active' => 'Ativo',
            'inactive' => 'Inativo',
            'negotiation' => 'Em negociação',
            'delinquent' => 'Inadimplente',
            'closed' => 'Encerrado',
            'registered' => 'Registrada',
            'queued' => 'Na fila',
            'sent' => 'Enviado',
            'received' => 'Recebido',
            'blocked' => 'Bloqueado',
            'revoked' => 'Revogado',
            'pending' => 'Pendente',
            'approved' => 'Aprovado',
            'rejected' => 'Recusado',
            'paused' => 'Pausado',
            'ended' => 'Encerrado',
            'granted' => 'Concedido',
            'expired' => 'Expirado',
            'review_requested' => 'Em revisão',
            'review_approved' => 'Revisão aprovada',
            'adjustment_requested' => 'Ajuste solicitado',
            'completed' => 'Concluído',
            'replaced' => 'Substituído',
            'requested' => 'Solicitado',
            'under_review' => 'Em análise',
            'reviewed' => 'Revisado',
            'released' => 'Liberado',
            'suspended' => 'Suspenso',
            'accepted' => 'Aceito',
            'open' => 'Em aberto',
            'partial' => 'Parcialmente pago',
            'paid' => 'Pago',
            'renegotiated' => 'Renegociada',
            'overdue' => 'Atrasado',
            'trialing' => 'Em teste',
            'past_due' => 'Em atraso',
            'void' => 'Anulada',
            'uncollectible' => 'Incobrável',
            'new' => 'Novo',
            'triage' => 'Em triagem',
            'waiting_client' => 'Aguardando cliente',
            'waiting_third_party' => 'Aguardando terceiro',
            'in_progress' => 'Em andamento',
            'resolved' => 'Resolvido',
            'critical' => 'Crítico',
        ],
        'priority' => [
            'low' => 'Baixa',
            'normal' => 'Normal',
            'medium' => 'Média',
            'high' => 'Alta',
            'critical' => 'Crítica',
        ],
        'risk' => [
            'low' => 'Baixo',
            'medium' => 'Médio',
            'high' => 'Alto',
        ],
        'channel' => [
            'email' => 'E-mail',
            'whatsapp' => 'WhatsApp',
            'phone' => 'Telefone',
            'portal' => 'Portal do cliente',
            'internal' => 'Interno',
            'sms' => 'SMS',
        ],
        'role' => [
            'admin' => 'Administrador',
            'manager' => 'Gestor',
            'professional' => 'Profissional',
            'assistant' => 'Assistente',
            'finance' => 'Financeiro',
            'readonly' => 'Somente leitura',
        ],
        'contact_type' => [
            'general' => 'Geral',
            'financial' => 'Financeiro',
            'operational' => 'Operacional',
        ],
        'client_type' => [
            'individual' => 'Pessoa física',
            'company' => 'Pessoa jurídica',
        ],
        'access_policy' => [
            'all_members' => 'Toda a equipe',
            'restricted' => 'Restrito',
        ],
        'direction' => [
            'outbound' => 'Enviada',
            'inbound' => 'Recebida',
        ],
        'document_source' => [
            'internal' => 'Equipe',
            'portal' => 'Portal do cliente',
            'email' => 'E-mail',
            'whatsapp' => 'WhatsApp',
            'import' => 'Importação',
        ],
        'finance_type' => [
            'income' => 'Receita',
            'expense' => 'Despesa',
            'both' => 'Receita e despesa',
        ],
        'lead_stage' => [
            'new' => 'Novo',
            'first_contact' => 'Primeiro contato',
            'diagnosis' => 'Diagnóstico',
            'proposal' => 'Proposta',
            'negotiation' => 'Negociação',
            'won' => 'Ganho',
            'lost' => 'Perdido',
            'no_response' => 'Sem resposta',
        ],
        'lead_origin' => [
            'referral' => 'Indicação',
            'website' => 'Site',
            'instagram' => 'Instagram',
            'google' => 'Google',
            'event' => 'Evento',
            'current_client' => 'Cliente atual',
            'partner' => 'Parceiro',
            'paid_ads' => 'Anúncio pago',
            'phone' => 'Telefone',
            'whatsapp' => 'WhatsApp',
            'other' => 'Outro',
        ],
        'activity_type' => [
            'call' => 'Ligação',
            'meeting' => 'Reunião',
            'whatsapp' => 'WhatsApp',
            'email' => 'E-mail',
            'note' => 'Anotação',
        ],
        'billing_interval' => [
            'month' => 'Mensal',
            'year' => 'Anual',
            'once' => 'Avulso',
        ],
        'billing_provider' => [
            'manual' => 'Manual',
            'asaas' => 'Asaas',
        ],
        'charge_type' => [
            'PIX' => 'Pix',
            'BOLETO' => 'Boleto',
        ],
        'frequency' => [
            'monthly' => 'Mensal',
            'yearly' => 'Anual',
        ],
        'batch_filter' => [
            'overdue' => 'Cobranças vencidas',
            'documents_expiring' => 'Documentos a vencer',
            'selected' => 'Clientes selecionados',
        ],
        'alert_type' => [
            'general' => 'Geral',
            'message' => 'Mensagem',
            'ticket' => 'Chamado',
            'document' => 'Documento',
            'profile' => 'Cadastro',
            'finance' => 'Financeiro',
        ],
        'automation_trigger' => [
            'client.created' => 'Cliente criado',
            'document.expiring' => 'Documento a vencer',
            'receivable.overdue' => 'Cobrança vencida',
            'contract.expiring' => 'Contrato a vencer',
            'lead.stage_changed' => 'Lead mudou de etapa',
            'task.overdue' => 'Tarefa atrasada',
            'deadline.approaching' => 'Prazo se aproximando',
            'document_request.overdue' => 'Solicitação de documentos vencida',
            'receivable.created' => 'Cobrança criada',
            'contract.activated' => 'Contrato ativado',
        ],
        'automation_action' => [
            'create_tasks_from_template' => 'Criar tarefas do modelo',
            'create_document_request' => 'Criar solicitação de documentos',
            'notify_organization_members' => 'Notificar a equipe',
            'send_message_template' => 'Enviar modelo de mensagem',
        ],
    ];

    /**
     * @var array<string, string>
     */
    private const AUDIT_ENTITIES = [
        'auth' => 'Acesso',
        'client' => 'Cliente',
        'client_contact' => 'Contato',
        'client_tag' => 'Etiqueta',
        'task' => 'Tarefa',
        'task_template' => 'Modelo de tarefas',
        'task_checklist_item' => 'Item de checklist',
        'deadline' => 'Prazo',
        'calendar_event' => 'Evento',
        'document' => 'Documento',
        'document_category' => 'Categoria de documento',
        'document_request' => 'Solicitação de documentos',
        'document_request_item' => 'Item da solicitação',
        'portal.document_request_item' => 'Item da solicitação (portal)',
        'finance.receivable' => 'Cobrança',
        'finance.payable' => 'Despesa',
        'finance.recurrence' => 'Recorrência',
        'organization' => 'Organização',
        'organization_member' => 'Membro da equipe',
        'organization_invitation' => 'Convite',
        'announcement' => 'Comunicado',
        'automation_rule' => 'Automação',
        'contract' => 'Contrato',
        'message_template' => 'Modelo de mensagem',
        'service_type' => 'Serviço',
        'report' => 'Relatório',
        'lead' => 'Lead',
        'proposal' => 'Proposta',
        'onboarding_template' => 'Template de onboarding',
        'platform.organization' => 'Organização (plataforma)',
        'platform.tenant' => 'Escritório (plataforma)',
        'platform.impersonation' => 'Impersonação',
    ];

    /**
     * @var array<string, string>
     */
    private const AUDIT_VERBS = [
        'created' => 'criado',
        'updated' => 'atualizado',
        'deleted' => 'removido',
        'paid' => 'pago',
        'cancelled' => 'cancelado',
        'canceled' => 'cancelado',
        'completed' => 'concluído',
        'assigned' => 'atribuído',
        'status_updated' => 'status alterado',
        'review_requested' => 'revisão solicitada',
        'review_approved' => 'revisão aprovada',
        'notes_recorded' => 'ata registrada',
        'tasks_created' => 'tarefas criadas',
        'version_created' => 'nova versão',
        'approved' => 'aprovado',
        'rejected' => 'recusado',
        'uploaded' => 'arquivo enviado',
        'activated' => 'ativado',
        'renewed' => 'renovado',
        'suspended' => 'suspenso',
        'reactivated' => 'reativado',
        'accepted' => 'aceito',
        'switched' => 'trocada',
        'paused' => 'pausada',
        'resumed' => 'retomada',
        'tag_attached' => 'etiqueta aplicada',
        'tag_detached' => 'etiqueta removida',
        'responsible_added' => 'responsável adicionado',
        'responsible_removed' => 'responsável removido',
        'access_updated' => 'acesso alterado',
        'charge_created' => 'cobrança emitida',
        'reminder_sent' => 'lembrete enviado',
        'renegotiated' => 'renegociada',
        'ticket_opened' => 'chamado aberto',
        'exported' => 'exportado',
        'login' => 'entrou',
        'logout' => 'saiu',
        'notes_updated' => 'observações atualizadas',
        'viewed' => 'visualizado',
        'provisioned' => 'criado',
        'started' => 'iniciada',
        'stopped' => 'encerrada',
    ];

    /**
     * @return array<string, array<string, string>>
     */
    public static function all(): array
    {
        return self::GROUPS;
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        return array_keys(self::GROUPS);
    }

    public static function has(string $group, string $value): bool
    {
        return isset(self::GROUPS[$group][$value]);
    }

    public static function label(string $group, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return self::GROUPS[$group][$value] ?? self::humanize($value);
    }

    /**
     * Turns an audit code such as `web.finance.receivable.paid` into "Cobrança: pago".
     */
    public static function auditAction(?string $code): string
    {
        if ($code === null || $code === '') {
            return '—';
        }

        $path = preg_replace('/^web\./', '', $code);
        $position = strrpos($path, '.');

        if ($position === false) {
            return self::humanize($path);
        }

        $entity = substr($path, 0, $position);
        $verb = substr($path, $position + 1);

        return (self::AUDIT_ENTITIES[$entity] ?? self::humanize($entity)).': '.(self::AUDIT_VERBS[$verb] ?? self::humanize($verb));
    }

    private static function humanize(string $value): string
    {
        return ucfirst(str_replace(['_', '.'], ' ', $value));
    }
}
