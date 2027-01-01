<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_guard_numbers', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('print', 64)->unique();
            $table->dateTime('dies_at');
            $table->dateTime('used_at')->nullable();
            $table->unsignedBigInteger('used_by')->nullable();
            $table->timestamps();
        });
        Schema::table('ext_bloxent_guard_people', fn (Blueprint $table) => $table->unsignedTinyInteger('passes')->default(0)->after('is_fine'));
        Schema::table('ext_bloxent_guard_wishes', fn (Blueprint $table) => $table->string('kind', 10)->default('own')->after('user_id'));
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_guard_numbers');
        Schema::table('ext_bloxent_guard_people', fn (Blueprint $table) => $table->dropColumn('passes'));
        Schema::table('ext_bloxent_guard_wishes', fn (Blueprint $table) => $table->dropColumn('kind'));
    }
};
