<?php

namespace App\Livewire\Admin\Users;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Gestão de usuários pelo Administrador (PRD §5.8, Fase 5).
 *
 * Regra de negócio inegociável: o último Administrador ativo nunca pode
 * ser desativado, rebaixado a Operador ou excluído — o sistema ficaria
 * sem ninguém capaz de gerenciar usuários. O bloqueio de acesso de
 * usuários desativados é garantido em `LoginForm` e
 * `EnsureUserIsActive`, fora deste componente.
 */
#[Layout('layouts.panel')]
#[Title('Usuários')]
class Manager extends Component
{
    public string $name = '';

    public string $email = '';

    public string $role = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?int $editingId = null;

    public bool $showForm = false;

    public ?int $resettingPasswordId = null;

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public ?string $blockedActionMessage = null;

    public ?string $successMessage = null;

    public function create(): void
    {
        $this->resetForm();
        $this->role = UserRole::Operator->value;
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        $user = User::findOrFail($userId);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->showForm = true;
        $this->blockedActionMessage = null;
        $this->successMessage = null;
    }

    public function save(): void
    {
        $this->blockedActionMessage = null;

        if ($this->editingId) {
            $this->update();
        } else {
            $this->store();
        }
    }

    private function store(): void
    {
        $validated = Validator::make(
            [
                'name' => $this->name,
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'role' => $this->role,
            ],
            StoreUserRequest::rulesFor(),
        )->validate();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => UserRole::from($validated['role']),
            'is_active' => true,
        ]);

        app(ActivityLogger::class)->log(ActivityAction::UserCreated, $user, Auth::user(), [
            'name' => $user->name,
        ]);

        $this->resetForm();
        $this->showForm = false;
    }

    private function update(): void
    {
        $user = User::findOrFail($this->editingId);

        $validated = Validator::make(
            ['name' => $this->name, 'email' => $this->email, 'role' => $this->role],
            UpdateUserRequest::rulesFor($user->id),
        )->validate();

        $newRole = UserRole::from($validated['role']);

        if ($newRole !== UserRole::Admin && $this->isLastActiveAdmin($user)) {
            $this->blockedActionMessage = "Não é possível rebaixar \"{$user->name}\": é o único Administrador ativo.";

            return;
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $newRole,
        ]);

        app(ActivityLogger::class)->log(ActivityAction::UserUpdated, $user, Auth::user(), [
            'name' => $user->name,
        ]);

        $this->resetForm();
        $this->showForm = false;
    }

    /**
     * Ativa/desativa o acesso do usuário (PRD §5.8). É o fluxo padrão
     * de remoção de acesso — a exclusão é reservada a casos
     * excepcionais (ver `delete()`).
     */
    public function toggleActive(int $userId): void
    {
        $this->blockedActionMessage = null;
        $user = User::findOrFail($userId);

        if ($user->is_active && $this->isLastActiveAdmin($user)) {
            $this->blockedActionMessage = "Não é possível desativar \"{$user->name}\": é o único Administrador ativo.";

            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        app(ActivityLogger::class)->log(
            $user->is_active ? ActivityAction::UserReactivated : ActivityAction::UserDeactivated,
            $user,
            Auth::user(),
            ['name' => $user->name],
        );
    }

    /**
     * Exclusão (soft delete) — reservada a casos excepcionais; o fluxo
     * padrão de remoção de acesso é "desativar" (Plano de Implementação,
     * Fase 5).
     */
    public function delete(int $userId): void
    {
        $this->blockedActionMessage = null;
        $user = User::findOrFail($userId);

        if ($this->isLastActiveAdmin($user)) {
            $this->blockedActionMessage = "Não é possível excluir \"{$user->name}\": é o único Administrador ativo.";

            return;
        }

        app(ActivityLogger::class)->log(ActivityAction::UserDeleted, $user, Auth::user(), [
            'name' => $user->name,
        ]);

        $this->revokeSessionsFor($user);

        $user->delete();
    }

    public function startPasswordReset(int $userId): void
    {
        $this->resettingPasswordId = $userId;
        $this->newPassword = '';
        $this->newPassword_confirmation = '';
        $this->blockedActionMessage = null;
        $this->successMessage = null;
    }

    public function resetPassword(): void
    {
        $user = User::findOrFail($this->resettingPasswordId);

        $validated = Validator::make(
            ['password' => $this->newPassword, 'password_confirmation' => $this->newPassword_confirmation],
            ResetPasswordRequest::rulesFor(),
        )->validate();

        $user->update(['password' => $validated['password']]);

        app(ActivityLogger::class)->log(ActivityAction::UserPasswordReset, $user, Auth::user(), [
            'name' => $user->name,
        ]);

        $name = $user->name;
        $this->cancelPasswordReset();
        $this->successMessage = "Senha de \"{$name}\" redefinida com sucesso.";
    }

    public function cancelPasswordReset(): void
    {
        $this->reset(['resettingPasswordId', 'newPassword', 'newPassword_confirmation']);
    }

    /**
     * Encerra as sessões ativas do usuário, forçando um novo login
     * (PRD §5.8, §5.1).
     */
    public function revokeSessions(int $userId): void
    {
        $user = User::findOrFail($userId);

        $this->revokeSessionsFor($user);

        app(ActivityLogger::class)->log(ActivityAction::UserSessionsRevoked, $user, Auth::user(), [
            'name' => $user->name,
        ]);

        $this->successMessage = "Sessões de \"{$user->name}\" encerradas.";
    }

    /**
     * A tabela `sessions` sempre existe (migração base, independente do
     * driver de sessão configurado no momento) especificamente para
     * viabilizar este encerramento (PRD §5.1, §5.8) — por isso a remoção
     * das linhas não depende de checar `config('session.driver')`.
     */
    private function revokeSessionsFor(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'email', 'role', 'password', 'password_confirmation', 'editingId']);
        $this->blockedActionMessage = null;
        $this->successMessage = null;
    }

    /**
     * Verifica se o usuário informado é o único Administrador ativo do
     * sistema — a única situação em que desativar, rebaixar ou excluir
     * deve ser bloqueado (PRD §5.8).
     */
    private function isLastActiveAdmin(User $user): bool
    {
        if ($user->role !== UserRole::Admin || ! $user->is_active) {
            return false;
        }

        return User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->count() === 1;
    }

    public function render()
    {
        return view('livewire.admin.users.manager', [
            'users' => User::orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }
}
