<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gtm_prospects') || ! Schema::hasTable('gtm_campaigns')) {
            return;
        }

        $now = now();
        $ngoId = DB::table('gtm_campaigns')->where('slug', 'ngo-field-offices')->value('id');

        // 1. Apply all 20 unmasked Explee company descriptions (matched by domain, only filling missing descriptions).
        $descriptionsByDomain = [
            'tsurotrust.org' => 'A Zimbabwean nonprofit empowering rural communities through sustainable agriculture, pool table farming, and food security programs with over 26,000 households supported.',
            'maso.org.zw' => 'Zimbabwean nonprofit providing climate-resilient food programs, youth empowerment, and financial tools like ISAL groups through community-led development.',
            'muonde.org' => 'Community-driven Zimbabwean NGO promoting indigenous water harvesting and sustainable farming using traditional Ficus sur trees and local knowledge.',
            'dpfound.org' => 'Zimbabwean nonprofit since 1993 providing mental health counseling, youth entrepreneurship training, and water rehabilitation for marginalized communities.',
            'virlsocialfoundation.org' => 'Zimbabwe-based nonprofit focused on women/youth empowerment and climate action through education, microfinance, and capacity-building programs.',
            'kuumbacommunity.org' => 'A women-led Zimbabwean foundation empowering local women through sustainable agriculture and ecosystem restoration, building women-owned enterprises and regenerating grazing lands.',
            'silveirahouse.org.zw' => 'Zimbabwe-based nonprofit working for 60+ years to empower communities through social justice, climate resilience, and sustainable development.',
            'tlztrust.org' => 'A nonprofit empowering vulnerable communities in Zimbabwe through education, skills training, and family support programs, focusing on sustainable development and self-reliance.',
            'bgfzim.org' => 'Zimbabwe-based nonprofit providing scholarships, healthcare, and rural development programs to improve education and living conditions.',
            'enmt.org.zw' => 'Zimbabwean nonprofit empowering rural communities through education, solar projects, and goat farming training since 1980, focusing on Matabeleland South.',
            'tralo.co.zw' => 'A Zimbabwe-based nonprofit empowering rural communities through sustainable agriculture, healthcare, and clean water programs, focusing on agro-entrepreneurship and health initiatives.',
            'cgcdzim.org.zw' => 'A Zimbabwean nonprofit empowering women and marginalized communities through solar boreholes, horticulture projects, and climate-resilient farming in Masvingo province.',
            'cttzim.org' => 'A Zimbabwean nonprofit running multi-purpose centers since 1998, providing education, meals, and spiritual growth to vulnerable communities.',
            'inzifoundation.org' => 'A Zimbabwe-based nonprofit transforming cities through sustainable growth, preserving local culture and heritage while empowering communities.',
            'zpt.co.zw' => 'A Zimbabwe-based nonprofit empowering marginalized communities through sustainable agriculture, women\'s education, and rural development since 1978.',
            'acfod.com' => 'Zimbabwe-based nonprofit focusing on education scholarships, sports sponsorship, and environmental projects like tree planting and clean water access.',
            'ntengwe-dev.org' => 'Women-led grassroots organization empowering marginalized communities through climate resilience, biodiversity protection, and economic justice in Zimbabwe.',
            'iapz.org.zw' => 'A Zimbabwe-based nonprofit using aquaponics and education programs to combat poverty, focusing on community-driven solutions and youth empowerment.',
            'carezimbabwe.org' => 'Humanitarian aid organization specializing in Zimbabwean climate resilience and women\'s empowerment, combining emergency relief with long-term development programs.',
            'developmentsupport.org' => 'A Zimbabwe-based PVO providing WASH services, disaster resilience training, and community education support through local partnerships and evidence-based programs.',
            'futurewingsfoundation.com' => 'Zimbabwe-focused foundation delivering Dignity Kits and school renovation initiatives across four local schools.',
        ];

        foreach ($descriptionsByDomain as $domain => $description) {
            DB::table('gtm_prospects')
                ->where('domain', $domain)
                ->where(fn ($q) => $q->whereNull('company_description')->orWhere('company_description', ''))
                ->update([
                    'company_description' => $description,
                    'updated_at' => $now,
                ]);
        }

        // 2. Apply all 20 unmasked Explee LinkedIn URLs (matched by domain + contact name).
        $linkedinByDomainAndName = [
            ['gatewayschools.co.zw', 'Abe Gatsi', 'https://linkedin.com/in/abe-gatsi-b6203151'],
            ['fynex.co.zw', 'Adam Mukushi', 'https://linkedin.com/in/adam-tafadzwa-mukushi-60527295'],
            ['babyheroesafrica.org', 'Chengetai Makuni', 'https://linkedin.com/in/chengetai-makuni-5a8382106'],
            ['zach.org.zw', 'Admire Chitambo', 'https://linkedin.com/in/admire-chitambo'],
            ['zpt.co.zw', 'Admore Maenzanise', 'https://linkedin.com/in/admore-maenzanise-maenzanise-a600a685'],
            ['pacdef.org', 'Agath Chipunza', 'https://linkedin.com/in/agath-chipunza-80359311b'],
            ['purpletrust.org', 'Ian Mutamiri', 'https://linkedin.com/in/ahsayn'],
            ['futurewingsfoundation.com', 'Alisa Adams', 'https://linkedin.com/in/alisa-adams'],
            ['cads.org.zw', 'Allen Chaitezvi', 'https://linkedin.com/in/allen-chaitezvi-55abb58b'],
            ['silveirahouse.org.zw', 'Allen Mateko', 'https://linkedin.com/in/allen-mateko-a0403923'],
            ['africabookorg.co.zw', 'Alpheus Musendo', 'https://linkedin.com/in/alpheus-musendo-7099a433'],
            ['nozizwemotherofnations.org', 'Ambassador Afzal', 'https://linkedin.com/in/ambassador-lucinda-afzal-92b72235a'],
            ['kazinextafrica.co.zw', 'Amon Hlupo', 'https://linkedin.com/in/amonjoymanhlupo'],
            ['zimrights.org.zw', 'Amos Madzanire', 'https://linkedin.com/in/amos-madzanire-32408b54'],
            ['africaahead.org', 'Andrew Muringaniza', 'https://linkedin.com/in/andrew-muringaniza-9470aa79'],
            ['youthinvestglobal.com', 'Angela Mpala', 'https://linkedin.com/in/angela-mpala-752464194'],
            ['bubihospice.org', 'Anita Dick', 'https://linkedin.com/in/anita-dick-136a80281'],
            ['cancerserve.org', 'Anna Nyakabau', 'https://linkedin.com/in/anna-mary-nyakabau-mb-chb-mmed-rad-onc-mph-61913222'],
            ['lilyofvalleyshoh.org', 'Anotidaishe Kufakunesu', 'https://linkedin.com/in/anotidaishe-kufakunesu-273ab619a'],
        ];

        foreach ($linkedinByDomainAndName as [$domain, $contactName, $linkedin]) {
            DB::table('gtm_prospects')
                ->where('domain', $domain)
                ->where('contact_name', $contactName)
                ->where(fn ($q) => $q->whereNull('linkedin_url')->orWhere('linkedin_url', ''))
                ->update([
                    'linkedin_url' => $linkedin,
                    'updated_at' => $now,
                ]);
        }

        // 3. Add the 20th Explee decision maker (Agatha Ano57928 at pacdef.org) idempotently.
        if ($ngoId && ! DB::table('gtm_prospects')->where('domain', 'pacdef.org')->where('contact_name', 'Agatha Ano57928')->exists()) {
            DB::table('gtm_prospects')->insert([
                'gtm_campaign_id' => (int) $ngoId,
                'company_name' => 'PACDEF',
                'domain' => 'pacdef.org',
                'website_url' => 'https://pacdef.org',
                'location' => 'Zimbabwe',
                'country_code' => 'ZW',
                'contact_name' => 'Agatha Ano57928',
                'job_title' => 'Finance & Administration Officer',
                'linkedin_url' => 'https://linkedin.com/in/agatha-ano57928-a213a022',
                'source' => 'explee',
                'status' => 'new',
                'current_step' => 0,
                'unsubscribe_token' => Str::random(48),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 4. Preserve the 4th Explee custom email draft for Alisa Adams (Future Wings Foundation) without overwriting edits.
        DB::table('gtm_prospects')
            ->where('email', 'alisa@futurewingsfoundation.com')
            ->where(fn ($q) => $q->whereNull('custom_body')->orWhere('custom_body', ''))
            ->update([
                'custom_subject' => 'Local registration',
                'custom_body' => "Hi Alisa,\n\nI read on your website about your Dignity Kits and the school renovations across four schools. That is hands-on work.\n\nI am from ITM Business Solutions here in Zimbabwe. We handle NGO/PVO and Trust registration paperwork, compliance records, and supplier documentation for local offices.\n\nIf the foundation needs its local registration and compliance files in order, we can put together a clear written quotation upfront.\n\nCan I share a few pointers on the registration and compliance records your Harare office needs?\n\nMany thanks,\nITM Business Solutions",
                'status' => 'drafted',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        // Additive data enrichment migration — preserve prospect records on rollback.
    }
};
