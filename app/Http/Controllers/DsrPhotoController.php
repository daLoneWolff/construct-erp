<?php

namespace App\Http\Controllers;

use App\Models\Contractor;
use App\Models\DsrPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DsrPhotoController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isContractor(), 403);

        $contractor = Contractor::query()->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx'],
        ]);

        $file = $validated['file'];
        $companyId = (int) $contractor->company_id;
        $name = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $path = $file->storeAs(
            "dsr-photos/{$companyId}",
            Str::uuid()->toString().'.'.$extension,
            'local'
        );

        return response()->json([
            'name' => $name,
            'size' => (int) $file->getSize(),
            'mime' => (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream'),
            'path' => $path,
        ]);
    }

    public function show(Request $request, DsrPhoto $photo): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user, 403);

        $report = $photo->dailySiteReport()->firstOrFail();

        if ($user->isContractor()) {
            $contractor = Contractor::query()->where('user_id', $user->id)->first();
            abort_unless($contractor && (int) $report->submitted_by_contractor_id === (int) $contractor->id, 403);
        }

        abort_unless($photo->hasStoredFile(), 404);
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, $photo->filename, [
            'Content-Type' => $photo->mime ?: 'application/octet-stream',
        ]);
    }
}
