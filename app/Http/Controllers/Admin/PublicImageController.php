<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadPublicImageRequest;
use App\Models\Setting;
use App\Support\PublicMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicImageController extends Controller
{
    public function update(UploadPublicImageRequest $request, string $subject): RedirectResponse
    {
        $this->checkSubject($subject);
        $previous = Setting::get('media.'.$subject);
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile, 422);

        $stored = $this->storeSanitizedImage($file);
        Setting::put('media.'.$subject, 'images/uploads/'.$stored, 'public images');
        $this->deletePreviousUpload($previous);

        return to_route('admin.settings.edit')->with('status', 'Image saved.');
    }

    public function destroy(string $subject): RedirectResponse
    {
        $this->checkSubject($subject);
        $previous = Setting::get('media.'.$subject);
        Setting::put('media.'.$subject, 'none', 'public images');
        $this->deletePreviousUpload($previous);

        return to_route('admin.settings.edit')->with('status', 'Image removed.');
    }

    public function restore(string $subject): RedirectResponse
    {
        $this->checkSubject($subject);
        $previous = Setting::get('media.'.$subject);
        Setting::put('media.'.$subject, null, 'public images');
        $this->deletePreviousUpload($previous);

        return to_route('admin.settings.edit')->with('status', 'Default image restored.');
    }

    private function checkSubject(string $subject): void
    {
        abort_unless(array_key_exists($subject, PublicMedia::SUBJECTS), 404);
    }

    /**
     * Re-encode the uploaded image through GD so EXIF metadata and any
     * appended polyglot payloads are stripped before saving to public storage.
     */
    private function storeSanitizedImage(UploadedFile $file): string
    {
        $raw = $file->get();
        if (! is_string($raw) || $raw === '') {
            throw ValidationException::withMessages(['image' => __('The uploaded image could not be read.')]);
        }

        $info = @getimagesizefromstring($raw);
        $type = is_array($info) ? $info[2] : null;
        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['image' => __('The image must be a valid JPEG, PNG, or WebP file.')]);
        }

        $resource = @imagecreatefromstring($raw);
        if ($resource === false) {
            throw ValidationException::withMessages(['image' => __('The uploaded image is corrupted or unsupported.')]);
        }

        ob_start();
        if (function_exists('imagewebp')) {
            if (! imageistruecolor($resource)) {
                imagepalettetotruecolor($resource);
            }
            imagealphablending($resource, true);
            imagesavealpha($resource, true);
            $encoded = imagewebp($resource, null, 85);
            $extension = 'webp';
        } elseif ($type === IMAGETYPE_PNG) {
            imagealphablending($resource, false);
            imagesavealpha($resource, true);
            $encoded = imagepng($resource, null, 6);
            $extension = 'png';
        } else {
            $encoded = imagejpeg($resource, null, 85);
            $extension = 'jpg';
        }
        $bytes = ob_get_clean();
        unset($resource);

        abort_if(! $encoded || ! is_string($bytes) || $bytes === '', 500, 'The image could not be saved.');

        $filename = Str::random(40).'.'.$extension;
        $saved = Storage::disk('public_images')->put($filename, $bytes);
        abort_if(! $saved, 500, 'The image could not be saved.');

        return $filename;
    }

    private function deletePreviousUpload(?string $path): void
    {
        // Only this manager's random file names are removable; shared images stay.
        if ($path && preg_match('~^images/uploads/([a-zA-Z0-9]{40}\.(?:jpg|jpeg|png|webp))$~', $path, $matches)
            && ! Setting::query()->where('value', $path)->exists()) {
            Storage::disk('public_images')->delete($matches[1]);
        }
    }
}
