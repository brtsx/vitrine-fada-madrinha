<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\Image;
use Intervention\Image\ImageManager;

/**
 * Processamento de imagens enviadas pelo Administrador — fotos de
 * produto (PRD §6.2, §6.3) e identidade visual da vitrine: logo e foto
 * de capa (PRD §5.7, §4.2).
 *
 * Para todos os tipos de imagem:
 *   - Gera uma versão otimizada (WebP) para reduzir o tamanho do arquivo
 *     sem perda perceptível de qualidade.
 *   - Ao substituir ou excluir uma imagem, remove o arquivo anterior do
 *     armazenamento.
 *
 * Fotos de produto e de capa são recortadas para uma proporção padrão
 * (garante uma vitrine visualmente organizada independentemente do
 * formato do arquivo original). A logo apenas é redimensionada
 * proporcionalmente (sem recorte), preservando seu enquadramento
 * original.
 */
class ImageProcessor
{
    private const PRODUCT_WIDTH = 800;

    private const PRODUCT_HEIGHT = 800;

    private const LOGO_MAX_SIZE = 512;

    private const COVER_WIDTH = 1600;

    private const COVER_HEIGHT = 600;

    private const QUALITY = 78;

    private const DISK = 'public';

    /**
     * Processa e armazena a foto de um produto, removendo a anterior
     * (se houver). Recorte quadrado padrão (PRD §6.2). Retorna o
     * caminho relativo salvo no disco.
     */
    public function storeProductPhoto(UploadedFile $file, ?string $previousPath = null): string
    {
        return $this->process(
            $file,
            'products',
            fn (Image $image) => $image->cover(self::PRODUCT_WIDTH, self::PRODUCT_HEIGHT),
            $previousPath,
        );
    }

    /**
     * Processa e armazena a logo do estabelecimento (PRD §5.7).
     * Redimensiona proporcionalmente, sem recortar, para caber em um
     * quadrado de até 512x512 — preserva o enquadramento original da
     * arte fornecida.
     */
    public function storeLogo(UploadedFile $file, ?string $previousPath = null): string
    {
        return $this->process(
            $file,
            'vitrine',
            fn (Image $image) => $image->scaleDown(self::LOGO_MAX_SIZE, self::LOGO_MAX_SIZE),
            $previousPath,
        );
    }

    /**
     * Processa e armazena a foto de capa da vitrine (PRD §4.2, §5.7).
     * Recorte em formato de banner (proporção larga padrão).
     */
    public function storeCoverPhoto(UploadedFile $file, ?string $previousPath = null): string
    {
        return $this->process(
            $file,
            'vitrine',
            fn (Image $image) => $image->cover(self::COVER_WIDTH, self::COVER_HEIGHT),
            $previousPath,
        );
    }

    /**
     * Remove um arquivo do disco de armazenamento público, se existir.
     */
    public function delete(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * @param  callable(Image): Image  $transform
     */
    private function process(UploadedFile $file, string $directory, callable $transform, ?string $previousPath): string
    {
        // Decodificar JPEGs de câmera (dezenas de MB / muitos megapixels) exige
        // mais memória do que o padrão típico de 128M em hospedagem compartilhada.
        if ($this->memoryLimitBytes() < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }

        $manager = new ImageManager(new Driver);
        $image = $transform($manager->decode($file));

        $path = $directory.'/'.Str::uuid()->toString().'.webp';

        Storage::disk(self::DISK)->put(
            $path,
            (string) $image->encodeUsingFormat(Format::WEBP, quality: self::QUALITY)
        );

        if ($previousPath) {
            $this->delete($previousPath);
        }

        return $path;
    }

    private function memoryLimitBytes(): int
    {
        $limit = (string) ini_get('memory_limit');

        if ($limit === '-1') {
            return PHP_INT_MAX;
        }

        $value = (int) $limit;
        $unit = strtolower(substr($limit, -1));

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => (int) $limit,
        };
    }
}
