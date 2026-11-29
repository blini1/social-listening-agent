<?php

namespace App\Jobs;

use App\Enums\SuggestionStatus;
use App\Listening\SuggestReply;
use App\Models\Listen;
use App\Models\Mention;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Throwable;

#[DeleteWhenMissingModels]
class DraftSuggestion implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Listen $listen,
        public Mention $mention,
    ) {}

    public function handle(SuggestReply $replies): void
    {
        $reply = $replies->write($this->listen, $this->mention, $this->listen->user->draft_replies);

        $this->save($reply->body);

        $this->mention->update(['drafting' => false, 'reply_reason' => $reply->reason]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->mention->update(['drafting' => false]);
    }

    private function save(?string $body): void
    {
        $suggestion = $this->mention->suggestion;

        if ($body === null) {
            return;
        }

        if ($suggestion === null) {
            $this->mention->suggestion()->create([
                'body' => $body,
                'status' => SuggestionStatus::New,
            ]);

            return;
        }

        if ($suggestion->status === SuggestionStatus::Dismissed) {
            return;
        }

        if ($this->mention->sensitive) {
            $suggestion->update([
                'body' => $body,
                'status' => SuggestionStatus::New,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            return;
        }

        if ($suggestion->status === SuggestionStatus::New) {
            $suggestion->update(['body' => $body]);
        }
    }
}
