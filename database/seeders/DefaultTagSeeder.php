<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DefaultTagSeeder extends Seeder
{
    public function run(): void
    {
        $tagNames = [
            // 語言
            'C',
            'C#',
            'C++',
            'CSS',
            'Dart',
            'Go',
            'HTML',
            'Java',
            'JavaScript',
            'JSON',
            'Kotlin',
            'PHP',
            'Python',
            'Ruby',
            'Swift',
            'TypeScript',
            'XML',
            'Rust',
            // 應用程式開發框架
            '.NET Core',
            // 後端框架
            'Laravel',
            'Symfony',
            'Ruby on Rails',
            'Node.js',
            'Express.js',
            'Django',
            'Flask',
            'Masonite',
            'Spring',
            'ASP.NET Core',
            // Web Server
            'Apache',
            'Nginx',
            'Serverless',
            // Database
            'MySQL',
            'MariaDB',
            'MongoDB',
            'MSSQL',
            'PostgreSQL',
            'Neo4j',
            'Redis',
            // 前端框架
            'Vue.js',
            'React.js',
            'Angular.js',
            'Ember.js',
            'Next.js',
            'Nuxt.js',
            'Alpine.js',
            // CSS 框架
            'Bootstrap',
            'Tailwind CSS',
            'Bulma',
            // App 開發套件
            'React Native',
            'Flutter',
            // 作業系統
            'Windows',
            'Mac',
            'Unix',
            'Linux',
            'Ubuntu',
            'CentOS',
            'Debian',
            'Kali',
            'iOS',
            'Android',
            // 虛擬機器
            'VirtualBox',
            'VMware Workstation',
            'Docker',
            'Kubernetes',
            // 資安
            'OWASP',
            'CVE',
            // 雲端
            'Amazon Web Services',
            'Microsoft Azure',
            'Google Cloud Platform',
            'Heroku',
            // 網路技術相關
            'Internet',
            'Internet Protocol Suite',
            'DNS (Domain Name System)',
            'Cookie',
            'Session',
            'Cache',
            // 軟體工具
            'Git',
            'Sourcetree',
            'SSH (Secure Shell)',
            'Composer',
            'npm (Node Package Manager)',
            'CKEditor',
            // 原始碼託管平台
            'GitHub',
            'GitLab',
            'Bitbucket',
            // 品牌
            'Google',
            'Microsoft',
            'Amazon',
            'Facebook',
            'Twitter',
            'Apple',
            'JetBrains',
            // 遊戲
            '冒險',
            '驚悚',
            '解謎',
            'FPS (First-person shooter)',
            '動作',
            '類銀河戰士惡魔城',
            // 其他
            '旅遊',
            '美食小吃',
            '閒聊',
            '玩具',
            '3C',
            '環保',
        ];

        $existingNames = Tag::query()
            ->whereIn('name', $tagNames)
            ->pluck('name')
            ->all();

        $missingNames = array_values(array_diff(array_unique($tagNames), $existingNames));

        if ($missingNames !== []) {
            $now = now();

            $rows = array_map(
                static fn (string $name): array => [
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $missingNames,
            );

            Tag::query()->insert($rows);
        }

        Cache::forget('popularTags');
        Cache::forget('inputTags');
    }
}
