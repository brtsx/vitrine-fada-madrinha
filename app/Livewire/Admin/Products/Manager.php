<?php

namespace App\Livewire\Admin\Products;

use App\Enums\ActivityAction;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\BrlPriceFormatter;
use App\Services\ImageProcessor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Gestão de produtos pelo Administrador (PRD §5.5, §6, Fase 2).
 *
 * `is_active` (desativado permanentemente) e a futura `is_available`
 * (esgotado, Fase 4) são flags independentes: esta tela nunca altera
 * `is_available`.
 */
#[Layout('layouts.panel')]
#[Title('Produtos')]
class Manager extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $categoryFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $price = '';

    public string $category_id = '';

    public $photo = null;

    public ?string $existingPhotoPath = null;

    public function create(): void
    {
        $this->resetForm();
        $this->price = 'R$ 0,00';
        $this->showForm = true;
    }

    public function edit(int $productId): void
    {
        $product = Product::findOrFail($productId);

        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->description = (string) ($product->description ?? '');
        $this->price = BrlPriceFormatter::format((string) $product->price);
        $this->category_id = (string) $product->category_id;
        $this->existingPhotoPath = $product->photo_path;
        $this->photo = null;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = [
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'price' => BrlPriceFormatter::parse($this->price),
            'category_id' => $this->category_id !== '' ? (int) $this->category_id : null,
            'photo' => $this->photo,
        ];

        $rules = $this->editingId
            ? UpdateProductRequest::rulesFor(photoRequired: ! $this->existingPhotoPath)
            : StoreProductRequest::rulesFor();

        $validated = Validator::make($data, $rules)->validate();

        $photoPath = $this->existingPhotoPath;

        if ($this->photo) {
            $photoPath = app(ImageProcessor::class)->storeProductPhoto($this->photo, $this->existingPhotoPath);
        }

        if ($this->editingId) {
            $this->updateExisting($validated, $photoPath);
        } else {
            $this->createNew($validated, $photoPath);
        }

        $this->resetForm();
        $this->showForm = false;
    }

    /**
     * @param  array{name: string, description: ?string, price: float, category_id: int}  $validated
     */
    private function updateExisting(array $validated, ?string $photoPath): void
    {
        $product = Product::findOrFail($this->editingId);

        $priceChanged = round((float) $product->price, 2) !== round($validated['price'], 2);

        $product->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'photo_path' => $photoPath,
        ]);

        app(ActivityLogger::class)->log(ActivityAction::ProductUpdated, $product, Auth::user(), [
            'name' => $product->name,
        ]);

        if ($priceChanged) {
            app(ActivityLogger::class)->log(ActivityAction::ProductPriceChanged, $product, Auth::user(), [
                'price' => (float) $product->price,
            ]);
        }
    }

    /**
     * @param  array{name: string, description: ?string, price: float, category_id: int}  $validated
     */
    private function createNew(array $validated, ?string $photoPath): void
    {
        $position = (int) Product::where('category_id', $validated['category_id'])->max('position') + 1;

        $product = Product::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'photo_path' => $photoPath,
            'position' => $position,
            'is_active' => true,
            'is_available' => true,
        ]);

        app(ActivityLogger::class)->log(ActivityAction::ProductCreated, $product, Auth::user(), [
            'name' => $product->name,
            'price' => (float) $product->price,
        ]);
    }

    /**
     * Ativa/desativa permanentemente um produto (independente do status
     * "esgotado", que só existirá a partir da Fase 4).
     */
    public function toggleActive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->is_active = ! $product->is_active;
        $product->save();

        app(ActivityLogger::class)->log(
            $product->is_active ? ActivityAction::ProductActivated : ActivityAction::ProductDeactivated,
            $product,
            Auth::user(),
            ['name' => $product->name],
        );
    }

    public function delete(int $productId): void
    {
        $product = Product::findOrFail($productId);

        app(ImageProcessor::class)->delete($product->photo_path);

        app(ActivityLogger::class)->log(ActivityAction::ProductDeleted, $product, Auth::user(), [
            'name' => $product->name,
        ]);

        $product->delete();
    }

    /**
     * Reordena produtos dentro de uma categoria após um arraste (Alpine
     * Sort). Recebe o id movido, sua nova posição (índice, começando em
     * 0) e a categoria à qual a lista pertence.
     */
    public function reorder(int $productId, int $position, int $categoryId): void
    {
        $ids = Product::where('category_id', $categoryId)->orderBy('position')->pluck('id')->all();
        $ids = array_values(array_diff($ids, [$productId]));
        array_splice($ids, $position, 0, [$productId]);

        foreach ($ids as $index => $id) {
            Product::whereKey($id)->update(['position' => $index + 1]);
        }
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'description', 'price', 'category_id', 'photo', 'editingId', 'existingPhotoPath']);
        $this->resetValidation();
    }

    public function render()
    {
        $productsByCategory = Product::query()
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->when($this->categoryFilter !== '', fn ($query) => $query->where('category_id', $this->categoryFilter))
            ->orderBy('position')
            ->get()
            ->groupBy('category_id');

        return view('livewire.admin.products.manager', [
            'productsByCategory' => $productsByCategory,
            'categories' => Category::orderBy('position')->get(),
        ]);
    }
}
