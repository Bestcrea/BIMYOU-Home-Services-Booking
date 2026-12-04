<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Booking;
use App\Models\Notification;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingMessageController extends Controller
{
    public function index(Booking $booking): AnonymousResourceCollection
    {
        $this->authorize('message', $booking);

        $messages = $booking->messages()->with('sender')->oldest()->get();

        return MessageResource::collection($messages);
    }

    public function store(StoreMessageRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('message', $booking);

        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')?->store('messages', Uploads::privateDisk());
        }

        $message = $booking->messages()->create([
            'sender_id' => $request->user()?->id,
            'body' => $request->input('body'),
            'attachment_path' => $attachmentPath !== false ? $attachmentPath : null,
        ]);

        MessageSent::dispatch($message);

        $recipientId = $booking->client_id === $request->user()?->id
            ? $booking->tradesperson_id
            : $booking->client_id;

        if ($recipientId !== null) {
            Notification::query()->create([
                'user_id' => $recipientId,
                'type' => 'message.new',
                'payload' => [
                    'booking_id' => $booking->id,
                    'message_id' => $message->id,
                ],
            ]);
        }

        return (new MessageResource($message->load('sender')))
            ->response()
            ->setStatusCode(201);
    }
}
