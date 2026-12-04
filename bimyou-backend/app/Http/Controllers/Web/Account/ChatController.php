<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Messages page of the website. The data itself is served by the same
 * controllers as the mobile API (Api\V1\ConversationController, ChatMessageController…).
 */
class ChatController extends BaseController
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request): View
    {
        $this->me();

        return view('account.chat', ['open' => $request->integer('c') ?: null]);
    }

    /**
     * "Write to this person" buttons on public pages and cards.
     */
    public function start(User $user): RedirectResponse
    {
        $me = $this->me();

        abort_unless($this->chat->canContact($me, $user), 403);

        $conversation = $this->chat->open($me, $user);

        return redirect()->route('dash.chat', ['c' => $conversation->id]);
    }
}
