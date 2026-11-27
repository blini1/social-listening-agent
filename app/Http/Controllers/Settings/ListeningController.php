<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ListeningUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ListeningController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Listening', [
            'settings' => [
                'draft_replies' => $user->draft_replies,
                'search_limit' => $user->search_limit,
                'search_days' => $user->search_days,
            ],
            'limits' => config('listening.search_limits'),
            'days' => config('listening.search_days'),
            'draftingAvailable' => filled(config('services.openai.key')),
        ]);
    }

    public function update(ListeningUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Listening settings saved.']);

        return to_route('listening-settings.edit');
    }
}
