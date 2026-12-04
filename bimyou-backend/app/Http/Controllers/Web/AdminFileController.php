<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Message;
use App\Support\Uploads;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams private files to signed-in staff (admin / support / finance).
 * The route group already enforces the role middleware.
 */
class AdminFileController extends Controller
{
    public function document(Document $document): Response
    {
        return Uploads::privateResponse($document->file_path);
    }

    public function messageAttachment(Message $message): Response
    {
        return Uploads::privateResponse($message->attachment_path);
    }
}
