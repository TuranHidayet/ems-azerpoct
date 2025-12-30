<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public ChatMessage $message;

    public function __construct(ChatMessage $message)
    {
        $this->message = $message;
    }

    /**
     * Mesaj hansı channel-ə yayılsın
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel(
            'chat.order.' . $this->message->order_id
        );
    }

    /**
     * Frontend üçün event adı
     */
    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    /**
     * Frontend-ə gedən data
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'order_id' => $this->message->order_id,
            'sender_id' => $this->message->sender_id,
            'receiver_id' => $this->message->receiver_id,
            'text' => $this->message->text,
            'created_at' => $this->message->created_at->toDateTimeString(),
        ];
    }
}
