<?php

namespace Tests\Unit;

use App\Support\Labels;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Every enumerable constant declared on a model needs a Portuguese label in
 * App\Support\Labels, otherwise the UI falls back to a humanized raw value.
 */
class LabelsCoverageTest extends TestCase
{
    /**
     * Constant prefix => label groups that may define it.
     *
     * @var array<string, list<string>>
     */
    private const GROUPS = [
        'STATUS' => ['status'],
        'PRIORITY' => ['priority'],
        'CHANNEL' => ['channel'],
        'ROLE' => ['role'],
        'TYPE' => ['contact_type', 'client_type', 'finance_type', 'activity_type', 'charge_type', 'alert_type'],
        'STAGE' => ['lead_stage'],
        'ORIGIN' => ['lead_origin'],
        'DIRECTION' => ['direction'],
        'SOURCE' => ['document_source'],
        'BILLING' => ['billing_interval', 'billing_provider'],
        'FILTER' => ['batch_filter'],
        'FREQUENCY' => ['frequency'],
        'RISK' => ['risk'],
        'ACCESS' => ['access_policy'],
        'TRIGGER' => ['automation_trigger'],
    ];

    /**
     * Constants handled by dedicated presenters.
     *
     * @var list<string>
     */
    private const SKIPPED = [
        'InternalReminder::TYPE_',
        'GeneratedReport::TYPE_',
        'PlatformAuditLog::ACTION_',
        'AutomationRule::ACTION_',
    ];

    public function test_every_model_constant_has_a_label(): void
    {
        $missing = [];

        foreach (glob(dirname(__DIR__, 2).'/app/Models/*.php') as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            $reflection = new ReflectionClass($class);

            foreach ($reflection->getReflectionConstants() as $constant) {
                $name = $constant->getName();
                $value = $constant->getValue();

                if (! $constant->isPublic() || $constant->getDeclaringClass()->getName() !== $class || ! is_string($value)) {
                    continue;
                }

                $prefix = strtok($name, '_');

                if (! isset(self::GROUPS[$prefix]) || $this->skipped($reflection->getShortName(), $name)) {
                    continue;
                }

                $found = array_filter(self::GROUPS[$prefix], fn (string $group): bool => Labels::has($group, $value));

                if ($found === []) {
                    $missing[] = "{$reflection->getShortName()}::{$name} = '{$value}'";
                }
            }
        }

        $this->assertSame([], $missing, "Add these to App\\Support\\Labels:\n".implode("\n", $missing));
    }

    public function test_audit_actions_are_humanized(): void
    {
        $this->assertSame('Cobrança: pago', Labels::auditAction('web.finance.receivable.paid'));
        $this->assertSame('Cliente: criado', Labels::auditAction('client.created'));
        $this->assertSame('—', Labels::auditAction(null));
    }

    public function test_unknown_values_fall_back_to_a_readable_text(): void
    {
        $this->assertSame('Brand new', Labels::label('status', 'brand_new'));
        $this->assertSame('—', Labels::label('status', null));
    }

    private function skipped(string $class, string $constant): bool
    {
        foreach (self::SKIPPED as $skip) {
            if (str_starts_with("{$class}::{$constant}", $skip)) {
                return true;
            }
        }

        return false;
    }
}
