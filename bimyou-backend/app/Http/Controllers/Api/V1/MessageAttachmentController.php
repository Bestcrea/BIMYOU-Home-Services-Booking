<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Message;
use App\Support\Uploads;
use Symfony\Component\HttpFoundation\Response;

class MessageAttachmentController extends Controller
{
    public function show(Booking $booking, Message $message): Response
    {
        $this->authorize('message', $booking);
        abort_unless($message->booking_id === $booking->id, 404);

        return Uploads::privateResponse($message->attachment_path);
    }
}
