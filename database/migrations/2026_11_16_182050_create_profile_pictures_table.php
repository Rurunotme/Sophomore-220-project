<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profile_pictures', function (Blueprint $table) {
            $table->unsignedInteger('employeeID')->primary();
            $table->foreign('employeeID')->references('employeeID')->on('employees');
            $table->binary('pictureBlob');
            $table->string('imageType');
        });

        // fixed: there was a problem with image size 
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE profile_pictures MODIFY pictureBlob MEDIUMBLOB NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_pictures');
    }
};
