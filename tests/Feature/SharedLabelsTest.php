<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SharedLabelsTest extends TestCase
{
    public function test_label_registry_is_shared_with_every_inertia_page(): void
    {
        $this->get('/style-guide')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('labels.priority.high', 'Alta')
                ->where('labels.status.in_progress', 'Em andamento')
                ->where('labels.role.readonly', 'Somente leitura')
                ->where('labels.channel.whatsapp', 'WhatsApp'));
    }
}
