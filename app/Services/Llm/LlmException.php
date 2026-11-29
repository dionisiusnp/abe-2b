<?php

namespace App\Services\Llm;

use RuntimeException;

/**
 * Kegagalan integrasi LLM dengan alasan yang bisa dipetakan ke pesan UI.
 * Tidak pernah dilempar sebagai error 500 — controller menangkapnya dan
 * mengembalikan pesan jelas (Section 3.3, Fase 3).
 */
class LlmException extends RuntimeException
{
    public const MISSING_KEY = 'missing_key';

    public const UNSUPPORTED_PROVIDER = 'unsupported_provider';

    public const INVALID_KEY = 'invalid_key';

    public const TIMEOUT = 'timeout';

    public const UNREACHABLE = 'unreachable';

    public const RATE_LIMITED = 'rate_limited';

    public const INVALID_RESPONSE = 'invalid_response';

    public const NO_GUIDELINE = 'no_guideline';

    public function __construct(public readonly string $reason, ?string $detail = null)
    {
        parent::__construct($detail ?? $reason);
    }
}
