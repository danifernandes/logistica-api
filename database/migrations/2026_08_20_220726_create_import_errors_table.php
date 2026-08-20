<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_errors', function (Blueprint $table) {
            $table->id();
            $table->string('source_file');
            $table->unsignedBigInteger('line_number');
            $table->string('raw_line', 255);
            $table->string('error_message', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index('source_file');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_errors');
    }
};