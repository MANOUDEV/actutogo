
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('provider', 30);
            $table->string('provider_user_id', 191);

            $table->string('provider_email')->nullable();
            $table->boolean('provider_email_verified')->default(false);

            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'provider_user_id'],
                'social_accounts_provider_user_unique'
            );

            $table->unique(
                ['user_id', 'provider'],
                'social_accounts_user_provider_unique'
            );

            $table->index('provider_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
