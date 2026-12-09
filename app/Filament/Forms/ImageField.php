<?php

namespace App\Filament\Forms;

use App\Support\ImageSanitizer;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Standard image upload: crop/rotate editor in the browser, then server-side
 * validation + re-encoding (ImageSanitizer). SVG and anything that is not a real
 * JPG/PNG/WebP/GIF is rejected.
 */
class ImageField
{
    public static function make(string $name = 'image', string $label = 'Photo'): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory('media')
            ->visibility('public')
            ->acceptedFileTypes(ImageSanitizer::ALLOWED_MIME)
            ->maxSize(5120)
            ->imageEditor()
            ->imageEditorAspectRatioOptions([null, '16:9', '3:2', '4:3', '1:1'])
            ->helperText('JPG, PNG, WebP or GIF, up to 5 MB. Large photos are resized automatically.')
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => ImageSanitizer::store($file));
    }

    public static function alt(string $name = 'image_alt', bool $required = true): TextInput
    {
        return TextInput::make($name)
            ->label('Image description (alt text)')
            ->helperText('Describe the photo for people using screen readers, e.g. "Monks at the groundbreaking ceremony".')
            ->maxLength(250)
            ->required($required);
    }
}
