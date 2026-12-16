<?php

use App\Models\Service;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Quick Facts / AEO metadata and upgraded commercial SEO titles for the 20 existing services.
     *
     * @var array<string, array{
     *     quick_answer: string,
     *     governing_authority: string,
     *     statutory_forms: string,
     *     typical_turnaround: string,
     *     statutory_fee_summary: string,
     *     old_seo_title?: string,
     *     seo_title?: string
     * }>
     */
    private const EXISTING_AEO = [
        'private-limited-company-registration' => [
            'quick_answer' => 'Private Limited Company (PLC) registration incorporates a separate legal entity in Zimbabwe with limited liability, share capital and governance suited for tenders, bank finance and multi-shareholder growth. ITM Business Solutions prepares your name search, Memorandum and Articles, CR5 and CR6 filings and tracks issuance with CIPZ.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Name Search (CR2), Memorandum & Articles, CR5, CR6',
            'typical_turnaround' => 'Typically 5–7 working days post-name approval (subject to CIPZ processing)',
            'statutory_fee_summary' => 'Official CIPZ registry fees confirmed at current published tariff in your written quote',
            'old_seo_title' => 'Private Limited Company Registration Zimbabwe | ITM Business Solutions',
            'seo_title' => 'Private Limited Company Registration in Zimbabwe (PLC) | ITM Business Solutions',
        ],
        'pbc-registration' => [
            'quick_answer' => 'Private Business Corporation (PBC) registration creates a simplified limited-liability entity in Zimbabwe designed for solo founders, family businesses and micro SMEs seeking lower annual secretarial overhead. ITM Business Solutions handles name reservation, incorporation statement preparation and electronic CIPZ filing.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Name Search, PBC Incorporation Statement',
            'typical_turnaround' => 'Typically 4–6 working days post-name approval (subject to CIPZ processing)',
            'statutory_fee_summary' => 'Official CIPZ registry fees confirmed at current published tariff in your written quote',
            'old_seo_title' => 'PBC Registration Zimbabwe | ITM Business Solutions',
            'seo_title' => 'PBC Registration in Zimbabwe (Private Business Corporation) | ITM Business Solutions',
        ],
        'company-re-registration' => [
            'quick_answer' => 'Company re-registration migrates Zimbabwean Private Limited Companies and PBCs incorporated before February 2020 onto the electronic CIPZ register under the Companies and Other Business Entities Act and Statutory Instrument 76 of 2026 before the 20 April 2028 deadline to prevent automatic deregistration.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Electronic Re-Registration Filing, Legacy Certificate, CR5, CR6 / CR14',
            'typical_turnaround' => 'Typically 5–10 working days for clean records (subject to CIPZ verification)',
            'statutory_fee_summary' => 'Official CIPZ re-registration tariff itemized separately in your written quote',
            'old_seo_title' => 'Company Re-registration Zimbabwe | ITM Business Solutions',
            'seo_title' => 'Company Re-Registration in Zimbabwe (CIPZ / S.I. 76 of 2026) | ITM Business Solutions',
        ],
        'tin-tax-clearance' => [
            'quick_answer' => 'ZIMRA Tax Identification Number (TIN) setup and ITF263 Tax Clearance Certificate support registers your company on the TaRMS portal, aligns tax heads and resolves standard clearance requirements so clients do not withhold 30% withholding tax on your invoices.',
            'governing_authority' => 'Zimbabwe Revenue Authority (ZIMRA)',
            'statutory_forms' => 'ZIMRA TaRMS Portal, TIN Registration, ITF263 Tax Clearance Certificate',
            'typical_turnaround' => 'Typically 2–5 working days once records are complete (subject to ZIMRA TaRMS review)',
            'statutory_fee_summary' => 'No ZIMRA statutory application fee for TIN or standard ITF263 issuance',
            'old_seo_title' => 'TIN and Tax Clearance Support Zimbabwe | ITM Business Solutions',
            'seo_title' => 'ZIMRA TIN & ITF263 Tax Clearance Certificate Zimbabwe | ITM Business Solutions',
        ],
        'vat-registration' => [
            'quick_answer' => 'Zimbabwe VAT registration enrols qualifying businesses whose taxable turnover reaches the ZIMRA threshold (or applying voluntarily) onto the Value Added Tax register, preparing you for 15% VAT invoicing, monthly VAT returns and mandatory virtual fiscalisation.',
            'governing_authority' => 'Zimbabwe Revenue Authority (ZIMRA)',
            'statutory_forms' => 'ZIMRA TaRMS VAT Registration, Turnover Projections & Supporting Invoices',
            'typical_turnaround' => 'Typically 5–10 working days (subject to ZIMRA assessment & inspection)',
            'statutory_fee_summary' => 'No ZIMRA statutory application fee for VAT registration',
            'old_seo_title' => 'VAT Registration Zimbabwe | ITM Business Solutions',
            'seo_title' => 'ZIMRA VAT Registration in Zimbabwe (15% VAT & Thresholds) | ITM Business Solutions',
        ],
        'tax-returns-submission' => [
            'quick_answer' => 'Tax returns submission support prepares and files recurring Zimbabwean statutory returns on ZIMRA TaRMS — including monthly PAYE, VAT returns, Quarterly Payment Dates (QPDs) and annual Income Tax returns — helping your business stay eligible for continuous ITF263 renewal.',
            'governing_authority' => 'Zimbabwe Revenue Authority (ZIMRA)',
            'statutory_forms' => 'TaRMS PAYE, VAT, QPD (ITF12B) & Income Tax Returns',
            'typical_turnaround' => 'Prepared within 1–3 working days of receiving complete client schedules',
            'statutory_fee_summary' => 'Tax liabilities assessed on returns are paid directly by the taxpayer to ZIMRA',
            'old_seo_title' => 'Tax Returns Submission Zimbabwe | ITM Business Solutions',
            'seo_title' => 'ZIMRA Tax Returns Submission (PAYE, VAT, QPDs & Income Tax) | ITM Business Solutions',
        ],
        'virtual-fiscalisation' => [
            'quick_answer' => 'Virtual fiscalisation onboarding connects your Zimbabwean invoicing or POS workflow to the ZIMRA Fiscalisation Data Management System (FDMS) so VAT-registered and designated operators issue compliant fiscal tax invoices automatically.',
            'governing_authority' => 'Zimbabwe Revenue Authority (ZIMRA)',
            'statutory_forms' => 'ZIMRA FDMS Onboarding & Fiscal Device / Virtual API Registration',
            'typical_turnaround' => 'Typically 3–7 working days once software credentials are ready',
            'statutory_fee_summary' => 'Third-party fiscal software licences or hardware devices quoted separately',
            'old_seo_title' => 'Virtual Fiscalisation Zimbabwe | ITM Business Solutions',
            'seo_title' => 'ZIMRA Virtual Fiscalisation & FDMS Setup in Zimbabwe | ITM Business Solutions',
        ],
        'praz-registration' => [
            'quick_answer' => 'PRAZ registration sets up your supplier profile on the Procurement Regulatory Authority of Zimbabwe electronic Government Procurement (eGP) portal and registers your relevant supply categories so your company can bid on public tenders across Zimbabwe.',
            'governing_authority' => 'Procurement Regulatory Authority of Zimbabwe (PRAZ)',
            'statutory_forms' => 'PRAZ eGP Portal Account, Supplier Category Application, CR6, ITF263',
            'typical_turnaround' => 'Typically 3–5 working days after category fee payment (subject to PRAZ approval)',
            'statutory_fee_summary' => 'Official PRAZ statutory category fee (varies by tier/residency) quoted separately',
            'old_seo_title' => 'PRAZ Registration Support Zimbabwe | ITM Business Solutions',
            'seo_title' => 'PRAZ Registration & eGP Portal Setup in Zimbabwe | ITM Business Solutions',
        ],
        'vendor-number' => [
            'quick_answer' => 'Vendor number support guides Zimbabwean suppliers through corporate, parastatal and public-sector vendor onboarding requirements so your company is approved on buyer procurement systems to receive purchase orders and electronic payments.',
            'governing_authority' => 'Ministry of Finance / Procuring Entities & Corporate Buyers',
            'statutory_forms' => 'Vendor Application Pack, CR6, ITF263, NSSA, PRAZ & Bank Confirmation Letter',
            'typical_turnaround' => 'Depends on the specific buyer or treasury onboarding cycle',
            'statutory_fee_summary' => 'Any buyer-specific onboarding charges confirmed in your written quote',
        ],
        'nssa-employer-registration' => [
            'quick_answer' => 'NSSA employer registration enrols every Zimbabwean employer with the National Social Security Authority within 30 days of hiring staff, issuing your official SSR employer number required for monthly P4 returns and tender compliance.',
            'governing_authority' => 'National Social Security Authority (NSSA)',
            'statutory_forms' => 'NSSA Form P2 (Employer Registration) & Employee P3 Details',
            'typical_turnaround' => 'Typically 3–5 working days (subject to NSSA branch processing)',
            'statutory_fee_summary' => 'No NSSA statutory application fee for employer registration',
            'old_seo_title' => 'NSSA Employer Registration Zimbabwe | ITM Business Solutions',
            'seo_title' => 'NSSA Employer Registration (Form P2 & SSR Number) Zimbabwe | ITM Business Solutions',
        ],
        'nssa-p4-returns' => [
            'quick_answer' => 'NSSA P4 returns submission compiles and files your monthly employee pension and WCIF contribution schedules by the 10th of the following month so your employer account stays free of penalties and ready for NSSA clearance.',
            'governing_authority' => 'National Social Security Authority (NSSA)',
            'statutory_forms' => 'NSSA Monthly Form P4 Schedule & Employer Portal Upload',
            'typical_turnaround' => 'Prepared within 1–2 working days of receiving monthly payroll figures',
            'statutory_fee_summary' => 'Monthly NSSA contributions are remitted directly by the employer to NSSA',
            'old_seo_title' => 'NSSA P4 Returns Zimbabwe | ITM Business Solutions',
            'seo_title' => 'NSSA P4 Monthly Returns Filing in Zimbabwe | ITM Business Solutions',
        ],
        'nssa-compliance-certificate' => [
            'quick_answer' => 'NSSA Compliance Certificate support verifies your employer SSR standing, reconciles return status and assists with certificate issuance so your company meets Zimbabwean public tender and corporate onboarding checks.',
            'governing_authority' => 'National Social Security Authority (NSSA)',
            'statutory_forms' => 'NSSA Employer Account Verification & Compliance Certificate Request',
            'typical_turnaround' => 'Typically 2–5 working days for up-to-date accounts (subject to NSSA verification)',
            'statutory_fee_summary' => 'No NSSA statutory fee for standard clearance when contributions are current',
            'old_seo_title' => 'NSSA Compliance Certificate Support Zimbabwe | ITM Business Solutions',
            'seo_title' => 'NSSA Compliance Certificate Support in Zimbabwe | ITM Business Solutions',
        ],
        'harare-business-licence' => [
            'quick_answer' => 'Harare Shop and Business Licence support coordinates City of Harare municipal trading permits, guiding your lease, zoning, Fire Brigade and Environmental Health clearance steps so commercial premises operate lawfully.',
            'governing_authority' => 'City of Harare (Shop Licences & Regulatory Departments)',
            'statutory_forms' => 'City of Harare Shop Licence Application, Fire & Health Clearance Reports',
            'typical_turnaround' => 'Typically 10–21 working days (subject to municipal inspection scheduling)',
            'statutory_fee_summary' => 'City of Harare licence tariffs and Fire/Health inspection fees quoted separately',
            'old_seo_title' => 'Harare Shop and Business Licence Support Zimbabwe | ITM Business Solutions',
            'seo_title' => 'Harare Shop & Business Licence Application Support | ITM Business Solutions',
        ],
        'transport-operators-licence' => [
            'quick_answer' => 'Transport Operator’s Licence support assists Zimbabwean freight, logistics and passenger fleet operators in preparing Road Motor Transportation applications, vehicle fitness documentation, insurance and route compliance packs.',
            'governing_authority' => 'Ministry of Transport (Road Motor Transportation — RMT) & VID',
            'statutory_forms' => 'RMT Operator’s Licence Application, VID Fitness, Passenger/Goods Insurance',
            'typical_turnaround' => 'Typically 10–20 working days once vehicle & tax clearances are complete',
            'statutory_fee_summary' => 'Official RMT statutory permit and VID inspection fees quoted separately',
            'old_seo_title' => 'Transport Operator’s Licence Support Zimbabwe | ITM Business Solutions',
            'seo_title' => 'Transport Operator’s Licence Application Support Zimbabwe (RMT) | ITM Business Solutions',
        ],
        'company-profile-design' => [
            'quick_answer' => 'Company profile design delivers a clean, tender-ready digital corporate profile (up to 8 pages) presenting your Zimbabwean company registration details, services, compliance readiness and client capability for corporate buyers and banks.',
            'governing_authority' => 'Corporate & Procurement Presentation Standards',
            'statutory_forms' => 'Print-Ready & Digital PDF Company Profile (up to 8 pages)',
            'typical_turnaround' => 'Typically 3–5 working days from receiving approved company text and assets',
            'statutory_fee_summary' => 'No statutory fee applies (printing or copywriting quoted separately if requested)',
        ],
        'professional-logo-design' => [
            'quick_answer' => 'Professional logo design equips your new or rebranding Zimbabwean organisation with two distinct visual concepts, two refinement rounds and print-ready plus digital vector files suited for letterheads, profiles and websites.',
            'governing_authority' => 'Brand Identity Deliverables',
            'statutory_forms' => 'Vector, PNG & Print-Ready Brand Files (2 concepts, 2 revision rounds)',
            'typical_turnaround' => 'Typically 3–5 working days from receiving your brand brief',
            'statutory_fee_summary' => 'No statutory fee applies',
        ],
        'trust-registration' => [
            'quick_answer' => 'General Trust registration establishes a Deed of Trust notarised and registered at the Zimbabwe Deeds Registry for structured asset stewardship, educational, charitable or investment holding purposes.',
            'governing_authority' => 'Deeds Registry Zimbabwe & Notary Public',
            'statutory_forms' => 'Notarial Deed of Trust, Trustee Acceptances & Deeds Registry Filing',
            'typical_turnaround' => 'Typically 10–15 working days after deed execution (subject to Deeds Registry)',
            'statutory_fee_summary' => 'Notary public fees, stamp duty and Deeds Registry tariffs confirmed before approval',
        ],
        'family-trust-registration' => [
            'quick_answer' => 'Family Trust registration creates a structured Zimbabwean Notarial Deed of Trust for multi-generational family asset protection, succession continuity and clear trustee governance registered with the Deeds Registry.',
            'governing_authority' => 'Deeds Registry Zimbabwe & Notary Public',
            'statutory_forms' => 'Notarial Family Trust Deed, Trustee Resolutions & Deeds Registry Lodging',
            'typical_turnaround' => 'Typically 10–15 working days after deed execution (subject to Deeds Registry)',
            'statutory_fee_summary' => 'Notary fees, stamp duty and asset transfer costs quoted separately',
        ],
        'association-registration' => [
            'quick_answer' => 'Association registration structures membership clubs, community groups, industry bodies and non-profit societies in Zimbabwe with a clear constitution, founding resolutions and governance documentation.',
            'governing_authority' => 'Relevant Statutory / Constitutional Filing Route',
            'statutory_forms' => 'Constitution, Founding Committee Minutes & Membership Register',
            'typical_turnaround' => 'Typically 7–14 working days after constitution sign-off',
            'statutory_fee_summary' => 'Any applicable statutory or notarisation fees itemized separately',
        ],
        'pvo-registration' => [
            'quick_answer' => 'Private Voluntary Organisation (PVO) registration guides charitable organisations and NGOs operating in Zimbabwe through constitutional alignment, governance vetting and submission under the Private Voluntary Organisations Act.',
            'governing_authority' => 'Ministry of Public Service, Labour & Social Welfare (PVO Board)',
            'statutory_forms' => 'PVO Application, Constitution, Executive Clearances & Gazette Notice',
            'typical_turnaround' => 'Subject to Ministry & PVO Board review and Gazette notice period',
            'statutory_fee_summary' => 'Government Gazette publication and statutory application costs quoted separately',
        ],
    ];

    /**
     * 7 net-new high-intent registration, secretarial and diaspora service pages.
     *
     * @var list<array<string, mixed>>
     */
    private const NEW_SERVICES = [
        [
            'slug' => 'company-name-search',
            'name' => 'Company Name Search & Reservation (CIPZ)',
            'summary' => 'Reserve your preferred Zimbabwe company or PBC name with the Registrar of Companies before filing full incorporation documents.',
            'intro' => 'Securing an approved name reservation is the mandatory first step before incorporating a Private Limited Company or PBC in Zimbabwe. Submit up to five ranked options and ITM Business Solutions checks formatting, avoids common restricted-word rejections and files your official CIPZ name search.',
            'quick_answer' => 'A Zimbabwe company name search checks availability on the Companies and Intellectual Property Zimbabwe (CIPZ) register and reserves your approved business name (Form CR2 / CV4) for incorporation. ITM screens your proposed names for restricted terms before lodging your official search.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'CIPZ Electronic Name Search & Reservation (Form CR2)',
            'typical_turnaround' => 'Typically 1–3 working days (subject to CIPZ electronic portal queue)',
            'statutory_fee_summary' => 'Official CIPZ name search tariff itemized separately in your written quote',
            'seo_title' => 'Company Name Search & Reservation in Zimbabwe (CIPZ) | ITM Business Solutions',
            'meta_description' => 'Run an official CIPZ company name search and reservation in Zimbabwe. Pre-screen up to 5 proposed PLC or PBC names with separated statutory and ITM fees.',
            'primary_keyword' => 'company name search Zimbabwe',
            'position' => 4,
            'suited_to' => [
                'Founders testing name availability before committing to full PLC or PBC incorporation',
                'Existing businesses planning a formal company name change',
                'Diaspora entrepreneurs securing a Zimbabwean brand name ahead of launch',
            ],
            'includes' => [
                'Pre-screening of up to 5 ranked company names against common CIPZ rejection triggers',
                'Electronic submission of your official name search on the CIPZ portal',
                'Delivery of your approved CIPZ Name Reservation confirmation ready for incorporation',
            ],
            'requirements' => [
                '3 to 5 proposed company names listed in order of preference',
                'Intended entity type: Private Limited Company (PLC) or Private Business Corporation (PBC)',
                'Brief description of your core business activity / main object',
                'Full name and contact details of the applicant',
            ],
            'steps' => [
                'Use our free Company Name Pre-Check tool or submit up to 5 proposed names in your quotation request.',
                'Approve your written separated-fee quotation covering ITM handling and the official CIPZ tariff.',
                'ITM submits your ranked shortlist on the CIPZ portal and monitors examiner feedback.',
                'Receive your official Name Reservation certificate valid for incorporation filing.',
            ],
            'faqs' => [
                ['How long does a CIPZ company name search take in Zimbabwe?', 'Most electronic CIPZ name searches are processed within 1 to 3 working days, subject to Registry portal queues.'],
                ['How long does an approved Zimbabwe company name reservation stay valid?', 'An approved name reservation remains valid for a limited statutory window (typically 30 days) during which incorporation documents should be lodged.'],
                ['How many names should I provide for a name search?', 'Providing 3 to 5 distinct options ranked in order of preference helps avoid repeat search delays if your first choice conflicts with an existing entity.'],
                ['Can I upgrade directly from a name search into full company registration?', 'Yes. Once your name is reserved, ITM can immediately file your Private Limited Company or PBC incorporation using the approved reservation.'],
            ],
        ],
        [
            'slug' => 'annual-returns-filing',
            'name' => 'Annual Returns Filing (Companies & PBCs)',
            'summary' => 'Keep your Zimbabwean Private Limited Company or PBC in good standing by filing statutory Annual Returns with CIPZ on time every year.',
            'intro' => 'Every active Private Limited Company and Private Business Corporation in Zimbabwe must lodge an Annual Return with the Registrar of Companies to confirm current directors, shareholding and registered office details. Failing to file accumulates statutory penalties and risks strike-off.',
            'quick_answer' => 'Annual Returns filing confirms a Zimbabwean company or PBC’s current directors, members, shareholding and registered office with CIPZ each year, due within 21 days of the incorporation anniversary month. Timely filing avoids late penalties and preserves good standing for banking and tenders.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Annual Return Filing (Companies & PBCs)',
            'typical_turnaround' => 'Typically 3–5 working days once company records are verified (subject to CIPZ)',
            'statutory_fee_summary' => 'Official CIPZ annual return tariff and any statutory late penalties itemized separately',
            'seo_title' => 'Annual Returns Filing in Zimbabwe (CIPZ Companies & PBCs) | ITM Business Solutions',
            'meta_description' => 'File your Zimbabwe company or PBC Annual Returns with CIPZ on time. Avoid late penalties and deregistration with separated statutory and ITM fees.',
            'primary_keyword' => 'annual returns Zimbabwe',
            'position' => 5,
            'suited_to' => [
                'Registered Private Limited Companies approaching their incorporation anniversary month',
                'PBCs needing to maintain active good standing with CIPZ',
                'Companies catching up on overdue historical annual returns before applying for tenders or credit',
            ],
            'includes' => [
                'Review of your current CIPZ registration status and outstanding return years',
                'Preparation of accurate Annual Return declarations matching your CR5, CR6 and share register',
                'Lodgement with CIPZ and delivery of official filing confirmation',
            ],
            'requirements' => [
                'Certificate of Incorporation and company registration number',
                'Latest CR5 (registered office) and CR6 / CR14 (directors and secretary)',
                'Current shareholding or member contribution schedule',
                'Confirmation of whether any company details changed during the year',
            ],
            'steps' => [
                'Request a quotation and share your company number and incorporation month.',
                'ITM checks which return periods are due and sends a separated-fee written quote.',
                'Approve the quote and confirm current directors, shareholders and office address.',
                'ITM lodges your Annual Return with CIPZ and delivers your filing proof.',
            ],
            'faqs' => [
                ['When are Annual Returns due in Zimbabwe?', 'Annual Returns are generally due within 21 days after the anniversary month of your company’s incorporation each year.'],
                ['Are CIPZ Annual Returns the same as ZIMRA tax returns?', 'No. Annual Returns are corporate secretarial filings lodged with the Registrar of Companies (CIPZ), whereas income tax, PAYE and VAT returns are filed with ZIMRA.'],
                ['What happens if a company misses several years of Annual Returns?', 'Late returns attract statutory penalties per overdue period and prolonged non-filing can lead to the Registrar initiating deregistration.'],
                ['Can dormant companies skip filing Annual Returns?', 'No. Even a dormant or non-trading company must file Annual Returns to remain on the active register.'],
            ],
        ],
        [
            'slug' => 'change-of-directors-cr6',
            'name' => 'Change of Directors & Secretaries (Form CR6)',
            'summary' => 'Appoint new directors, record resignations or update company secretary particulars officially with CIPZ via Form CR6.',
            'intro' => 'Whenever a Zimbabwean company appoints a new director, records a resignation or updates a director’s residential particulars or company secretary, the change must be registered on Form CR6 (formerly CR14) so banks, ZIMRA and PRAZ see accurate statutory records.',
            'quick_answer' => 'Form CR6 (formerly Form CR14) is the official CIPZ statutory filing used to register appointments, resignations or detail updates for directors and company secretaries in Zimbabwe. Updating CR6 promptly keeps your company compliant for corporate banking, ZIMRA TaRMS and PRAZ tenders.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Form CR6 (formerly CR14), Board / Shareholders Resolution & Consent to Act',
            'typical_turnaround' => 'Typically 3–7 working days after signed resolutions are lodged (subject to CIPZ)',
            'statutory_fee_summary' => 'Official CIPZ Form CR6 filing tariff itemized separately in your written quote',
            'seo_title' => 'Change of Directors Zimbabwe (Form CR6 / CR14 Filing) | ITM Business Solutions',
            'meta_description' => 'Update company directors or company secretary in Zimbabwe with official CIPZ Form CR6 (formerly CR14) filing, resolutions and separated fees.',
            'primary_keyword' => 'CR6 form Zimbabwe',
            'position' => 6,
            'suited_to' => [
                'Companies appointing new executive or non-executive directors',
                'Businesses recording director resignations, removals or company secretary changes',
                'Companies whose bank, ZIMRA or PRAZ application requires an updated CR6',
            ],
            'includes' => [
                'Drafting of board/shareholder resolutions and director consent-to-act / resignation letters',
                'Preparation and electronic lodgement of Form CR6 with CIPZ',
                'Delivery of the updated stamped/electronic Form CR6 for banking and compliance records',
            ],
            'requirements' => [
                'Certificate of Incorporation and current Form CR6 / CR14',
                'Full names, National ID or passport copies, nationalities and residential addresses of incoming/continuing directors',
                'Signed resignation letter (where a director is stepping down)',
                'Signed shareholders or board resolution authorising the change',
            ],
            'steps' => [
                'Submit a quotation request outlining the appointments, resignations or updates needed.',
                'Approve your written separated-fee quotation and supply director ID copies.',
                'Sign the prepared company resolutions and Form CR6 particulars.',
                'ITM lodges Form CR6 with CIPZ and delivers your updated statutory register copy.',
            ],
            'faqs' => [
                ['Is Form CR6 the same as the old Form CR14?', 'Yes. Under the Companies and Other Business Entities Act (COBE Act), Form CR6 replaced the legacy Form CR14 as the official register of directors and secretaries.'],
                ['How soon should director changes be filed with CIPZ?', 'Director appointments, resignations and changes in particulars should be filed promptly after the resolution date to avoid statutory late fees and bank KYC mismatches.'],
                ['Do all directors need to be Zimbabwean residents?', 'At least one director of a Zimbabwean Private Limited Company must ordinarily reside in Zimbabwe.'],
                ['Will my bank and ZIMRA update automatically after CR6 is filed?', 'No. Once ITM delivers your updated Form CR6, you submit it to your bank, ZIMRA and PRAZ to align their records.'],
            ],
        ],
        [
            'slug' => 'share-allotment-transfer-cr9-cr11',
            'name' => 'Allotment & Transfer of Shares (Form CR9 / CR11)',
            'summary' => 'Issue new shares to investors or transfer existing shares cleanly with compliant Zimbabwean resolutions, share certificates and CIPZ filings.',
            'intro' => 'Bringing on a co-founder, onboarding an investor or transferring shares between shareholders requires formal board resolutions, share transfer instruments, updated share certificates and official CIPZ returns (Form CR11 / CR9) so ownership is legally defensible.',
            'quick_answer' => 'Share allotment and share transfer filings record changes in a Zimbabwean company’s issued share capital and shareholder ownership with CIPZ (Form CR11 Return of Allotments, transfer instruments and share certificates), protecting founders and investors during audits, funding or exits.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Return of Allotments (Form CR11), Share Transfer Form, Resolutions & Share Certificates',
            'typical_turnaround' => 'Typically 5–10 working days after signed instruments are ready (subject to CIPZ)',
            'statutory_fee_summary' => 'Official CIPZ filing tariffs and any applicable stamp duty itemized separately',
            'seo_title' => 'Share Allotment & Transfer of Shares Zimbabwe (CR9 / CR11) | ITM Business Solutions',
            'meta_description' => 'Allot new shares or transfer existing company shares in Zimbabwe. Compliant resolutions, share certificates and CIPZ CR11/CR9 filings with transparent fees.',
            'primary_keyword' => 'share transfer Zimbabwe CR11',
            'position' => 7,
            'suited_to' => [
                'Founders onboarding new equity partners or investors through share allotment',
                'Shareholders selling, gifting or restructuring existing shares in a Private Limited Company',
                'Companies aligning their internal Share Register and CIPZ records before due diligence',
            ],
            'includes' => [
                'Review of authorised vs issued share capital in your Memorandum and Articles',
                'Drafting of board/shareholder resolutions, share transfer forms and updated share certificates',
                'Lodgement of statutory allotment returns with CIPZ and register update guidance',
            ],
            'requirements' => [
                'Certificate of Incorporation, Memorandum & Articles of Association and current CR6',
                'Existing Share Register and share certificates',
                'Full names, ID/passport copies and addresses of incoming and outgoing shareholders',
                'Exact number, class and consideration of shares being allotted or transferred',
            ],
            'steps' => [
                'Request a quotation detailing whether you are allotting new shares or transferring existing shares.',
                'ITM verifies authorised capital and issues a separated-fee written quote.',
                'Approve the quote and execute the resolutions and transfer instruments.',
                'ITM completes statutory filing with CIPZ and delivers your updated ownership pack.',
            ],
            'faqs' => [
                ['What is the difference between a share allotment and a share transfer?', 'A share allotment issues new shares from the company’s unissued authorised capital, whereas a share transfer moves existing issued shares from one shareholder to another.'],
                ['Do share transfers trigger Capital Gains Tax or stamp duty checks?', 'Depending on the nature of the assets and transaction, Capital Gains Tax clearance or stamp duty considerations may apply; ITM flags any tax clearances needed before filing.'],
                ['Should I update my Beneficial Ownership Register (CR16) after changing shareholders?', 'Yes. Whenever a natural person crosses or changes significant ownership/control thresholds, your Form CR16 beneficial ownership filing should be updated accordingly.'],
                ['Can shares be issued to a foreign or diaspora shareholder?', 'Yes, subject to proper KYC documentation and applicable Zimbabwean exchange-control guidance where foreign investment capital is introduced.'],
            ],
        ],
        [
            'slug' => 'change-of-registered-office-cr5',
            'name' => 'Change of Registered Office (Form CR5)',
            'summary' => 'Officially register your company’s new physical business address in Zimbabwe with CIPZ using Form CR5.',
            'intro' => 'Every Zimbabwean company must maintain an up-to-date physical registered office address where statutory notices and legal documents can be served. When your business relocates, filing Form CR5 (formerly Form CR6 under the old Act) updates your official CIPZ record.',
            'quick_answer' => 'Form CR5 is the official CIPZ statutory notice used to register or update a Zimbabwean company’s physical registered office address. Keeping Form CR5 current ensures legal notices reach you and prevents address mismatches during ZIMRA, bank KYC or PRAZ verification.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Form CR5 (Notice of Situation & Postal Address of Registered Office) & Board Resolution',
            'typical_turnaround' => 'Typically 3–5 working days after signed resolution (subject to CIPZ processing)',
            'statutory_fee_summary' => 'Official CIPZ Form CR5 filing tariff itemized separately in your written quote',
            'seo_title' => 'Change of Registered Office Zimbabwe (Form CR5 Filing) | ITM Business Solutions',
            'meta_description' => 'Update your company’s physical registered address in Zimbabwe with CIPZ Form CR5 filing. Fast resolution drafting and separated statutory fees.',
            'primary_keyword' => 'CR5 form Zimbabwe',
            'position' => 8,
            'suited_to' => [
                'Companies relocating to a new office, shop or warehouse address in Zimbabwe',
                'Businesses correcting an outdated residential or former agent address on CIPZ records',
                'Companies preparing consistent address documentation for bank accounts, ZIMRA or Harare shop licences',
            ],
            'includes' => [
                'Drafting of board resolution approving the change of registered office',
                'Preparation and lodgement of Form CR5 with CIPZ',
                'Delivery of your updated Form CR5 confirmation copy',
            ],
            'requirements' => [
                'Certificate of Incorporation and current Form CR5 / CR6',
                'Full physical street address and postal address of the new registered office in Zimbabwe',
                'Effective date of the address change and director sign-off details',
            ],
            'steps' => [
                'Request a quotation and provide your company number and new physical address.',
                'Approve your written separated-fee quotation.',
                'Sign the board resolution and Form CR5 authorisation.',
                'ITM files Form CR5 with CIPZ and delivers your updated registered office document.',
            ],
            'faqs' => [
                ['Can a P.O. Box be used as a company’s registered office in Zimbabwe?', 'No. A registered office must be a physical street address in Zimbabwe where statutory and legal documents can be delivered, although a postal address can be listed alongside it.'],
                ['Why do banks and ZIMRA ask for Form CR5?', 'Banks, ZIMRA and procuring entities cross-check your Form CR5 against your lease agreement or utility bill to verify your official business location.'],
                ['How quickly can Form CR5 be updated?', 'Once your board resolution is signed, Form CR5 is typically processed by CIPZ within 3 to 5 working days.'],
                ['Can I file Form CR5 and Form CR6 together?', 'Yes. If you are updating both your directors and your physical office address, ITM can prepare and lodge Form CR5 and Form CR6 together in one quotation.'],
            ],
        ],
        [
            'slug' => 'beneficial-ownership-register-cr16',
            'name' => 'Beneficial Ownership Register Filing (Form CR16)',
            'summary' => 'Declare and maintain accurate Ultimate Beneficial Owner (UBO) records with CIPZ via Form CR16 under Zimbabwean AML/CFT compliance rules.',
            'intro' => 'Under Zimbabwe’s Companies and Other Business Entities Act and anti-money-laundering regulations, companies must identify and declare the natural persons who ultimately own or control the business through Form CR16. Banks, regulators and tender boards increasingly require proof of beneficial ownership filing.',
            'quick_answer' => 'Form CR16 declares a Zimbabwean company’s Ultimate Beneficial Owners (UBOs) — the real natural persons who own or exercise effective control over the entity — to CIPZ under the COBE Act. Filing CR16 is essential for corporate banking KYC, statutory compliance and avoiding penalties.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ / DCIP)',
            'statutory_forms' => 'Form CR16 (Declaration of Beneficial Ownership) & Internal UBO Register',
            'typical_turnaround' => 'Typically 3–7 working days once UBO declarations are signed (subject to CIPZ)',
            'statutory_fee_summary' => 'Official CIPZ Form CR16 statutory filing tariff itemized separately in your written quote',
            'seo_title' => 'Beneficial Ownership Register Filing Zimbabwe (Form CR16) | ITM Business Solutions',
            'meta_description' => 'File your Zimbabwe company Beneficial Ownership declaration (Form CR16) with CIPZ. Meet COBE Act and corporate bank KYC rules with transparent fees.',
            'primary_keyword' => 'CR16 beneficial ownership Zimbabwe',
            'position' => 9,
            'suited_to' => [
                'Private Limited Companies needing to lodge their initial or updated Beneficial Ownership declaration',
                'Companies with corporate shareholders or layered ownership structures needing clear UBO tracing',
                'Businesses asked by their bank or regulator for Form CR16 proof',
            ],
            'includes' => [
                'Review of shareholding and control structure to identify reportable Ultimate Beneficial Owners',
                'Preparation of Form CR16 declaration and internal Beneficial Ownership Register',
                'Submission to CIPZ and delivery of stamped/electronic confirmation',
            ],
            'requirements' => [
                'Certificate of Incorporation, Form CR6 and current Share Register',
                'Full names, National ID/passport numbers, nationalities, residential addresses and ownership/control percentages of each beneficial owner',
                'Ownership chart where shares are held through another company or trust',
            ],
            'steps' => [
                'Request a quotation and share your current shareholding summary.',
                'Approve your written separated-fee quotation.',
                'Confirm and sign the prepared Form CR16 beneficial ownership particulars.',
                'ITM lodges Form CR16 with CIPZ and delivers your compliance record.',
            ],
            'faqs' => [
                ['Who counts as a Beneficial Owner in Zimbabwe?', 'A beneficial owner is a natural person (human individual) who ultimately owns or controls a significant shareholding or voting interest, or exercises effective control over the company, directly or indirectly.'],
                ['Can another company be listed as the final Beneficial Owner on Form CR16?', 'No. Where a company holds shares, you must trace through the ownership chain to the underlying natural persons who own or control that holding company.'],
                ['When must Form CR16 be updated?', 'Form CR16 should be lodged at incorporation/re-registration and updated whenever beneficial ownership or control changes.'],
                ['Why do Zimbabwean banks ask for Form CR16?', 'Banks are required under AML/CFT Know-Your-Customer rules to verify the natural persons behind every corporate account.'],
            ],
        ],
        [
            'slug' => 'foreign-and-diaspora-company-registration',
            'name' => 'Foreign & Diaspora Company Registration in Zimbabwe',
            'summary' => 'Register a Zimbabwean subsidiary, local Private Limited Company or diaspora-owned business remotely with clear notarised KYC and international payment guidance.',
            'intro' => 'Whether you are a Zimbabwean living in the diaspora funding a venture back home or an international business establishing a Zimbabwean subsidiary or branch, ITM Business Solutions manages the entire incorporation, ZIMRA tax setup and local compliance workflow remotely with transparent separated fees.',
            'quick_answer' => 'Foreign and diaspora founders can register a Private Limited Company, local subsidiary or registered branch in Zimbabwe remotely without travelling to Harare. ITM coordinates CIPZ incorporation, resident-director compliance, notarised passport/KYC verification, ZIMRA TIN setup and diaspora payment channels.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ), ZIMRA & ZIDA (where applicable)',
            'statutory_forms' => 'PLC Incorporation / Foreign Company Registration Pack, Notarised KYC, CR5, CR6 & TIN',
            'typical_turnaround' => 'Typically 7–14 working days once signed/notarised KYC documents are received',
            'statutory_fee_summary' => 'Official CIPZ tariffs, notarisation/apostille and courier costs itemized separately',
            'seo_title' => 'Foreign & Diaspora Company Registration in Zimbabwe | ITM Business Solutions',
            'meta_description' => 'Register a company in Zimbabwe from the diaspora or abroad. Remote PLC & subsidiary incorporation, notarised KYC checklist and international payment channels.',
            'primary_keyword' => 'diaspora company registration Zimbabwe',
            'position' => 10,
            'suited_to' => [
                'Zimbabweans in the UK, South Africa, USA, Australia or elsewhere starting a company back home',
                'Foreign companies setting up a wholly owned Zimbabwean Private Limited subsidiary',
                'Cross-border investors requiring clear resident-director, ZIMRA and bank-readiness guidance',
            ],
            'includes' => [
                'Route assessment (local Private Limited subsidiary vs foreign branch registration)',
                'Remote CIPZ name search, incorporation drafting and electronic filing',
                'Clear checklist for notarised/certified foreign director IDs and proof of residence',
                'Optional add-ons for ZIMRA TIN & ITF263, PRAZ eGP, Harare licensing and bank-readiness pack',
            ],
            'requirements' => [
                '3 to 5 proposed company names and clear description of business activities',
                'Clear passport copies and proof of residential address for all foreign/diaspora directors and shareholders',
                'Details of at least one Zimbabwe-resident director (for a local Private Limited Company) and physical registered office address in Zimbabwe',
                'Parent company incorporation documents and board resolution (if registering a corporate subsidiary or branch)',
            ],
            'steps' => [
                'Request a written quotation or estimate your setup using our Separated-Fee Cost Estimator (selecting Diaspora / Non-Resident).',
                'Review your separated-fee quotation including accepted international payment channels (Mukuru, WorldRemit or USD transfer).',
                'Submit scanned KYC documents and complete any required notarised signatures remotely.',
                'ITM completes CIPZ incorporation and delivers digital certificates plus courier dispatch of originals if requested.',
            ],
            'faqs' => [
                ['Can Zimbabweans in the diaspora register a company without travelling to Zimbabwe?', 'Yes. The entire name search, drafting, CIPZ filing and ZIMRA TIN support workflow can be completed remotely through ITM Business Solutions.'],
                ['Does a foreign-owned Private Limited Company need a Zimbabwean resident director?', 'Yes. Under the Companies and Other Business Entities Act, at least one director of a Zimbabwean Private Limited Company must ordinarily reside in Zimbabwe.'],
                ['How can diaspora founders pay for registration services?', 'Payment instructions are issued inside your approved written quotation and support diaspora-friendly channels such as Mukuru, WorldRemit and USD bank transfer alongside local Zimbabwe methods.'],
                ['Do foreign investors also need a ZIDA investment licence?', 'Depending on your sector, investment capital repatriation plans or incentives sought, ZIDA registration may be beneficial or required; ITM flags this during your initial assessment.'],
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::EXISTING_AEO as $slug => $data) {
            $existing = DB::table('services')->where('slug', $slug)->first();
            if (! $existing) {
                continue;
            }

            $updates = [];
            foreach (['quick_answer', 'governing_authority', 'statutory_forms', 'typical_turnaround', 'statutory_fee_summary'] as $col) {
                if (! filled($existing->{$col} ?? null)) {
                    $updates[$col] = $data[$col];
                }
            }

            if (isset($data['seo_title'])
                && (! filled($existing->seo_title ?? null) || $existing->seo_title === $data['old_seo_title'])
            ) {
                $updates['seo_title'] = $data['seo_title'];
            }

            if ($updates !== []) {
                $updates['updated_at'] = now();
                DB::table('services')->where('id', $existing->id)->update($updates);
            }
        }

        $companyRegCategoryId = DB::table('service_categories')
            ->where('slug', 'company-registration')
            ->value('id');

        if ($companyRegCategoryId !== null) {
            foreach (self::NEW_SERVICES as $spec) {
                $existingId = DB::table('services')->where('slug', $spec['slug'])->value('id');

                if ($existingId === null) {
                    $existingId = DB::table('services')->insertGetId([
                        'service_category_id' => $companyRegCategoryId,
                        'slug' => $spec['slug'],
                        'name' => $spec['name'],
                        'summary' => $spec['summary'],
                        'intro' => $spec['intro'],
                        'quick_answer' => $spec['quick_answer'],
                        'governing_authority' => $spec['governing_authority'],
                        'statutory_forms' => $spec['statutory_forms'],
                        'typical_turnaround' => $spec['typical_turnaround'],
                        'statutory_fee_summary' => $spec['statutory_fee_summary'],
                        'suited_to' => json_encode($spec['suited_to'], JSON_THROW_ON_ERROR),
                        'includes' => json_encode($spec['includes'], JSON_THROW_ON_ERROR),
                        'requirements' => json_encode($spec['requirements'], JSON_THROW_ON_ERROR),
                        'steps' => json_encode($spec['steps'], JSON_THROW_ON_ERROR),
                        'seo_title' => $spec['seo_title'],
                        'meta_description' => $spec['meta_description'],
                        'primary_keyword' => $spec['primary_keyword'],
                        'is_featured' => false,
                        'is_published' => true,
                        'position' => $spec['position'],
                        'reviewed_on' => '2026-12-16',
                        'next_review_date' => '2027-06-16',
                        'reviewer' => 'ITM Compliance Team',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $hasFaqs = DB::table('faqs')
                    ->where('faqable_type', Service::class)
                    ->where('faqable_id', $existingId)
                    ->exists();

                if (! $hasFaqs) {
                    foreach ($spec['faqs'] as $position => [$question, $answer]) {
                        DB::table('faqs')->insert([
                            'faqable_type' => Service::class,
                            'faqable_id' => $existingId,
                            'question' => $question,
                            'answer' => $answer,
                            'position' => $position + 1,
                            'is_published' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }

        if (DB::table('pages')->exists()) {
            DB::table('pages')->insertOrIgnore([
                'slug' => 'zimbabwe-statutory-fees-guide',
                'title' => 'Zimbabwe Statutory Fees & ITM Professional Fee Guide',
                'seo_title' => 'Zimbabwe Company Registration & Compliance Fees Guide (2026) | ITM Business Solutions',
                'meta_description' => 'Compare Zimbabwe statutory tariffs (CIPZ, ZIMRA, PRAZ, NSSA, City of Harare) alongside ITM Business Solutions published professional fees in one separated-fee guide.',
                'body' => 'Every ITM Business Solutions quotation separates official statutory authority charges from our professional handling fees so you always know what goes to regulators and what covers preparation, filing and follow-up.',
                'is_system' => true,
                'is_published' => true,
                'is_indexable' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $slugs = array_column(self::NEW_SERVICES, 'slug');
        $ids = DB::table('services')->whereIn('slug', $slugs)->pluck('id')->all();

        if ($ids !== []) {
            DB::table('faqs')
                ->where('faqable_type', Service::class)
                ->whereIn('faqable_id', $ids)
                ->delete();
            DB::table('services')->whereIn('id', $ids)->delete();
        }

        DB::table('pages')->where('slug', 'zimbabwe-statutory-fees-guide')->delete();
    }
};
