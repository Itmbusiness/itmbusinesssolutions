<?php

use App\Models\Service;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('service_categories')->insertOrIgnore(
            [
                'slug' => 'tender-supplier-registration',
                'name' => 'Tender and Supplier Registration',
                'summary' => 'Prepare your business for supplier onboarding and procurement opportunities.',
                'icon' => 'briefcase',
                'position' => 50,
                'is_published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        DB::table('service_categories')->insertOrIgnore(
            [
                'slug' => 'digital-creative-services',
                'name' => 'Digital and Creative Services',
                'summary' => 'Graphic design and web development that help your business present itself clearly online and offline.',
                'body' => 'ITM Business Solutions designs practical visual assets and websites around your goals, audience and approved scope. Request a written quotation for your project.',
                'icon' => 'paint-brush',
                'position' => 90,
                'is_published' => true,
                'seo_title' => 'Graphic Design and Web Development Zimbabwe | ITM Business Solutions',
                'meta_description' => 'Explore graphic design and web development services from ITM Business Solutions in Zimbabwe. Request a scoped written quotation.',
                'primary_keyword' => 'graphic design and web development Zimbabwe',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        $categories = DB::table('service_categories')->whereIn('slug', [
            'tender-supplier-registration', 'digital-creative-services',
        ])->pluck('id', 'slug');

        $services = [
            [
                'category' => 'tender-supplier-registration',
                'slug' => 'duns-number-registration',
                'name' => 'D-U-N-S Number Registration Support',
                'summary' => 'Get help checking for an existing D-U-N-S Number and preparing a request through Dun & Bradstreet. Standard requests to Dun & Bradstreet are free; our assistance is quoted separately.',
                'intro' => 'A D-U-N-S Number can help identify your business to organisations that request one. ITM Business Solutions helps you check existing records, prepare accurate business details and follow up on your request. Dun & Bradstreet issues the number.',
                'quick_answer' => 'ITM Business Solutions assists with a D-U-N-S Number request for your business. Dun & Bradstreet provides the number and does not charge for a standard request; any ITM assistance fee is agreed in advance.',
                'governing_authority' => 'Dun & Bradstreet (number issuer)',
                'statutory_forms' => 'Dun & Bradstreet D-U-N-S lookup and request',
                'typical_turnaround' => 'Set by Dun & Bradstreet after a complete request; timing is not guaranteed by ITM Business Solutions',
                'suited_to' => ['Businesses asked for a D-U-N-S Number by a buyer, platform or partner', 'Companies checking whether a number has already been assigned', 'Organisations preparing accurate business identity details'],
                'includes' => ['Existing-number lookup guidance', 'Review of business details before submission', 'Help with the standard Dun & Bradstreet request and follow-up'],
                'requirements' => ['Registered business name and address', 'Business registration details and contact information', 'Authorised contact who can confirm company information'],
                'steps' => ['Check whether your business already has a D-U-N-S Number.', 'Confirm the business information and agree any ITM assistance fee.', 'Submit the request through Dun & Bradstreet.', 'Track the response and help resolve information queries.'],
                'charges_note' => 'A standard D-U-N-S Number request from Dun & Bradstreet is free. ITM Business Solutions charges only for assistance agreed in a written quotation. Optional third-party expedited services, if available and selected, are separate.',
                'statutory_fee_summary' => 'No Dun & Bradstreet fee for a standard request',
                'processing_note' => 'Dun & Bradstreet verifies and issues the number. ITM Business Solutions cannot guarantee approval or a delivery date.',
                'source_note' => 'Official Dun & Bradstreet D-U-N-S request: https://www.dnb.com/en-us/smb/duns/get-a-duns.html',
                'seo_title' => 'D-U-N-S Number Registration Support Zimbabwe | ITM Business Solutions',
                'meta_description' => 'Get help checking and requesting a D-U-N-S Number for your Zimbabwean business. Dun & Bradstreet issues standard numbers free; ITM assistance is quoted separately.',
                'primary_keyword' => 'DUNS number registration Zimbabwe',
                'position' => 50,
            ],
            [
                'category' => 'digital-creative-services',
                'slug' => 'graphic-design',
                'name' => 'Graphic Design',
                'summary' => 'Design branded graphics for your business, from social media and marketing materials to presentation and print assets.',
                'intro' => 'Give your business a consistent look across the places customers meet you. We turn an agreed brief into clear, reusable graphics for digital and print use.',
                'quick_answer' => 'ITM Business Solutions creates custom business graphics around a written brief, agreed deliverables and revision rounds. The price depends on the formats and scope you choose.',
                'suited_to' => ['New businesses preparing launch materials', 'Teams refreshing inconsistent marketing assets', 'Businesses needing digital and print graphics'],
                'includes' => ['Creative brief and design direction', 'Agreed graphics for social media, marketing, presentations or print', 'Specified revision rounds and final export files'],
                'requirements' => ['Business name and brand assets, if available', 'Audience, message and intended uses', 'Sizes, formats, examples and delivery deadline'],
                'steps' => ['Discuss the design brief and deliverables.', 'Approve a written quotation and schedule.', 'Review initial concepts and provide consolidated feedback.', 'Receive approved final files in the agreed formats.'],
                'charges_note' => 'Pricing is tailored to the number of assets, formats, complexity and revisions. Any print production or third-party stock assets are quoted separately when requested.',
                'processing_note' => 'Delivery milestones and included revision rounds are confirmed in the written quotation.',
                'seo_title' => 'Graphic Design Services Zimbabwe | ITM Business Solutions',
                'meta_description' => 'Custom business graphic design for digital campaigns, presentations and print. Request a scoped written quotation from ITM Business Solutions.',
                'primary_keyword' => 'graphic design services Zimbabwe',
                'position' => 1,
            ],
            [
                'category' => 'digital-creative-services',
                'slug' => 'web-development',
                'name' => 'Web Development',
                'summary' => 'Plan and build a responsive business website with clear content, practical enquiry paths and a scope you can maintain.',
                'intro' => 'Build a website that explains what you offer and helps customers contact you. ITM Business Solutions scopes the pages, design, content needs and technical setup with you before development starts.',
                'quick_answer' => 'ITM Business Solutions offers scoped website design and development for businesses. The written quotation defines pages, features, content, hosting responsibilities and post-launch support.',
                'suited_to' => ['Businesses launching their first website', 'Companies replacing an outdated website', 'Teams that need enquiry forms or service pages'],
                'includes' => ['Requirements and page planning', 'Responsive page design and development', 'Basic search visibility and enquiry flow setup', 'Testing and launch handover for the agreed scope'],
                'requirements' => ['Business goals, services and target audience', 'Logo, brand assets and available content', 'Requested pages, features and domain or hosting details'],
                'steps' => ['Define goals, pages and features.', 'Approve the scope, timeline and written quotation.', 'Review designs and working pages.', 'Test, launch and receive the agreed handover.'],
                'charges_note' => 'Pricing depends on page count, content, integrations and support. Domain registration, hosting, paid software and ongoing maintenance are separately itemised when applicable.',
                'processing_note' => 'The project timeline and any ongoing maintenance arrangement are agreed before work starts.',
                'seo_title' => 'Business Web Development Zimbabwe | ITM Business Solutions',
                'meta_description' => 'Responsive business website design and development with clear scope, enquiry paths and launch support. Request a written quotation.',
                'primary_keyword' => 'web development Zimbabwe',
                'position' => 2,
            ],
        ];

        foreach ($services as $spec) {
            $category = $spec['category'];
            unset($spec['category']);
            foreach (['suited_to', 'includes', 'requirements', 'steps'] as $field) {
                $spec[$field] = json_encode($spec[$field], JSON_THROW_ON_ERROR);
            }
            $serviceId = DB::table('services')->where('slug', $spec['slug'])->value('id');
            if ($serviceId === null) {
                $serviceId = DB::table('services')->insertGetId(array_merge($spec, [
                    'service_category_id' => $categories[$category],
                    'is_published' => true,
                    'is_featured' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            if (! DB::table('catalogue_items')->where('source_type', 'service')->where('source_id', $serviceId)->exists()) {
                DB::table('catalogue_items')->insert([
                    'source_type' => 'service',
                    'source_id' => $serviceId,
                    'position' => (int) DB::table('catalogue_items')->max('position') + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $dunsId = DB::table('services')->where('slug', 'duns-number-registration')->value('id');
        if ($dunsId && ! DB::table('faqs')->where('faqable_type', Service::class)->where('faqable_id', $dunsId)->exists()) {
            DB::table('faqs')->insert([
                [
                    'faqable_type' => Service::class,
                    'faqable_id' => $dunsId,
                    'question' => 'Is a D-U-N-S Number free?',
                    'answer' => 'Dun & Bradstreet does not charge for a standard D-U-N-S Number request. ITM Business Solutions may charge a separately quoted fee for preparing and assisting with your request.',
                    'position' => 1,
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'faqable_type' => Service::class,
                    'faqable_id' => $dunsId,
                    'question' => 'Does ITM Business Solutions issue the number?',
                    'answer' => 'No. Dun & Bradstreet verifies the business and issues the D-U-N-S Number. We help with preparation, submission and follow-up.',
                    'position' => 2,
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Preserve services, catalogue edits and enquiries made after publication.
    }
};
