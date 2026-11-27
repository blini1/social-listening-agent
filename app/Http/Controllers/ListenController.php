<?php

namespace App\Http\Controllers;

use App\Enums\LifeEvent;
use App\Http\Requests\StoreListenRequest;
use App\Listening\CollectMentions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ListenController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Listening/Index', [
            'packs' => collect(LifeEvent::cases())->map(fn (LifeEvent $event): array => [
                'value' => $event->value,
                'label' => $event->label(),
                'keywords' => config('listening.packs.'.$event->value, []),
            ])->values(),
            'mentions' => $request->user()
                ->mentions()
                ->with([
                    'listen:id,life_event,keywords',
                    'suggestion:id,mention_id,body,status,reviewed_at',
                ])
                ->latest('posted_at')
                ->latest('id')
                ->limit(50)
                ->get(['id', 'listen_id', 'author_name', 'author_handle', 'body', 'url', 'platform', 'sensitive', 'posted_at']),
        ]);
    }

    public function store(StoreListenRequest $request, CollectMentions $mentions): RedirectResponse
    {
        $listen = $request->user()->listens()->create($request->safe()->only(['life_event', 'keywords']));

        try {
            $saved = $mentions->collect($listen);
        } catch (ConnectionException|RequestException) {
            $listen->delete();

            throw ValidationException::withMessages([
                'keywords' => 'Search failed. Try again.',
            ]);
        }

        if ($saved === 0) {
            $message = 'No new posts for those keywords.';
        } else {
            $message = $saved.' new '.Str::plural('post', $saved).' saved.';
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('listening.index');
    }
}
