<?php

namespace App\Livewire\Clients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use RequiresPermission;
    use WithPagination;

    public string $search = '';

    public string $viewMode = 'table'; // table | grid

    public string $filterCompanies = 'all'; // all | with_companies | empty

    public string $sortBy = 'id_desc'; // id_desc | name_asc | companies_desc

    public array $expandedClientIds = [];

    // Modal controls
    public bool $showModal = false;

    public ?int $clientId = null;

    // Form inputs
    public string $name = '';

    /** Only admins (manage_partners) can see or change it. */
    public string $partner_model = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'viewMode' => ['except' => 'table'],
        'filterCompanies' => ['except' => 'all'],
        'sortBy' => ['except' => 'id_desc'],
    ];

    public function mount(): void
    {
        $this->requirePermission('view_clients');
    }

    // Portal logins of one client
    public bool $showLogins = false;

    public ?int $loginsClientId = null;

    public string $loginName = '';

    public string $loginEmail = '';

    /** Temporary password, shown once right after it is created */
    public ?string $issuedPassword = null;

    public ?string $issuedFor = null;

    public function openLogins(int $clientId): void
    {
        $this->requirePermission('manage_clients');
        $this->loginsClientId = Client::findOrFail($clientId)->id;
        $this->reset(['loginName', 'loginEmail', 'issuedPassword', 'issuedFor']);
        $this->resetErrorBag();
        $this->showLogins = true;
    }

    public function closeLogins(): void
    {
        $this->reset(['showLogins', 'loginsClientId', 'loginName', 'loginEmail', 'issuedPassword', 'issuedFor']);
    }

    public function createLogin(): void
    {
        $this->requirePermission('manage_clients');
        abort_unless(auth()->user()->hasAnyRole(['admin', 'manager']), 403);
        $client = Client::findOrFail($this->loginsClientId);

        $this->validate([
            'loginName' => 'required|string|max:255',
            'loginEmail' => 'required|string|email|max:255|unique:users,email',
        ]);

        $password = $this->temporaryPassword();
        $user = User::create(['name' => $this->loginName, 'email' => $this->loginEmail, 'password' => Hash::make($password)]);
        $user->assignRole('client');
        $user->forceFill(['client_id' => $client->id, 'must_change_password' => true])->save();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'client_id' => $client->id,
            'action' => 'client_login_created',
            'description' => "Portal login {$user->email} for {$client->name} was created by ".auth()->user()->name,
        ]);

        $this->issuedFor = $user->email;
        $this->issuedPassword = $password;
        $this->reset(['loginName', 'loginEmail']);
    }

    public function resetLoginPassword(int $userId): void
    {
        $this->requirePermission('manage_clients');
        abort_unless(auth()->user()->hasAnyRole(['admin', 'manager']), 403);
        $user = $this->loginOfCurrentClient($userId);

        $password = $this->temporaryPassword();
        $user->forceFill(['password' => Hash::make($password), 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        $this->endSessionsOf($user);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'client_id' => $user->client_id,
            'action' => 'client_login_password_reset',
            'description' => "Password of portal login {$user->email} was reset by ".auth()->user()->name,
        ]);

        $this->issuedFor = $user->email;
        $this->issuedPassword = $password;
    }

    public function resetLoginTwoFactor(int $userId): void
    {
        $this->requirePermission('manage_clients');
        abort_unless(auth()->user()->hasRole('admin'), 403);
        $user = $this->loginOfCurrentClient($userId);

        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'remember_token' => Str::random(60)])->save();
        $this->endSessionsOf($user);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'client_id' => $user->client_id,
            'action' => 'client_two_factor_reset',
            'description' => "Authenticator of {$user->name} ({$user->email}) was reset by ".auth()->user()->name,
        ]);

        session()->flash('message', 'Authenticator reset: a new one is bound at the next sign-in.');
    }

    private function loginOfCurrentClient(int $userId): User
    {
        $user = User::where('client_id', $this->loginsClientId)->findOrFail($userId);
        abort_unless($user->hasRole('client'), 422);

        return $user;
    }

    /** 14 characters with upper and lower case letters and digits, easy to read aloud. */
    private function temporaryPassword(): string
    {
        $chars = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789'];
        $out = [];
        foreach ($chars as $set) {
            $out[] = $set[random_int(0, strlen($set) - 1)];
        }
        $all = implode('', $chars);
        while (count($out) < 14) {
            $out[] = $all[random_int(0, strlen($all) - 1)];
        }
        shuffle($out);

        return implode('', $out);
    }

    private function endSessionsOf(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCompanies(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function toggleExpand(int $id): void
    {
        if (in_array($id, $this->expandedClientIds)) {
            $this->expandedClientIds = array_values(array_diff($this->expandedClientIds, [$id]));
        } else {
            $this->expandedClientIds[] = $id;
        }
    }

    public function openCreateModal(): void
    {
        $this->requirePermission('manage_clients');

        $this->resetValidation();
        $this->clientId = null;
        $this->name = '';
        $this->partner_model = '';
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->requirePermission('manage_clients');

        $this->resetValidation();
        $client = Client::findOrFail($id);
        $this->clientId = $client->id;
        $this->name = $client->name;
        $this->partner_model = (string) $client->partner_model;
        $this->showModal = true;
    }

    public function saveClient(): void
    {
        $this->requirePermission('manage_clients');

        if (! auth()->user()->hasAnyRole(['admin', 'manager'])) {
            session()->flash('error', 'You do not have permission to modify clients.');

            return;
        }

        $this->validate([
            'name' => 'required|string|max:255',
            'partner_model' => 'nullable|in:fixed,percent',
        ]);

        $partner = auth()->user()->can('manage_partners') ? ['partner_model' => $this->partner_model ?: null] : [];

        if ($this->clientId) {
            $client = Client::findOrFail($this->clientId);
            $client->update(['name' => $this->name] + $partner);
            session()->flash('message', 'Client successfully updated.');
        } else {
            Client::create(['name' => $this->name] + $partner);
            session()->flash('message', 'Client successfully created.');
        }

        $this->showModal = false;
    }

    public function deleteClient(int $id): void
    {
        $this->requirePermission('manage_clients');

        if (! auth()->user()->hasAnyRole(['admin', 'manager'])) {
            session()->flash('error', 'You do not have permission to delete clients.');

            return;
        }

        $client = Client::findOrFail($id);
        $client->delete();
        session()->flash('message', 'Client successfully deleted.');
    }

    public function render()
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        // KPI stats
        $totalClients = Client::count();
        $totalCompanies = Project::count();

        $query = Client::query()
            ->withCount(['companies', 'portalUsers'])
            ->with(['companies' => function ($q) {
                $q->select('projects.id', 'projects.client_id', 'projects.name', 'projects.status', 'projects.ubo', 'projects.archived_at')
                    ->with(['websites' => fn ($w) => $w->select('id', 'project_id', 'url', 'status')]);
            }])
            ->when($this->search, function ($q) use ($like) {
                $q->where('name', $like, '%'.$this->search.'%');
            })
            ->when($this->filterCompanies === 'with_companies', function ($q) {
                $q->has('companies');
            })
            ->when($this->filterCompanies === 'empty', function ($q) {
                $q->doesntHave('companies');
            });

        // Sorting
        match ($this->sortBy) {
            'name_asc' => $query->orderBy('name', 'asc'),
            'companies_desc' => $query->orderBy('companies_count', 'desc'),
            default => $query->orderBy('id', 'desc'),
        };

        $clients = $query->paginate(50);

        $loginsClient = $this->loginsClientId ? Client::with('portalUsers')->find($this->loginsClientId) : null;

        return view('livewire.clients.index', [
            'clients' => $clients,
            'totalClients' => $totalClients,
            'totalCompanies' => $totalCompanies,
            'loginsClient' => $this->loginsClientId ? Client::with('portalUsers')->find($this->loginsClientId) : null,
        ]);
    }
}
