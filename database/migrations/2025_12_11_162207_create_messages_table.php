<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('conversation_id')->constrained('conversations');

            $table->enum('direction', ['INCOMING', 'OUTGOING']);
            $table->string('meta_message_id')->nullable(); // ID del mensaje en META

            $table->enum('type', [
                'text',
                'image',
                'audio',
                'video',
                'document',
                'sticker',
                'template'
            ]);

            $table->text('text_body')->nullable();

            $table->string('media_url')->nullable();   // URL (Firebase / Storage / etc)
            $table->string('media_type')->nullable();  // MIME type (image/jpeg, etc)

            $table->timestamp('sent_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
