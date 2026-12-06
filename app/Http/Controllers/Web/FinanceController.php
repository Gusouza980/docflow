<?php

namespace App\Http\Controllers\Web;

use App\Actions\Finance\CreateReceivableAsaasCharge;
use App\Actions\Finance\GenerateReceivableRecurrences;
use App\Actions\Finance\NotifyOverdueReceivableToClient;
use App\Actions\Finance\RenegotiateReceivable;
use App\Actions\Finance\RestoreClientStanding;
use App\Actions\Organizations\RecordAuditLog;
use App\Exceptions\AsaasApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\RenegotiateReceivableRequest;
use App\Http\Requests\Web\StoreFinancialCategoryRequest;
use App\Http\Requests\Web\StorePayablePaymentRequest;
use App\Http\Requests\Web\StorePayableRequest;
use App\Http\Requests\Web\StoreReceivablePaymentRequest;
use App\Http\Requests\Web\StoreReceivableRecurrenceRequest;
use App\Http\Requests\Web\StoreReceivableReminderRequest;
use App\Http\Requests\Web\StoreReceivableRequest;
use App\Models\Client;
use App\Models\FinancialCategory;
use App\Models\OrganizationMember;
use App\Models\Payable;
use App\Models\Plan;
use App\Models\Receivable;
use App\Models\ReceivableCharge;
use App\Models\ReceivableRecurrence;
use App\Models\ReceivableReminder;
use App\Models\Ticket;
use App\Support\Billing\PlanLimitChecker;
use App\Support\WebOrganizationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class FinanceController extends Controller
{
    public function index(Request $request, WebOrganizationContext $webOrganizationContext): Response|RedirectResponse
    {
        $membership = $webOrganizationContext->membership($request);

        if (! $membership) {
            return redirect()->route('organizations.index')->with('error', 'Selecione uma organização para acessar o financeiro.');
        }

        abort_unless($this->canAccessFinance($membership), HttpResponse::HTTP_FORBIDDEN);

        $membership->loadMissing('organization.paymentGateway');

        $receivablesQuery = $this->receivableQuery($request, $membership);
        $payablesQuery = $this->payableQuery($request, $membership);

        $receivables = (clone $receivablesQuery)
            ->with(['client', 'category', 'charge'])
            ->withCount('reminders')
            ->orderBy('due_at')
            ->paginate(12, ['*'], 'receivables_page')
            ->withQueryString();

        $payables = (clone $payablesQuery)
            ->with(['client', 'category'])
            ->orderBy('due_at')
            ->paginate(12, ['*'], 'payables_page')
            ->withQueryString();

        return Inertia::render('Finance/Index', [
            'metrics' => [
                'open_receivables_cents' => (clone $receivablesQuery)->whereIn('status', [Receivable::STATUS_OPEN, Receivable::STATUS_PARTIAL])->sum(DB::raw('amount_cents - paid_amount_cents')),
                'overdue_receivables_cents' => (clone $receivablesQuery)->whereDate('due_at', '<', now()->toDateString())->whereIn('status', [Receivable::STATUS_OPEN, Receivable::STATUS_PARTIAL])->sum(DB::raw('amount_cents - paid_amount_cents')),
                'open_payables_cents' => (clone $payablesQuery)->whereIn('status', [Payable::STATUS_OPEN, Payable::STATUS_PARTIAL])->sum(DB::raw('amount_cents - paid_amount_cents')),
                'cash_balance_cents' => (clone $receivablesQuery)->where('status', Receivable::STATUS_PAID)->sum('paid_amount_cents') - (clone $payablesQuery)->where('status', Payable::STATUS_PAID)->sum('paid_amount_cents'),
            ],
            'receivables' => [
                'data' => $receivables->getCollection()->map(fn (Receivable $receivable): array => $this->receivableSummary($receivable)),
                'meta' => ['current_page' => $receivables->currentPage(), 'last_page' => $receivables->lastPage(), 'per_page' => $receivables->perPage(), 'total' => $receivables->total()],
            ],
            'payables' => [
                'data' => $payables->getCollection()->map(fn (Payable $payable): array => $this->payableSummary($payable)),
                'meta' => ['current_page' => $payables->currentPage(), 'last_page' => $payables->lastPage(), 'per_page' => $payables->perPage(), 'total' => $payables->total()],
            ],
            'categories' => FinancialCategory::query()
                ->whereBelongsTo($membership->organization)
                ->orderBy('name')
                ->get()
                ->map(fn (FinancialCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'type' => $category->type,
                    'is_active' => $category->is_active,
                ]),
            'recurrences' => ReceivableRecurrence::query()
                ->with('client')
                ->whereBelongsTo($membership->organization)
                ->orderByDesc('is_active')
                ->orderBy('next_due_date')
                ->get()
                ->map(fn (ReceivableRecurrence $recurrence): array => $this->recurrenceSummary($recurrence))
                ->values(),
            'filters' => [
                'status' => $request->string('status')->toString(),
                'client_id' => $request->string('client_id')->toString(),
                'receivable' => $request->string('receivable')->toString(),
            ],
            'options' => $this->options($membership),
            'payment_gateway' => $this->paymentGatewaySummary($membership),
        ]);
    }

    public function storeCategory(StoreFinancialCategoryRequest $request, WebOrganizationContext $webOrganizationContext): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);

        FinancialCategory::create([
            ...$request->validated(),
            'organization_id' => $membership->organization_id,
        ]);

        return redirect()->route('finance.index')->with('status', 'Categoria criada.');
    }

    public function storeReceivable(StoreReceivableRequest $request, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $receivable = Receivable::create([
            ...$request->validated(),
            'organization_id' => $membership->organization_id,
            'created_by_user_id' => $request->user()->id,
        ]);

        $auditLog->execute('web.finance.receivable.created', $request->user(), $membership->organization, $receivable, request: $request);

        return redirect()->route('finance.index')->with('status', 'Conta a receber criada.');
    }

    public function payReceivable(StoreReceivablePaymentRequest $request, Receivable $receivable, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog, RestoreClientStanding $restoreClientStanding): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        abort_if($receivable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);
        abort_if(in_array($receivable->status, [Receivable::STATUS_CANCELLED, Receivable::STATUS_PAID, Receivable::STATUS_RENEGOTIATED], true), HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        $data = $request->validated();
        abort_if($data['amount_cents'] > $receivable->balanceCents(), HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        DB::transaction(function () use ($request, $receivable, $data): void {
            $receivable->payments()->create([
                ...$data,
                'organization_id' => $receivable->organization_id,
                'received_by_user_id' => $request->user()->id,
            ]);

            $paid = $receivable->paid_amount_cents + $data['amount_cents'];
            $receivable->update([
                'paid_amount_cents' => $paid,
                'status' => $paid >= $receivable->amount_cents ? Receivable::STATUS_PAID : Receivable::STATUS_PARTIAL,
                'paid_at' => $paid >= $receivable->amount_cents ? $data['paid_at'] : null,
            ]);
        });

        $auditLog->execute('web.finance.receivable.paid', $request->user(), $receivable->organization, $receivable, request: $request);
        $restoreClientStanding->execute($receivable->client);

        return redirect()->route('finance.index')->with('status', 'Pagamento registrado.');
    }

    public function cancelReceivable(Request $request, Receivable $receivable, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog, RestoreClientStanding $restoreClientStanding): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        abort_if($receivable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);
        abort_if($receivable->status === Receivable::STATUS_PAID || $receivable->status === Receivable::STATUS_RENEGOTIATED, HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:255']]);
        $receivable->update([
            'status' => Receivable::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $data['cancellation_reason'],
        ]);

        $auditLog->execute('web.finance.receivable.cancelled', $request->user(), $receivable->organization, $receivable, request: $request);
        $restoreClientStanding->execute($receivable->client);

        return redirect()->route('finance.index')->with('status', 'Cobrança cancelada.');
    }

    public function storeRecurrence(
        StoreReceivableRecurrenceRequest $request,
        WebOrganizationContext $webOrganizationContext,
        RecordAuditLog $auditLog,
    ): RedirectResponse {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $this->assertFinanceAdvanced($membership);
        $data = $request->validated();
        $startDate = Carbon::parse($data['start_date']);

        $recurrence = ReceivableRecurrence::create([
            ...$data,
            'organization_id' => $membership->organization_id,
            'created_by_user_id' => $request->user()->id,
            'next_due_date' => $data['next_due_date'] ?? $this->initialDueDate($startDate, (int) $data['billing_day'])->toDateString(),
        ]);

        $auditLog->execute('web.finance.recurrence.created', $request->user(), $membership->organization, $recurrence, request: $request);

        return redirect()->route('finance.index')->with('status', 'Recorrência criada.');
    }

    public function generateRecurrence(
        ReceivableRecurrence $recurrence,
        Request $request,
        WebOrganizationContext $webOrganizationContext,
        GenerateReceivableRecurrences $generateReceivableRecurrences,
        RecordAuditLog $auditLog,
    ): RedirectResponse {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $this->assertFinanceAdvanced($membership);
        abort_if($recurrence->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);

        $generated = $generateReceivableRecurrences->execute($recurrence);

        $auditLog->execute(
            'web.finance.recurrence.generated',
            $request->user(),
            $membership->organization,
            $recurrence,
            ['generated_count' => count($generated)],
            $request,
        );

        $message = count($generated) > 0
            ? sprintf('%d cobrança(s) gerada(s) pela recorrência.', count($generated))
            : 'Nenhuma cobrança pendente para gerar neste momento.';

        return redirect()->route('finance.index')->with('status', $message);
    }

    public function renegotiateReceivable(
        RenegotiateReceivableRequest $request,
        Receivable $receivable,
        WebOrganizationContext $webOrganizationContext,
        RenegotiateReceivable $renegotiateReceivable,
        RecordAuditLog $auditLog,
    ): RedirectResponse {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $this->assertFinanceAdvanced($membership);
        abort_if($receivable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);

        $data = $request->validated();
        $replacement = $renegotiateReceivable->execute(
            $receivable,
            $request->user(),
            $data['renegotiation_reason'],
            collect($data)->except('renegotiation_reason')->all(),
        );

        $auditLog->execute('web.finance.receivable.renegotiated', $request->user(), $membership->organization, $receivable, [
            'replacement_id' => $replacement->id,
        ], $request);

        return redirect()->route('finance.index')->with('status', 'Cobrança renegociada. Nova cobrança criada.');
    }

    public function chargeReceivable(
        Request $request,
        Receivable $receivable,
        WebOrganizationContext $webOrganizationContext,
        CreateReceivableAsaasCharge $createReceivableAsaasCharge,
        RecordAuditLog $auditLog,
    ): RedirectResponse {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $this->assertFinanceAdvanced($membership);
        abort_if($receivable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);

        $billingType = strtoupper((string) $request->input('billing_type', ReceivableCharge::TYPE_PIX));

        try {
            $charge = $createReceivableAsaasCharge->execute($receivable, $billingType);
        } catch (InvalidArgumentException|AsaasApiException $exception) {
            return redirect()->route('finance.index')->with('error', $exception->getMessage());
        }

        $auditLog->execute('web.finance.receivable.charge_created', $request->user(), $membership->organization, $receivable, [
            'charge_id' => $charge->id,
            'billing_type' => $charge->billing_type,
        ], $request);

        return redirect()->route('finance.index')->with('status', $charge->billing_type === ReceivableCharge::TYPE_BOLETO
            ? 'Boleto gerado. O cliente já pode pagar no portal.'
            : 'Pix gerado. O cliente já pode pagar no portal.');
    }

    public function openReceivableTicket(
        Request $request,
        Receivable $receivable,
        WebOrganizationContext $webOrganizationContext,
        RecordAuditLog $auditLog,
    ): RedirectResponse {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        abort_if($receivable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);
        abort_if($receivable->client_id === null, HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        $ticket = Ticket::query()
            ->where('organization_id', $membership->organization_id)
            ->where('receivable_id', $receivable->id)
            ->whereNotIn('status', [Ticket::STATUS_RESOLVED, Ticket::STATUS_CLOSED])
            ->first();

        if ($ticket === null) {
            $ticket = Ticket::query()->create([
                'organization_id' => $membership->organization_id,
                'client_id' => $receivable->client_id,
                'receivable_id' => $receivable->id,
                'opened_by_user_id' => $request->user()->id,
                'title' => 'Cobrança: '.$receivable->description,
                'description' => 'Chamado aberto a partir da cobrança.',
                'visible_to_client' => false,
            ]);

            $auditLog->execute('web.finance.receivable.ticket_opened', $request->user(), $membership->organization, $ticket, [
                'receivable_id' => $receivable->id,
            ], $request);
        }

        return redirect()->route('clients.show', [
            'client' => $receivable->client_id,
            'tab' => 'tickets',
            'ticket' => $ticket->id,
        ]);
    }

    public function storeReceivableReminder(
        StoreReceivableReminderRequest $request,
        Receivable $receivable,
        WebOrganizationContext $webOrganizationContext,
        RecordAuditLog $auditLog,
        NotifyOverdueReceivableToClient $notifyOverdueReceivableToClient,
    ): RedirectResponse {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        abort_if($receivable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);
        abort_unless($receivable->isOverdue(), HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        $reminder = ReceivableReminder::create([
            ...$request->safe()->only(['channel', 'notes']),
            'organization_id' => $membership->organization_id,
            'receivable_id' => $receivable->id,
            'sent_by_user_id' => $request->user()->id,
            'sent_at' => now(),
        ]);

        if ($request->boolean('notify_client')) {
            $notifyOverdueReceivableToClient->execute($receivable, ignoreCooldown: true);
        }

        $auditLog->execute('web.finance.receivable.reminder_sent', $request->user(), $membership->organization, $receivable, [
            'reminder_id' => $reminder->id,
            'channel' => $reminder->channel,
            'notify_client' => $request->boolean('notify_client'),
        ], $request);

        return redirect()->route('finance.index')->with('status', 'Lembrete de cobrança registrado.');
    }

    public function storePayable(StorePayableRequest $request, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $payable = Payable::create([
            ...$request->validated(),
            'organization_id' => $membership->organization_id,
            'created_by_user_id' => $request->user()->id,
        ]);

        $auditLog->execute('web.finance.payable.created', $request->user(), $membership->organization, $payable, request: $request);

        return redirect()->route('finance.index')->with('status', 'Conta a pagar criada.');
    }

    public function payPayable(StorePayablePaymentRequest $request, Payable $payable, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        abort_if($payable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);
        abort_if($payable->status === Payable::STATUS_PAID, HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        $data = $request->validated();
        abort_if($data['amount_cents'] > $payable->balanceCents(), HttpResponse::HTTP_UNPROCESSABLE_ENTITY);

        DB::transaction(function () use ($request, $payable, $data): void {
            $payable->payments()->create([
                ...$data,
                'organization_id' => $payable->organization_id,
                'paid_by_user_id' => $request->user()->id,
            ]);

            $paid = $payable->paid_amount_cents + $data['amount_cents'];
            $payable->update([
                'paid_amount_cents' => $paid,
                'status' => $paid >= $payable->amount_cents ? Payable::STATUS_PAID : Payable::STATUS_PARTIAL,
                'paid_at' => $paid >= $payable->amount_cents ? $data['paid_at'] : null,
            ]);
        });

        $auditLog->execute('web.finance.payable.paid', $request->user(), $payable->organization, $payable, request: $request);

        return redirect()->route('finance.index')->with('status', 'Pagamento de despesa registrado.');
    }

    public function cancelPayable(Payable $payable, Request $request, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        abort_if($payable->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);

        if ($payable->status !== Payable::STATUS_OPEN || $payable->paid_amount_cents > 0) {
            return redirect()->route('finance.index')->with('error', 'Só despesas em aberto e sem pagamento podem ser canceladas.');
        }

        $payable->update(['status' => Payable::STATUS_CANCELLED]);
        $auditLog->execute('web.finance.payable.cancelled', $request->user(), $membership->organization, $payable, request: $request);

        return redirect()->route('finance.index')->with('status', 'Despesa cancelada.');
    }

    public function toggleRecurrence(ReceivableRecurrence $recurrence, Request $request, WebOrganizationContext $webOrganizationContext, RecordAuditLog $auditLog): RedirectResponse
    {
        $membership = $this->financeMembership($request, $webOrganizationContext);
        $this->assertFinanceAdvanced($membership);
        abort_if($recurrence->organization_id !== $membership->organization_id, HttpResponse::HTTP_NOT_FOUND);

        $recurrence->update(['is_active' => ! $recurrence->is_active]);
        $auditLog->execute($recurrence->is_active ? 'web.finance.recurrence.resumed' : 'web.finance.recurrence.paused', $request->user(), $membership->organization, $recurrence, request: $request);

        return redirect()->route('finance.index')->with('status', $recurrence->is_active ? 'Recorrência retomada.' : 'Recorrência pausada.');
    }

    private function receivableQuery(Request $request, OrganizationMember $membership): Builder
    {
        return Receivable::query()
            ->whereBelongsTo($membership->organization)
            ->when($request->integer('client_id'), fn (Builder $query, int $clientId) => $query->where('client_id', $clientId))
            ->when($request->integer('receivable'), fn (Builder $query, int $receivableId) => $query->whereKey($receivableId))
            ->when($request->string('status')->toString(), fn (Builder $query, string $status) => $query->where('status', $status));
    }

    private function payableQuery(Request $request, OrganizationMember $membership): Builder
    {
        return Payable::query()
            ->whereBelongsTo($membership->organization)
            ->when($request->integer('client_id'), fn (Builder $query, int $clientId) => $query->where('client_id', $clientId))
            ->when($request->string('status')->toString(), fn (Builder $query, string $status) => $query->where('status', $status));
    }

    private function receivableSummary(Receivable $receivable): array
    {
        return [
            'id' => $receivable->id,
            'description' => $receivable->description,
            'amount_cents' => $receivable->amount_cents,
            'paid_amount_cents' => $receivable->paid_amount_cents,
            'balance_cents' => $receivable->balanceCents(),
            'status' => $receivable->status,
            'due_at' => $receivable->due_at?->toDateString(),
            'is_overdue' => $receivable->isOverdue(),
            'can_renegotiate' => $receivable->canBeRenegotiated(),
            'reminders_count' => $receivable->reminders_count ?? 0,
            'renegotiated_to_id' => $receivable->renegotiated_to_receivable_id,
            'client' => ['id' => $receivable->client->id, 'name' => $receivable->client->display_name],
            'category' => $receivable->category ? ['id' => $receivable->category->id, 'name' => $receivable->category->name] : null,
            'charge' => $receivable->charge?->toPortalArray(),
            'can_charge' => in_array($receivable->status, [Receivable::STATUS_OPEN, Receivable::STATUS_PARTIAL], true),
        ];
    }

    /**
     * @return array{connected: bool, can_manage: bool}
     */
    private function paymentGatewaySummary(OrganizationMember $membership): array
    {
        $gateway = $membership->organization->paymentGateway;

        return [
            'connected' => $gateway?->isReady() ?? false,
            'can_manage' => $membership->isAdmin(),
        ];
    }

    private function payableSummary(Payable $payable): array
    {
        return [
            'id' => $payable->id,
            'description' => $payable->description,
            'vendor_name' => $payable->vendor_name,
            'amount_cents' => $payable->amount_cents,
            'paid_amount_cents' => $payable->paid_amount_cents,
            'balance_cents' => $payable->balanceCents(),
            'status' => $payable->status,
            'due_at' => $payable->due_at?->toDateString(),
            'is_reimbursable' => $payable->is_reimbursable,
            'client' => $payable->client ? ['id' => $payable->client->id, 'name' => $payable->client->display_name] : null,
            'category' => $payable->category ? ['id' => $payable->category->id, 'name' => $payable->category->name] : null,
        ];
    }

    private function recurrenceSummary(ReceivableRecurrence $recurrence): array
    {
        return [
            'id' => $recurrence->id,
            'description' => $recurrence->description,
            'amount_cents' => $recurrence->amount_cents,
            'billing_day' => $recurrence->billing_day,
            'frequency' => $recurrence->frequency,
            'next_due_date' => $recurrence->next_due_date?->toDateString(),
            'start_date' => $recurrence->start_date?->toDateString(),
            'end_date' => $recurrence->end_date?->toDateString(),
            'is_active' => $recurrence->is_active,
            'is_due' => $recurrence->isDueForGeneration(),
            'client' => ['id' => $recurrence->client->id, 'name' => $recurrence->client->display_name],
        ];
    }

    private function initialDueDate(Carbon $startDate, int $billingDay): Carbon
    {
        $dueDate = $startDate->copy()->day(min($billingDay, $startDate->daysInMonth));

        if ($dueDate->lt($startDate)) {
            $dueDate = $dueDate->addMonthNoOverflow()->day(min($billingDay, $dueDate->daysInMonth));
        }

        return $dueDate;
    }

    private function options(OrganizationMember $membership): array
    {
        return [
            'clients' => Client::query()->accessibleBy($membership)->whereBelongsTo($membership->organization)->orderBy('display_name')->get(['id', 'display_name'])->map(fn (Client $client): array => ['value' => $client->id, 'label' => $client->display_name])->values(),
            'categories' => FinancialCategory::query()->whereBelongsTo($membership->organization)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type'])->map(fn (FinancialCategory $category): array => ['value' => $category->id, 'label' => "{$category->name} ({$category->type})", 'type' => $category->type])->values(),
        ];
    }

    private function financeMembership(Request $request, WebOrganizationContext $webOrganizationContext): OrganizationMember
    {
        $membership = $webOrganizationContext->membership($request);
        abort_unless($membership && $this->canAccessFinance($membership), HttpResponse::HTTP_FORBIDDEN);

        return $membership;
    }

    private function canAccessFinance(OrganizationMember $membership): bool
    {
        return in_array($membership->role, [OrganizationMember::ROLE_ADMIN, OrganizationMember::ROLE_MANAGER, OrganizationMember::ROLE_FINANCE], true);
    }

    private function assertFinanceAdvanced(OrganizationMember $membership): void
    {
        if (! Plan::query()->exists()) {
            return;
        }

        app(PlanLimitChecker::class)->assertFeature($membership->organization, 'finance_advanced');
    }
}
