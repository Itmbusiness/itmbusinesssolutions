<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\ClientComplianceController;
use App\Http\Controllers\ClientQuoteController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GtmUnsubscribeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InboxAttachmentController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MarketingPreferenceController;
use App\Http\Controllers\MetaInboxWebhookController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SolutionController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\TrackApplicationController;
use App\Http\Middleware\PreventPrivateCaching;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
| Every route below renders from the database so the owner can change copy,
| services and articles from the admin without a deploy.
*/

Route::get('/', HomeController::class)->name('home');

Route::get('services', [ServiceController::class, 'index'])->name('services.index');
Route::get('catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
Route::get('services/category/{category}', [ServiceController::class, 'category'])->name('services.category');
Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');

Route::get('packages', [PageController::class, 'packages'])->name('packages');
Route::get('zimbabwe-statutory-fees-guide', [PageController::class, 'statutoryFeesGuide'])->name('statutory-fees-guide');
Route::get('consultations', [ConsultationController::class, 'index'])->middleware(PreventPrivateCaching::class)->name('consultations.index');
Route::get('consultations/{slot}', [ConsultationController::class, 'create'])->middleware(PreventPrivateCaching::class)->name('consultations.create');
Route::post('consultations/{slot}', [ConsultationController::class, 'store'])->middleware('throttle:5,1')->name('consultations.store');

Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('articles/{article}', [ArticleController::class, 'show'])->name('articles.show');

Route::get('tools', [ToolController::class, 'index'])->name('tools.index');
Route::get('tools/{tool}', [ToolController::class, 'show'])
    ->where('tool', '[a-z0-9-]+')
    ->name('tools.show');

Route::get('solutions', [SolutionController::class, 'index'])->name('solutions.index');
Route::get('solutions/{campaign}', [SolutionController::class, 'show'])
    ->where('campaign', '[a-z0-9-]+')
    ->name('solutions.show');

Route::get('outreach/unsubscribe/{token}', [GtmUnsubscribeController::class, 'show'])
    ->whereAlphaNumeric('token')
    ->middleware('throttle:30,1')
    ->name('outreach.unsubscribe.show');
Route::post('outreach/unsubscribe/{token}', [GtmUnsubscribeController::class, 'store'])
    ->whereAlphaNumeric('token')
    ->middleware('throttle:10,1')
    ->name('outreach.unsubscribe.store');

Route::get('request-a-quotation', [QuoteRequestController::class, 'create'])->middleware(PreventPrivateCaching::class)->name('quote.create');
Route::post('request-a-quotation', [QuoteRequestController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('quote.store');
Route::get('request-received', [QuoteRequestController::class, 'received'])->middleware(PreventPrivateCaching::class)->name('quote.received');
Route::get('request-a-quotation/{lead}/instant-pdf', [QuoteRequestController::class, 'instantPdf'])
    ->middleware(['signed', 'throttle:30,1', PreventPrivateCaching::class])
    ->name('quote.instant-pdf');

Route::get('email-preferences/{token}', [MarketingPreferenceController::class, 'show'])
    ->whereAlphaNumeric('token')->middleware('throttle:30,1')->name('marketing.preferences.show');
Route::post('email-preferences/{token}/confirm', [MarketingPreferenceController::class, 'confirm'])
    ->whereAlphaNumeric('token')->middleware('throttle:10,1')->name('marketing.preferences.confirm');
Route::post('email-preferences/{token}/unsubscribe', [MarketingPreferenceController::class, 'unsubscribe'])
    ->whereAlphaNumeric('token')->middleware('throttle:10,1')->name('marketing.preferences.unsubscribe');

Route::get('track', [TrackApplicationController::class, 'show'])->middleware(PreventPrivateCaching::class)->name('track');
Route::post('track', [TrackApplicationController::class, 'lookup'])
    ->middleware(['throttle:10,1', PreventPrivateCaching::class])
    ->name('track.lookup');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('inbox/meta/webhook', [MetaInboxWebhookController::class, 'verify'])->middleware('throttle:30,1')->name('inbox.meta.verify');
Route::post('inbox/meta/webhook', [MetaInboxWebhookController::class, 'receive'])->middleware('throttle:120,1')->name('inbox.meta.receive');
Route::get('inbox/media/{attachment}', [InboxAttachmentController::class, 'media'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('inbox.attachment.media');

// Living reference for the ITM design system. Not linked from any navigation —
// reachable only by visiting the URL directly, and only outside production.
if (! app()->isProduction()) {
    Route::view('design-system', 'pages.design-system')->name('design-system');
}

/*
|--------------------------------------------------------------------------
| Authenticated workspace
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', PreventPrivateCaching::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('dashboard/compliance/{company}', [ClientComplianceController::class, 'show'])->name('compliance.show');
    Route::get('dashboard/quotes', [ClientQuoteController::class, 'index'])->name('client-quotes.index');
    Route::post('dashboard/quotes/{quote}/accept', [ClientQuoteController::class, 'accept'])->name('client-quotes.accept');

    Route::get('service-requests', [LeadController::class, 'index'])
        ->name('service-requests.index');
    Route::get('service-requests/create', [LeadController::class, 'create'])
        ->name('service-requests.create');
    Route::post('service-requests', [LeadController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('service-requests.store');
});

require __DIR__.'/admin.php';
require __DIR__.'/consultant.php';
require __DIR__.'/settings.php';

/*
|--------------------------------------------------------------------------
| Editable static pages
|--------------------------------------------------------------------------
| Declared last so a catch-all slug never shadows a real route above.
*/

Route::get('{slug}', [PageController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('page');
