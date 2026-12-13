<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->text('message');
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('claims', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number')->nullable()->unique();
            $t->string('category'); // payment|whatsapp|subscription|technical|other
            $t->string('subject');
            $t->string('status')->default('open')->index(); // open|in_progress|resolved
            $t->dateTime('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('claim_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('claim_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('author_role'); // vendor|admin
            $t->text('body');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_messages');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('contact_messages');
    }
};
