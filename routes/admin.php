<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BusinessDocumentController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CatalogueController;
use App\Http\Controllers\Admin\ClientQuoteController;
use App\Http\Controllers\Admin\ComplianceController;
use App\Http\Controllers\Admin\ConsultationController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentTemplateController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PublicImageController;
use App\Http\Controllers\Admin\ServiceCategoryController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\InboxAttachmentController;
use App\Http\Middleware\PreventPrivateCaching;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
| Everything the owner manages. Guarded by auth + the admin role, and never
| indexable.
*/

Route::middleware(['auth', 'verified', 'admin', PreventPrivateCaching::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::patch('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('leads/{lead}/customer', [CustomerController::class, 'linkLead'])->name('leads.customer.store');
        Route::post('customers/{customer}/documents', [BusinessDocumentController::class, 'store'])->name('customers.documents.store');
        Route::post('customers/{customer}/receipts', [BusinessDocumentController::class, 'receipt'])->name('customers.receipts.store');
        Route::get('business-documents/{document}', [BusinessDocumentController::class, 'show'])->name('business-documents.show');
        Route::get('business-documents/{document}/pdf', [BusinessDocumentController::class, 'pdf'])->name('business-documents.pdf');
        Route::post('business-documents/{document}/invoice', [BusinessDocumentController::class, 'convert'])->name('business-documents.convert');
        Route::patch('business-documents/{document}/layout', [BusinessDocumentController::class, 'updateLayout'])->name('business-documents.layout');
        Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');

        // Outbound GTM Campaigns, Prospects & Multi-step Sequences
        Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
        Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::post('campaigns/run-due', [CampaignController::class, 'runDue'])->name('campaigns.run-due');
        Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
        Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
        Route::patch('campaigns/{campaign}/status', [CampaignController::class, 'updateStatus'])->name('campaigns.status');
        Route::put('campaigns/{campaign}/steps', [CampaignController::class, 'updateSteps'])->name('campaigns.steps.update');
        Route::post('campaigns/{campaign}/prospects', [CampaignController::class, 'storeProspect'])->name('campaigns.prospects.store');
        Route::post('campaigns/{campaign}/prospects/import', [CampaignController::class, 'importCsv'])->name('campaigns.prospects.import');
        Route::get('campaigns/{campaign}/prospects/export', [CampaignController::class, 'exportCsv'])->name('campaigns.prospects.export');
        Route::post('campaigns/{campaign}/send-all', [CampaignController::class, 'sendAllReady'])->name('campaigns.send-all');
        Route::post('campaigns/{campaign}/enrich-all', [CampaignController::class, 'enrichMissing'])->name('campaigns.enrich-all');
        Route::put('campaigns/{campaign}/prospects/{prospect}/draft', [CampaignController::class, 'saveDraft'])->name('campaigns.prospects.draft');
        Route::post('campaigns/{campaign}/prospects/{prospect}/generate-draft', [CampaignController::class, 'generateDraft'])->name('campaigns.prospects.generate-draft');
        Route::post('campaigns/{campaign}/prospects/{prospect}/enrich', [CampaignController::class, 'enrichProspect'])->name('campaigns.prospects.enrich');
        Route::match(['post', 'put'], 'campaigns/{campaign}/prospects/{prospect}/send-email', [CampaignController::class, 'sendEmailNow'])->name('campaigns.prospects.send-email');
        Route::post('campaigns/{campaign}/prospects/{prospect}/send-whatsapp', [CampaignController::class, 'sendWhatsAppNow'])->name('campaigns.prospects.send-whatsapp');
        Route::post('campaigns/{campaign}/prospects/{prospect}/enroll', [CampaignController::class, 'enrollSequence'])->name('campaigns.prospects.enroll');
        Route::post('campaigns/{campaign}/prospects/{prospect}/convert-lead', [CampaignController::class, 'convertToLead'])->name('campaigns.prospects.convert-lead');
        Route::get('catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
        Route::post('catalogue', [CatalogueController::class, 'store'])->name('catalogue.store');
        Route::patch('catalogue/{item}', [CatalogueController::class, 'update'])->name('catalogue.update');
        Route::post('catalogue/{item}/image', [CatalogueController::class, 'image'])->name('catalogue.image');
        Route::delete('catalogue/{item}/image', [CatalogueController::class, 'removeImage'])->name('catalogue.image.destroy');
        Route::delete('catalogue/{item}', [CatalogueController::class, 'destroy'])->name('catalogue.destroy');
        Route::post('inbox/compose', [InboxController::class, 'compose'])->name('inbox.compose');
        Route::post('inbox/compose-whatsapp', [InboxController::class, 'composeWhatsApp'])->name('inbox.compose-whatsapp');
        Route::post('inbox/whatsapp-templates/sync', [InboxController::class, 'syncWhatsAppTemplates'])->name('inbox.whatsapp-templates.sync');
        Route::get('documents', [DocumentTemplateController::class, 'index'])->name('documents.index');
        Route::get('documents/layouts/{layout}/{type}', [BusinessDocumentController::class, 'preview'])->name('document-layouts.preview');
        Route::post('documents', [DocumentTemplateController::class, 'store'])->name('documents.store');
        Route::get('documents/templates/{template}/edit', [DocumentTemplateController::class, 'edit'])->name('documents.edit');
        Route::put('documents/templates/{template}', [DocumentTemplateController::class, 'update'])->name('documents.update');
        Route::post('leads/{lead}/documents', [DocumentTemplateController::class, 'generate'])->name('documents.generate');
        Route::get('documents/generated/{document}', [DocumentTemplateController::class, 'show'])->name('documents.show');
        Route::get('inbox/{conversation}', [InboxController::class, 'show'])->name('inbox.show');
        Route::patch('inbox/{conversation}', [InboxController::class, 'update'])->name('inbox.update');
        Route::post('inbox/{conversation}/notes', [InboxController::class, 'note'])->name('inbox.notes.store');
        Route::post('inbox/{conversation}/reply', [InboxController::class, 'reply'])->name('inbox.reply');
        Route::post('inbox/{conversation}/template', [InboxController::class, 'sendTemplate'])->name('inbox.template');
        Route::get('inbox/attachments/{attachment}', [InboxAttachmentController::class, 'download'])->name('inbox.attachments.download');
        Route::get('leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
        Route::patch('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
        Route::post('leads/{lead}/response', [LeadController::class, 'recordResponse'])->name('leads.response');
        Route::post('leads/{lead}/quotes', [ClientQuoteController::class, 'store'])->name('leads.quotes.store');
        Route::get('leads/{lead}/quotes/{quote}/print', [ClientQuoteController::class, 'print'])->name('leads.quotes.print');
        Route::get('leads/{lead}/quotes/{quote}/pdf', [ClientQuoteController::class, 'pdf'])->name('leads.quotes.pdf');
        Route::post('leads/{lead}/quotes/{quote}/invoice', [ClientQuoteController::class, 'invoice'])->name('leads.quotes.invoice');
        Route::delete('leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');

        Route::resource('categories', ServiceCategoryController::class)->except('show');
        Route::resource('services', ServiceController::class)->except('show');
        Route::resource('articles', ArticleController::class)->except('show');
        Route::resource('packages', PackageController::class)->except('show');

        Route::get('compliance', [ComplianceController::class, 'index'])->name('compliance.index');
        Route::post('compliance', [ComplianceController::class, 'storeCompany'])->name('compliance.store');
        Route::get('compliance/{company}', [ComplianceController::class, 'show'])->name('compliance.show');
        Route::post('compliance/{company}/engagement', [ComplianceController::class, 'activate'])->name('compliance.activate');
        Route::patch('compliance/{company}/engagement', [ComplianceController::class, 'updateEngagement'])->name('compliance.update');
        Route::post('compliance/{company}/obligations', [ComplianceController::class, 'storeObligation'])->name('compliance.obligations.store');
        Route::patch('compliance/{company}/obligations/{obligation}', [ComplianceController::class, 'updateObligation'])->name('compliance.obligations.update');

        Route::get('consultations', [ConsultationController::class, 'index'])->name('consultations.index');
        Route::post('consultations/services', [ConsultationController::class, 'saveService'])->name('consultations.services.store');
        Route::put('consultations/services/{service}', [ConsultationController::class, 'saveService'])->name('consultations.services.update');
        Route::post('consultations/slots', [ConsultationController::class, 'storeSlot'])->name('consultations.slots.store');
        Route::patch('consultations/slots/{slot}', [ConsultationController::class, 'updateSlot'])->name('consultations.slots.update');
        Route::patch('consultations/bookings/{booking}', [ConsultationController::class, 'updateBooking'])->name('consultations.bookings.update');
        Route::resource('faqs', FaqController::class)->except('show');

        // Pages are seeded system records: editable, never created or deleted.
        Route::get('pages', [PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');

        // Interactive tools are seeded system records with fixed URLs and calculator engines.
        Route::get('tools', [ToolController::class, 'index'])->name('tools.index');
        Route::get('tools/tax-rates', [ToolController::class, 'editTaxRates'])->name('tools.tax-rates.edit');
        Route::put('tools/tax-rates', [ToolController::class, 'updateTaxRates'])->name('tools.tax-rates.update');
        Route::delete('tools/tax-rates', [ToolController::class, 'resetTaxRates'])->name('tools.tax-rates.reset');
        Route::get('tools/{tool}/edit', [ToolController::class, 'edit'])->name('tools.edit');
        Route::put('tools/{tool}', [ToolController::class, 'update'])->name('tools.update');
        Route::patch('tools/{tool}/toggle', [ToolController::class, 'toggle'])->name('tools.toggle');
        Route::post('tools/{tool}/reset-estimator', [ToolController::class, 'resetEstimator'])->name('tools.estimator.reset');

        Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
        Route::put('integrations/{integration}', [IntegrationController::class, 'update'])
            ->where('integration', '[a-z0-9_]+')
            ->name('integrations.update');
        Route::post('integrations/{integration}/test', [IntegrationController::class, 'test'])
            ->where('integration', '[a-z0-9_]+')
            ->name('integrations.test');
        Route::delete('integrations/{integration}', [IntegrationController::class, 'destroy'])
            ->where('integration', '[a-z0-9_]+')
            ->name('integrations.destroy');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::put('settings/images/{subject}', [PublicImageController::class, 'update'])->name('images.update');
        Route::delete('settings/images/{subject}', [PublicImageController::class, 'destroy'])->name('images.destroy');
        Route::post('settings/images/{subject}/restore', [PublicImageController::class, 'restore'])->name('images.restore');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    });
