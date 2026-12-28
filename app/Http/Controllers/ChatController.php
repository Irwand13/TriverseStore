<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $conversations = Conversation::with(['product', 'buyer', 'seller', 'latestMessage'])
            ->where('buyer_id', $user->id)
            ->orWhere('seller_id', $user->id)
            ->latest('updated_at')
            ->get();

        return view('chat.index', compact('conversations'));
    }

    // Mulai (atau lanjutkan) chat dengan penjual sebuah listing.
    public function start(Request $request, int $productId)
    {
        $product = Product::findOrFail($productId);
        $user = $request->user();
        abort_if($user->is_admin, 403, 'Admin hanya mengelola dan menjadi escrow, tidak ikut jual beli.');

        if (! $product->user_id || $product->user_id === $user->id) {
            return back()->with('sukses', 'Ini listing kamu sendiri, tidak perlu chat.');
        }

        $conversation = Conversation::firstOrCreate([
            'product_id' => $product->id,
            'buyer_id' => $user->id,
            'seller_id' => $product->user_id,
        ]);

        return redirect()->route('chat.show', $conversation->id);
    }

    public function show(Request $request, int $id)
    {
        $conversation = $this->milikUser($request, $id);
        $conversation->messages()
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load(['product', 'buyer', 'seller', 'messages.sender']);

        return view('chat.show', compact('conversation'));
    }

    public function messages(Request $request, int $id)
    {
        $conversation = $this->milikUser($request, $id);
        $messages = $conversation->messages()->get()
            ->map(fn (Message $message) => $this->messageData($message, $request->user()->id));

        return response()->json(['messages' => $messages])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, int $id)
    {
        $conversation = $this->milikUser($request, $id);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $message = DB::transaction(function () use ($conversation, $user, $data) {
            $message = $conversation->messages()->create([
                'sender_id' => $user->id,
                'body' => $data['body'],
            ]);
            $conversation->touch();

            $recipientId = $user->id === $conversation->buyer_id ? $conversation->seller_id : $conversation->buyer_id;
            AppNotification::kirim($recipientId, 'chat', 'Pesan baru dari ' . $user->name,
                mb_strimwidth($data['body'], 0, 90, '...'), route('chat.show', $conversation->id));

            return $message;
        }, 3);
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil dikirim.',
                'sent' => $this->messageData($message, $user->id),
            ], 201);
        }

        return redirect()->route('chat.show', $conversation->id);
    }

    private function messageData(Message $message, int $userId): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'is_mine' => $message->sender_id === $userId,
            'time' => $message->created_at->format('d M H:i'),
            'is_read' => $message->read_at !== null,
        ];
    }

    private function milikUser(Request $request, int $id): Conversation
    {
        $userId = $request->user()->id;

        return Conversation::where('id', $id)
            ->where(fn ($q) => $q->where('buyer_id', $userId)->orWhere('seller_id', $userId))
            ->firstOrFail();
    }
}
