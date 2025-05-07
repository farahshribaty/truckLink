<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait HasFiles
{
    public static function storeEncryptedFile(UploadedFile $file, string $folder = 'secure_uploads', string $disk = 'local'): string
    {
        $encryptedContent = Crypt::encrypt(file_get_contents($file->getRealPath()));
        $filename = Str::uuid()->toString() . '.' . $file->getClientOriginalExtension();
        $path = $folder . '/' . $filename;
        dd($filename);
        Storage::disk($disk)->put($path, $encryptedContent);
        return $path;
    }

    
    public static function decryptFile(string $path, string $disk = 'local'): string
    {
        $encrypted = Storage::disk($disk)->get($path);
        return Crypt::decrypt($encrypted);
    }

    public static function detectFileType(UploadedFile $file): string
    {
        return strtolower($file->getClientOriginalExtension());
    }
}
