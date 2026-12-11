<?php

use App\Models\VehicleCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_categories', function (Blueprint $table) {
            $table->string('board_type', 20)->nullable();
        });

        foreach (DB::table('vehicle_categories')->get(['id', 'name']) as $category) {
            DB::table('vehicle_categories')
                ->where('id', $category->id)
                ->update(['board_type' => VehicleCategory::guessBoardType((string) $category->name)]);
        }
    }

    public function down(): void
    {
        Schema::table('vehicle_categories', function (Blueprint $table) {
            $table->dropColumn('board_type');
        });
    }
};
