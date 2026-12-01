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
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropForeign(['widthraw_method_id']);
            $table->renameColumn('widthraw_method_id', 'withdraw_method_id');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreign('withdraw_method_id')->references('id')->on('withdraw_methods');
            $table->foreignId('payment_method_id')->nullable()->change();
            $table->foreignId('proposal_id')->nullable()->change();
            $table->string('provider_ref', 100)->nullable()->change();
            $table->foreignId('withdraw_method_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('transactions')->whereNull('payment_method_id')
            ->orWhereNull('proposal_id')
            ->orWhereNull('provider_ref')
            ->orWhereNull('withdraw_method_id')
            ->exists()) {
            throw new RuntimeException('Transaction data prevents restoring the original required columns.');
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropForeign(['withdraw_method_id']);
            $table->renameColumn('withdraw_method_id', 'widthraw_method_id');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreign('widthraw_method_id')->references('id')->on('withdraw_methods');
            $table->foreignId('payment_method_id')->nullable(false)->change();
            $table->foreignId('proposal_id')->nullable(false)->change();
            $table->string('provider_ref', 100)->nullable(false)->change();
        });
    }
};
