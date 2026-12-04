<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\DocumentStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;

class TradespersonDocumentController extends Controller
{
    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $this->authorize('create', Document::class);

        $profile = $request->user()->tradespersonProfile;

        $path = $request->file('file')->store('documents', Uploads::privateDisk());

        $document = $profile->documents()->create([
            'type' => $request->input('type'),
            'file_path' => $path,
            'status' => DocumentStatus::Pending,
        ]);

        // A fresh or replaced document always needs a human to re-review it,
        // even if the pro was previously approved.
        $profile->forceFill(['verification_status' => VerificationStatus::Pending])->save();

        return (new DocumentResource($document))
            ->response()
            ->setStatusCode(201);
    }
}
