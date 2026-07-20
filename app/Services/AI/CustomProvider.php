<?php
declare(strict_types=1);

namespace App\Services\AI;

/**
 * CustomProvider — OpenAI uyumlu özel endpoint (self-hosted, proxy vb.).
 */
final class CustomProvider extends OpenAIProvider
{
    public function name(): string { return 'custom'; }
}
