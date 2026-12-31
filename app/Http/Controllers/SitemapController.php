<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\GtmCampaign;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\Seo;
use App\Support\ToolCatalog;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __invoke(ToolCatalog $tools): Response
    {
        $urls = [];
        $pages = Page::query()->get()->keyBy('slug');
        $hubs = [
            'home' => 'home',
            'services.index' => 'services',
            'catalogue.index' => 'catalogue',
            'packages' => 'packages',
            'statutory-fees-guide' => 'zimbabwe-statutory-fees-guide',
            'consultations.index' => 'consultations',
            'articles.index' => 'resources',
        ];
        foreach ($hubs as $route => $slug) {
            $page = $pages->get($slug);
            if ($page !== null && (! $page->is_published || ! $page->is_indexable)) {
                continue;
            }
            $urls[] = ['loc' => route($route), 'priority' => '0.8', 'lastmod' => $page?->updated_at?->toAtomString()];
        }

        foreach (ServiceCategory::published()->ordered()->get() as $category) {
            $urls[] = [
                'loc' => route('services.category', $category),
                'priority' => '0.8',
                'lastmod' => $category->updated_at?->toAtomString(),
            ];
        }

        foreach (Service::published()->ordered()->get() as $service) {
            $urls[] = [
                'loc' => route('services.show', $service),
                'priority' => '0.9',
                'lastmod' => $service->updated_at?->toAtomString(),
            ];
        }

        foreach (Article::published()->get() as $article) {
            $urls[] = [
                'loc' => route('articles.show', $article),
                'priority' => '0.6',
                'lastmod' => $article->updated_at?->toAtomString(),
            ];
        }

        $publishedTools = $tools->publishedItems();
        if ($publishedTools !== []) {
            $urls[] = [
                'loc' => route('tools.index'),
                'priority' => '0.8',
                'lastmod' => null,
            ];

            foreach ($publishedTools as $toolSlug => $toolItem) {
                if (($toolItem['is_indexable'] ?? true) === false) {
                    continue;
                }

                $updatedAt = $toolItem['updated_at'] ?? null;
                $urls[] = [
                    'loc' => route('tools.show', $toolSlug),
                    'priority' => '0.8',
                    'lastmod' => $updatedAt instanceof \DateTimeInterface ? $updatedAt->format(\DateTimeInterface::ATOM) : null,
                ];
            }
        }

        if (Schema::hasTable('gtm_campaigns')) {
            $solutions = GtmCampaign::query()->publicPublished()->ordered()->get();
            if ($solutions->isNotEmpty()) {
                $urls[] = [
                    'loc' => route('solutions.index'),
                    'priority' => '0.8',
                    'lastmod' => null,
                ];

                foreach ($solutions as $solution) {
                    $urls[] = [
                        'loc' => route('solutions.show', $solution),
                        'priority' => '0.8',
                        'lastmod' => $solution->updated_at?->toAtomString(),
                    ];
                }
            }
        }

        foreach (Page::published()->where('is_indexable', true)->get() as $page) {
            if (in_array($page->slug, [...array_values($hubs), 'articles', 'track', 'request-received', 'request-a-quotation', 'login', 'register', 'dashboard', 'admin', 'settings', 'design-system'], true)) {
                continue;
            }

            $urls[] = [
                'loc' => route('page', $page->slug),
                'priority' => '0.4',
                'lastmod' => $page->updated_at?->toAtomString(),
            ];
        }

        return response()
            ->view('sitemap', ['urls' => collect($urls)->map(fn ($entry) => [...$entry, 'loc' => Seo::url($entry['loc'])])->unique('loc')->values()->all()])
            ->header('Content-Type', 'application/xml');
    }
}
