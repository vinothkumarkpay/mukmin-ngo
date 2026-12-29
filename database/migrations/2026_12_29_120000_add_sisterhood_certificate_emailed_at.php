<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSisterhoodCertificateEmailedAt extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('sisterhood_registrations', 'certificate_emailed_at')) {
            return;
        }

        Schema::table('sisterhood_registrations', function (Blueprint $table) {
            $table->timestamp('certificate_emailed_at')->nullable()->after('attended_at');
        });
    }

    public function down()
    {
        if (! Schema::hasColumn('sisterhood_registrations', 'certificate_emailed_at')) {
            return;
        }

        Schema::table('sisterhood_registrations', function (Blueprint $table) {
            $table->dropColumn('certificate_emailed_at');
        });
    }
}
