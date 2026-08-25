<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Database\Seeders;

use Illuminate\Database\Seeder;
use Voodflow\Voodflow\Models\Node;
use Voodflow\Voodflow\Models\Workflow;

/**
 * Realistic System Notification template on workflow Test01 (lab access alert).
 */
final class Test01LabAccessNotificationSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(Workflow::class)) {
            return;
        }

        $workflow = Workflow::query()->where('name', 'Test01')->where('status', 'active')->first();
        if ($workflow === null) {
            return;
        }

        $node = Node::query()
            ->where('workflow_id', $workflow->getKey())
            ->where('type', 'system_notification')
            ->first();

        if ($node === null) {
            return;
        }

        $config = is_array($node->config) ? $node->config : [];
        $config['label'] = 'Segnalazione formazione studente';
        $config['title'] = 'Formazione base — {{student.full_name}} ({{student.matricola}})';
        $config['body'] = <<<'BODY'
Segnalazione automatica dal form «{{form_name}}».

Regola: {{rule_name}}

STUDENTE
• Matricola: {{student.matricola}}
• Nome: {{student.full_name}}
• Email: {{student.email}}
• Livello formazione: {{student.training_level}}
• Scadenza formazione: {{student.training_expires_at}}

RICHIESTA
• Continua comunque: {{#if flags.continue_anyway}}Sì — proseguimento consapevole{{else}}No — blocco atteso{{/if}}

Dettaglio regola:
{{message}}
BODY;
        $config['status'] = 'warning';
        $config['icon'] = 'heroicon-o-exclamation-triangle';
        $config['channels'] = ['database', 'broadcast'];
        $config['dispatch_database_event'] = true;
        $config['duration_ms'] = 12000;
        $config['persistent'] = false;

        $node->update(['config' => $config]);
    }
}
