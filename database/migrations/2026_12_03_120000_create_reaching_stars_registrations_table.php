<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateReachingStarsRegistrationsTable extends Migration
{
    public function up()
    {
        Schema::create('reaching_stars_settings', function (Blueprint $table) {
            $table->id();
            $table->string('spreadsheet_id')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_status', 20)->nullable();
            $table->text('last_sync_message')->nullable();
            $table->timestamps();
        });

        Schema::create('reaching_stars_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 64)->unique();
            $table->string('spreadsheet_id')->nullable()->index();
            $table->unsignedInteger('sheet_row')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('relationship')->nullable();
            $table->string('respondent_email')->nullable();
            $table->string('father_name')->nullable();
            $table->string('father_nric')->nullable();
            $table->string('father_age')->nullable();
            $table->string('father_phone')->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_nric')->nullable();
            $table->string('mother_age')->nullable();
            $table->string('mother_phone')->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relation')->nullable();
            $table->string('guardian_nric')->nullable();
            $table->string('guardian_age')->nullable();
            $table->string('guardian_phone')->nullable();
            $table->string('guardian_occupation')->nullable();
            $table->string('child_name')->nullable();
            $table->string('child_nric')->nullable();
            $table->string('child_age')->nullable();
            $table->string('school_name')->nullable();
            $table->string('state')->nullable();
            $table->string('tshirt_size')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['spreadsheet_id', 'sheet_row']);
            $table->index('submitted_at');
        });

        $now = now();
        $permissions = [
            [
                'slug' => 'reaching_stars.view',
                'label' => 'View Reaching For The Stars registrations',
                'group' => 'Reaching For The Stars',
                'description' => 'View programme registrations downloaded from the Google Form.',
            ],
            [
                'slug' => 'reaching_stars.sync',
                'label' => 'Sync Reaching For The Stars registrations',
                'group' => 'Reaching For The Stars',
                'description' => 'Connect the Google response sheet and download or upload registrations.',
            ],
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $permission['slug']],
                $permission + ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down()
    {
        Schema::dropIfExists('reaching_stars_registrations');
        Schema::dropIfExists('reaching_stars_settings');

        DB::table('permissions')->whereIn('slug', [
            'reaching_stars.view',
            'reaching_stars.sync',
        ])->delete();
    }
}
