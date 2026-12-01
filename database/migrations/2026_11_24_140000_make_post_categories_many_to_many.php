<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('category_post', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['category_id', 'post_id']);
        });

        $now = now();
        DB::table('posts')->whereNotNull('category_id')->orderBy('id')->chunk(500, function ($posts) use ($now) {
            $rows = $posts->map(function ($post) use ($now) {
                return [
                    'category_id' => $post->category_id,
                    'post_id' => $post->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })->all();

            if ($rows) {
                DB::table('category_post')->insert($rows);
            }
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });
    }

    public function down()
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
        });

        foreach (DB::table('category_post')->orderBy('post_id')->get(['post_id', 'category_id']) as $pivot) {
            DB::table('posts')->where('id', $pivot->post_id)->update(['category_id' => $pivot->category_id]);
        }

        Schema::dropIfExists('category_post');
    }
};
