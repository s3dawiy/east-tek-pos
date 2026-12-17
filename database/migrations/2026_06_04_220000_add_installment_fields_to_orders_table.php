<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddInstallmentFieldsToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('orders', 'installment_count')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('installment_count')->nullable();
            });
        }
        if (!Schema::hasColumn('orders', 'repayment_duration')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('repayment_duration')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['installment_count', 'repayment_duration']);
        });
    }
}
