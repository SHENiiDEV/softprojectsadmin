<?php

namespace App\Livewire\Partners;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Turns the free-text "Director Curator" values of companies into real users (partners or colleagues).
 * The old text stays untouched as history.
 */
class Mapping extends Component
{
    use RequiresPermission;

    /** @var array<string, string> key => user id */
    public array $choice = [];

    /** @var array<string, string> */
    public array $newName = [];

    /** @var array<string, string> */
    public array $newEmail = [];

    /** Shown once after creating a partner. */
    public ?array $created = null;

    public function mount(): void
    {
        $this->requirePermission('manage_partners');
        abort_unless(config('features.partners'), 404);
    }

    /** Field keys are md5 hashes of the normalized value (values may contain dots, spaces, brackets). */
    private function valueFor(string $hash): string
    {
        $value = Project::query()->whereNotNull('ubo')->selectRaw('DISTINCT LOWER(TRIM(ubo)) as k')->pluck('k')
            ->first(fn ($k) => md5((string) $k) === $hash);

        abort_if($value === null, 422);

        return $value;
    }

    private function link(string $hash, int $userId): int
    {
        $key = $this->valueFor($hash);
        $count = Project::query()
            ->whereRaw('LOWER(TRIM(ubo)) = ?', [$key])
            ->update(['curator_user_id' => $userId]);

        $user = User::find($userId);
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'partner_curator_linked',
            'description' => "Director Curator \"{$key}\" linked to {$user?->name} (user #{$userId}) on {$count} companies by ".auth()->user()->name,
        ]);

        return $count;
    }

    public function linkExisting(string $key): void
    {
        $this->requirePermission('manage_partners');
        $userId = (int) ($this->choice[$key] ?? 0);
        abort_unless($userId > 0 && User::whereKey($userId)->exists(), 422);

        $count = $this->link($key, $userId);
        session()->flash('message', "Linked {$count} companies.");
    }

    public function createPartner(string $key): void
    {
        $this->requirePermission('manage_partners');

        $data = $this->validate([
            "newName.$key" => 'required|string|max:255',
            "newEmail.$key" => 'required|email|max:255|unique:users,email',
        ]);

        $password = Str::password(16, symbols: false);

        $user = new User;
        $user->forceFill([
            'name' => $data['newName'][$key],
            'email' => $data['newEmail'][$key],
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ])->save();
        $user->assignRole('partner');

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'partner_created',
            'description' => "Partner {$user->name} (user #{$user->id}) created by ".auth()->user()->name,
        ]);

        $this->link($key, $user->id);
        $this->created = ['name' => $user->name, 'email' => $user->email, 'password' => $password];
        unset($this->newName[$key], $this->newEmail[$key]);
    }

    public function dismissCreated(): void
    {
        $this->created = null;
    }

    public function render()
    {
        $groups = Project::query()
            ->whereNotNull('ubo')->whereRaw("TRIM(ubo) <> ''")
            ->selectRaw('LOWER(TRIM(ubo)) as k, MIN(TRIM(ubo)) as label, COUNT(*) as companies, SUM(CASE WHEN curator_user_id IS NULL THEN 1 ELSE 0 END) as unlinked, MAX(curator_user_id) as linked_to')
            ->groupBy('k')->orderByDesc('companies')->get()
            ->each(fn ($g) => $g->h = md5((string) $g->k));

        $users = User::query()->select('id', 'name')->orderBy('name')->get();
        $linked = $users->keyBy('id');

        return view('livewire.partners.mapping', compact('groups', 'users', 'linked'))->layout('layouts.app');
    }
}
