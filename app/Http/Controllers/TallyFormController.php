<?php

namespace App\Http\Controllers;

use App\Filament\Resources\VoteTallyResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TallyFormController extends Controller
{
    /**
     * Serves a Form 34A / 38A scan only to users who may see that tally.
     */
    public function show(Request $request, int $tally): Response
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $user = Filament::auth()->user();
        abort_unless($user instanceof User && (bool) $user->is_active, 403);

        // The resource query already limits each role to its own tallies.
        $record = VoteTallyResource::getEloquentQuery()->whereKey($tally)->first();
        abort_if($record === null || blank($record->form_photo_path), 404);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(config('filament.default_filesystem_disk', 'local'));
        abort_unless($disk->exists($record->form_photo_path), 404);

        if ($request->boolean('download')) {
            return $disk->download($record->form_photo_path, basename($record->form_photo_path), [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return $disk->response($record->form_photo_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
