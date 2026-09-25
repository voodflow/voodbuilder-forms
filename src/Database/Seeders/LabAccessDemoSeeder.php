<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Voodflow\Vforms\Enums\DataSourceDriver;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\FormRuleAst;
use Voodflow\Vforms\Support\FormSchemaDefaults;

/**
 * Demo lab-access: static data sources + IF→THEN rules on raw meta columns
 * (training_level, training_expires_at). No host callbacks / app/Forms.
 *
 * Fixtures: resources/demo/lab-access/{people,labs}.json
 */
class LabAccessDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDataSources();
        $this->seedForm();
    }

    private function fixturesPath(string $file): string
    {
        return dirname(__DIR__, 3) . '/resources/demo/lab-access/' . $file;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadJsonList(string $file): array
    {
        $path = $this->fixturesPath($file);
        if (! File::isFile($path)) {
            $this->command?->warn('Lab-access fixture missing: ' . $path);

            return [];
        }

        /** @var mixed $decoded */
        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    }

    /**
     * @return list<array{value: string, label: string, meta: array<string, mixed>}>
     */
    private function peopleRows(string $roleType): array
    {
        $out = [];
        foreach ($this->loadJsonList('people.json') as $row) {
            if ((string) ($row['role_type'] ?? '') !== $roleType) {
                continue;
            }
            $matricola = trim((string) ($row['matricola'] ?? ''));
            if ($matricola === '') {
                continue;
            }
            $first = (string) ($row['first_name'] ?? '');
            $last = (string) ($row['last_name'] ?? '');
            $label = trim($matricola . ' — ' . $first . ' ' . $last);
            if (trim($label) === '—' || $label === $matricola . ' —') {
                $label = $matricola;
            }

            $out[] = [
                'value' => $matricola,
                'label' => $label,
                'meta' => [
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => (string) ($row['email'] ?? ''),
                    'matricola' => $matricola,
                    'role_type' => $roleType,
                    'training_level' => isset($row['training_level']) ? (int) $row['training_level'] : 0,
                    'training_expires_at' => $row['training_expires_at'] ?? null,
                ],
            ];
        }

        return $out;
    }

    /**
     * @return list<array{value: string, label: string, meta: array<string, mixed>}>
     */
    private function labRows(): array
    {
        $out = [];
        foreach ($this->loadJsonList('labs.json') as $row) {
            if (! isset($row['value'])) {
                continue;
            }
            $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
            $meta['required_level'] = (int) ($meta['required_level'] ?? 0);

            $out[] = [
                'value' => (string) $row['value'],
                'label' => (string) ($row['label'] ?? $row['value']),
                'meta' => $meta,
            ];
        }

        return $out;
    }

    private function seedDataSources(): void
    {
        $peopleMetaKeys = [
            'first_name',
            'last_name',
            'email',
            'matricola',
            'role_type',
            'training_level',
            'training_expires_at',
        ];

        FormDataSource::query()->updateOrCreate(
            ['slug' => 'lab-access-students'],
            [
                'name' => 'Studenti (matricola)',
                'driver' => DataSourceDriver::Static,
                'enabled' => true,
                'description' => 'Catalogo statico demo — matricole S… (meta grezze: training_level, training_expires_at).',
                'config' => [
                    'rows' => $this->peopleRows('studente'),
                    'meta_keys' => $peopleMetaKeys,
                ],
            ],
        );

        FormDataSource::query()->updateOrCreate(
            ['slug' => 'lab-access-teachers'],
            [
                'name' => 'Docenti (matricola)',
                'driver' => DataSourceDriver::Static,
                'enabled' => true,
                'description' => 'Catalogo statico demo — matricole D… (meta grezze: training_level, training_expires_at).',
                'config' => [
                    'rows' => $this->peopleRows('docente'),
                    'meta_keys' => $peopleMetaKeys,
                ],
            ],
        );

        FormDataSource::query()->updateOrCreate(
            ['slug' => 'lab-access-labs'],
            [
                'name' => 'Locali / laboratori',
                'driver' => DataSourceDriver::Static,
                'enabled' => true,
                'description' => 'Catalogo statico demo locali (required_level 0–10).',
                'config' => [
                    'rows' => $this->labRows(),
                    'meta_keys' => ['kind', 'required_level', 'building'],
                ],
            ],
        );
    }

    private function seedForm(): void
    {
        $slug = 'accesso-locali-tesi';

        $personMeta = [
            'first_name' => 'first_name',
            'last_name' => 'last_name',
            'email' => 'email',
            'training_level' => 'training_level',
            'training_expires_at' => 'training_expires_at',
        ];

        $labMeta = [
            'required_level' => 'required_level',
            'kind' => 'kind',
            'building' => 'building',
        ];

        $schema = FormSchemaDefaults::schema();
        $schema['settings'] = array_merge($schema['settings'], [
            'navigation' => 'steps',
            'fillable_in_admin' => true,
            'available_in_editor' => false,
            'store_submissions' => true,
            'dispatch_event' => true,
            'submit_label' => 'Invia richiesta accesso',
            'intro_text' => 'Richiesta accesso locali per tesi. Regole su training_level e training_expires_at (colonne grezze).',
            'blocked_message' => 'Non puoi proseguire: verifica formazione studente/docente e livello richiesto dal locale.',
            'success_message' => 'Richiesta registrata. Una notifica email è stata inviata.',
            'after_submit' => 'reset',
            'notifications' => [
                'enabled' => true,
                'to' => 'test@example.com',
                'subject' => 'Nuova richiesta accesso locali',
                'reply_to' => null,
            ],
        ]);

        $schema['steps'] = [
            [
                'id' => 'studente',
                'label' => 'Studente',
                'description' => 'Inserisci la matricola: i dati e la formazione si caricano automaticamente. Serve almeno livello 1 e formazione non scaduta.',
            ],
            [
                'id' => 'docente',
                'label' => 'Docente',
                'description' => 'Inserisci la matricola: i dati e la formazione si caricano automaticamente. Serve almeno livello 1 e formazione non scaduta.',
            ],
            [
                'id' => 'locali',
                'label' => 'Locali',
                'description' => 'Scegli uno o più locali. Sotto vedi subito se lo studente ha il livello richiesto per ciascuno.',
            ],
        ];

        $trainingSummaryTpl = static fn (string $prefix): string => <<<TPL
La formazione di {{resolved.{$prefix}.meta.first_name}} {{resolved.{$prefix}.meta.last_name}}, matricola {{resolved.{$prefix}.value}}:
livello {{resolved.{$prefix}.meta.training_level}}, scadenza {{resolved.{$prefix}.meta.training_expires_at}}.
TPL;

        $continueVisibility = static fn (string $prefix): array => [
            'mode' => 'when',
            'logic' => 'or',
            'rules' => [
                [
                    'field' => "resolved.{$prefix}.meta.training_level",
                    'operator' => 'lt',
                    'value' => 1,
                ],
                [
                    'field' => "resolved.{$prefix}.meta.training_expires_at",
                    'operator' => 'date_before',
                    'value' => 'today',
                ],
            ],
        ];

        $schema['fields'] = [
            array_replace(FormSchemaDefaults::field('student_matricola', 'verify'), [
                'label' => 'Studente',
                'placeholder' => 'Matricola, es. S10001',
                'help' => 'Verifica tramite matricola (demo: S10001…). Il soggetto della regola è lo studente.',
                'step' => 'studente',
                'required' => true,
                'width' => 'full',
                'data_source' => 'lab-access-students',
                'data_source_mode' => 'lookup',
                'meta_paths' => $personMeta,
                'fill_map' => [
                    'student_first_name' => 'first_name',
                    'student_last_name' => 'last_name',
                    'student_email' => 'email',
                    'student_training_level' => 'training_level',
                    'student_training_expires_at' => 'training_expires_at',
                ],
                'verify_label' => 'Verifica studente',
                'verify_run_checks' => true,
                'verify_success_message' => 'Studente trovato.',
                'verify_error_message' => 'Matricola studente non trovata.',
            ]),
            array_replace(FormSchemaDefaults::field('student_training_summary', 'textarea'), [
                'label' => 'Formazione',
                'placeholder' => 'Verifica la matricola per vedere livello e scadenza.',
                'step' => 'studente',
                'width' => 'full',
                'ui' => 'info',
                'display_template' => $trainingSummaryTpl('student_matricola'),
                'attrs' => [
                    'readonly' => 'readonly',
                    'rows' => '1',
                    'tabindex' => '-1',
                ],
            ]),
            array_replace(FormSchemaDefaults::field('student_first_name', 'text'), [
                'label' => 'Nome',
                'step' => 'studente',
                'width' => 'half',
                'attrs' => ['readonly' => 'readonly'],
            ]),
            array_replace(FormSchemaDefaults::field('student_last_name', 'text'), [
                'label' => 'Cognome',
                'step' => 'studente',
                'width' => 'half',
                'attrs' => ['readonly' => 'readonly'],
            ]),
            array_replace(FormSchemaDefaults::field('student_email', 'email'), [
                'label' => 'Email',
                'step' => 'studente',
                'width' => 'half',
                'attrs' => ['readonly' => 'readonly'],
            ]),
            array_replace(FormSchemaDefaults::field('student_training_level', 'hidden'), [
                'label' => 'Livello formazione sicurezza',
                'step' => 'studente',
                'default' => '',
            ]),
            array_replace(FormSchemaDefaults::field('student_training_expires_at', 'hidden'), [
                'label' => 'Scadenza formazione',
                'step' => 'studente',
                'default' => '',
            ]),
            array_replace(FormSchemaDefaults::field('continue_anyway', 'checkbox'), [
                'label' => 'Continua comunque',
                'help' => 'Riconosco che i dati di formazione non sono aggiornati o sufficienti. Resta registrato nella richiesta.',
                'step' => 'studente',
                'required' => false,
                'width' => 'full',
                'visibility' => $continueVisibility('student_matricola'),
            ]),
            array_replace(FormSchemaDefaults::field('continue_anyway_note', 'textarea'), [
                'label' => 'Note (continua comunque — studente)',
                'placeholder' => 'Motiva perché prosegui nonostante la formazione non valida…',
                'help' => 'Obbligatoria se spunti "Continua comunque". Resta registrata nella richiesta.',
                'step' => 'studente',
                'required' => true,
                'width' => 'full',
                'attrs' => ['rows' => '3'],
                'visibility' => [
                    'mode' => 'when',
                    'logic' => 'and',
                    'rules' => [
                        ['field' => 'continue_anyway', 'operator' => 'is_true', 'value' => null],
                    ],
                ],
            ]),
            array_replace(FormSchemaDefaults::field('teacher_matricola', 'verify'), [
                'label' => 'Docente',
                'placeholder' => 'Matricola, es. D20001',
                'help' => 'Verifica tramite matricola (demo: D20001…). Il soggetto della regola è il docente.',
                'step' => 'docente',
                'required' => true,
                'width' => 'full',
                'data_source' => 'lab-access-teachers',
                'data_source_mode' => 'lookup',
                'meta_paths' => $personMeta,
                'fill_map' => [
                    'teacher_first_name' => 'first_name',
                    'teacher_last_name' => 'last_name',
                    'teacher_email' => 'email',
                    'teacher_training_level' => 'training_level',
                    'teacher_training_expires_at' => 'training_expires_at',
                ],
                'verify_label' => 'Verifica docente',
                'verify_run_checks' => true,
                'verify_success_message' => 'Docente trovato.',
                'verify_error_message' => 'Matricola docente non trovata.',
            ]),
            array_replace(FormSchemaDefaults::field('teacher_training_summary', 'textarea'), [
                'label' => 'Formazione',
                'placeholder' => 'Verifica la matricola per vedere livello e scadenza.',
                'step' => 'docente',
                'width' => 'full',
                'ui' => 'info',
                'display_template' => $trainingSummaryTpl('teacher_matricola'),
                'attrs' => [
                    'readonly' => 'readonly',
                    'rows' => '1',
                    'tabindex' => '-1',
                ],
            ]),
            array_replace(FormSchemaDefaults::field('teacher_first_name', 'text'), [
                'label' => 'Nome',
                'step' => 'docente',
                'width' => 'half',
                'attrs' => ['readonly' => 'readonly'],
            ]),
            array_replace(FormSchemaDefaults::field('teacher_last_name', 'text'), [
                'label' => 'Cognome',
                'step' => 'docente',
                'width' => 'half',
                'attrs' => ['readonly' => 'readonly'],
            ]),
            array_replace(FormSchemaDefaults::field('teacher_email', 'email'), [
                'label' => 'Email',
                'step' => 'docente',
                'width' => 'half',
                'attrs' => ['readonly' => 'readonly'],
            ]),
            array_replace(FormSchemaDefaults::field('teacher_training_level', 'hidden'), [
                'label' => 'Livello formazione sicurezza',
                'step' => 'docente',
                'default' => '',
            ]),
            array_replace(FormSchemaDefaults::field('teacher_training_expires_at', 'hidden'), [
                'label' => 'Scadenza formazione',
                'step' => 'docente',
                'default' => '',
            ]),
            array_replace(FormSchemaDefaults::field('continue_anyway_teacher', 'checkbox'), [
                'label' => 'Continua comunque',
                'help' => 'Riconosco che i dati di formazione non sono aggiornati o sufficienti. Resta registrato nella richiesta.',
                'step' => 'docente',
                'required' => false,
                'width' => 'full',
                'visibility' => $continueVisibility('teacher_matricola'),
            ]),
            array_replace(FormSchemaDefaults::field('continue_anyway_teacher_note', 'textarea'), [
                'label' => 'Note (continua comunque — docente)',
                'placeholder' => 'Motiva perché prosegui nonostante la formazione non valida…',
                'help' => 'Obbligatoria se spunti "Continua comunque". Resta registrata nella richiesta.',
                'step' => 'docente',
                'required' => true,
                'width' => 'full',
                'attrs' => ['rows' => '3'],
                'visibility' => [
                    'mode' => 'when',
                    'logic' => 'and',
                    'rules' => [
                        ['field' => 'continue_anyway_teacher', 'operator' => 'is_true', 'value' => null],
                    ],
                ],
            ]),
            array_replace(FormSchemaDefaults::field('labs', 'tags'), [
                'label' => 'Locali richiesti',
                'placeholder' => 'Cerca e aggiungi un locale…',
                'help' => 'Digita per filtrare. I check e la tabella si aggiornano alla selezione.',
                'step' => 'locali',
                'required' => true,
                'width' => 'full',
                'data_source' => 'lab-access-labs',
                'data_source_mode' => 'search',
                'meta_paths' => $labMeta,
                'verify_label' => '',
            ]),
            array_replace(FormSchemaDefaults::field('labs_student_access', 'comparison_list'), [
                'label' => 'Esito accesso per locale',
                'help' => 'Aggiornato automaticamente alla selezione dei locali (e dopo verifica studente).',
                'step' => 'locali',
                'width' => 'full',
                'source_field' => 'labs',
                'compare_left' => '{{resolved.student_matricola.meta.training_level}}',
                'compare_meta' => 'required_level',
                'operator' => 'gte',
                'display' => 'table',
                'column_item' => 'Locale',
                'column_meta' => 'Livello richiesto',
                'column_result' => 'Esito',
                'extra_columns' => [
                    [
                        'label' => 'Livello studente',
                        'value' => '{{resolved.student_matricola.meta.training_level}}',
                    ],
                    [
                        'label' => 'Livello docente',
                        'value' => '{{resolved.teacher_matricola.meta.training_level}}',
                    ],
                    [
                        'label' => 'Motivazione',
                        'value' => '',
                        'value_pass' => '',
                        'value_fail' => 'livello formazione inadeguato',
                        'value_bypass' => 'garantito manualmente',
                        'value_rules' => [
                            [
                                'left' => '{{resolved.student_matricola.meta.training_expires_at}}',
                                'operator' => 'date_before',
                                'right' => 'today',
                                'value' => 'scadenza formazione studente',
                                'mode' => 'append',
                            ],
                            [
                                'left' => '{{resolved.teacher_matricola.meta.training_expires_at}}',
                                'operator' => 'date_before',
                                'right' => 'today',
                                'value' => 'scadenza formazione docente',
                                'mode' => 'append',
                            ],
                        ],
                    ],
                ],
                'result_pass' => 'studente può accedere',
                'result_fail' => 'studente non può accedere',
                'result_bypass' => 'garantito manualmente',
                'bypass_fields' => ['continue_anyway_labs'],
                'empty_text' => 'Seleziona almeno un locale per vedere l\'esito.',
                'visibility' => [
                    'mode' => 'when',
                    'logic' => 'and',
                    'rules' => [
                        ['field' => 'labs', 'operator' => 'is_not_empty', 'value' => null],
                    ],
                ],
            ]),
            array_replace(FormSchemaDefaults::field('continue_anyway_labs', 'checkbox'), [
                'label' => 'Continua comunque',
                'help' => 'Riconosco che lo studente e/o il docente non hanno il livello richiesto per uno o più locali. Resta registrato nella richiesta.',
                'step' => 'locali',
                'required' => false,
                'width' => 'full',
                'visibility' => [
                    'mode' => 'when',
                    'logic' => 'or',
                    'rules' => [
                        [
                            'field' => '{{resolved.student_matricola.meta.training_level}}',
                            'operator' => 'not_gte_all',
                            'value' => '{{resolved.labs.meta.required_level}}',
                        ],
                        [
                            'field' => '{{resolved.teacher_matricola.meta.training_level}}',
                            'operator' => 'not_gte_all',
                            'value' => '{{resolved.labs.meta.required_level}}',
                        ],
                    ],
                ],
            ]),
            array_replace(FormSchemaDefaults::field('continue_anyway_labs_note', 'textarea'), [
                'label' => 'Note (continua comunque — locali)',
                'placeholder' => 'Motiva perché prosegui nonostante il livello insufficiente per uno o più locali…',
                'help' => 'Obbligatoria se spunti "Continua comunque". Resta registrata nella richiesta.',
                'step' => 'locali',
                'required' => true,
                'width' => 'full',
                'attrs' => ['rows' => '3'],
                'visibility' => [
                    'mode' => 'when',
                    'logic' => 'and',
                    'rules' => [
                        ['field' => 'continue_anyway_labs', 'operator' => 'is_true', 'value' => null],
                    ],
                ],
            ]),
        ];

        $schema['rules'] = $this->labAccessRules();
        unset($schema['checks']);

        Form::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => 'Accesso locali per tesi',
                'description' => 'Demo: studente + docente + tags locali con gte_all e bypass checkbox (vforms, static data sources).',
                'enabled' => true,
                'schema' => $schema,
            ],
        );

        $variants = [
            'accesso-locali-steps' => ['name' => 'Accesso locali — Steps', 'navigation' => 'steps'],
            'accesso-locali-tabs' => ['name' => 'Accesso locali — Tabs', 'navigation' => 'tabs'],
            'accesso-locali-single' => ['name' => 'Accesso locali — Single page', 'navigation' => 'none'],
        ];

        foreach ($variants as $variantSlug => $meta) {
            $variantSchema = $schema;
            $variantSchema['settings']['navigation'] = $meta['navigation'];

            Form::query()->updateOrCreate(
                ['slug' => $variantSlug],
                [
                    'name' => $meta['name'],
                    'description' => 'Demo (stesso contenuto di "' . $slug . '", navigation=' . $meta['navigation'] . ').',
                    'enabled' => true,
                    'schema' => $variantSchema,
                ],
            );
        }

        $this->relabelLabAccessVerifyFields();
    }

    /**
     * Keep verify field labels as subject names on every accesso-locali* form
     * (including older flow-demo copies not recreated above).
     */
    private function relabelLabAccessVerifyFields(): void
    {
        $map = [
            'student_matricola' => [
                'label' => 'Studente',
                'placeholder' => 'Matricola, es. S10001',
                'help' => 'Verifica tramite matricola (demo: S10001…). Il soggetto della regola è lo studente.',
            ],
            'teacher_matricola' => [
                'label' => 'Docente',
                'placeholder' => 'Matricola, es. D20001',
                'help' => 'Verifica tramite matricola (demo: D20001…). Il soggetto della regola è il docente.',
            ],
        ];

        Form::query()
            ->where('slug', 'like', 'accesso-locali%')
            ->orderBy('id')
            ->each(function (Form $form) use ($map): void {
                $schema = is_array($form->schema) ? $form->schema : [];
                $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
                $changed = false;

                foreach ($fields as $i => $field) {
                    if (! is_array($field)) {
                        continue;
                    }
                    $name = (string) ($field['name'] ?? '');
                    if (! isset($map[$name])) {
                        continue;
                    }
                    foreach ($map[$name] as $key => $value) {
                        if (($field[$key] ?? null) !== $value) {
                            $field[$key] = $value;
                            $changed = true;
                        }
                    }
                    $fields[$i] = $field;
                }

                if (! $changed) {
                    return;
                }

                $schema['fields'] = $fields;
                $form->schema = $schema;
                $form->save();
            });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function labAccessRules(): array
    {
        $block = static function (
            string $id,
            string $name,
            array $conditions,
            string $message,
            string $logic = 'and',
        ): array {
            return FormRuleAst::normalizeRule([
                'id' => $id,
                'name' => $name,
                'conditions' => [
                    'operator' => $logic,
                    'rules' => $conditions,
                ],
                'actions' => [
                    ['type' => 'block', 'message' => $message],
                ],
                'evaluate_on' => ['on_change', 'on_submit'],
            ]) ?? FormRuleAst::emptyRule($id);
        };

        $warn = static function (
            string $id,
            string $name,
            array $conditions,
            string $message,
        ): array {
            return FormRuleAst::normalizeRule([
                'id' => $id,
                'name' => $name,
                'conditions' => [
                    'operator' => 'and',
                    'rules' => $conditions,
                ],
                'actions' => [
                    ['type' => 'warn', 'message' => $message],
                ],
                'evaluate_on' => ['on_change'],
            ]) ?? FormRuleAst::emptyRule($id);
        };

        return [
            $block('student_base_training', 'Formazione base studente (o bypass)', [
                ['field' => '{{resolved.student_matricola.meta.training_level}}', 'operator' => 'lt', 'value' => 1],
                ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
            ], 'Lo studente non ha completato la formazione base (livello < 1). Spunta "Continua comunque" per proseguire consapevolmente.'),
            $block('student_training_expired', 'Formazione studente non scaduta (o bypass)', [
                ['field' => '{{resolved.student_matricola.meta.training_expires_at}}', 'operator' => 'date_before', 'value' => 'today'],
                ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
            ], 'La formazione dello studente è scaduta. Spunta "Continua comunque" per proseguire consapevolmente.'),
            $block('teacher_base_training', 'Formazione base docente (o bypass)', [
                ['field' => '{{resolved.teacher_matricola.meta.training_level}}', 'operator' => 'lt', 'value' => 1],
                ['field' => '{{fields.continue_anyway_teacher}}', 'operator' => 'is_false'],
            ], 'Il docente non ha completato la formazione base (livello < 1). Spunta "Continua comunque" per proseguire consapevolmente.'),
            $block('teacher_training_expired', 'Formazione docente non scaduta (o bypass)', [
                ['field' => '{{resolved.teacher_matricola.meta.training_expires_at}}', 'operator' => 'date_before', 'value' => 'today'],
                ['field' => '{{fields.continue_anyway_teacher}}', 'operator' => 'is_false'],
            ], 'La formazione del docente è scaduta. Spunta "Continua comunque" per proseguire consapevolmente.'),
            $warn('student_training_expires_soon', 'Avviso: formazione studente in scadenza', [
                ['field' => '{{resolved.student_matricola.meta.training_expires_at}}', 'operator' => 'within_days', 'value' => 30],
            ], 'La formazione dello studente scade entro 30 giorni.'),
            $warn('teacher_training_expires_soon', 'Avviso: formazione docente in scadenza', [
                ['field' => '{{resolved.teacher_matricola.meta.training_expires_at}}', 'operator' => 'within_days', 'value' => 30],
            ], 'La formazione del docente scade entro 30 giorni.'),
            $block('labs_student_level', 'Locali — livello studente (o bypass)', [
                ['field' => '{{resolved.student_matricola.meta.training_level}}', 'operator' => 'not_gte_all', 'value' => '{{resolved.labs.meta.required_level}}'],
                ['field' => '{{fields.continue_anyway}}', 'operator' => 'is_false'],
                ['field' => '{{fields.continue_anyway_labs}}', 'operator' => 'is_false'],
            ], 'Lo studente non ha il livello richiesto per uno o più locali selezionati. Spunta "Continua comunque" in questo passaggio per garantire l\'accesso manualmente.'),
            $block('labs_teacher_level', 'Locali — livello docente (o bypass)', [
                ['field' => '{{resolved.teacher_matricola.meta.training_level}}', 'operator' => 'not_gte_all', 'value' => '{{resolved.labs.meta.required_level}}'],
                ['field' => '{{fields.continue_anyway_teacher}}', 'operator' => 'is_false'],
                ['field' => '{{fields.continue_anyway_labs}}', 'operator' => 'is_false'],
            ], 'Il docente non ha il livello richiesto per uno o più locali. Spunta "Continua comunque" in questo passaggio per garantire l\'accesso manualmente.'),
        ];
    }
}
