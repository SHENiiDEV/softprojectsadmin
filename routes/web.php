<?php

use App\Http\Controllers\Api\GmailPushController;
use App\Http\Controllers\Api\GmailWebhookController;
use App\Http\Controllers\ProjectPdfController;
use App\Http\Controllers\TelegramWebhookController;
use App\Livewire\ActivityCenter;
use App\Livewire\CalendarView;
use App\Livewire\ClientPortal;
use App\Livewire\Clients\Index;
use App\Livewire\CompanyHealthScore;
use App\Livewire\CredentialVault;
use App\Livewire\Dashboard;
use App\Livewire\DeadlineCenter;
use App\Livewire\MyWork;
use App\Livewire\Onboarding\Index as OnboardingIndex;
use App\Livewire\PciDss\Index as PciDssIndex;
use App\Livewire\Projects\Create as ProjectsCreate;
use App\Livewire\Projects\Edit as ProjectsEdit;
use App\Livewire\Projects\Index as ProjectsIndex;
use App\Livewire\Projects\Show as ProjectsShow;
use App\Livewire\Reports\ProductivityReport;
use App\Livewire\ScamLinks\Index as ScamLinksIndex;
use App\Livewire\Reports\TimeReport;
use App\Livewire\Settings;
use App\Livewire\Settings\EmailTemplates;
use App\Livewire\Tariffs\Index as TariffsIndex;
use App\Livewire\Tasks\KanbanBoard;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('/clients/requests', \App\Livewire\Clients\RequestsAdmin::class)->middleware(['feature:clients', 'permission:view_clients'])->name('clients.requests');
    Route::get('/clients', Index::class)->middleware(['feature:clients', 'permission:view_clients'])->name('clients.index');
    Route::get('/pci-dss', PciDssIndex::class)->middleware(['feature:pci_dss', 'permission:view_pci_dss'])->name('pci-dss.index');
    Route::get('/tariffs', TariffsIndex::class)->middleware(['feature:tariffs', 'permission:view_tariffs'])->name('tariffs.index');

    Route::get('/projects', ProjectsIndex::class)->middleware('permission:view_projects')->name('projects.index');
    Route::get('/projects/create', ProjectsCreate::class)->middleware('permission:manage_projects')->name('projects.create');
    Route::get('/projects/{project}', ProjectsShow::class)->middleware('permission:view_projects')->name('projects.show');
    Route::get('/projects/{project}/edit', ProjectsEdit::class)->middleware('permission:manage_projects')->name('projects.edit');
    Route::get('/projects/{project}/pdf', [ProjectPdfController::class, 'export'])->middleware(['feature:pdf_export', 'permission:view_projects'])->name('projects.pdf');

    Route::get('/scam-links', ScamLinksIndex::class)->middleware(['feature:scam_links', 'permission:view_scam_links'])->name('scam-links.index');

    Route::get('/onboarding', OnboardingIndex::class)->middleware(['feature:onboarding', 'permission:view_tasks'])->name('onboarding.index');

    Route::get('/tasks', KanbanBoard::class)->middleware(['feature:kanban', 'permission:view_tasks'])->name('tasks.kanban');

    Route::get('/users', App\Livewire\Users\Index::class)->middleware(['feature:users', 'permission:manage_users'])->name('users.index');

    Route::get('/reports/time', TimeReport::class)->middleware(['feature:time_tracking', 'permission:view_reports'])->name('reports.time');
    Route::get('/reports/productivity', ProductivityReport::class)->middleware(['feature:time_tracking', 'permission:view_reports'])->name('reports.productivity');

    Route::get('/settings/email-templates', EmailTemplates::class)->middleware('permission:view_tasks')->name('settings.email-templates');

    Route::view('profile', 'profile')->name('profile');

    // Client logins: security steps (new password, authenticator) and the portal. The public hash link is gone.
    Route::get('/client/security', [\App\Http\Controllers\ClientSecurityController::class, 'show'])->name('client.security');
    Route::post('/client/security/password', [\App\Http\Controllers\ClientSecurityController::class, 'password'])->middleware('throttle:6,1')->name('client.security.password');
    Route::post('/client/security/two-factor', [\App\Http\Controllers\ClientSecurityController::class, 'enable'])->middleware('throttle:6,1')->name('client.security.two-factor');
    Route::get('/client/verify', [\App\Http\Controllers\ClientSecurityController::class, 'challenge'])->name('client.two-factor');
    Route::post('/client/verify', [\App\Http\Controllers\ClientSecurityController::class, 'verify'])->middleware('throttle:6,1')->name('client.two-factor.verify');
    Route::post('/client/logout', [\App\Http\Controllers\ClientSecurityController::class, 'logout'])->name('client.logout');
    Route::get('/portal', ClientPortal::class)->middleware(['feature:client_portal', 'permission:view_client_billing'])->name('client.portal');
    Route::get('/billing', \App\Livewire\Clients\Cabinet::class)->middleware('permission:view_client_billing')->name('client.dashboard');
    Route::get('/billing/requests', \App\Livewire\Clients\Requests::class)->middleware('permission:view_client_billing')->name('client.requests');
    Route::get('/my-earnings', \App\Livewire\Partners\Cabinet::class)->middleware(['feature:partners', 'permission:view_own_earnings'])->name('partner.dashboard');
    Route::get('/my-earnings/statement/{month}', [\App\Http\Controllers\PartnerStatementController::class, 'own'])->middleware(['feature:partners', 'permission:view_own_earnings'])->name('partner.statement');
    Route::get('/partners/statement/{user}/{month}', [\App\Http\Controllers\PartnerStatementController::class, 'forUser'])->middleware(['feature:partners', 'permission:manage_partners'])->name('partners.statement');
    Route::get('/partners', \App\Livewire\Partners\Index::class)->middleware(['feature:partners', 'permission:manage_partners'])->name('partners.index');
    Route::get('/partners/agents', \App\Livewire\Partners\Agents::class)->middleware(['feature:partners', 'permission:manage_partners'])->name('partners.agents');
    Route::get('/partners/margin', \App\Livewire\Partners\Margin::class)->middleware(['feature:partners', 'permission:manage_partners'])->name('partners.margin');
    Route::get('/partners/mapping', \App\Livewire\Partners\Mapping::class)->middleware(['feature:partners', 'permission:manage_partners'])->name('partners.mapping');
});



Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->name('telegram.webhook');

