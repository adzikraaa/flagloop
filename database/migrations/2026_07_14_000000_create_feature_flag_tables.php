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
        Schema::create('flags', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('default_enabled')->default(false);
            $table->unsignedTinyInteger('rollout_percentage')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('flag_targeting_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flag_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['email_domain', 'user_id_list']);
            $table->text('value');
        });

        Schema::create('flag_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('action');
            $table->json('before_value')->nullable();
            $table->json('after_value')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->enum('environment', ['dev', 'staging', 'prod']);
            $table->string('key_hash');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('flag_audit_logs');
        Schema::dropIfExists('flag_targeting_rules');
        Schema::dropIfExists('flags');
    }
};
