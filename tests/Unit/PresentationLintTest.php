<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Keeps the presentation layer honest: templates must not print raw enum values
 * (`low`, `in_progress`) or raw dates (`2026-12-05`). Ask the label registry
 * (`useLabels`, `*_label`) and render dates through <DisplayDate>.
 */
class PresentationLintTest extends TestCase
{
    /**
     * Free-text fields that look like enums but are typed by users.
     *
     * @var list<string>
     */
    private const ALLOWED_RAW_ENUM = [
        'Pages/Deadlines/Index.vue' => 'row.type',
    ];

    public function test_templates_do_not_print_raw_enum_values(): void
    {
        $violations = [];

        foreach ($this->interpolations() as [$file, $line, $expression]) {
            if (str_starts_with($expression, 'page.props.flash')) {
                continue;
            }

            if (! preg_match('/^[\w.?]+\.(status|priority|type|channel|role|stage|risk_level|direction|source|urgency)$/', $expression)) {
                continue;
            }

            if (isset(self::ALLOWED_RAW_ENUM[$file]) && str_contains($expression, self::ALLOWED_RAW_ENUM[$file])) {
                continue;
            }

            $violations[] = "{$file}:{$line}  {{ {$expression} }}";
        }

        $this->assertSame([], $violations, "Raw enum values in templates. Use *_label or useLabels():\n".implode("\n", $violations));
    }

    public function test_templates_do_not_print_raw_dates(): void
    {
        $violations = [];

        foreach ($this->interpolations() as [$file, $line, $expression]) {
            if (! preg_match('/\.\w*(_at|_date|_end)\b/', $expression)) {
                continue;
            }

            if (preg_match('/format|DisplayDate|toLocale|\.length|\?\s*\'|===|!==|&&|\bv-if\b/', $expression)) {
                continue;
            }

            $violations[] = "{$file}:{$line}  {{ {$expression} }}";
        }

        $this->assertSame([], $violations, "Raw dates in templates. Wrap them in <DisplayDate>:\n".implode("\n", $violations));
    }

    /**
     * @return iterable<array{0: string, 1: int, 2: string}>
     */
    private function interpolations(): iterable
    {
        $root = dirname(__DIR__, 2).'/resources/js';

        foreach (['Pages', 'Components'] as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$directory}"));

            foreach ($iterator as $file) {
                $path = str_replace('\\', '/', $file->getPathname());

                if ($file->getExtension() !== 'vue' || str_contains($path, 'StyleGuide')) {
                    continue;
                }

                $source = file_get_contents($path);
                $template = substr($source, (int) strpos($source, '<template'));
                $relative = substr($path, strlen($root) + 1);

                foreach (explode("\n", $template) as $index => $line) {
                    if (preg_match_all('/\{\{\s*(.+?)\s*\}\}/', $line, $matches)) {
                        foreach ($matches[1] as $expression) {
                            yield [$relative, $index + 1, $expression];
                        }
                    }
                }
            }
        }
    }
}
