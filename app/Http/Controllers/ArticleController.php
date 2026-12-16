<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Page;
use App\Support\MarkdownDocument;
use App\Support\Seo;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('pages.public.articles', [
            'page' => Page::published()->where('slug', 'resources')->first(),
            'articles' => Article::published()->with('category')->orderBy('position')->get(),
        ]);
    }

    public function show(Article $article): View
    {
        abort_unless($article->is_published, 404);

        $article->load('category');

        // The header already shows the article's own excerpt as its lead, so
        // an opening paragraph with no heading of its own — the pack's
        // boilerplate intro line, on every article — is dropped rather than
        // repeated a second time as the first block of the body.
        $blocks = MarkdownDocument::parse($article->body ?? '')->blocks();

        if ($blocks !== [] && $blocks[0]['heading'] === null) {
            array_shift($blocks);
        }

        return view('pages.public.article', [
            'article' => $article,
            'blocks' => $blocks,
            'related' => Article::published()
                ->whereKeyNot($article->getKey())
                ->when($article->service_category_id, fn ($query) => $query->where('service_category_id', $article->service_category_id))
                ->limit(3)
                ->get(),
            'schema' => $this->schema($article, $blocks),
        ]);
    }

    /**
     * Emits Article, BreadcrumbList, and (when a visible numbered step-by-step
     * section is present) matching HowTo JSON-LD structured data.
     *
     * @param  array<int, array{heading: ?string, body: string}>  $blocks
     * @return array<string, mixed>
     */
    private function schema(Article $article, array $blocks): array
    {
        $url = Seo::url(route('articles.show', $article));

        $graph = [
            [
                '@type' => 'Article',
                'headline' => $article->title,
                'description' => $article->excerpt,
                'datePublished' => $article->published_at?->toIso8601String(),
                'dateModified' => $article->updated_at?->toIso8601String(),
                'author' => ['@type' => 'Organization', 'name' => $article->author ?? config('app.name')],
                'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
                'mainEntityOfPage' => $url,
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Seo::url(route('home'))],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Resources', 'item' => Seo::url(route('articles.index'))],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $url],
                ],
            ],
        ];

        $howToSteps = $this->extractHowToSteps($blocks);
        if ($howToSteps !== []) {
            $graph[] = [
                '@type' => 'HowTo',
                'name' => $article->title,
                'description' => $article->excerpt,
                'step' => array_map(fn (string $text, int $index) => [
                    '@type' => 'HowToStep',
                    'position' => $index + 1,
                    'text' => $text,
                ], $howToSteps, array_keys($howToSteps)),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * Extracts visible numbered list items from a clearly titled step-by-step
     * section so HowTo JSON-LD strictly mirrors visible on-page instructions.
     *
     * @param  array<int, array{heading: ?string, body: string}>  $blocks
     * @return list<string>
     */
    private function extractHowToSteps(array $blocks): array
    {
        foreach ($blocks as $block) {
            $heading = (string) ($block['heading'] ?? '');
            if ($heading === '' || preg_match('/\b(step-by-step|steps|how to|process)\b/i', $heading) !== 1) {
                continue;
            }

            $steps = [];
            foreach (preg_split('/\R/', trim($block['body'])) ?: [] as $line) {
                if (preg_match('/^\s*\d+\.\s+(.+)$/', $line, $match) === 1) {
                    $clean = MarkdownDocument::plain($match[1]);
                    if ($clean !== '') {
                        $steps[] = $clean;
                    }
                }
            }

            if (count($steps) >= 2) {
                return $steps;
            }
        }

        return [];
    }
}
