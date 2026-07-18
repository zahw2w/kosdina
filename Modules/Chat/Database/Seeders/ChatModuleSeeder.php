<?php

namespace Modules\Chat\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Chat\Models\ChatMessage;
use Modules\Chat\Models\ChatParticipant;
use Modules\Chat\Models\ChatRoom;
use Illuminate\Support\Str;

class ChatModuleSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        $otherUser = User::firstOrCreate(
            ['email' => 'sample.user@example.com'],
            [
                'name' => 'Sample User',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        $room = ChatRoom::firstOrCreate(
            ['name' => 'گفتگوی پشتیبانی'],
            [
                'uuid' => (string) Str::uuid(),
                'room_type' => 'direct',
                'status' => 'active',
                'created_by' => $user->id,
            ]
        );

        ChatParticipant::firstOrCreate([
            'chat_room_id' => $room->id,
            'user_id' => $user->id,
        ], [
            'uuid' => (string) Str::uuid(),
            'role' => 'owner',
            'joined_at' => now(),
            'created_by' => $user->id,
        ]);

        ChatParticipant::firstOrCreate([
            'chat_room_id' => $room->id,
            'user_id' => $otherUser->id,
        ], [
            'uuid' => (string) Str::uuid(),
            'role' => 'member',
            'joined_at' => now(),
            'created_by' => $user->id,
        ]);

        ChatMessage::firstOrCreate([
            'chat_room_id' => $room->id,
            'message' => 'سلام، چگونه می‌توانیم به شما کمک کنیم؟',
        ], [
            'uuid' => (string) Str::uuid(),
            'sender_id' => $otherUser->id,
            'message_type' => 'text',
            'status' => 'sent',
            'created_by' => $otherUser->id,
        ]);

        $archivedRoom = ChatRoom::firstOrCreate(
            ['name' => 'گفتگوی آرشیو شده'],
            [
                'uuid' => (string) Str::uuid(),
                'room_type' => 'direct',
                'status' => 'archived',
                'created_by' => $user->id,
            ]
        );

        ChatParticipant::firstOrCreate([
            'chat_room_id' => $archivedRoom->id,
            'user_id' => $user->id,
        ], [
            'uuid' => (string) Str::uuid(),
            'role' => 'owner',
            'joined_at' => now(),
            'created_by' => $user->id,
        ]);

        ChatMessage::firstOrCreate([
            'chat_room_id' => $archivedRoom->id,
            'message' => 'این گفتگو به آرشیو منتقل شده است.',
        ], [
            'uuid' => (string) Str::uuid(),
            'sender_id' => $user->id,
            'message_type' => 'text',
            'status' => 'sent',
            'created_by' => $user->id,
        ]);
    }
}
