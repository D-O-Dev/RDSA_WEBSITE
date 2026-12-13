<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Edition;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\ParticipationService;
use App\Services\ReservationReviewService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPendingReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_request_with_its_pending_ticket_still_offers_validation_to_admin(): void
    {
        $edition = Edition::create(['number' => 3, 'name' => 'RDSA 3', 'slug' => 'rdsa-3', 'theme' => 'Réveil', 'starts_at' => now()->addMonths(2), 'venue' => 'Yopougon', 'is_active' => true, 'is_published' => true, 'is_archived' => false]);
        $record = app(ParticipationService::class)->create(['edition_id' => $edition->id, 'submission_token' => (string) Str::uuid(), 'full_name' => 'Awa Kouassi', 'phone' => '0707070707', 'whatsapp_opt_in' => false, 'has_attended_before' => false]);
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        $this->assertDatabaseHas('tickets', ['participation_id' => $record->id, 'status' => 'pending']);
        $this->actingAs($admin)->get('/admin/participations')->assertOk()
            ->assertSee('Valider et émettre')
            ->assertSee('Refuser la demande');
    }

    public function test_admin_can_delete_an_attendance_and_the_ticket_becomes_scannable_again(): void
    {
        $edition = Edition::create(['number' => 3, 'name' => 'RDSA 3', 'slug' => 'rdsa-3', 'theme' => 'Réveil', 'starts_at' => now()->addMonths(2), 'venue' => 'Yopougon', 'is_active' => true, 'is_published' => true, 'is_archived' => false]);
        $record = app(ParticipationService::class)->create(['edition_id' => $edition->id, 'submission_token' => (string) Str::uuid(), 'full_name' => 'Awa Kouassi', 'phone' => '0707070707', 'whatsapp_opt_in' => false, 'has_attended_before' => false]);
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true, 'password' => Hash::make('Demo-Password-123!')]);
        app(ReservationReviewService::class)->review($record, $admin, 'approve');
        $ticket = $record->fresh()->tickets->first();
        app(CheckInService::class)->confirm($ticket->reference, $edition->id, $admin);
        $attendance = Attendance::firstOrFail();

        $this->actingAs($admin)->delete('/admin/attendances/' . $attendance->id, ['current_password' => 'mauvais', 'reason' => 'Erreur'])->assertSessionHasErrors('current_password');
        $this->delete('/admin/attendances/' . $attendance->id, ['current_password' => 'Demo-Password-123!', 'reason' => 'Erreur de scan'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'valid']);
        $this->assertDatabaseHas('participations', ['id' => $record->id]);
    }
}

