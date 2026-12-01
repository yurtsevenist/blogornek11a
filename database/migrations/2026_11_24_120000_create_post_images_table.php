<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('post_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('upload_token')->index();
            $table->string('path')->unique();
            $table->timestamps();

            $table->index(['post_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('post_images');
    }
};
