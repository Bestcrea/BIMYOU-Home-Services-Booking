<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Support\Uploads;
use Symfony\Component\HttpFoundation\Response;

class DocumentFileController extends Controller
{
    public function show(Document $document): Response
    {
        $this->authorize('view', $document);

        return Uploads::privateResponse($document->file_path);
    }
}
