<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentSecurityService
{
    public function storeEncrypted(UploadedFile $file, string $folder = 'identity'): string
    {
        $payload = [
            'mime' => $file->getMimeType() ?: 'image/jpeg',
            'original_name' => $file->getClientOriginalName(),
            'content_base64' => base64_encode($file->get()),
        ];

        $encrypted = Crypt::encryptString(json_encode($payload));
        $filename = 'encrypted_docs/' . trim($folder, '/') . '/' . now()->format('Ymd_His') . '_' . Str::random(12) . '.enc';

        Storage::disk('local')->put($filename, $encrypted);

        return $filename;
    }

    public function readDecrypted(string $path): ?array
    {
        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        $encrypted = Storage::disk('local')->get($path);
        $decoded = json_decode(Crypt::decryptString($encrypted), true);

        if (! is_array($decoded) || ! isset($decoded['content_base64'])) {
            return null;
        }

        return [
            'mime' => $decoded['mime'] ?? 'application/octet-stream',
            'original_name' => $decoded['original_name'] ?? 'document',
            'binary' => base64_decode($decoded['content_base64']),
        ];
    }
}
