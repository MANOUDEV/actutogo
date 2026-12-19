
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 100);
            $table->string('form_key', 100)->nullable();
            $table->string('severity', 20)->default('warning');
            $table->char('ip_hash', 64)->nullable();
            $table->char('user_agent_hash', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('event');
            $table->index('form_key');
            $table->index('severity');
            $table->index('created_at');
            $table->index('ip_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_logs');
    }
};
