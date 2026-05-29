<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSentQtyToJobCardItems extends Migration
{
    public function up()
    {
        Schema::table('job_card_items', function (Blueprint $table) {
            $table->decimal('sent_qty', 12, 2)->default(0)->after('required_qty');
        });
    }

    public function down()
    {
        Schema::table('job_card_items', function (Blueprint $table) {
            $table->dropColumn('sent_qty');
        });
    }
}