Route::post('/api/v1/webhooks/gmail-alert', GmailWebhookController::class)->name('gmail.alert-webhook');
Route::post('/api/v1/gmail/pubsub-webhook', GmailPushController::class)->name('gmail.pubsub-webhook');

require __DIR__.'/auth.php';

// New dashboard modules routes
Route::middleware(['auth'])->group(function () {
    Route::get('/deadlines', DeadlineCenter::class)->middleware(['feature:deadline_center', 'permission:view_deadlines'])->name('deadlines');
    Route::get('/health-score', CompanyHealthScore::class)->middleware(['feature:health_score', 'permission:view_projects'])->name('health.score');
    Route::get('/my-work', MyWork::class)->middleware(['feature:my_work', 'permission:view_tasks'])->name('my.work');
    Route::get('/activity', ActivityCenter::class)->middleware(['feature:activity_center', 'permission:view_activity'])->name('activity.center');
    Route::get('/credentials', CredentialVault::class)->middleware(['feature:credential_vault', 'permission:view_credentials'])->name('credentials');
    Route::get('/settings', Settings::class)->middleware(['feature:settings_panel', 'role:admin'])->name('settings');
    Route::get('/calendar', CalendarView::class)->middleware(['feature:calendar', 'permission:view_calendar'])->name('calendar');
});
