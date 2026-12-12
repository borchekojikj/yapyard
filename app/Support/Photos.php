<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/**
 * Uploaded discussion photos and profile pictures.
 */
class Photos
{
    private const FOLDER = 'storage/images/products/';

    /**
     * Save an uploaded photo under a random name and return that name.
     */
    public static function store(UploadedFile $photo): string
    {
        // hashName() takes the extension from the file's contents, never from the name the user sent.
        $name = $photo->hashName();
        $photo->move(public_path(self::FOLDER), $name);

        return $name;
    }

    public static function delete(?string $name): void
    {
        if ($name) {
            File::delete(public_path(self::FOLDER . basename($name)));
        }
    }

    public static function url(string $name): string
    {
        return asset(self::FOLDER . $name);
    }

    /**
     * 5 MB, or less when the server's own PHP upload limit is lower.
     */
    public static function maxKilobytes(): int
    {
        return (int) min(5 * 1024, UploadedFile::getMaxFilesize() / 1024);
    }

    /**
     * The type is read from the file's contents, not from its name.
     *
     * @return array<int, string>
     */
    public static function rules(): array
    {
        return ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:' . self::maxKilobytes()];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field): array
    {
        $tooLarge = 'The photo must be smaller than ' . round(self::maxKilobytes() / 1024, 1) . ' MB.';

        return [
            "$field.mimes" => 'The photo must be a JPG, PNG, WebP or GIF image.',
            "$field.max" => $tooLarge,
            "$field.uploaded" => $tooLarge,
        ];
    }
}
