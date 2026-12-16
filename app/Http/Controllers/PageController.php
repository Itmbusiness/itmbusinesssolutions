<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\MarkdownDocument;
use App\Support\Seo;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Slugs that have their own route and template rather than the generic one. */
    private const RESERVED = ['home', 'services', 'packages', 'consultations', 'zimbabwe-statutory-fees-guide'];

    public function show(string $slug): View
    {
        abort_if(in_array($slug, self::RESERVED, true), 404);

        $page = Page::published()->where('slug', $slug)->firstOrFail();

        // A short lead paragraph, if the body opens with one, moves into the
        // navy header alongside the title — the same treatment service and
        // category pages give their intro text — instead of sitting as the
        // first line of plain prose beneath it. Only the opening paragraph is
        // taken: a page whose first block is (or starts with) a list, or has
        // more than one paragraph before its first heading, keeps the rest as
        // an ordinary content block.
        $blocks = MarkdownDocument::parse($page->body ?? '')->blocks();
        $lead = null;

        if ($blocks !== [] && $blocks[0]['heading'] === null) {
            $paragraphs = preg_split('/\n{2,}/', trim($blocks[0]['body'])) ?: [];
            $firstParagraph = trim($paragraphs[0] ?? '');

            if ($firstParagraph !== '' && preg_match('/^(?:[-*+]|\d+\.)\s+/m', $firstParagraph) !== 1) {
                $lead = MarkdownDocument::plain($firstParagraph);
                $remainder = trim(implode("\n\n", array_slice($paragraphs, 1)));

                if ($remainder === '') {
                    array_shift($blocks);
                } else {
                    $blocks[0] = ['heading' => null, 'body' => $remainder];
                }
            }
        }

        if ($slug === 'contact') {
            // These imported sections describe UI and duplicate Settings values.
            // The contact template supplies the real form and live channels.
            $blocks = array_values(array_filter($blocks, fn (array $block) => ! in_array(
                strtolower(trim($block['heading'] ?? '')),
                ['contact form', 'contact channels'],
                true,
            )));
        }

        return view($slug === 'contact' ? 'pages.public.contact' : 'pages.public.page', [
            'page' => $page,
            'lead' => $lead,
            'blocks' => $blocks,
            'contactServices' => $slug === 'contact'
                ? Service::published()->whereHas('category', fn ($query) => $query->where('is_published', true))
                    ->ordered()->with('category')->get()->groupBy(fn (Service $service) => $service->category->name)
                : collect(),
            'checklists' => $slug === 'requirements'
                ? Service::published()->whereHas('category', fn ($query) => $query->where('is_published', true))->ordered()->with('category')->get()
                : collect(),
            // The FAQ page renders its questions as components, not raw body.
            'faqs' => $slug === 'faq' ? Faq::published()->global()->orderBy('position')->get() : collect(),
        ]);
    }

    public function packages(): View
    {
        $page = Page::where('slug', 'packages')->first();

        return view('pages.public.packages', [
            'page' => $page?->is_published ? $page : null,
            'indexable' => $page === null || ($page->is_published && $page->is_indexable),
            'packages' => Package::published()
                ->orderByRaw('case when slug = ? then 0 else 1 end', [Package::FLAGSHIP_SLUG])
                ->ordered()->get(),
            'walkthrough' => Article::published()->where('slug', 'example-pvt-ltd-launch-and-compliance')->first(),
        ]);
    }

    public function statutoryFeesGuide(): View
    {
        $page = Page::where('slug', 'zimbabwe-statutory-fees-guide')->first();
        $categories = ServiceCategory::published()
            ->ordered()
            ->with(['services' => fn ($query) => $query->published()->ordered()])
            ->get()
            ->filter(fn (ServiceCategory $category) => $category->services->isNotEmpty())
            ->values();

        $faqs = [
            [
                'question' => 'Why are statutory fees listed separately from ITM professional fees?',
                'answer' => 'Official tariffs charged by CIPZ, ZIMRA, PRAZ, NSSA, the Deeds Registry or City of Harare are set by each authority and can change independently. Separating them ensures complete transparency before you approve a written quotation.',
            ],
            [
                'question' => 'Does ZIMRA charge an application fee for TIN, ITF263 Tax Clearance or VAT registration?',
                'answer' => 'No. ZIMRA does not charge a statutory application fee for TIN registration, standard ITF263 clearance issuance or VAT registration. Any assessed taxes, penalties or third-party fiscal software licences remain separate.',
            ],
            [
                'question' => 'Are Private Limited Company (US$150) and PBC (US$110) fees fixed?',
                'answer' => 'Those figures reflect ITM Business Solutions baseline fees for straightforward standard scope. Your written quotation confirms the exact scope, treatment of Registry charges and any optional courier or notarisation costs before you pay.',
            ],
            [
                'question' => 'How can I calculate a combined estimate for my business?',
                'answer' => 'Use ITM’s free Separated-Fee Cost Estimator at /tools/company-registration-cost-calculator to select your entity type and compliance add-ons and carry the breakdown directly into a quotation request.',
            ],
        ];

        $publishedPage = $page?->is_published ? $page : null;
        $url = Seo::url(route('statutory-fees-guide'));
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    'name' => $publishedPage !== null ? $publishedPage->title : 'Zimbabwe Statutory Fees & ITM Professional Fee Guide',
                    'description' => ($publishedPage !== null ? $publishedPage->meta_description : null) ?? 'Compare Zimbabwe statutory charges alongside ITM Business Solutions published professional fees.',
                    'url' => $url,
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Seo::url(route('home'))],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Zimbabwe Statutory Fees Guide', 'item' => $url],
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $faq) => [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                    ], $faqs),
                ],
            ],
        ];

        return view('pages.public.statutory-fees-guide', [
            'page' => $page?->is_published ? $page : null,
            'indexable' => $page === null || ($page->is_published && $page->is_indexable),
            'categories' => $categories,
            'faqs' => $faqs,
            'schema' => $schema,
        ]);
    }
}
