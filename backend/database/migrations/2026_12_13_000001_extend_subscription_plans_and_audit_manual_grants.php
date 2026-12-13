<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->unsignedSmallInteger('duration_days')->default(30)->after('price_xof');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('activation_type', 20)->default('registration')->after('status');
        });

        DB::table('subscriptions')
            ->whereIn('plan_id', DB::table('subscription_plans')->where('price_xof', '>', 0)->select('id'))
            ->update(['activation_type' => 'paid']);

        foreach ([
            'decouverte' => 'Commandes manuelles, limitées',
            'starter' => 'Assistant de confirmation, stats',
            'business' => 'Automatisations, livreurs, rapports',
            'equipe' => 'Multi-utilisateurs, permissions',
        ] as $slug => $description) {
            DB::table('subscription_plans')->where('slug', $slug)->whereNull('description')->update(['description' => $description]);
        }

        Schema::create('subscription_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);
            $table->string('activation_type', 20);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('reason', 40)->nullable();
            $table->string('reason_details', 160)->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_events');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('activation_type');
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['description', 'duration_days']);
        });
    }
};
