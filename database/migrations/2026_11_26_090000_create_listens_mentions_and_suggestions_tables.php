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
        Schema::create('listens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('life_event')->nullable();
            $table->json('keywords');
            $table->timestamps();
        });

        Schema::create('mentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform');
            $table->string('external_id');
            $table->string('author_name');
            $table->string('author_handle');
            $table->text('body');
            $table->string('url');
            $table->timestamp('posted_at')->nullable();
            $table->boolean('sensitive')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'platform', 'external_id']);
        });

        Schema::create('suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mention_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->string('status')->default('new');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique('mention_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suggestions');
        Schema::dropIfExists('mentions');
        Schema::dropIfExists('listens');
    }
};
