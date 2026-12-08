<?php

declare(strict_types=1);

namespace App\Services;

use Dom\HTMLDocument;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

class ContentService
{
    private const string IMAGE_PATTERN = '/\d{4}_\d{2}_\d{2}_\d{2}_\d{2}_\d{2}_[a-zA-Z0-9]+\.(jpg|jpeg|png|bmp|gif|webp)/u';

    /**
     * 生成用來優化 SEO 的 slug
     *
     * @param  string  $title  標題
     */
    public static function getSlug(string $title): string
    {
        // 去掉特殊字元，只留中文與英文
        $title = preg_replace('/[^A-Za-z0-9 \p{Han}]+/u', '', $title);
        // 將空白替換成 '-'
        $title = preg_replace('/\s+/u', '-', $title);
        // 英文全部改為小寫
        $title = strtolower($title);

        // 後面加個 '-post' 是為了避免 slug 只有 'edit' 時，會與編輯頁面的路由發生衝突
        return $title.'-post';
    }

    /**
     * 過濾 html 格式的文章內容，避免 XSS 攻擊
     */
    public static function getPurifiedBody(string $html): string
    {
        $htmlSanitizer = new HtmlSanitizer(
            new HtmlSanitizerConfig()
                ->allowSafeElements()
                ->allowAttribute('data-language', 'pre')
                ->allowAttribute('class', ['span', 'code', 'figure'])
                ->allowAttribute('style', ['p', 'figure'])
                // the sanitizer does not check CSS, so keep only what CKEditor emits (alignment, image width)
                ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
                {
                    public function getSupportedElements(): array
                    {
                        return ['p', 'figure'];
                    }

                    public function getSupportedAttributes(): array
                    {
                        return ['style'];
                    }

                    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                    {
                        preg_match_all('/(?:^|;)\s*(text-align|width)\s*:\s*([\w.%-]+)\s*(?=;|$)/i', $value, $matches, PREG_SET_ORDER);

                        $style = implode(';', array_map(fn (array $m): string => strtolower($m[1]).':'.$m[2], $matches));

                        return $style === '' ? null : $style.';';
                    }
                })
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->forceAttribute('a', 'target', '_blank')
                ->allowElement('oembed', ['url', 'class'])
                ->withMaxInputLength(-1)
        );

        return $htmlSanitizer->sanitize($html);
    }

    /**
     * 生成文章內容的摘錄
     */
    public static function getExcerpt(string $body, int $length = 200): string
    {
        return (string) str(strip_tags($body))->limit($length);
    }

    /**
     * 取得文章中的圖片連結
     *
     * @return list<string>
     */
    public static function getImagesInContent(string $body): array
    {
        $dom = HTMLDocument::createFromString($body, LIBXML_NOERROR);

        $imageList = [];

        foreach ($dom->getElementsByTagName('img') as $img) {
            $imageName = basename($img->getAttribute('src'));

            if (preg_match(self::IMAGE_PATTERN, $imageName)) {
                $imageList[] = $imageName;
            }
        }

        // format:
        // [
        //     '2023_01_01_10_18_21_63b0ed6d06d52.jpg',
        //     '2022_12_30_22_39_21_63aef81999216.jpg',
        //     ...
        // ]
        return $imageList;
    }

    /**
     * Count Chinese characters and English words in HTML/text content.
     *
     * @return array{chinese: int, english: int, total: int}
     */
    public static function countWords(string $body): array
    {
        if (trim($body) === '') {
            return [
                'chinese' => 0,
                'english' => 0,
                'total'   => 0,
            ];
        }

        $body = html_entity_decode($body);
        $body = strip_tags($body);
        $body = trim($body);

        if ($body === '') {
            return [
                'chinese' => 0,
                'english' => 0,
                'total'   => 0,
            ];
        }

        // Chinese characters pattern
        $chineseWordPattern = '/\p{Han}/u';
        preg_match_all($chineseWordPattern, $body, $matches);
        $chineseWordCount = count($matches[0]);

        // Remove Chinese characters to avoid double counting
        $bodyWithoutChinese = (string) preg_replace($chineseWordPattern, ' ', $body);

        // English words including programming terms (variables, functions, CSS classes, etc.)
        $englishWordPattern = '/[\w\'-]+/';
        preg_match_all($englishWordPattern, $bodyWithoutChinese, $matches);
        $englishWordCount = count($matches[0]);

        return [
            'chinese' => $chineseWordCount,
            'english' => $englishWordCount,
            'total'   => $chineseWordCount + $englishWordCount,
        ];
    }

    /**
     * Get total word count of the article (Chinese characters + English words).
     */
    public static function getWordCount(string $body): int
    {
        return self::countWords($body)['total'];
    }

    /**
     * Get read time of the article, article may mix with Chinese characters and English words,
     * so I count Chinese characters and English words separately. The read time is calculated by
     * dividing the total number of words by different reading speeds for each language.
     */
    public static function getReadTime(string $body): int
    {
        $counts = self::countWords($body);

        if ($counts['total'] === 0) {
            return 1;
        }

        // Different reading speeds: English 200 WPM, Chinese 250 characters per minute
        // Conservative speeds for technical content with code snippets
        $englishReadTime = $counts['english'] / 200;
        $chineseReadTime = $counts['chinese'] / 250;

        $totalMinutes = $englishReadTime + $chineseReadTime;

        // Always return at least 1 minute
        return max(1, intval(ceil($totalMinutes)));
    }
}
