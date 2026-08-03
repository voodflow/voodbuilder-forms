<?php

declare(strict_types=1);

return [
    'navigation' => [
        'group' => 'Forms',
        'label' => 'Forms',
        'data_sources' => 'Sorgenti dati form',
        'model_integrations' => 'Model integrations',
        'submissions' => 'Invii form',
        'fill' => 'Compila form',
    ],

    'model' => [
        'label' => 'Form',
        'plural' => 'Forms',
        'data_source' => 'Sorgente dati',
        'data_sources' => 'Sorgenti dati',
        'model_integration' => 'Model integration',
        'model_integrations' => 'Model integrations',
        'submission' => 'Invio',
        'submissions' => 'Invii',
    ],

    'data_sources' => [
        'model_integration' => [
            'section' => 'Model integration',
            'description' => 'Scegli una Model Integration di Forms. Value, label, search e meta derivano dai suoi essential fields.',
            'field' => 'Model integration',
            'helper' => 'Configura i modelli in Forms → Model integrations, poi selezionala qui.',
        ],
    ],

    'model_integrations' => [
        'sections' => [
            'details' => 'Dettagli integration',
        ],
        'fields' => [
            'model_class' => 'Classe modello',
            'model_alias' => 'Alias payload',
            'essential_fields' => 'Campi essenziali',
            'relations' => 'Relazioni',
            'relation_name' => 'Relazione',
            'relation_alias' => 'Alias',
            'relation_fields' => 'Campi relazione',
            'nested_relations' => 'Relazioni annidate',
            'expand_relation' => 'Relazione annidata',
            'fields_to_load' => 'Campi da caricare',
        ],
        'helpers' => [
            'model_alias' => 'Chiave breve opzionale per riferirsi a questa integration.',
            'nested_relations' => 'Eager-load di relazioni annidate e campi da esporre in meta.',
        ],
        'actions' => [
            'add_relation' => 'Aggiungi relazione',
        ],
    ],

    'tabs' => [
        'general' => 'Generale',
        'steps' => 'Steps / tab',
        'fields' => 'Campi',
        'checks' => 'Controlli / gate',
        'settings' => 'Impostazioni',
    ],

    'fields' => [
        'name' => 'Nome',
        'slug' => 'Slug',
        'description' => 'Descrizione',
        'enabled' => 'Abilitato',
        'workflow_id' => 'ID workflow',
        'workflow_id_help' => 'UUID workflow Voodflow opzionale. Per più workflow preferisci l\'evento FormSubmitted.',
        'fields' => 'Campi',
        'checks' => 'Controlli',
        'checks_help' => 'Regole di gate con token. Left/Right suggeriscono token dai campi e dalle meta delle sorgenti; puoi comunque digitare valori personalizzati.',
        'check_left' => 'Sinistra (Left)',
        'check_right' => 'Destra (Right)',
        'check_operator' => 'Operatore',
        'check_token_help' => 'Token: {{fields.nome}}, {{resolved.nome.value}}, {{resolved.nome.label}}, {{resolved.nome.meta.chiave}}. Scegli un suggerimento o digita un token / letterale.',
        'help' => 'Aiuto / didascalia',
        'help_help' => 'Testo breve sotto il campo.',
        'width' => 'Larghezza',
        'width_help' => 'Usa metà + metà (o terzi) per mettere i campi affiancati.',
        'width_full' => 'Riga intera',
        'width_half' => 'Metà (2 per riga)',
        'width_third' => 'Terzo (3 per riga)',
        'width_two_thirds' => 'Due terzi',
        'step' => 'Step / tab',
        'step_help' => 'Scegli uno step definito nella tab Steps / tab.',
        'step_none' => '— Nessuno —',
        'step_id_help' => 'Compilato automaticamente dalla label; modifica solo se ti serve una chiave stabile.',
        'steps' => 'Steps / tab',
        'steps_help' => 'Definisci qui gli step del wizard o le tab. Poi assegna ogni campo nella tab Campi.',
        'navigation' => 'Navigazione',
        'navigation_help' => 'Crea gli step sotto, poi assegna ogni campo a uno step nella tab Campi.',
        'layout_mode' => 'Modalità layout',
        'layout_mode_help' => 'La modalità canvas componibile arriva dopo: campi come blocchi editabili in pagina.',
        'layout_schema' => 'Automatico (da schema admin)',
        'layout_canvas' => 'Componibile (editor pagina) — in arrivo',
        'nav_none' => 'Pagina unica',
        'nav_steps' => 'Steps (wizard)',
        'nav_tabs' => 'Tab',
        'submit_label' => 'Etichetta pulsante invio',
        'intro_text' => 'Testo introduttivo',
        'intro_text_help' => 'Mostrato sopra i campi. Per testi ricchi intorno al form, usa blocchi Testo/Titolo nell\'editor pagina accanto a questa sezione.',
        'outro_text' => 'Testo finale',
        'available_in_editor' => 'Disponibile in editor pagina / front',
        'available_in_editor_help' => 'Off = solo backend: nascosto dall\'editor e bloccato sulle API pubbliche.',
        'available_in_editor_short' => 'Editor',
        'fillable_in_admin' => 'Compilabile in admin',
        'fillable_in_admin_help' => 'Lo staff può compilare il form da Compila form (stessi lookup, check ed eventi del front).',
        'fillable_in_admin_short' => 'Admin',
        'dynamic' => 'Dinamico',
        'dynamic_help' => 'Sorgente dati, mappa autofill e visibilità condizionale.',
        'actions' => 'Pulsanti azione',
        'actions_help' => 'Pulsanti a metà form (es. Verifica accesso). Esegue i check e emette FormActionTriggered — la logica sta in Voodflow.',
        'action_dispatch' => 'Emetti FormActionTriggered',
        'action_dispatch_help' => 'Permette a Voodflow (se installato) o listener host di reagire. Forms non esegue workflow.',
        'dispatch_event' => 'Emetti evento FormSubmitted',
        'dispatch_event_voodflow' => 'Emetti FormSubmitted (Voodflow / listener)',
        'allowed_embed_origins' => 'Origini embed consentite',
        'allowed_embed_origins_help' => 'Solo origini esatte (https://host[:port]). Niente wildcard. Il sito genitore non può leggere sessione/CSRF — usa un iframe, non uno script cross-origin.',
        'embed_snippet' => 'Snippet embed',
        'embed_snippet_need_slug' => 'Salva uno slug per vedere gli URL pubblici e lo snippet iframe.',
        'public_view_url' => 'Pagina standalone',
        'public_embed_url' => 'URL embed',
        'iframe_snippet_label' => 'Iframe partner',
        'embed_samesite_note' => 'Gli iframe cross-site richiedono cookie di terze parti per la sessione CSRF: l’host può impostare SESSION_SAME_SITE=none;Secure. Non disabilitare mai il CSRF per gli embed.',
    ],

    'sections' => [
        'public_embed' => 'Pagine pubbliche e embed',
        'public_embed_help' => 'HTML standalone su questo host (/forms/{slug}/view e /embed). I genitori iframe cross-site devono essere in lista. Allowlist vuota = solo same-origin. Serve Enabled + Disponibile sul front pubblico.',
    ],

    'actions' => [
        'add_field' => 'Aggiungi campo',
        'add_check' => 'Aggiungi controllo',
        'add_step' => 'Aggiungi step',
        'add_action' => 'Aggiungi pulsante azione',
    ],

    'fill' => [
        'title' => 'Compila form',
        'hint' => 'Form con “Compilabile in admin”. Stessi lookup, check ed eventi del front.',
        'open' => 'Compila',
    ],

    'editor' => [
        'title' => 'Forms',
        'hint' => 'Inserisci un blocco form gestito, poi scegli il form in admin.',
        'empty' => 'Nessun form ancora — creane uno in Forms.',
        'placeholder' => 'Form gestito',
        'block_label' => 'Form gestito',
    ],

    'orphan' => [
        'title' => 'Dati senza modulo Forms',
        'body' => 'Trovati dati Forms salvati, ma il modulo è disabilitato. Riabilita il modulo (o installa vforms) per gestirli di nuovo.',
    ],
];
