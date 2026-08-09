<?php

namespace App\Livewire\Admin\Categories;

use App\Enums\ActivityAction;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Gestão de categorias pelo Administrador (PRD §5.6, Fase 2).
 *
 * Regra de negócio inegociável: uma categoria com produtos vinculados
 * (não excluídos) nunca pode ser excluída — apenas ocultada.
 */
#[Layout('layouts.panel')]
#[Title('Categorias')]
class Manager extends Component
{
    public string $name = '';

    public ?int $editingId = null;

    public bool $showForm = false;

    public ?string $blockedDeleteMessage = null;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->showForm = true;
        $this->blockedDeleteMessage = null;
    }

    public function save(): void
    {
        $rules = $this->editingId
            ? UpdateCategoryRequest::rulesFor()
            : StoreCategoryRequest::rulesFor();

        $validated = Validator::make(['name' => $this->name], $rules)->validate();

        if ($this->editingId) {
            $category = Category::findOrFail($this->editingId);
            $category->update(['name' => $validated['name']]);

            app(ActivityLogger::class)->log(ActivityAction::CategoryUpdated, $category, Auth::user(), [
                'name' => $category->name,
            ]);
        } else {
            $category = Category::create([
                'name' => $validated['name'],
                'position' => (int) Category::max('position') + 1,
                'is_visible' => true,
            ]);

            app(ActivityLogger::class)->log(ActivityAction::CategoryCreated, $category, Auth::user(), [
                'name' => $category->name,
            ]);
        }

        $this->resetForm();
        $this->showForm = false;
    }

    public function toggleVisibility(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $category->is_visible = ! $category->is_visible;
        $category->save();

        app(ActivityLogger::class)->log(
            $category->is_visible ? ActivityAction::CategoryShown : ActivityAction::CategoryHidden,
            $category,
            Auth::user(),
            ['name' => $category->name],
        );
    }

    /**
     * Exclui (soft delete) uma categoria. Bloqueada quando existirem
     * produtos não excluídos vinculados a ela (PRD §5.6).
     */
    public function delete(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $this->blockedDeleteMessage = null;

        if ($category->products()->count() > 0) {
            $this->blockedDeleteMessage = "Não é possível excluir \"{$category->name}\": existem produtos vinculados a esta categoria. Mova ou remova os produtos antes de excluí-la.";

            return;
        }

        app(ActivityLogger::class)->log(ActivityAction::CategoryDeleted, $category, Auth::user(), [
            'name' => $category->name,
        ]);

        $category->delete();
    }

    /**
     * Reordena categorias após um arraste (Alpine Sort). Recebe o id
     * movido e sua nova posição (índice, começando em 0) e recalcula a
     * ordem de todas as categorias.
     */
    public function reorder(int $categoryId, int $position): void
    {
        $ids = Category::orderBy('position')->pluck('id')->all();
        $ids = array_values(array_diff($ids, [$categoryId]));
        array_splice($ids, $position, 0, [$categoryId]);

        foreach ($ids as $index => $id) {
            Category::whereKey($id)->update(['position' => $index + 1]);
        }
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'editingId']);
        $this->blockedDeleteMessage = null;
    }

    public function render()
    {
        return view('livewire.admin.categories.manager', [
            'categories' => Category::withCount('products')
                ->orderBy('position')
                ->get(),
        ]);
    }
}
