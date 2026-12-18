<?php

namespace App\Http\Controllers;

use App\Models\InboxAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InboxAttachmentController extends Controller
{
    public function download(InboxAttachment $attachment): StreamedResponse
    {
        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->filename);
    }

    public function media(InboxAttachment $attachment): StreamedResponse
    {
        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->filename, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
