<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-off clear-out of every link and activity record, before links started
 * expiring. User accounts are kept.
 */
class DeleteExistingLinksAndActivity extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Activity first: it references links through a foreign key.
        DB::table('activity')->delete();
        DB::table('links')->delete();
    }

    /**
     * Reverse the migrations.
     *
     * Deleted rows can't be restored, so this does nothing.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
