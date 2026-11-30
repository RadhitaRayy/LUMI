<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 24); // image | document | generated_image
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->longText('extracted_text')->nullable();
            $table->text('prompt')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('message_id');
        });

        Schema::table('app_settings', function (Blueprint $table) {
            $table->boolean('image_gen_enabled')->default(false)->after('web_search_enabled');
            $table->string('image_gen_driver', 32)->nullable()->after('image_gen_enabled');
            $table->string('image_gen_model', 160)->nullable()->after('image_gen_driver');
            $table->text('image_gen_api_key')->nullable()->after('image_gen_model');
            $table->string('image_gen_account_id', 120)->nullable()->after('image_gen_api_key');
            $table->decimal('image_gen_credits', 8, 2)->default(5.00)->after('image_gen_account_id');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn([
                'image_gen_enabled',
                'image_gen_driver',
                'image_gen_model',
                'image_gen_api_key',
                'image_gen_account_id',
                'image_gen_credits',
            ]);
        });

        Schema::dropIfExists('attachments');
    }
};
