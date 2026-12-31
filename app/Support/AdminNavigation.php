<?php

namespace App\Support;

use App\Models\InboxConversation;
use App\Models\Lead;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Grouped admin sidebar navigation with lightweight attention badges.
 * Injected into `layouts/admin.blade.php` via `@inject`.
 */
class AdminNavigation
{
    /** @var array<int, array{heading: string, items: list<array{route: string, icon: string, label: string, pattern: ?string, badge: int}>}>|null */
    private ?array $groups = null;

    /**
     * @return array<int, array{heading: string, items: list<array{route: string, icon: string, label: string, pattern: ?string, badge: int}>}>
     */
    public function groups(): array
    {
        if ($this->groups !== null) {
            return $this->groups;
        }

        $openInbox = 0;
        $awaitingLeads = 0;

        try {
            if (Schema::hasTable('inbox_conversations')) {
                $openInbox = InboxConversation::where('status', 'open')->count();
            }
            if (Schema::hasTable('leads')) {
                $awaitingLeads = Lead::query()->awaitingResponse()->count();
            }
        } catch (Throwable) {
            // Keep zero badges safely if tables are not yet migrated.
        }

        return $this->groups = [
            [
                'heading' => 'Operations',
                'items' => [
                    ['route' => 'admin.dashboard', 'icon' => 'gauge', 'label' => 'Overview', 'pattern' => null, 'badge' => 0],
                    ['route' => 'admin.inbox.index', 'icon' => 'chat-teardrop-text', 'label' => 'Inbox', 'pattern' => 'admin.inbox.*', 'badge' => $openInbox],
                    ['route' => 'admin.campaigns.index', 'icon' => 'megaphone', 'label' => 'Campaigns', 'pattern' => 'admin.campaigns.*', 'badge' => 0],
                    ['route' => 'admin.catalogue.index', 'icon' => 'storefront', 'label' => 'Catalogue', 'pattern' => 'admin.catalogue.*', 'badge' => 0],
                    ['route' => 'admin.leads.index', 'icon' => 'tray', 'label' => 'Leads', 'pattern' => 'admin.leads.*', 'badge' => $awaitingLeads],
                    ['route' => 'admin.customers.index', 'icon' => 'users-three', 'label' => 'Customers', 'pattern' => 'admin.customers.*', 'badge' => 0],
                    ['route' => 'admin.compliance.index', 'icon' => 'list-checks', 'label' => 'Compliance', 'pattern' => 'admin.compliance.*', 'badge' => 0],
                    ['route' => 'admin.consultations.index', 'icon' => 'calendar', 'label' => 'Consultations', 'pattern' => 'admin.consultations.*', 'badge' => 0],
                    ['route' => 'admin.documents.index', 'icon' => 'file-doc', 'label' => 'Documents', 'pattern' => 'admin.documents.*', 'badge' => 0],
                ],
            ],
            [
                'heading' => 'Content CMS',
                'items' => [
                    ['route' => 'admin.services.index', 'icon' => 'briefcase', 'label' => 'Services', 'pattern' => 'admin.services.*', 'badge' => 0],
                    ['route' => 'admin.categories.index', 'icon' => 'folders', 'label' => 'Categories', 'pattern' => 'admin.categories.*', 'badge' => 0],
                    ['route' => 'admin.packages.index', 'icon' => 'package', 'label' => 'Packages', 'pattern' => 'admin.packages.*', 'badge' => 0],
                    ['route' => 'admin.tools.index', 'icon' => 'wrench', 'label' => 'Tools', 'pattern' => 'admin.tools.*', 'badge' => 0],
                    ['route' => 'admin.articles.index', 'icon' => 'article', 'label' => 'Articles', 'pattern' => 'admin.articles.*', 'badge' => 0],
                    ['route' => 'admin.faqs.index', 'icon' => 'question', 'label' => 'FAQs', 'pattern' => 'admin.faqs.*', 'badge' => 0],
                    ['route' => 'admin.pages.index', 'icon' => 'browsers', 'label' => 'Pages', 'pattern' => 'admin.pages.*', 'badge' => 0],
                ],
            ],
            [
                'heading' => 'System',
                'items' => [
                    ['route' => 'admin.integrations.index', 'icon' => 'plugs-connected', 'label' => 'Connections', 'pattern' => 'admin.integrations.*', 'badge' => 0],
                    ['route' => 'admin.users.index', 'icon' => 'users', 'label' => 'Users', 'pattern' => 'admin.users.*', 'badge' => 0],
                    ['route' => 'admin.settings.edit', 'icon' => 'gear', 'label' => 'Settings', 'pattern' => 'admin.settings.*', 'badge' => 0],
                ],
            ],
        ];
    }
}
