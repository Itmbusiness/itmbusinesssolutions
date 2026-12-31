<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gtm_campaigns')) {
            Schema::create('gtm_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('name', 160);
                $table->string('status', 20)->default('draft');
                $table->string('channel', 20)->default('both');
                $table->unsignedTinyInteger('market_share_percent')->nullable();
                $table->string('estimated_market_size', 40)->nullable();
                $table->text('offer_pitch');
                $table->text('pain_point');
                $table->json('targeting_criteria')->nullable();
                $table->json('example_targets')->nullable();
                $table->json('keywords')->nullable();
                $table->json('related_services')->nullable();
                $table->unsignedSmallInteger('daily_limit')->default(25);
                $table->string('sender_name', 120)->nullable();
                $table->string('public_headline', 255)->nullable();
                $table->text('public_lead')->nullable();
                $table->text('public_quick_answer')->nullable();
                $table->string('public_cta_label', 120)->nullable();
                $table->boolean('public_published')->default(true);
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();

                $table->index(['status', 'position']);
            });
        }

        if (! Schema::hasTable('gtm_campaign_steps')) {
            Schema::create('gtm_campaign_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gtm_campaign_id')->constrained('gtm_campaigns')->cascadeOnDelete();
                $table->unsignedSmallInteger('step_number');
                $table->unsignedSmallInteger('delay_days')->default(0);
                $table->string('channel', 30)->default('email');
                $table->string('subject_template', 255)->nullable();
                $table->text('body_template');
                $table->string('whatsapp_template_name', 160)->nullable();
                $table->string('whatsapp_language', 20)->default('en_US');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['gtm_campaign_id', 'step_number']);
            });
        }

        if (! Schema::hasTable('gtm_prospects')) {
            Schema::create('gtm_prospects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gtm_campaign_id')->nullable()->constrained('gtm_campaigns')->nullOnDelete();
                $table->string('company_name', 200);
                $table->string('domain', 180)->nullable();
                $table->string('website_url', 255)->nullable();
                $table->text('company_description')->nullable();
                $table->string('location', 120)->nullable();
                $table->string('country_code', 8)->default('ZW');
                $table->unsignedInteger('company_size')->nullable();
                $table->string('monthly_traffic', 60)->nullable();
                $table->string('contact_name', 180)->nullable();
                $table->string('job_title', 180)->nullable();
                $table->string('email', 200)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('linkedin_url', 255)->nullable();
                $table->string('source', 40)->default('manual');
                $table->string('status', 30)->default('new');
                $table->unsignedSmallInteger('current_step')->default(0);
                $table->timestamp('next_send_at')->nullable();
                $table->timestamp('last_contacted_at')->nullable();
                $table->timestamp('replied_at')->nullable();
                $table->timestamp('unsubscribed_at')->nullable();
                $table->string('unsubscribe_token', 64)->unique();
                $table->string('custom_subject', 255)->nullable();
                $table->text('custom_body')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
                $table->foreignId('inbox_conversation_id')->nullable()->constrained('inbox_conversations')->nullOnDelete();
                $table->timestamps();

                $table->index(['gtm_campaign_id', 'status']);
                $table->index(['status', 'next_send_at']);
                $table->index('email');
                $table->index('phone');
            });
        }

        if (! Schema::hasTable('gtm_outreach_logs')) {
            Schema::create('gtm_outreach_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gtm_campaign_id')->constrained('gtm_campaigns')->cascadeOnDelete();
                $table->foreignId('gtm_prospect_id')->constrained('gtm_prospects')->cascadeOnDelete();
                $table->foreignId('gtm_campaign_step_id')->nullable()->constrained('gtm_campaign_steps')->nullOnDelete();
                $table->unsignedSmallInteger('step_number')->default(1);
                $table->string('channel', 20)->default('email');
                $table->string('subject', 255)->nullable();
                $table->text('body');
                $table->string('status', 20)->default('sent');
                $table->string('external_id', 180)->nullable();
                $table->text('error')->nullable();
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->index(['gtm_campaign_id', 'status', 'sent_at']);
            });
        }

        $this->seedInitialCampaignsAndProspects();
    }

    public function down(): void
    {
        Schema::dropIfExists('gtm_outreach_logs');
        Schema::dropIfExists('gtm_prospects');
        Schema::dropIfExists('gtm_campaign_steps');
        Schema::dropIfExists('gtm_campaigns');
    }

    private function seedInitialCampaignsAndProspects(): void
    {
        $now = now();

        $campaigns = [
            [
                'slug' => 'sme-founders',
                'name' => 'SME Founders',
                'status' => 'draft',
                'channel' => 'both',
                'market_share_percent' => 30,
                'estimated_market_size' => '3.5K',
                'offer_pitch' => 'Get Zimbabwean Private Limited Company or PBC registration, written separated-fee quotes, and launch-ready ZIMRA TIN & ITF263 setup fast.',
                'pain_point' => 'Cannot open corporate bank accounts, invoice corporate clients, or trade formally without clean CIPZ and ZIMRA registration records.',
                'targeting_criteria' => ['New local business in Zimbabwe', 'Owner-led decision making', 'Needs formal incorporation & tax clearance'],
                'example_targets' => ['Anakiwa Trading', 'Mavhudzi Services', 'Kunda Logistics'],
                'keywords' => ['company registration Zimbabwe', 'private limited company Harare', 'PBC registration', 'ZIMRA TIN'],
                'related_services' => ['private-limited-company-registration', 'pbc-registration', 'tin-tax-clearance', 'company-name-search'],
                'public_headline' => 'Company Registration & Tax Setup for Zimbabwean SME Founders',
                'public_lead' => 'Move from an unregistered side venture to a bank-ready Private Limited Company or PBC with transparent written quotations and ZIMRA ITF263 clearance.',
                'public_quick_answer' => 'ITM Business Solutions registers Private Limited Companies (from US$150) and Private Business Corporations (from US$110) in Zimbabwe with CIPZ name search, CR5/CR6 filings, ZIMRA TIN, and ITF263 Tax Clearance — always starting with a written separated-fee quotation before you pay.',
                'public_cta_label' => 'Request SME Registration Quote',
                'position' => 1,
            ],
            [
                'slug' => 'tender-smes',
                'name' => 'Tender SMEs',
                'status' => 'draft',
                'channel' => 'both',
                'market_share_percent' => 22,
                'estimated_market_size' => '2.2K',
                'offer_pitch' => 'Bundle PRAZ eGP supplier registration, NSSA compliance, ZIMRA ITF263 tax clearance, and corporate company profiles for tender-ready SMEs.',
                'pain_point' => 'Missing CR6 updates, expired ITF263, missing NSSA clearance, or incomplete PRAZ eGP categories disqualify bids before evaluation.',
                'targeting_criteria' => ['Bidding for government or corporate tenders', 'Needs statutory compliance certificates', 'Small to mid-sized private company'],
                'example_targets' => ['Simba Civil Works', 'Harare Office Solutions', 'Munya Investments'],
                'keywords' => ['PRAZ registration consultants', 'tender readiness Zimbabwe', 'NSSA compliance certificate', 'ITF263 tax clearance'],
                'related_services' => ['praz-registration', 'tin-tax-clearance', 'nssa-compliance-certificate', 'company-profile-design'],
                'public_headline' => 'PRAZ eGP & Statutory Compliance for Tender-Ready Zimbabwean SMEs',
                'public_lead' => 'Close every compliance gap before bid deadlines — PRAZ supplier categories, updated CR5/CR6 records, ZIMRA ITF263, NSSA compliance, and investor-grade company profiles.',
                'public_quick_answer' => 'To bid on public and corporate tenders in Zimbabwe, suppliers need a valid Certificate of Incorporation, updated CR6/CR5, current ZIMRA ITF263 Tax Clearance, NSSA Compliance Certificate, active PRAZ eGP category registration, and a structured company profile. ITM handles all filings in parallel.',
                'public_cta_label' => 'Request Tender Readiness Quote',
                'position' => 2,
            ],
            [
                'slug' => 'trading-smes',
                'name' => 'Trading SMEs',
                'status' => 'draft',
                'channel' => 'both',
                'market_share_percent' => 12,
                'estimated_market_size' => '1.8K',
                'offer_pitch' => 'Set up formal business registration, City of Harare shop licences, VAT/fiscalisation onboarding, and branded logo design for credible storefronts.',
                'pain_point' => 'Municipal licence inspections, missing fiscalisation readiness, and informal branding hold back retail, hardware, and wholesale shops.',
                'targeting_criteria' => ['Customer-facing retail or wholesale', 'Physical shop or storefront', 'Owner-managed trading team'],
                'example_targets' => ['Fashion boutiques', 'Phone & electronics shops', 'Hardware & building supplies'],
                'keywords' => ['Harare shop licence', 'business licence Zimbabwe', 'VAT registration Zimbabwe', 'virtual fiscalisation'],
                'related_services' => ['harare-business-licence', 'vat-registration', 'virtual-fiscalisation', 'professional-logo-design'],
                'public_headline' => 'Shop Licensing, Fiscalisation & Brand Setup for Trading SMEs',
                'public_lead' => 'Keep your retail, wholesale, or distribution business compliant with City of Harare licensing, ZIMRA VAT & Virtual Fiscalisation, and clean brand identity.',
                'public_quick_answer' => 'Trading SMEs in Harare require formal company registration, a municipal Shop & Business Licence, ZIMRA TIN/ITF263, and — once taxable turnover reaches US$25,000 over 12 months — VAT registration (15.5%) and Virtual Fiscalisation (FDMS). ITM manages each milestone with clear written quotes.',
                'public_cta_label' => 'Request Trading Compliance Quote',
                'position' => 3,
            ],
            [
                'slug' => 'professional-services',
                'name' => 'Professional Services',
                'status' => 'draft',
                'channel' => 'both',
                'market_share_percent' => 12,
                'estimated_market_size' => '2.5K',
                'offer_pitch' => 'Formalise your practice with PLC incorporation, ZIMRA tax registration, ongoing return filings, and corporate company profiles that win institutional clients.',
                'pain_point' => 'Corporate and institutional buyers require formal tax invoices, ITF263 tax clearance, and registered company structures before onboarding consultants.',
                'targeting_criteria' => ['Client-facing professional practice', 'Needs formal corporate invoicing & ITF263', 'Partner-led or specialist consultancy'],
                'example_targets' => ['Small consultancies in Harare', 'Accounting & advisory practices', 'Engineering consultants in Bulawayo'],
                'keywords' => ['Harare tax compliance', 'consultancy company registration Zimbabwe', 'tax returns submission Zimbabwe'],
                'related_services' => ['private-limited-company-registration', 'tin-tax-clearance', 'tax-returns-submission', 'company-profile-design'],
                'public_headline' => 'Incorporation & Tax Compliance for Professional Services Firms',
                'public_lead' => 'Win corporate retainers smoothly with clean Private Limited Company registration, ZIMRA ITF263 Tax Clearance, ongoing return filings, and executive company profiles.',
                'public_quick_answer' => 'Consulting, engineering, IT, and advisory firms in Zimbabwe rely on Private Limited Company registration, valid ZIMRA ITF263 certificates (avoiding 30% withholding tax on client invoices), and timely NSSA/ZIMRA returns. ITM delivers written separated-fee quotes for setup and ongoing compliance.',
                'public_cta_label' => 'Request Practice Setup Quote',
                'position' => 4,
            ],
            [
                'slug' => 'brand-new-ventures',
                'name' => 'Brand New Ventures',
                'status' => 'draft',
                'channel' => 'both',
                'market_share_percent' => 10,
                'estimated_market_size' => '1.8K',
                'offer_pitch' => 'Launch cleanly with name pre-check, Private Limited registration, ZIMRA TIN, professional logo design, company profile, and business website.',
                'pain_point' => 'First-time and diaspora founders struggle to coordinate registry filings, tax setup, branding, and digital presence across multiple unreliable providers.',
                'targeting_criteria' => ['Early-stage or diaspora founder', 'Needs complete launch package & brand identity', 'Starting from scratch in Zimbabwe'],
                'example_targets' => ['New fintech founders in Zimbabwe', 'First-time founders in Harare', 'Diaspora founders launching remotely'],
                'keywords' => ['start a business in Zimbabwe', 'diaspora company registration Zimbabwe', 'logo and website package Zimbabwe'],
                'related_services' => ['private-limited-company-registration', 'foreign-and-diaspora-company-registration', 'professional-logo-design', 'web-development'],
                'public_headline' => 'All-in-One Business Launch & Branding for New Zimbabwe Ventures',
                'public_lead' => 'Go from idea to registered, tax-cleared, branded, and online in one coordinated workflow — built for both local and diaspora founders.',
                'public_quick_answer' => 'ITM Business Solutions bundles CIPZ company registration, ZIMRA TIN & ITF263 setup, logo design, company profile design, graphic design, and responsive web development under one accountable Harare team with upfront written quotations.',
                'public_cta_label' => 'Request Launch Package Quote',
                'position' => 5,
            ],
            [
                'slug' => 'ngo-field-offices',
                'name' => 'NGO & PVO Field Offices',
                'status' => 'draft',
                'channel' => 'both',
                'market_share_percent' => 8,
                'estimated_market_size' => '900',
                'offer_pitch' => 'Handle PVO, Trust & Association registration, ZIMRA & NSSA employer compliance, and clean donor-ready statutory records for Zimbabwean NGOs and foundations.',
                'pain_point' => 'Donor audits, grant disbursements, and local bank onboarding stall when PVO/Trust deeds, NSSA P4 schedules, or ZIMRA records are incomplete.',
                'targeting_criteria' => ['Charity, Trust, Foundation or PVO presence', 'Local finance/admin coordinator', 'Regular donor audit & compliance reporting'],
                'example_targets' => ['Community Health Trust', 'Youth Forward Zimbabwe', 'Rural Hope Project'],
                'keywords' => ['PVO registration Zimbabwe', 'trust registration Zimbabwe', 'NGO compliance Zimbabwe', 'NSSA P4 returns'],
                'related_services' => ['pvo-registration', 'trust-registration', 'association-registration', 'nssa-employer-registration'],
                'public_headline' => 'PVO, Trust Registration & Statutory Compliance for NGOs in Zimbabwe',
                'public_lead' => 'Keep your foundation, trust, or PVO field office audit-ready with structured deed filings, PVO registration support, NSSA employer filings, and ZIMRA compliance.',
                'public_quick_answer' => 'Non-profits and donor-funded offices in Zimbabwe operate as Trusts, Associations, or Private Voluntary Organisations (PVOs) and must maintain clean Deeds Office/Ministry filings, ZIMRA payroll/tax clearance, and NSSA P4 compliance. ITM provides written quotations and structured compliance support.',
                'public_cta_label' => 'Request NGO / PVO Compliance Quote',
                'position' => 6,
            ],
        ];

        $campaignIds = [];
        foreach ($campaigns as $campaign) {
            DB::table('gtm_campaigns')->updateOrInsert(
                ['slug' => $campaign['slug']],
                [
                    'name' => $campaign['name'],
                    'status' => $campaign['status'],
                    'channel' => $campaign['channel'],
                    'market_share_percent' => $campaign['market_share_percent'],
                    'estimated_market_size' => $campaign['estimated_market_size'],
                    'offer_pitch' => $campaign['offer_pitch'],
                    'pain_point' => $campaign['pain_point'],
                    'targeting_criteria' => json_encode($campaign['targeting_criteria']),
                    'example_targets' => json_encode($campaign['example_targets']),
                    'keywords' => json_encode($campaign['keywords']),
                    'related_services' => json_encode($campaign['related_services']),
                    'daily_limit' => 25,
                    'sender_name' => 'ITM Business Solutions',
                    'public_headline' => $campaign['public_headline'],
                    'public_lead' => $campaign['public_lead'],
                    'public_quick_answer' => $campaign['public_quick_answer'],
                    'public_cta_label' => $campaign['public_cta_label'],
                    'public_published' => true,
                    'position' => $campaign['position'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            $campaignId = (int) DB::table('gtm_campaigns')->where('slug', $campaign['slug'])->value('id');
            $campaignIds[$campaign['slug']] = $campaignId;

            $steps = [
                [
                    'step_number' => 1,
                    'delay_days' => 0,
                    'channel' => 'email',
                    'subject_template' => 'Registration & compliance — {{company_name}}',
                    'body_template' => "Hi {{first_name}},\n\nI came across {{company_name}} in {{location}}. At ITM Business Solutions (Harare), we help organisations like yours with {{offer_pitch}}\n\nEvery engagement starts with a clear written separated-fee quotation before any payment is requested.\n\nMind if I send a brief written outline tailored to {{company_name}}?\n\nBest regards,\n{{sender_name}}",
                ],
                [
                    'step_number' => 2,
                    'delay_days' => 3,
                    'channel' => 'email',
                    'subject_template' => 'Quick follow-up — {{company_name}}',
                    'body_template' => "Hi {{first_name}},\n\nJust following up briefly on my earlier note regarding {{company_name}}.\n\nIf it helps to review requirements or indicative fees first, you can also check our free Zimbabwe compliance & cost tools here:\n{{tools_url}}\n\nOr book a short consultation slot directly at:\n{{consultations_url}}\n\nHappy to share a written quotation whenever it is useful.\n\nBest regards,\n{{sender_name}}",
                ],
                [
                    'step_number' => 3,
                    'delay_days' => 7,
                    'channel' => 'email',
                    'subject_template' => 'Closing the loop — {{company_name}}',
                    'body_template' => "Hi {{first_name}},\n\nI will not keep filling your inbox — if {{company_name}} ever needs help with company/PVO registration, ZIMRA tax clearance, PRAZ, NSSA, or licensing in Zimbabwe, you can request a written quote anytime here:\n{{quote_url}}\n\nWishing you and the {{company_name}} team a productive week ahead.\n\nBest regards,\n{{sender_name}}",
                ],
            ];

            foreach ($steps as $step) {
                DB::table('gtm_campaign_steps')->updateOrInsert(
                    ['gtm_campaign_id' => $campaignId, 'step_number' => $step['step_number']],
                    [
                        'delay_days' => $step['delay_days'],
                        'channel' => $step['channel'],
                        'subject_template' => $step['subject_template'],
                        'body_template' => $step['body_template'],
                        'whatsapp_language' => 'en_US',
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }
        }

        // Preserve all audited Explee prospects (companies, decision makers & custom drafts)
        // under NGO & PVO Field Offices so zero leads or custom messages are ever lost.
        $ngoId = $campaignIds['ngo-field-offices'];
        if (DB::table('gtm_prospects')->where('source', 'explee')->exists()) {
            return;
        }

        $prospects = [
            // 3 prospects with captured custom email drafts + verified emails
            [
                'company_name' => 'Zimbabwe Association of Church-Related Hospitals (ZACH)',
                'domain' => 'zach.org.zw',
                'website_url' => 'https://zach.org.zw',
                'company_description' => 'Coordinates 135 mission hospitals and clinics across all ten provinces of Zimbabwe.',
                'location' => 'Harare, ZW',
                'contact_name' => 'Admire Chitambo',
                'job_title' => 'One Stop Centre Coordinator & Admin',
                'email' => 'chitamboa@zach.org.zw',
                'status' => 'drafted',
                'custom_subject' => 'Registration',
                'custom_body' => "Hi Admire,\n\nI read that ZACH's 135 mission hospitals and clinics run across all ten provinces. That's a wide footprint to keep registered and documented province by province.\n\nI work at ITM Business Solutions. We handle Zimbabwean registration and statutory compliance, including PVO/Trust records, ZIMRA, and NSSA documentation a local office needs kept in order.\n\nWe provide clear written separated-fee quotes and keep records audit-ready in one place.\n\nMind if I write up a few brief thoughts on ZACH's registration and compliance records?\n\nBest regards,\nITM Business Solutions",
            ],
            [
                'company_name' => 'Baby Heroes Africa',
                'domain' => 'babyheroesafrica.org',
                'website_url' => 'https://babyheroesafrica.org',
                'company_description' => 'Neonatal health and infant care non-profit operating from Bulawayo.',
                'location' => 'Bulawayo, ZW',
                'contact_name' => 'Chengetai Makuni',
                'job_title' => 'Director',
                'email' => 'chengetai_makuni@babyheroesafrica.org',
                'status' => 'drafted',
                'custom_subject' => 'Registration',
                'custom_body' => "Hi Chengetai,\n\nBaby Heroes Africa runs vital neonatal work from Bulawayo, and local registration and compliance records often sit directly with the director. I work at ITM Business Solutions, where we handle Zimbabwean registration and statutory compliance, including PVO/Trust filings, ZIMRA tax clearance, and NSSA employer records.\n\nWe put quotes in writing upfront and keep paperwork in order so your office can show clean records to donors and partners.\n\nMay I send you a short written outline of what local registration and compliance records would involve for Baby Heroes Africa?\n\nThank you,\nITM Business Solutions",
            ],
            [
                'company_name' => 'Purple Future Trust',
                'domain' => 'purpletrust.org',
                'website_url' => 'https://purpletrust.org',
                'company_description' => 'Education and technology empowerment trust based in Harare.',
                'location' => 'Harare, ZW',
                'contact_name' => 'Ian Mutamiri',
                'job_title' => 'Co-Founder',
                'email' => 'ian@purpletrust.org',
                'status' => 'drafted',
                'custom_subject' => 'Registration',
                'custom_body' => "Hi Ian,\n\nI came across Purple Future Trust's work on education and technology programs in Harare.\n\nAt ITM Business Solutions, we help Zimbabwean trusts and organisations keep their local registration, ZIMRA compliance, and statutory records in order with clear written quotations.\n\nIf local paperwork or compliance filings for the trust ever need sorting, we can put together a written quote upfront.\n\nMind if I write up two or three quick thoughts on your registration and compliance records?\n\nBest regards,\nITM Business Solutions",
            ],
            // Remaining decision makers captured from Explee Step 5
            [
                'company_name' => 'Future Wings Foundation',
                'domain' => 'futurewingsfoundation.com',
                'website_url' => 'https://futurewingsfoundation.com',
                'location' => 'Zimbabwe',
                'contact_name' => 'Alisa Adams',
                'job_title' => 'Founder & Executive Director',
                'email' => 'alisa@futurewingsfoundation.com',
                'status' => 'new',
            ],
            [
                'company_name' => 'Zimbabwe Project Trust',
                'domain' => 'zpt.co.zw',
                'website_url' => 'https://zpt.co.zw',
                'location' => 'Harare, ZW',
                'company_size' => 37,
                'monthly_traffic' => '152 (+11%)',
                'contact_name' => 'Admore Maenzanise',
                'job_title' => 'Accounts & Admin Officer',
                'status' => 'new',
            ],
            [
                'company_name' => 'Silveira House',
                'domain' => 'silveirahouse.org.zw',
                'website_url' => 'https://silveirahouse.org.zw',
                'location' => 'Harare, ZW',
                'company_size' => 15,
                'contact_name' => 'Allen Mateko',
                'job_title' => 'Finance & Admin Manager',
                'status' => 'new',
            ],
            [
                'company_name' => 'PACDEF',
                'domain' => 'pacdef.org',
                'website_url' => 'https://pacdef.org',
                'location' => 'Zimbabwe',
                'contact_name' => 'Agath Chipunza',
                'job_title' => 'Finance Manager',
                'status' => 'new',
            ],
            [
                'company_name' => 'CADS Zimbabwe',
                'domain' => 'cads.org.zw',
                'website_url' => 'https://cads.org.zw',
                'location' => 'Zimbabwe',
                'contact_name' => 'Allen Chaitezvi',
                'job_title' => 'Project Manager',
                'status' => 'new',
            ],
            [
                'company_name' => 'Africa Book Organisation',
                'domain' => 'africabookorg.co.zw',
                'website_url' => 'https://africabookorg.co.zw',
                'location' => 'Zimbabwe',
                'contact_name' => 'Alpheus Musendo',
                'job_title' => 'Finance Officer',
                'status' => 'new',
            ],
            [
                'company_name' => 'Nozizwe Mother of Nations',
                'domain' => 'nozizwemotherofnations.org',
                'website_url' => 'https://nozizwemotherofnations.org',
                'location' => 'Zimbabwe',
                'contact_name' => 'Ambassador Afzal',
                'job_title' => 'Executive Director',
                'status' => 'new',
            ],
            [
                'company_name' => 'KaziNext Africa',
                'domain' => 'kazinextafrica.co.zw',
                'website_url' => 'https://kazinextafrica.co.zw',
                'location' => 'Zimbabwe',
                'contact_name' => 'Amon Hlupo',
                'job_title' => 'Director',
                'status' => 'new',
            ],
            [
                'company_name' => 'ZimRights',
                'domain' => 'zimrights.org.zw',
                'website_url' => 'https://zimrights.org.zw',
                'location' => 'Harare, ZW',
                'contact_name' => 'Amos Madzanire',
                'job_title' => 'Finance & Admin Manager',
                'status' => 'new',
            ],
            [
                'company_name' => 'Africa AHEAD',
                'domain' => 'africaahead.org',
                'website_url' => 'https://africaahead.org',
                'location' => 'Zimbabwe',
                'contact_name' => 'Andrew Muringaniza',
                'job_title' => 'Program Manager',
                'status' => 'new',
            ],
            [
                'company_name' => 'Youth Invest Global',
                'domain' => 'youthinvestglobal.com',
                'website_url' => 'https://youthinvestglobal.com',
                'location' => 'Zimbabwe',
                'contact_name' => 'Angela Mpala',
                'job_title' => 'Finance & Admin Officer',
                'status' => 'new',
            ],
            [
                'company_name' => 'Bubi Hospice',
                'domain' => 'bubihospice.org',
                'website_url' => 'https://bubihospice.org',
                'location' => 'Zimbabwe',
                'contact_name' => 'Anita Dick',
                'job_title' => 'Founder',
                'status' => 'new',
            ],
            [
                'company_name' => 'CancerServe Trust',
                'domain' => 'cancerserve.org',
                'website_url' => 'https://cancerserve.org',
                'location' => 'Zimbabwe',
                'contact_name' => 'Anna Nyakabau',
                'job_title' => 'Founder & Board Chair',
                'status' => 'new',
            ],
            [
                'company_name' => 'Lily of the Valley Home of Hope',
                'domain' => 'lilyofvalleyshoh.org',
                'website_url' => 'https://lilyofvalleyshoh.org',
                'location' => 'Zimbabwe',
                'contact_name' => 'Anotidaishe Kufakunesu',
                'job_title' => 'Administrator',
                'status' => 'new',
            ],
            [
                'company_name' => 'Gateway Schools',
                'domain' => 'gatewayschools.co.zw',
                'website_url' => 'https://gatewayschools.co.zw',
                'location' => 'Harare, ZW',
                'contact_name' => 'Abe Gatsi',
                'job_title' => 'CEO',
                'status' => 'needs_review',
                'notes' => 'Imported from Explee NGO segment — school institution; verify whether to move to Professional Services / SMEs.',
            ],
            [
                'company_name' => 'Fynex Zimbabwe',
                'domain' => 'fynex.co.zw',
                'website_url' => 'https://fynex.co.zw',
                'location' => 'Harare, ZW',
                'contact_name' => 'Adam Mukushi',
                'job_title' => 'Director of Operations',
                'status' => 'needs_review',
                'notes' => 'Imported from Explee NGO segment — commercial/fintech entity; consider moving to SME Founders or Tender SMEs.',
            ],
            // Remaining Zimbabwe NGO/Trust companies captured from Explee Step 4
            ['company_name' => 'Tsuro Trust', 'domain' => 'tsurotrust.org', 'website_url' => 'https://tsurotrust.org', 'location' => 'Ngangu Township, ZW', 'company_size' => 17, 'monthly_traffic' => '207K (+999%)', 'status' => 'new'],
            ['company_name' => 'Multi Aid Support Organisation (MASO Zimbabwe)', 'domain' => 'maso.org.zw', 'website_url' => 'https://maso.org.zw', 'location' => 'Gweru, ZW', 'company_size' => 8, 'monthly_traffic' => '815 (+55%)', 'status' => 'new'],
            ['company_name' => 'Muonde', 'domain' => 'muonde.org', 'website_url' => 'https://muonde.org', 'location' => 'Zimbabwe', 'company_size' => 3, 'monthly_traffic' => '3K (-14%)', 'status' => 'new'],
            ['company_name' => 'DP Foundation', 'domain' => 'dpfound.org', 'website_url' => 'https://dpfound.org', 'location' => 'Bulawayo, ZW', 'company_size' => 5, 'monthly_traffic' => '992 (+37%)', 'status' => 'new'],
            ['company_name' => 'VIRL Social Foundation', 'domain' => 'virlsocialfoundation.org', 'website_url' => 'https://virlsocialfoundation.org', 'location' => 'Harare, ZW', 'company_size' => 8, 'monthly_traffic' => '367 (-32%)', 'status' => 'new'],
            ['company_name' => 'Kuumba Community Foundation', 'domain' => 'kuumbacommunity.org', 'website_url' => 'https://kuumbacommunity.org', 'location' => 'Harare, ZW', 'company_size' => 3, 'monthly_traffic' => '409 (-47%)', 'status' => 'new'],
            ['company_name' => 'TLZ Trust', 'domain' => 'tlztrust.org', 'website_url' => 'https://tlztrust.org', 'location' => 'Bulawayo, ZW', 'company_size' => 14, 'monthly_traffic' => '494 (+89%)', 'status' => 'new'],
            ['company_name' => 'Bridging Gaps Foundation Zimbabwe', 'domain' => 'bgfzim.org', 'website_url' => 'https://bgfzim.org', 'location' => 'Harare, ZW', 'company_size' => 22, 'monthly_traffic' => '421 (+3%)', 'status' => 'new'],
            ['company_name' => 'ENMT', 'domain' => 'enmt.org.zw', 'website_url' => 'https://enmt.org.zw', 'location' => 'Gwanda, ZW', 'company_size' => 9, 'monthly_traffic' => '2K (+109%)', 'status' => 'new'],
            ['company_name' => 'TRALO', 'domain' => 'tralo.co.zw', 'website_url' => 'https://tralo.co.zw', 'location' => 'Bulawayo, ZW', 'company_size' => 3, 'monthly_traffic' => '2K (+475%)', 'status' => 'new'],
            ['company_name' => 'Centre for Gender and Community Development In Zimbabwe', 'domain' => 'cgcdzim.org.zw', 'website_url' => 'https://cgcdzim.org.zw', 'location' => 'Masvingo, ZW', 'company_size' => 17, 'status' => 'new'],
            ['company_name' => 'Centre For Total Transformation', 'domain' => 'cttzim.org', 'website_url' => 'https://cttzim.org', 'location' => 'Harare, ZW', 'company_size' => 11, 'status' => 'new'],
            ['company_name' => 'INZI Foundation', 'domain' => 'inzifoundation.org', 'website_url' => 'https://inzifoundation.org', 'location' => 'Harare, ZW', 'company_size' => 3, 'monthly_traffic' => '544 (+53%)', 'status' => 'new'],
            ['company_name' => 'Aaron Chinhara Foundation For Community Development', 'domain' => 'acfod.com', 'website_url' => 'https://acfod.com', 'location' => 'Harare, ZW', 'company_size' => 4, 'status' => 'new'],
            ['company_name' => 'Ntengwe for Community Development', 'domain' => 'ntengwe-dev.org', 'website_url' => 'https://ntengwe-dev.org', 'location' => 'Victoria Falls, ZW', 'company_size' => 27, 'status' => 'new'],
            ['company_name' => 'Initiative Against Poverty In Zimbabwe', 'domain' => 'iapz.org.zw', 'website_url' => 'https://iapz.org.zw', 'location' => 'Harare, ZW', 'company_size' => 22, 'status' => 'new'],
            ['company_name' => 'CARE Zimbabwe', 'domain' => 'carezimbabwe.org', 'website_url' => 'https://carezimbabwe.org', 'location' => 'Harare, ZW', 'company_size' => 125, 'monthly_traffic' => '429 (-76%)', 'status' => 'new'],
            ['company_name' => 'Development Support International', 'domain' => 'developmentsupport.org', 'website_url' => 'https://developmentsupport.org', 'location' => 'Harare, ZW', 'company_size' => 5, 'status' => 'new'],
        ];

        foreach ($prospects as $row) {
            DB::table('gtm_prospects')->insert([
                'gtm_campaign_id' => $ngoId,
                'company_name' => $row['company_name'],
                'domain' => $row['domain'],
                'website_url' => $row['website_url'],
                'company_description' => $row['company_description'] ?? null,
                'location' => $row['location'],
                'country_code' => 'ZW',
                'company_size' => $row['company_size'] ?? null,
                'monthly_traffic' => $row['monthly_traffic'] ?? null,
                'contact_name' => $row['contact_name'] ?? null,
                'job_title' => $row['job_title'] ?? null,
                'email' => $row['email'] ?? null,
                'phone' => null,
                'linkedin_url' => null,
                'source' => 'explee',
                'status' => $row['status'],
                'current_step' => 0,
                'unsubscribe_token' => Str::random(48),
                'custom_subject' => $row['custom_subject'] ?? null,
                'custom_body' => $row['custom_body'] ?? null,
                'notes' => $row['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
