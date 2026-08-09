<?php

namespace App\Livewire\Admin\Settings;

use App\Http\Requests\UpdateVitrineSettingsRequest;
use App\Models\VitrineSetting;
use App\Services\ImageProcessor;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Configurações da vitrine pública pelo Administrador (PRD §4.2, §5.7,
 * Fase 3): logo, foto de capa e mensagem de boas-vindas.
 *
 * A pré-visualização exigida pelo PRD (§10 — critério de aceite
 * "Configurações da vitrine com pré-visualização em tempo real") é
 * obtida vinculando os campos do formulário diretamente ao bloco de
 * pré-visualização na view: qualquer alteração — texto digitado ou
 * imagem selecionada — é refletida imediatamente, antes de salvar.
 */
#[Layout('layouts.panel')]
#[Title('Configurações da vitrine')]
class Manager extends Component
{
    use WithFileUploads;

    public string $establishment_name = '';

    public string $welcome_message = '';

    public $logo = null;

    public $cover_photo = null;

    public ?string $existingLogoPath = null;

    public ?string $existingCoverPhotoPath = null;

    public bool $saved = false;

    public function mount(): void
    {
        $settings = VitrineSetting::current();

        $this->establishment_name = $settings->establishment_name;
        $this->welcome_message = (string) $settings->welcome_message;
        $this->existingLogoPath = $settings->logo_path;
        $this->existingCoverPhotoPath = $settings->cover_photo_path;
    }

    public function save(): void
    {
        $this->saved = false;

        $data = [
            'establishment_name' => $this->establishment_name,
            'welcome_message' => $this->welcome_message !== '' ? $this->welcome_message : null,
            'logo' => $this->logo,
            'cover_photo' => $this->cover_photo,
        ];

        $rules = UpdateVitrineSettingsRequest::rulesFor(logoRequired: ! $this->existingLogoPath);
logger()->info('UPLOAD', [
    'cover_photo' => $this->cover_photo,
    'class' => is_object($this->cover_photo) ? get_class($this->cover_photo) : gettype($this->cover_photo),
]);
if ($this->cover_photo) {
    logger()->info('TEMP FILE', [
        'real_path' => $this->cover_photo->getRealPath(),
        'filename' => $this->cover_photo->getFilename(),
        'client_name' => $this->cover_photo->getClientOriginalName(),
    ]);

    if (method_exists($this->cover_photo, 'getFilename')) {
        logger()->info('LIVEWIRE FILENAME', [
            'filename' => $this->cover_photo->getFilename(),
        ]);
    }
}
        $validated = Validator::make($data, $rules)->validate();

        $settings = VitrineSetting::current();

        $logoPath = $this->existingLogoPath;
        if ($this->logo) {
            $logoPath = app(ImageProcessor::class)->storeLogo($this->logo, $this->existingLogoPath);
        }

        $coverPhotoPath = $this->existingCoverPhotoPath;
        if ($this->cover_photo) {
            $coverPhotoPath = app(ImageProcessor::class)->storeCoverPhoto($this->cover_photo, $this->existingCoverPhotoPath);
        }

        $settings->update([
            'establishment_name' => $validated['establishment_name'],
            'welcome_message' => $validated['welcome_message'],
            'logo_path' => $logoPath,
            'cover_photo_path' => $coverPhotoPath,
        ]);

        $this->logo = null;
        $this->cover_photo = null;
        $this->existingLogoPath = $logoPath;
        $this->existingCoverPhotoPath = $coverPhotoPath;
        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.admin.settings.manager');
    }
}
