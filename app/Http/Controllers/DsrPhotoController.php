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
        abort_unless($user !== null && $user->isContractor(), 403);

        $contractor = Contractor::query()->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx'],
        ]);

        $file = $validated['file'];
        $companyId = $contractor->company_id;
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
        abort_unless($user !== null, 403);

        $report = $photo->dailySiteReport()->firstOrFail();

        if ($user->isContractor()) {
            $contractor = Contractor::query()->where('user_id', $user->id)->first();
            abort_unless($contractor !== null && $report->submitted_by_contractor_id === $contractor->id, 403);
        }

        $path = $photo->path;
        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $photo->filename, [
            'Content-Type' => $photo->mime ?: 'application/octet-stream',
        ]);
    }
}
