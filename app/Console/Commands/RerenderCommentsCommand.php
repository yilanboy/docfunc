<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RerenderCommentsCommand extends Command
{
    protected $signature = 'comments:rerender {--all : Re-render all comments instead of only those missing rendered_body}';

    protected $description = 'Render and store Markdown HTML in comments.rendered_body';

    public function handle(CommentService $commentService): int
    {
        $rerendered = 0;

        Comment::query()
            ->when(! $this->option('all'), fn (Builder $query): Builder => $query->whereNull('rendered_body'))
            ->select(['id', 'body'])
            ->chunkById(200, function ($comments) use ($commentService, &$rerendered): void {
                foreach ($comments as $comment) {
                    DB::table('comments')
                        ->where('id', $comment->id)
                        ->update(['rendered_body' => $commentService->renderMarkdown($comment->body)]);

                    $rerendered++;
                }
            });

        $this->info("Re-rendered {$rerendered} comment(s).");

        return self::SUCCESS;
    }
}
