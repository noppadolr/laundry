<?php

namespace App\Http\Controllers;

use App\Services\ExecutiveSummaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    private const CACHE_SECONDS = 300;

    /**
     * Send users to the landing page of their role, and show guests the public summary. The rendered summary is cached
     * because anyone can open this page without signing in.
     */
    public function __invoke(Request $request, ExecutiveSummaryService $summaries): RedirectResponse|View
    {
        if ($request->user() !== null) {
            return redirect()->route($request->user()->role->homeRoute());
        }

        return view('landing', [
            'summary' => Cache::remember('landing-summary', self::CACHE_SECONDS, fn (): string => view('partials.executive-summary', [
                'summary' => $summaries->summary(),
            ])->render()),
        ]);
    }
}
