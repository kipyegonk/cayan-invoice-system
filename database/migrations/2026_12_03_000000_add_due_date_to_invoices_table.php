<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->date('due_date')->nullable();
        });

        // Existing invoices: due 14 days after they were created
        DB::table('invoices')->whereNull('due_date')->orderBy('id')->each(function ($row) {
            DB::table('invoices')->where('id', $row->id)->update([
                'due_date' => Carbon::parse($row->created_at)->addDays(14)->toDateString(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });
    }
};
