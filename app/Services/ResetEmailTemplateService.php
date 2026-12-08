<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;

#[Scoped]
final class ResetEmailTemplateService
{
    public function __construct(private readonly Factory $views) {}

    /** Responsive email built from tables and inline styles for mainstream mail clients. */
    public function resetEmailHtml(string $code): string
    {
        $safeCode = htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return $this->views->make(
            'shared.reset-email-template.reset-email-html.email-head',
            ['safeCode' => $safeCode ?? null]
        )->render();
    }
}
