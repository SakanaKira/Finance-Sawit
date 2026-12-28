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
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('finance_number')->nullable()->unique();
            $table->string('account_code')->nullable();
        });

        $accounts = ['Pemasukan' => 'KM', 'Pengeluaran' => 'KP', 'Pembelian' => 'KP', 'Tanggungan' => 'KP',
            'Kasbon' => 'KK', 'Kasbon Barang' => 'KB', 'Panen' => 'KH'];
        $sequences = [];
        foreach (DB::table('receipts')->orderBy('date')->orderBy('id')->get(['id', 'type', 'date']) as $receipt) {
            $account = $accounts[$receipt->type] ?? null;
            if ($account === null) {
                continue;
            }
            $prefix = $account.'-'.str_replace('-', '', $receipt->date).'-';
            $sequences[$prefix] = ($sequences[$prefix] ?? 0) + 1;
            DB::table('receipts')->where('id', $receipt->id)->update([
                'account_code' => $account,
                'finance_number' => $prefix.str_pad((string) $sequences[$prefix], 3, '0', STR_PAD_LEFT),
                'financial_recorded' => true,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique(['finance_number']);
            $table->dropColumn(['finance_number', 'account_code']);
        });
    }
};
