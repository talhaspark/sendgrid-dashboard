<?php

namespace App\Exports;

use App\Models\SentEmail;

class SentEmailSearchExport extends SentEmailReportExport
{
    // Replaces the parent's date-range constructor
    public function __construct(protected array $filters = []) {}

    public function query()
    {
        return SentEmail::query()
            ->filter($this->filters)   // same scope the index page uses
            ->orderByDesc('sent_at');
    }

    public function title(): string
    {
        return 'Search Results';
    }
}