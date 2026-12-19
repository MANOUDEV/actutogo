
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('short_title');
        });

        DB::table('publications')
            ->select('id', 'title')
            ->orderBy('id')
            ->chunkById(200, function ($publications) {
                foreach ($publications as $publication) {
                    $baseSlug = Str::slug($publication->title) ?: 'article';
                    $slug = $baseSlug;
                    $counter = 2;

                    while (DB::table('publications')->where('slug', $slug)->exists()) {
                        $slug = $baseSlug . '-' . $counter;
                        $counter++;
                    }

                    DB::table('publications')
                        ->where('id', $publication->id)
                        ->update(['slug' => $slug]);
                }
            });

        Schema::table('publications', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
