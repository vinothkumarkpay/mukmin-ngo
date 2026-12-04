<?php

namespace Tests\Feature;

use App\Models\ReachingStarsRegistration;
use App\Models\ReachingStarsSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReachingStarsSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'welfare.reaching_stars.form_url' => 'https://docs.google.com/forms/d/e/example/viewform',
            'welfare.reaching_stars.spreadsheet_id' => null,
            'welfare.reaching_stars.service_account_json' => null,
            'welfare.reaching_stars.service_account_json_base64' => null,
        ]);
    }

    public function test_guest_is_sent_to_the_admin_login(): void
    {
        $this->get(route('welfare.admin.reaching-stars.index'))
            ->assertRedirect(route('welfare.admin.login'));
    }

    public function test_admin_can_upload_a_response_csv_and_open_the_registration(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('welfare.admin.reaching-stars.index'))
            ->assertOk()
            ->assertSee('Reaching For The Stars', false)
            ->assertSee('Sync now', false);

        $this->from(route('welfare.admin.reaching-stars.index'))
            ->post(route('welfare.admin.reaching-stars.import'), [
                'file' => UploadedFile::fake()->createWithContent('responses.csv', $this->responseCsv()),
            ])->assertRedirect(route('welfare.admin.reaching-stars.index'));

        $this->assertDatabaseCount('reaching_stars_registrations', 2);

        $child = ReachingStarsRegistration::query()->where('child_name', 'Ahmad bin Ali')->first();
        $this->assertNotNull($child);
        $this->assertSame('Parents', $child->relationship);
        $this->assertSame('Ali bin Abu', $child->father_name);
        $this->assertSame('800101-01-1234', $child->father_nric);
        $this->assertSame('Siti binti Omar', $child->mother_name);
        $this->assertSame('150101-14-1111', $child->child_nric);
        $this->assertSame('SK Contoh', $child->school_name);
        $this->assertSame('Selangor', $child->state);
        $this->assertSame('M', $child->tshirt_size);
        $this->assertNull($child->guardian_name);
        $this->assertSame('2026-12-03 10:15:00', $child->submitted_at->format('Y-m-d H:i:s'));

        $guardian = ReachingStarsRegistration::query()->where('child_name', 'Nur Aisyah')->first();
        $this->assertSame('Guardian', $guardian->relationship);
        $this->assertSame('Grandmother', $guardian->guardian_relation);
        $this->assertNull($guardian->father_name);

        $this->get(route('welfare.admin.reaching-stars.index'))
            ->assertOk()
            ->assertSee('Ahmad bin Ali', false)
            ->assertSee('Nur Aisyah', false);

        $this->get(route('welfare.admin.reaching-stars.show', $child))
            ->assertOk()
            ->assertSee('SK Contoh', false)
            ->assertSee('0123456789', false);
    }

    public function test_uploading_the_same_csv_again_updates_the_existing_row(): void
    {
        $this->actingAs(User::factory()->create());
        $csv = str_replace('Teacher', 'Lecturer', $this->responseCsv());

        $this->post(route('welfare.admin.reaching-stars.import'), [
            'file' => UploadedFile::fake()->createWithContent('responses.csv', $this->responseCsv()),
        ])->assertSessionHas('success');

        $this->post(route('welfare.admin.reaching-stars.import'), [
            'file' => UploadedFile::fake()->createWithContent('responses.csv', $csv),
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('reaching_stars_registrations', 2);
        $this->assertSame(
            'Lecturer',
            ReachingStarsRegistration::query()->where('child_name', 'Ahmad bin Ali')->value('father_occupation')
        );
    }

    public function test_form_link_is_rejected_and_a_sheet_link_can_be_synced(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('welfare.admin.reaching-stars.settings'), [
            'spreadsheet' => 'https://docs.google.com/forms/d/e/1FAIpQLScr6DaGG5g9Y_sYrIx1n3MYcZwbdXqDPUW7nsz7Gfn44Ufyag/viewform',
        ])->assertSessionHas('error');

        $this->assertNull(ReachingStarsSetting::query()->value('spreadsheet_id'));

        $this->post(route('welfare.admin.reaching-stars.settings'), [
            'spreadsheet' => 'https://docs.google.com/spreadsheets/d/abc123456789012345678901/edit#gid=0',
        ])->assertSessionHas('success');

        $this->assertSame('abc123456789012345678901', ReachingStarsSetting::query()->value('spreadsheet_id'));

        Http::fake([
            '*' => Http::response($this->responseCsv(), 200, ['Content-Type' => 'text/csv']),
        ]);

        $this->post(route('welfare.admin.reaching-stars.sync'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reaching_stars_registrations', [
            'child_name' => 'Ahmad bin Ali',
            'spreadsheet_id' => 'abc123456789012345678901',
            'sheet_row' => 2,
        ]);
    }

    public function test_sync_explains_when_google_keeps_the_sheet_private(): void
    {
        $this->actingAs(User::factory()->create());

        ReachingStarsSetting::current()->forceFill([
            'spreadsheet_id' => 'abc123456789012345678901',
        ])->save();

        Http::fake([
            '*' => Http::response('<html><head><title>Sign in</title></head><body>accounts.google.com</body></html>', 200),
        ]);

        $this->post(route('welfare.admin.reaching-stars.sync'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reaching_stars_registrations', 0);
        $this->assertSame('error', ReachingStarsSetting::query()->value('last_sync_status'));
    }

    private function responseCsv(): string
    {
        $header = 'Timestamp,Relationship with child,Father\'s Name,NRIC,Age,Phone Number,Occupation,Mother\'s Name,NRIC,Age,Phone Number,Occupation,Guardian\'s Name,"Relation\'s (e.g grandparent, uncle, etc)",NRIC,Age,Phone Number,Occupation,Child\'s Name,NRIC,Age,School Name,State,T-Shirt Size';
        $parent = '03/12/2026 10:15:00,Parents,Ali bin Abu,800101-01-1234,45,0123456789,Teacher,Siti binti Omar,850202-02-5678,40,0198765432,Nurse,,,,,,,Ahmad bin Ali,150101-14-1111,10,SK Contoh,Selangor,M';
        $guardian = '03/12/2026 11:00:00,Guardian,,,,,,,,,,,"Datin Rohani","Grandmother",600101-01-9999,65,0130000000,Retired,Nur Aisyah,160202-14-2222,9,SK Harmoni,Kuala Lumpur,S';

        return $header."\n".$parent."\n".$guardian."\n";
    }
}
