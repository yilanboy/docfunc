<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Generator;
use Illuminate\Database\Seeder;
use Random\RandomException;

class CommentSeeder extends Seeder
{
    const COMMENT_COUNT = 100_000;

    const CHUNK = 1_000;

    /**
     * @throws RandomException
     */
    protected function commentGenerator(int $userCount, int $postCount): Generator
    {
        $data = [];

        for ($i = 1; $i <= self::COMMENT_COUNT; $i++) {
            $body = fake()->sentence;
            $now = now();

            $data[] = [
                'user_id' => random_int(1, $userCount),
                'post_id' => random_int(1, $postCount),
                'body' => $body,
                'rendered_body' => '<p>'.e($body)."</p>\n",
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($i % self::CHUNK === 0) {
                yield $data;

                $data = [];
            }
        }
    }

    public function run(): void
    {
        $userCount = User::query()->count();
        $postCount = Post::query()->count();

        foreach ($this->commentGenerator($userCount, $postCount) as $data) {
            Comment::query()->insert($data);
        }
    }
}
