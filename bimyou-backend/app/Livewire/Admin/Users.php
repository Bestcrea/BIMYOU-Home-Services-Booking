<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\AdminUserService;
use App\Services\RegistrationService;
use App\Support\Csv;
use App\Support\PublicSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Users extends AdminComponent
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    // Add / edit form
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'client';

    public string $status = 'active';

    public string $password = '';

    public ?int $category_id = null;

    public int $years_experience = 0;

    public string $address = '';

    public string $city = '';

    public string $bio = '';

    // Set-password dialog
    public ?int $passwordUserId = null;

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    // CSV import
    public bool $showImport = false;

    public $importFile = null;

    /** @var array{created: int, skipped: int, errors: list<string>}|null */
    public ?array $importReport = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    // ---------------------------------------------------------------- status

    public function suspend(int $userId, AdminUserService $users): void
    {
        $user = $this->manageable($userId);
        $users->suspend($user);
        session()->flash('status', __('User suspended.'));
    }

    public function reinstate(int $userId, AdminUserService $users): void
    {
        $user = $this->manageable($userId);
        $users->reinstate($user);
        session()->flash('status', __('User reinstated.'));
    }

    // ------------------------------------------------------------- add / edit

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        $user = $this->manageable($userId);
        $this->resetForm();
        $this->editingId = $user->id;
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) $user->phone;
        $this->role = $user->role->value;
        $this->status = $user->status->value;

        $profile = $user->role === UserRole::Tradesperson ? $user->tradespersonProfile : $user->clientProfile;
        $this->address = (string) ($user->role === UserRole::Tradesperson ? $profile?->address : $profile?->default_address);
        $this->city = (string) ($user->role === UserRole::Tradesperson ? $profile?->city : $profile?->default_city);
        $this->bio = $user->role === UserRole::Tradesperson ? (string) $profile?->bio : '';
        $this->showForm = true;
    }

    public function save(RegistrationService $registration, AdminUserService $users): void
    {
        $editing = $this->editingId !== null ? $this->manageable($this->editingId) : null;

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($editing?->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{6,30}$/', Rule::unique('users', 'phone')->ignore($editing?->id)],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ];

        if ($editing === null) {
            $rules['role'] = ['required', Rule::in(['client', 'tradesperson'])];
            $rules['password'] = ['required', 'string', Password::min(8)->letters()->numbers()];

            if ($this->role === 'tradesperson') {
                $rules['category_id'] = ['required', 'integer', Rule::exists('service_categories', 'id')];
                $rules['years_experience'] = ['required', 'integer', 'min:0', 'max:80'];
            }
        }

        $this->validate($rules);

        if (trim($this->email) === '' && trim($this->phone) === '') {
            $this->addError('email', __('Enter an e-mail address or a phone number.'));

            return;
        }

        $email = trim($this->email) === '' ? null : strtolower(trim($this->email));
        $phone = trim($this->phone) === '' ? null : trim($this->phone);
        $address = trim($this->address) === '' ? null : trim($this->address);
        $city = trim($this->city) === '' ? null : trim($this->city);
        $bio = trim($this->bio) === '' ? null : trim($this->bio);

        if ($editing !== null) {
            $editing->forceFill(['name' => trim($this->name), 'email' => $email, 'phone' => $phone])->save();

            if ($editing->role === UserRole::Tradesperson) {
                $editing->tradespersonProfile?->forceFill(['address' => $address, 'city' => $city, 'bio' => $bio])->save();
            } else {
                $editing->clientProfile()->updateOrCreate([], ['default_address' => $address, 'default_city' => $city]);
            }

            $this->status === UserStatus::Suspended->value ? $users->suspend($editing) : $users->reinstate($editing);
            session()->flash('status', __('User updated.'));
        } else {
            $user = $this->role === 'tradesperson'
                ? $registration->registerTradesperson(trim($this->name), $email, $phone, $this->password, (int) $this->category_id, $this->years_experience, $email !== null ? 'email' : 'phone', $address, $city, $bio)
                : $registration->registerClient(trim($this->name), $email, $phone, $this->password, $email !== null ? 'email' : 'phone', $address, $city);

            // Accounts created by staff are usable straight away.
            $user->forceFill([
                'email_verified_at' => $email !== null ? now() : null,
                'phone_verified_at' => $phone !== null ? now() : null,
            ])->save();
            $this->status === UserStatus::Suspended->value ? $users->suspend($user) : null;
            session()->flash('status', __('User created.'));
        }

        $this->closeForm();
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    // ------------------------------------------------------------------ password

    public function openPassword(int $userId): void
    {
        $user = $this->manageable($userId);
        $this->passwordUserId = $user->id;
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->resetErrorBag();
    }

    public function closePassword(): void
    {
        $this->passwordUserId = null;
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->resetErrorBag();
    }

    public function savePassword(): void
    {
        abort_if($this->passwordUserId === null, 404);
        $user = $this->manageable($this->passwordUserId);

        $this->validate([
            'newPassword' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [], [
            'newPassword' => __('Password'),
            'newPasswordConfirmation' => __('Confirm password'),
        ]);

        $user->forceFill(['password' => $this->newPassword])->save();
        // Anyone signed in with the old password has to sign in again.
        $user->tokens()->delete();

        $this->closePassword();
        session()->flash('status', __('Password changed. The user must sign in again.'));
    }

    // -------------------------------------------------------------------- delete

    public function delete(int $userId, AccountDeletionService $deletion): void
    {
        $user = $this->manageable($userId);

        if ($deletion->hasOpenBookings($user)) {
            session()->flash('status', __('This account has open bookings and cannot be deleted yet.'));

            return;
        }

        $result = $deletion->remove($user);
        session()->flash('status', $result === 'removed'
            ? __('Account deleted.')
            : __('Account deleted. Its personal data was removed; past bookings and payments are kept.'));
    }

    // ------------------------------------------------------------------- CSV

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->filtered()->orderBy('id')->cursor()->map(fn (User $u): array => [
            $u->id,
            $u->name,
            $u->email,
            $u->phone,
            $u->role->value,
            $u->status->value,
            $u->created_at?->format('Y-m-d H:i'),
            $u->role === UserRole::Tradesperson ? $u->tradespersonProfile?->city : $u->clientProfile?->default_city,
            $u->role === UserRole::Tradesperson ? $u->tradespersonProfile?->address : $u->clientProfile?->default_address,
        ]);

        return Csv::download('users-'.now()->format('Y-m-d').'.csv', ['id', 'name', 'email', 'phone', 'role', 'status', 'created_at', 'city', 'address'], $rows);
    }

    public function openImport(): void
    {
        $this->showImport = true;
        $this->importFile = null;
        $this->importReport = null;
        $this->resetErrorBag();
    }

    public function closeImport(): void
    {
        $this->showImport = false;
        $this->importFile = null;
        $this->importReport = null;
    }

    public function templateCsv(): StreamedResponse
    {
        return Csv::download('users-import-template.csv', ['name', 'email', 'phone', 'role', 'password', 'city', 'address'], [
            ['Amina Benali', 'amina@example.ma', '+212600000000', 'client', 'ChangeMe2026', 'Casablanca', '12 rue des Orangers'],
        ]);
    }

    public function import(RegistrationService $registration): void
    {
        $this->validate(['importFile' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $parsed = Csv::read($this->importFile->getRealPath());
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($parsed['rows'] as $i => $row) {
            $line = $i + 2;
            $role = strtolower($row['role'] ?? 'client') ?: 'client';
            $email = ($row['email'] ?? '') === '' ? null : strtolower($row['email']);
            $phone = ($row['phone'] ?? '') === '' ? null : $row['phone'];

            $validator = Validator::make([
                'name' => $row['name'] ?? '',
                'email' => $email,
                'phone' => $phone,
                'role' => $role,
                'password' => $row['password'] ?? '',
                'city' => ($row['city'] ?? '') === '' ? null : $row['city'],
                'address' => ($row['address'] ?? '') === '' ? null : $row['address'],
            ], [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['nullable', 'email:rfc', 'max:190'],
                'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{6,30}$/'],
                'role' => ['required', Rule::in(['client'])],
                'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
                'city' => ['nullable', 'string', 'max:120'],
                'address' => ['nullable', 'string', 'max:500'],
            ]);

            if ($validator->fails()) {
                $errors[] = __('Line :line: :message', ['line' => $line, 'message' => $validator->errors()->first()]);

                continue;
            }

            if ($email === null && $phone === null) {
                $errors[] = __('Line :line: :message', ['line' => $line, 'message' => __('Enter an e-mail address or a phone number.')]);

                continue;
            }

            $exists = User::query()
                ->where(function (Builder $q) use ($email, $phone): void {
                    if ($email !== null) {
                        $q->orWhere('email', $email);
                    }

                    if ($phone !== null) {
                        $q->orWhere('phone', $phone);
                    }
                })
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            $user = $registration->registerClient((string) $row['name'], $email, $phone, (string) $row['password'], $email !== null ? 'email' : 'phone', ($row['address'] ?? '') === '' ? null : $row['address'], ($row['city'] ?? '') === '' ? null : $row['city']);
            $user->forceFill([
                'email_verified_at' => $email !== null ? now() : null,
                'phone_verified_at' => $phone !== null ? now() : null,
            ])->save();
            $created++;
        }

        $this->importReport = ['created' => $created, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 20)];
        $this->importFile = null;
    }

    // ---------------------------------------------------------------------- view

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => $this->filtered()->latest()->paginate(15),
            'categories' => ServiceCategory::query()->orderBy('name')->get(['id', 'name']),
            'currency' => PublicSite::currencyLabel(),
            'cities' => PublicSite::cities(),
        ]);
    }

    /**
     * @return Builder<User>
     */
    private function filtered(): Builder
    {
        return User::query()
            ->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])
            // Accounts already deleted (anonymised, kept only for booking history) are not listed.
            ->whereNot(fn (Builder $q) => $q->whereNull('email')->whereNull('phone')->where('name', 'Deleted user'))
            ->when($this->search !== '', function (Builder $query) {
                $like = PublicSite::likeContains($this->search);
                $query->where(function (Builder $q) use ($like) {
                    $q->whereRaw("name like ? escape '!'", [$like])
                        ->orWhereRaw("email like ? escape '!'", [$like])
                        ->orWhereRaw("phone like ? escape '!'", [$like]);
                });
            })
            ->when($this->roleFilter !== '', fn (Builder $q) => $q->where('role', $this->roleFilter))
            ->when($this->statusFilter !== '', fn (Builder $q) => $q->where('status', $this->statusFilter));
    }

    /**
     * A client or professional account; staff accounts are never managed here.
     */
    private function manageable(int $userId): User
    {
        $user = User::query()->findOrFail($userId);

        abort_unless(in_array($user->role, [UserRole::Client, UserRole::Tradesperson, UserRole::Agent], true), 403);
        abort_if($user->hasAnyRole(['admin', 'support', 'finance']), 403);

        return $user;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'phone', 'role', 'status', 'password', 'category_id', 'years_experience', 'address', 'city', 'bio']);
        $this->resetErrorBag();
    }
}
