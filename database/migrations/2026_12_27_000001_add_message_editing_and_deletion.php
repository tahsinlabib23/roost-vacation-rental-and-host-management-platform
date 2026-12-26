<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->string('original_body_hash', 64)->nullable();
        });

        // Keep send retries idempotent even after the sender changes/removes text.
        DB::table('messages')->select('id', 'body')->orderBy('id')->chunkById(200, function ($messages) {
            foreach ($messages as $message) {
                DB::table('messages')->where('id', $message->id)
                    ->update(['original_body_hash' => hash('sha256', $message->body)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn([
            'edited_at', 'deleted_at', 'original_body_hash',
        ]));
    }
};
