<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Franchise model's $fillable/$casts have always referenced
     * `opening_date` and `notes`, and FranchiseController::update() already
     * validated and tried to write them — but the column never existed, so
     * any save that touched either field crashed with "Column not found".
     */
    public function up(): void
    {
        Schema::table('franchises', function (Blueprint $table) {
            $table->date('opening_date')->nullable()->after('phone');
            $table->text('notes')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('franchises', function (Blueprint $table) {
            $table->dropColumn(['opening_date', 'notes']);
        });
    }
};
