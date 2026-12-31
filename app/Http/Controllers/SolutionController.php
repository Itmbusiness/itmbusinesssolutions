<?php

namespace App\Http\Controllers;

use App\Models\GtmCampaign;
use App\Models\Service;
use App\Support\Seo;
use App\Support\ToolCatalog;
use App\Support\WhatsAppLink;
use Illuminate\View\View;

class SolutionController extends Controller
{
    public function index(): View
    {
        $segments = GtmCampaign::query()
            ->publicPublished()
            ->ordered()
            ->get();

        return view('pages.public.solutions.index', [
            'segments' => $segments,
            'schema' => [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Seo::url(route('home'))],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Solutions by Business Type', 'item' => Seo::url(route('solutions.index'))],
                ],
            ],
        ]);
    }

    public function show(GtmCampaign $campaign, ToolCatalog $toolCatalog): View
    {
        abort_unless($campaign->public_published, 404);

        $relatedSlugs = $campaign->related_services ?? [];
        $services = $relatedSlugs !== []
            ? Service::query()->published()->whereIn('slug', $relatedSlugs)->ordered()->get()
            : Service::query()->published()->ordered()->limit(4)->get();

        $featuredTools = $toolCatalog->featuredForHome(3);
        $otherSegments = GtmCampaign::query()
            ->publicPublished()
            ->whereKeyNot($campaign->id)
            ->ordered()
            ->get();

        $whatsappUrl = WhatsAppLink::url(sprintf(
            'Hi ITM Business Solutions, I am looking for %s support in Zimbabwe and would like a written quotation.',
            $campaign->name,
        ));

        return view('pages.public.solutions.show', [
            'segment' => $campaign,
            'services' => $services,
            'featuredTools' => $featuredTools,
            'otherSegments' => $otherSegments,
            'whatsappUrl' => $whatsappUrl,
            'schema' => [
                '@graph' => [
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Seo::url(route('home'))],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Solutions', 'item' => Seo::url(route('solutions.index'))],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => $campaign->name, 'item' => Seo::url(route('solutions.show', $campaign))],
                        ],
                    ],
                    [
                        '@type' => 'Service',
                        'name' => $campaign->public_headline ?: $campaign->name,
                        'description' => $campaign->public_quick_answer ?: $campaign->offer_pitch,
                        'areaServed' => [
                            '@type' => 'Country',
                            'name' => 'Zimbabwe',
                        ],
                        'provider' => [
                            '@type' => 'ProfessionalService',
                            'name' => config('app.name'),
                            'url' => Seo::url(route('home')),
                        ],
                    ],
                ],
            ],
        ]);
    }
}
