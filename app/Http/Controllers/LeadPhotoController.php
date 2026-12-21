<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Photos are private: they show the inside of clients' homes.
 */
class LeadPhotoController extends Controller
{
    public function __invoke(LeadPhoto $photo): StreamedResponse
    {
        abort_unless(Lead::query()->whereKey($photo->lead_id)->exists(), 404);

        return Storage::disk('local')->response($photo->path);
    }
}
