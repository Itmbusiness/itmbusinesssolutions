<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Structured AEO comparison tables & HowTo sections appended idempotently
     * to existing guides (only when the heading marker is not already present).
     *
     * @var array<string, array{marker: string, append: string, cta_label: string, cta_url: string}>
     */
    private const ARTICLE_UPGRADES = [
        'pbc-vs-private-limited-company-zimbabwe' => [
            'marker' => '## Side-by-Side Comparison: PBC vs Private Limited Company',
            'cta_label' => 'Compare Your Structure in Our Decision Helper',
            'cta_url' => '/tools/business-structure-finder',
            'append' => <<<'MD'

## Side-by-Side Comparison: PBC vs Private Limited Company

| Factor | Private Limited Company (PLC) | Private Business Corporation (PBC) |
| --- | --- | --- |
| Ownership structure | 1–50 shareholders holding transferable shares | 1–20 natural-person members with percentage interests |
| Corporate investors & equity | Supports outside investors, share classes & corporate shareholders | Natural persons only; no formal share capital |
| Tenders (PRAZ) & bank finance | Strongly preferred by major corporate buyers, parastatals & lenders | Eligible for PRAZ categories, but smaller institutional profile |
| Secretarial upkeep | Annual returns, CR5, CR6, CR16 & Share Register | Simpler annual compliance with lower upkeep |
| ITM baseline registration fee | US$150 (statutory CIPZ fees separate) | US$110 (statutory CIPZ fees separate) |

Not sure which structure fits your goals? Use our free [Business Structure Finder](/tools/business-structure-finder) or calculate your setup budget in the [Separated-Fee Cost Estimator](/tools/company-registration-cost-calculator).
MD,
        ],
        'trust-pvo-association-differences' => [
            'marker' => '## Side-by-Side Comparison: Trust vs PVO vs Association',
            'cta_label' => 'Use the Business Structure Finder',
            'cta_url' => '/tools/business-structure-finder',
            'append' => <<<'MD'

## Side-by-Side Comparison: Trust vs PVO vs Association

| Factor | Family / General Trust | Private Voluntary Organisation (PVO) | Association |
| --- | --- | --- | --- |
| Primary purpose | Asset protection, family succession & stewardship | Charitable, humanitarian & donor-funded NGO work | Membership clubs, societies & industry bodies |
| Governing document | Notarial Deed of Trust | PVO Constitution & Board submission | Association Constitution & Founding Minutes |
| Primary authority | Zimbabwe Deeds Registry & Notary Public | Ministry of Public Service, Labour & Social Welfare (PVO Board) | Constitutional / statutory filing route |
| Profit distribution | Distributed to named beneficiaries per Deed | Strictly non-profit; funds reinvested in charitable mandate | Non-profit member benefit |
| ITM baseline fee | From US$300–US$350 (notary & statutory fees separate) | From US$350 (Gazette & statutory costs separate) | From US$200 (after route assessment) |
MD,
        ],
        'praz-and-vendor-number-difference' => [
            'marker' => '## Side-by-Side Comparison: PRAZ eGP vs Vendor Number',
            'cta_label' => 'Score Your Tender Readiness Now',
            'cta_url' => '/tools/praz-tender-readiness-check',
            'append' => <<<'MD'

## Side-by-Side Comparison: PRAZ eGP vs Vendor Number

| Feature | PRAZ eGP Registration | Vendor Number Onboarding |
| --- | --- | --- |
| Issuing authority | Procurement Regulatory Authority of Zimbabwe (PRAZ) | Treasury / specific procuring entity or corporate buyer |
| Core purpose | Statutory eligibility to bid in public procurement categories | Approval on a buyer’s payment and purchase-order ledger |
| Typical prerequisites | Certificate of Incorporation, CR5, CR6, ZIMRA ITF263, NSSA | PRAZ confirmation (for public sector), ITF263, bank letter & profile |
| Renewal cycle | Annual PRAZ category renewal (calendar year) | Buyer-specific periodic KYC updates |
| ITM baseline fee | US$110 per category (PRAZ statutory fee separate) | From US$70 (confirmed after buyer scope check) |

## Step-by-Step: Getting Tender Ready in Zimbabwe

1. Confirm your Certificate of Incorporation, Form CR5 (registered office) and Form CR6 (directors) are up to date with CIPZ.
2. Obtain or renew your ZIMRA TIN and current ITF263 Tax Clearance Certificate on TaRMS.
3. Secure a valid NSSA Compliance Certificate if you employ staff or bid on public tenders requiring NSSA clearance.
4. Create your supplier profile on the PRAZ eGP portal, select the exact procurement categories you supply, and remit the official PRAZ category fee.
5. Prepare a concise Company Profile and bank confirmation letter ready for vendor number onboarding.

Check your gaps instantly with our free [Tender & PRAZ Readiness Scorer](/tools/praz-tender-readiness-check).
MD,
        ],
        'why-tax-clearance-may-be-delayed' => [
            'marker' => '## Step-by-Step: How to Obtain or Renew Your ZIMRA ITF263 Tax Clearance',
            'cta_label' => 'Generate Your ZIMRA Compliance Calendar',
            'cta_url' => '/tools/zimbabwe-compliance-calendar',
            'append' => <<<'MD'

## Step-by-Step: How to Obtain or Renew Your ZIMRA ITF263 Tax Clearance

1. Verify your company’s CIPZ Certificate of Incorporation, Form CR5, Form CR6 and director details match your ZIMRA TaRMS profile.
2. Confirm your ZIMRA Tax Identification Number (TIN) and active tax heads (Income Tax, PAYE, VAT where registered) are properly mapped on TaRMS.
3. Submit every outstanding return — including monthly PAYE, VAT (if registered), Quarterly Payment Dates (QPDs) and annual Income Tax returns.
4. Clear any confirmed arrears or agree a formal ZIMRA payment plan so no compliance block remains on your ledger.
5. Request and download your valid ITF263 Tax Clearance Certificate from TaRMS and share it with clients to prevent 30% withholding tax deductions.
MD,
        ],
    ];

    /**
     * 2 net-new AEO guides completing the 6 comparison/compliance guides in the Playbook.
     *
     * @var list<array<string, mixed>>
     */
    private const NEW_ARTICLES = [
        [
            'slug' => 'corporate-bank-account-guide-zimbabwe',
            'title' => 'How to Open a Corporate Bank Account in Zimbabwe: Complete KYC Guide',
            'excerpt' => 'Exact CIPZ, ZIMRA and AML/KYC documents required by Zimbabwean commercial banks for PLCs, PBCs, Trusts and foreign/diaspora directors.',
            'category_slug' => 'company-registration',
            'seo_title' => 'How to Open a Corporate Bank Account in Zimbabwe (KYC Guide) | ITM Business Solutions',
            'meta_description' => 'Complete 2026 Zimbabwe corporate bank account requirements for PLCs, PBCs, Trusts and diaspora founders — CR5, CR6, CR16, Board Resolution, ZIMRA TIN and foreign KYC.',
            'cta_label' => 'Generate Your Custom Bank KYC Checklist',
            'cta_url' => '/tools/corporate-bank-account-checklist-zimbabwe',
            'position' => 15,
            'body' => <<<'MD'
Opening a corporate bank account in Zimbabwe is much faster when your statutory company pack, ZIMRA TIN and signatory KYC documents are complete before visiting a branch.

## Corporate Banking Document Matrix by Entity Type

| Document Requirement | Private Limited Company (PLC) | Private Business Corporation (PBC) | Trust / PVO |
| --- | --- | --- | --- |
| Core registration proof | Certificate of Incorporation + Memorandum & Articles | PBC Certificate + Incorporation Statement | Registered Notarial Trust Deed / PVO Certificate |
| Directors & office records | Current Form CR5 & Form CR6 | Updated member & office particulars | Trustee / Executive Committee list |
| Beneficial ownership (AML/KYC) | Form CR16 Beneficial Ownership declaration | Beneficial Ownership schedule | Trustee / Beneficiary / Committee schedule |
| Account opening mandate | Board Resolution naming authorised signatories | Members’ Resolution naming authorised signatories | Trustee / Committee Resolution |
| Tax & premises proof | ZIMRA TIN / ITF263 + lease/title + utility bill | ZIMRA TIN / ITF263 + lease/title + utility bill | ZIMRA TIN (where applicable) + premises proof |

## Step-by-Step: Preparing Your Zimbabwe Corporate Banking Pack

1. Confirm your Certificate of Incorporation, Form CR5, Form CR6 and Form CR16 (Beneficial Ownership) are current and consistent.
2. Complete your ZIMRA TIN registration (and ITF263 Tax Clearance if trading immediately) so tax numbers match your corporate profile.
3. Draft and sign a formal Board or Members’ Resolution naming the chosen bank, account currencies (USD / ZiG) and exact signing mandate.
4. Gather certified National IDs or Passports, personal proof of residence (under 3 months old) and passport photos for every signatory — plus notarised/apostilled foreign KYC for non-resident directors.
5. Attach your signed commercial lease or title deeds with a recent utility/rates statement and submit your complete pack to your chosen commercial bank.

Build a printable checklist tailored to your entity and signatories with our [Corporate Bank Account Checklist Generator](/tools/corporate-bank-account-checklist-zimbabwe).
MD,
        ],
        [
            'slug' => 'city-of-harare-shop-licence-guide',
            'title' => 'City of Harare Shop & Business Licence Guide: Requirements, Inspections & Steps',
            'excerpt' => 'What retail shops, offices, restaurants and warehouses need to secure a City of Harare Shop Licence — including zoning, Fire Brigade and Environmental Health clearances.',
            'category_slug' => 'business-operator-licences',
            'seo_title' => 'City of Harare Shop & Business Licence Requirements Guide | ITM Business Solutions',
            'meta_description' => 'Step-by-step guide to City of Harare Shop & Business Licences for retail shops, offices, restaurants and warehouses — lease, zoning, Fire Brigade and Health clearances.',
            'cta_label' => 'Build Your Harare Licence Checklist',
            'cta_url' => '/tools/business-licence-finder-harare',
            'position' => 16,
            'body' => <<<'MD'
Any physical retail shop, commercial office, restaurant or warehouse operating within Harare requires a valid City of Harare Shop or Business Licence aligned with municipal zoning, fire safety and public health standards.

## Harare Shop Licence Requirements by Premises Type

| Business Category | Core Premises Proof | Mandatory Municipal Clearances | Extra Notes |
| --- | --- | --- | --- |
| Retail Shop / Office | Lease Agreement or Title Deeds + Rates Clearance | Zoning check, Fire Brigade & Health inspection | Serviced fire extinguishers & clear exits required |
| Restaurant / Takeaway / Food | Lease or Title Deeds + approved food-premises zoning | Strict Environmental Health kitchen inspection & Fire clearance | Valid Food Handler medical certificates for staff |
| Warehouse / Light Industrial | Industrial Lease or Title Deeds + Rates Clearance | Industrial zoning, Fire Brigade & Health / EMA where applicable | NSSA employer registration if employing staff |

## Step-by-Step: Applying for a City of Harare Shop Licence

1. Confirm your company’s Certificate of Incorporation, Form CR5 and Form CR6 match the applicant entity name.
2. Verify that the physical property is zoned for your intended business activity and obtain a signed commercial lease (or Title Deeds) plus current City of Harare rates clearance.
3. Prepare your premises for Harare Fire Brigade inspection (serviced extinguishers, signage, clear exits) and Environmental Health inspection (sanitation, ventilation and food-handler medicals if serving food).
4. Lodge the City of Harare Shop Licence application with supporting inspection reports and settle official council tariffs.
5. Display your issued Shop Licence prominently at your premises and diarise annual renewal ahead of each trading year.

Generate your exact premises checklist with our [Harare Shop & Transport Licence Finder](/tools/business-licence-finder-harare).
MD,
        ],
    ];

    public function up(): void
    {
        if (! DB::table('articles')->where('slug', 'pbc-vs-private-limited-company-zimbabwe')->exists()) {
            return;
        }

        foreach (self::ARTICLE_UPGRADES as $slug => $upgrade) {
            $article = DB::table('articles')->where('slug', $slug)->first();
            if (! $article) {
                continue;
            }

            $body = (string) ($article->body ?? '');
            if (str_contains($body, $upgrade['marker'])) {
                continue;
            }

            $updates = [
                'body' => rtrim($body)."\n\n".ltrim($upgrade['append']),
                'reviewed_on' => '2026-12-16',
                'updated_at' => now(),
            ];

            if (! filled($article->cta_url ?? null)) {
                $updates['cta_label'] = $upgrade['cta_label'];
                $updates['cta_url'] = $upgrade['cta_url'];
            }

            DB::table('articles')->where('id', $article->id)->update($updates);
        }

        $categories = DB::table('service_categories')->pluck('id', 'slug');

        foreach (self::NEW_ARTICLES as $spec) {
            if (DB::table('articles')->where('slug', $spec['slug'])->exists()) {
                continue;
            }

            DB::table('articles')->insert([
                'service_category_id' => $categories[$spec['category_slug']] ?? null,
                'slug' => $spec['slug'],
                'title' => $spec['title'],
                'excerpt' => $spec['excerpt'],
                'body' => $spec['body'],
                'cta_label' => $spec['cta_label'],
                'cta_url' => $spec['cta_url'],
                'seo_title' => $spec['seo_title'],
                'meta_description' => $spec['meta_description'],
                'author' => 'ITM Business Solutions',
                'reviewer' => 'ITM Compliance Team',
                'reviewed_on' => '2026-12-16',
                'next_review_date' => '2027-06-16',
                'is_published' => true,
                'published_at' => now(),
                'position' => $spec['position'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('articles')
            ->whereIn('slug', array_column(self::NEW_ARTICLES, 'slug'))
            ->delete();
    }
};
