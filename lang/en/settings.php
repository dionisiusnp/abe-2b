<?php

return [

    'title' => 'Settings',
    'nav_llm' => 'LLM Integration',

    'llm' => [
        'title' => 'LLM Integration',
        'intro' => 'The AI option reads case photos and proposes a recommendation from the technical guidelines. The result is always a draft that an admin must approve. Core features work without AI.',
        'mode_note' => 'Only cloud mode is available. Shared hosting does not run its own AI model.',

        'section_connection' => 'Provider connection',
        'section_key' => 'API key',
        'section_status' => 'Status',

        'field_provider' => 'Provider',
        'field_provider_hint' => 'Pick a provider. Every option uses the same OpenAI-compatible API format.',
        'field_base_url' => 'Base URL',
        'field_base_url_hint' => 'Endpoint address without /chat/completions. Example: https://api.openai.com/v1',
        'field_model' => 'Model name',
        'field_model_hint' => 'Example: gpt-4o-mini. The model must accept image input.',
        'field_api_key' => 'API key',
        'field_api_key_hint_new' => 'The key is stored encrypted and never shown in full.',
        'field_api_key_hint_saved' => 'Stored key: :mask. Leave the field empty to keep the current key.',
        'field_api_key_hint_missing' => 'No stored key yet. The AI option stays off until you fill it in.',
        'field_api_key_unreadable' => 'The stored key cannot be read. APP_KEY may have changed. Fill in the key again.',
        'field_clear_key' => 'Remove the stored key',
        'field_active' => 'Enable the AI option',
        'field_active_hint' => 'When off, the AI analysis button is hidden and the server rejects AI requests.',

        'status_never' => 'Never tested.',
        'status_ok' => 'Connection succeeded on :date.',
        'status_failed' => 'Test failed on :date. Reason: :reason.',
        'status_active' => 'The AI option is on.',
        'status_inactive' => 'The AI option is off.',
        'status_unavailable' => 'The AI option is on but not ready: :reason.',

        'action_test' => 'Test connection',
        'action_test_hint' => 'Sends one small request without case data. The result is written to the audit log.',
        'action_save' => 'Save settings',

        'reasons' => [
            'inactive' => 'the AI option is off',
            'missing_key' => 'the API key is empty or unreadable',
            'missing_model' => 'the model name is empty',
            'unsupported_provider' => 'the provider is not supported',
            'invalid_key' => 'the provider rejected the API key',
            'timeout' => 'the provider did not answer before the timeout',
            'unreachable' => 'the endpoint cannot be reached',
            'rate_limited' => 'the provider quota is full',
            'invalid_response' => 'the provider reply cannot be read',
            'no_guideline' => 'no active technical guideline exists',
        ],

        'errors' => [
            'provider_required' => 'Pick a provider.',
            'base_url_required' => 'Base URL is required.',
            'base_url_invalid' => 'Base URL must be a full address, for example https://api.openai.com/v1.',
            'provider_unsupported' => 'That provider is not supported. Pick one from the list.',
            'model_required' => 'Model name is required.',
            'key_missing' => 'Fill in the API key and save before testing the connection.',
            'test_failed' => 'Connection failed: :reason.',
        ],

        'toasts' => [
            'saved' => 'LLM settings saved.',
            'test_ok' => 'Connected to the LLM provider.',
        ],
    ],

];
