<?php

namespace App\Http\Controllers;

use App\Models\SentEmail;
use Illuminate\Http\Request;
use App\Exports\SentEmailReportExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SentEmailSearchExport;

class SentEmailController extends Controller
{
  public function index(Request $request)
{
    $sortByActivity = $request->get('sort') === 'activity';

    $query = $sortByActivity
        ? SentEmail::query()->orderByDesc('last_event_at')
        : SentEmail::query()->orderByDesc('sent_at');

    $query->filter($request->only(SentEmail::FILTER_KEYS));

    $emails = $query->paginate(20)->withQueryString();

    $categories = SentEmail::query()
        ->whereNotNull('categories')
        ->pluck('categories')
        ->flatten(1)
        ->unique()
        ->filter()
        ->sort()
        ->values();

    return view('sent-emails.index', compact('emails', 'categories', 'sortByActivity'));
}
    public function show(SentEmail $sentEmail)
    {
        return view('sent-emails.show', compact('sentEmail'));
    }

    public function download(Request $request)
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date'],
        ]);

        $from = $request->date_from;
        $to   = $request->date_to;

        if ($from && $to) {
            $name = "sent-email-report-{$from}-to-{$to}.xlsx";
        } elseif ($from) {
            $name = "sent-email-report-from-{$from}.xlsx";
        } else {
            $name = 'sent-email-report-' . now()->format('Y-m-d') . '.xlsx';
        }

        return Excel::download(
            new SentEmailReportExport($from, $to),
            $name
        );
    }
    public function exportResults(Request $request)
{
    $request->validate([
        'date_from' => ['nullable', 'date'],
        'date_to'   => ['nullable', 'date'],
    ]);

    // Only keep filters the user actually filled in
    $filters = array_filter(
        $request->only(SentEmail::FILTER_KEYS),
        fn ($v) => $v !== null && $v !== ''
    );

    if (empty($filters)) {
        return redirect()->route('sent-emails.index')
            ->with('error', 'Search for emails first, then export the results.');
    }

    if (!SentEmail::filter($filters)->exists()) {
        return redirect()->route('sent-emails.index', $filters)
            ->with('error', 'No emails match this search, so there is nothing to export.');
    }

    // Filename reflects what was searched
    $parts = ['search-results'];
    foreach (['search', 'to_email', 'subject', 'status'] as $key) {
        if (!empty($filters[$key])) {
            $parts[] = \Illuminate\Support\Str::slug($filters[$key]);
        }
    }
    $parts[] = now()->format('Y-m-d-His');

    $name = \Illuminate\Support\Str::limit(implode('-', $parts), 120, '') . '.xlsx';

    return Excel::download(new SentEmailSearchExport($filters), $name);
}
}