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
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();

            // Cliente dueño de la conversación
            $table->foreignId('client_id')->constrained('clients');

            // Agente asignado (puede ser null)
            $table->foreignId('assigned_user_id')->nullable()->constrained('users');

            // Solo una conversación abierta por cliente (luego la controlamos por lógica)
            $table->enum('status', ['open', 'closed'])->default('open');

            $table->text('last_message')->nullable();
            $table->timestamp('last_message_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
