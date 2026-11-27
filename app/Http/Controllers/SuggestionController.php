<?php

namespace App\Http\Controllers;

use App\Enums\SuggestionStatus;
use App\Http\Requests\StoreSuggestionRequest;
use App\Http\Requests\UpdateSuggestionRequest;
use App\Models\Mention;
use App\Models\Suggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    public function store(StoreSuggestionRequest $request, Mention $mention): RedirectResponse
    {
        $mention->suggestion()->create([
            'body' => $request->string('body')->toString(),
            'status' => SuggestionStatus::Edited,
        ]);

        return to_route('listening.index');
    }

    public function update(UpdateSuggestionRequest $request, Suggestion $suggestion): RedirectResponse
    {
        $suggestion->update([
            'body' => $request->string('body')->toString(),
            'status' => SuggestionStatus::Edited,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);

        return to_route('listening.index');
    }

    public function approve(Request $request, Suggestion $suggestion): RedirectResponse
    {
        $this->ownedByCurrentUser($request, $suggestion);

        $suggestion->update([
            'status' => SuggestionStatus::Approved,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ]);

        return to_route('listening.index');
    }

    public function dismiss(Request $request, Suggestion $suggestion): RedirectResponse
    {
        $this->ownedByCurrentUser($request, $suggestion);

        $suggestion->update([
            'status' => SuggestionStatus::Dismissed,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ]);

        return to_route('listening.index');
    }

    private function ownedByCurrentUser(Request $request, Suggestion $suggestion): void
    {
        abort_unless($suggestion->mention->user_id === $request->user()?->id, 403);
    }
}
