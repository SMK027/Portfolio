<?php

namespace Tests\Feature;

use App\Mail\ContactMessageReceived;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Skill;
use App\Models\User;
use App\Services\Supervision;
use App\Services\ThrottleSupervision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\FakesSupervision;
use Tests\TestCase;

class MobileSupervisionTest extends TestCase
{
    use FakesSupervision, RefreshDatabase;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->staff = User::factory()->create(['global_role' => 'staff', 'permissions' => ['skills.read'], 'is_active' => true]);
    }

    public function test_operation_is_replayed_after_mobile_approval(): void
    {
        $this->fakeSupervisor(['skills.write']);
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go'])->assertRedirect(route('supervision.show'));
        $this->get(route('supervision.show'))->assertSee('Valider sur mobile');

        $this->post(route('supervision.mobile'), ['username' => 'chef'])->assertRedirect(route('supervision.show'));
        $this->get(route('supervision.show'))->assertSee('En attente de sa réponse', false)->assertSee(route('supervision.mobile.status'));
        $this->getJson(route('supervision.mobile.status'))->assertExactJson(['state' => 'pending']);
        $this->get(route('supervision.mobile.resume'))->assertRedirect(route('supervision.show')); // toujours en attente

        // Une demande par opération en attente ; le superviseur approuve.
        $operations = session(Supervision::PENDING_KEY)['operations'];
        foreach (array_keys($operations) as $i) {
            $this->supervision->respond('fake-'.$i);
        }
        $this->getJson(route('supervision.mobile.status'))->assertJson(['state' => 'approved', 'url' => route('supervision.mobile.resume')]);

        $html = $this->get(route('supervision.mobile.resume'))->assertOk()->getContent();
        preg_match('/action="([^"]+)" id="supervision-replay"/', $html, $action);
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $html, $m, PREG_SET_ORDER);
        $this->post(html_entity_decode($action[1]), collect($m)->mapWithKeys(fn ($f) => [html_entity_decode($f[1]) => html_entity_decode($f[2])])->all())->assertRedirect();

        $this->assertSame('Go', Skill::sole()->name);
        $granted = AuditLog::where('action', 'supervision.granted')->sole();
        $this->assertSame('mobile', $granted->meta['méthode']);
        $this->assertSame(['skills.write'], $granted->meta['opérations']);
        // Reprise à usage unique.
        $this->get(route('supervision.mobile.resume'))->assertRedirect(route('supervision.show'));
    }

    public function test_refusal_and_unknown_device(): void
    {
        $this->fakeSupervisor(['skills.write']);
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go']);

        // Superviseur sans appareil enrôlé : erreur sur le formulaire mobile.
        $this->post(route('supervision.mobile'), ['username' => 'inconnu'])->assertSessionHasErrors('username', null, 'mobile');
        $this->assertNull(Supervision::mobilePending(app('request'), 'operation'));
        // Un badge n'a pas sa place ici.
        $this->post(route('supervision.mobile'), ['username' => 'SV:chef.1.'.str_repeat('a', 22)])->assertSessionHasErrors('username', null, 'mobile');

        $this->post(route('supervision.mobile'), ['username' => 'chef']);
        foreach (array_keys(session(Supervision::PENDING_KEY)['operations']) as $i) {
            $this->supervision->respond('fake-'.$i, false);
        }
        $this->getJson(route('supervision.mobile.status'))->assertJson(['state' => 'denied', 'message' => 'Le superviseur a refusé l\'opération.']);
        $this->get(route('supervision.show'))->assertSee('Le superviseur a refusé l&#039;opération.', false);
        $this->assertSame(0, Skill::count());
        $this->assertSame('refus sur mobile : refused', AuditLog::where('action', 'supervision.failed')->latest('id')->first()->meta['raison']);
    }

    public function test_option_can_be_disabled_and_request_cancelled(): void
    {
        $this->fakeSupervisor(['skills.write']);
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go']);
        $this->post(route('supervision.mobile'), ['username' => 'chef']);
        $this->delete(route('supervision.mobile.cancel'))->assertRedirect(route('supervision.show'));
        $this->get(route('supervision.show'))->assertSee('Valider sur mobile');

        config(['supervision.ui.mobile' => false]);
        $this->get(route('supervision.show'))->assertDontSee('Valider sur mobile');
        $this->post(route('supervision.mobile'), ['username' => 'chef']);
        $this->assertNull(Supervision::mobilePending(app('request'), 'operation'));
    }

    public function test_throttled_request_is_unblocked_from_mobile(): void
    {
        $this->fakeSupervisor([ThrottleSupervision::OPERATION]);
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post(route('contact.store'), ['first_name' => 'Ada']);
        }
        $response->assertStatus(429)->assertSee('Valider sur mobile');

        $this->post(route('throttle-supervision.mobile'), ['username' => 'chef'])->assertRedirect(route('throttle-supervision.show'));
        $this->supervision->respond('fake-0');
        $this->get(route('throttle-supervision.mobile.resume'))->assertOk()->assertSee('value="Ada"', false)->assertSee(ThrottleSupervision::BYPASS_FIELD);
    }

    public function test_contact_message_is_sent_after_mobile_approval(): void
    {
        $this->fakeSupervisor(['contact.skip_verification']);
        $this->post('/contact', [
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
            'subject' => 'Proposition de stage', 'message' => 'Bonjour, votre profil nous intéresse beaucoup.', 'consent' => '1',
        ]);
        $this->get('/contact/verification')->assertSee('Valider sur mobile');

        $this->post(route('contact.supervise.mobile'), ['username' => 'chef'])->assertRedirect(route('contact.verification'));
        $this->supervision->respond('fake-0');
        $this->get(route('contact.supervise.mobile.resume'))->assertRedirect(route('contact.show'))->assertSessionHas('success');

        $this->assertSame(1, ContactMessage::count());
        Mail::assertSent(ContactMessageReceived::class);
        $this->assertSame('mobile', AuditLog::where('action', 'supervision.granted')->sole()->meta['méthode']);
    }
}
