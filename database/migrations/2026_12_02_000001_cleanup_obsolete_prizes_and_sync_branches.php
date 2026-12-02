<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prizes')) {
            $obsoletePrizeIds = DB::table('prizes')
                ->whereIn('name', ['Premio 3000 Bs', 'Premio 250 Bs'])
                ->pluck('id');

            foreach ($obsoletePrizeIds as $prizeId) {
                $hasForms = Schema::hasTable('forms')
                    && DB::table('forms')->where('prize_id', $prizeId)->exists();

                if (! $hasForms) {
                    if (Schema::hasTable('prize_stock_history')) {
                        DB::table('prize_stock_history')->where('prize_id', $prizeId)->delete();
                    }
                    if (Schema::hasTable('prize_branch')) {
                        DB::table('prize_branch')->where('prize_id', $prizeId)->delete();
                    }
                    DB::table('prizes')->where('id', $prizeId)->delete();
                } else {
                    DB::table('prizes')->where('id', $prizeId)->update(['active' => false]);
                }
            }
        }

        if (Schema::hasTable('branchs')) {
            DB::table('branchs')
                ->where('name', 'MONTERO HIPERMAXI')
                ->update(['city' => 'Santa Cruz']);

            $elTornoIds = DB::table('branchs')
                ->where('name', 'Av. República Nro 3135 (El Torno)')
                ->pluck('id');

            foreach ($elTornoIds as $branchId) {
                $hasForms = Schema::hasTable('forms')
                    && (DB::table('forms')->where('branch_id', $branchId)->exists()
                        || (Schema::hasColumn('forms', 'pickup_branch_id') && DB::table('forms')->where('pickup_branch_id', $branchId)->exists()));

                if (! $hasForms) {
                    if (Schema::hasTable('users')) {
                        DB::table('users')->where('branch_id', $branchId)->update(['branch_id' => null]);
                    }
                    if (Schema::hasTable('prize_stock_history')) {
                        DB::table('prize_stock_history')->where('branch_id', $branchId)->delete();
                    }
                    if (Schema::hasTable('prize_branch')) {
                        DB::table('prize_branch')->where('branch_id', $branchId)->delete();
                    }
                    DB::table('branchs')->where('id', $branchId)->delete();
                }
            }
        }
    }

    public function down(): void {}
};
