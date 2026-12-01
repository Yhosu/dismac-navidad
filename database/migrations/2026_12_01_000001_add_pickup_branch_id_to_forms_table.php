<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->uuid('pickup_branch_id')->nullable()->after('branch_id');
            $table->foreign('pickup_branch_id')->references('id')->on('branchs')->onDelete('set null');
            $table->index('pickup_branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropForeign(['pickup_branch_id']);
            $table->dropIndex(['pickup_branch_id']);
            $table->dropColumn('pickup_branch_id');
        });
    }
};
