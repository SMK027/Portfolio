<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Certification;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Services\Supervision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\FakesSupervisionPlatform;
use Tests\TestCase;

class SupervisionTest extends TestCase
{
    use FakesSupervisionPlatform, RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->fakeSupervisionPlatform();
        $this->admin = User::factory()->admin()->create();
        $this->staff = User::factory()->create(['global_role' => 'staff', 'permissions' => ['skills.read', 'projects.read'], 'is_active' => true]);
    }

    protected function supervisor(array $permissions = ['skills.write', 'skills.delete', 'projects.write', 'certifications.read', 'articles.delete'], string $identifier = 'chef', bool $active = true): void
    {
        $this->platformSupervisor($permissions, $identifier, active: $active);
    }

    /** Valide la requête en attente et renvoie [action, champs] du formulaire de rejeu. */
    protected function approve(string $pin = '4821'): array
    {
        $html = $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => $pin])->assertOk()->getContent();
        preg_match('/action="([^"]+)" id="supervision-replay"/', $html, $action);
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $html, $m, PREG_SET_ORDER);

        return [html_entity_decode($action[1]), collect($m)->mapWithKeys(fn ($f) => [html_entity_decode($f[1]) => html_entity_decode($f[2])])->all()];
    }

    public function test_unauthorized_form_is_held_validated_once_and_replayed(): void
    {
        $this->supervisor();
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Kubernetes', 'category' => 'DevOps'])
            ->assertRedirect(route('supervision.show'));
        $this->assertSame(0, Skill::count());
        $this->get(route('supervision.show'))->assertOk()->assertSee('POST /admin/competences', false);

        $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '0000'])->assertSessionHasErrors('pin');
        $this->assertNotNull(AuditLog::where('action', 'supervision.failed')->first());

        [$action, $fields] = $this->approve();
        $this->assertSame('Kubernetes', $fields['name']);
        $this->assertNull(session(Supervision::PENDING_KEY)); // plus rien en session

        $this->post($action, $fields)->assertRedirect();
        $this->assertSame('Kubernetes', Skill::sole()->name);
        $this->assertNotNull(AuditLog::where('action', 'supervision.granted')->first());

        // Usage unique : rejouer le même jeton ne passe plus.
        $this->post($action, $fields)->assertRedirect(route('supervision.show'));
        $this->assertSame(1, Skill::count());
    }

    public function test_consultation_bypass_is_not_persistent(): void
    {
        $this->supervisor();
        Certification::create(['name' => 'CCNA', 'issuer' => 'Cisco', 'issued_at' => '2026-01-01']);

        $this->actingAs($this->staff)->get(route('admin.certifications.index'))->assertRedirect(route('supervision.show'));
        $redirect = $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '4821'])->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString(Supervision::BYPASS_FIELD.'=', $redirect);

        $this->get($redirect)->assertOk()->assertSee('CCNA');
        $this->get($redirect)->assertRedirect(route('supervision.show'));            // jeton consommé
        $this->get(route('admin.certifications.index'))->assertRedirect(route('supervision.show')); // rien en session
    }

    public function test_files_are_kept_and_replayed(): void
    {
        $this->supervisor();
        $this->actingAs($this->staff)->post(route('admin.projets.store'), [
            'title' => 'Supervision Zabbix', 'published_on' => '2026-09-01',
            'description' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Texte']]]]),
            'files' => [UploadedFile::fake()->create('rapport.pdf', 50, 'application/pdf')],
        ])->assertRedirect(route('supervision.show'));
        $this->assertCount(1, Storage::disk('local')->allFiles('supervision'));

        [$action, $fields] = $this->approve();
        $this->post($action, $fields)->assertRedirect()->assertSessionHasNoErrors();

        $project = Project::sole();
        $this->assertSame('rapport.pdf', $project->files()->sole()->original_name);
    }

    public function test_supervisor_restrictions(): void
    {
        $this->supervisor(['skills.write']);
        $skill = Skill::create(['name' => 'PHP']);

        // Opération qu'aucun superviseur ne peut valider : refus direct.
        $this->actingAs($this->staff)->delete(route('admin.competences.destroy', $skill))->assertForbidden();

        // Désactivé sur la plateforme entre la synchronisation et la validation.
        $this->post(route('admin.competences.store'), ['name' => 'Go'])->assertRedirect(route('supervision.show'));
        $this->platformSupervisors['chef']['active'] = false;
        $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '4821'])->assertSessionHasErrors('pin');
        $this->assertSame('superviseur désactivé', AuditLog::where('action', 'supervision.failed')->latest('id')->first()->meta['raison']);
        $this->assertSame(1, Skill::count());
    }

    public function test_each_requested_operation_is_verified_on_the_platform(): void
    {
        // L'éditeur demande plusieurs opérations : seules celles du superviseur sont accordées.
        $this->supervisor(['skills.write', 'projects.write']);
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go']);
        $pending = session(Supervision::PENDING_KEY);
        $this->approve();

        $this->assertSame($pending['operations'], array_column($this->platformCalls, 'permission'));
        $this->assertSame(['skills.write'], AuditLog::where('action', 'supervision.granted')->sole()->meta['opérations']);
        $this->assertSame($this->staff->name, $this->platformCalls[0]['actor']);
    }

    public function test_local_copy_is_used_when_the_platform_is_unreachable(): void
    {
        $this->supervisor(['skills.write']);
        $this->platformDown = true;

        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go']);
        $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '0000'])->assertSessionHasErrors('pin');
        [$action, $fields] = $this->approve();
        $this->post($action, $fields)->assertRedirect();

        $this->assertSame('Go', Skill::sole()->name);
        $this->assertSame('local', AuditLog::where('action', 'supervision.granted')->sole()->meta['source']);
        $this->assertSame(2, app(\LeoFranz\SupervisionClient\SupervisionClient::class)->store()->pendingCount()); // à remonter

        // Fallback désactivé : supervision indisponible.
        config(['supervision.fallback.enabled' => false]);
        $this->app->forgetInstance(\LeoFranz\SupervisionClient\SupervisionClient::class);
        $this->post(route('admin.competences.store'), ['name' => 'Rust']);
        $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '4821'])
            ->assertSessionHasErrors(['pin' => 'La supervision est momentanément indisponible : réessayez plus tard.']);
    }

    public function test_no_eligible_supervisor_means_plain_refusal(): void
    {
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go'])->assertForbidden();
        $this->supervisor(['projects.write']);
        $this->post(route('admin.competences.store'), ['name' => 'Go'])->assertForbidden();
    }

    public function test_contributor_and_admin_accounts(): void
    {
        $this->supervisor();
        $contributor = User::factory()->create(['global_role' => 'user']);
        $article = Article::create(['title' => 'Veille', 'author_id' => $this->admin->id, 'content' => ['blocks' => []]]);

        $this->actingAs($contributor)->delete(route('admin.articles.destroy', $article))->assertRedirect(route('supervision.show'));
        [$action, $fields] = $this->approve();
        $this->post($action, $fields)->assertRedirect();
        $this->assertModelMissing($article);

        // Jamais de bypass pour modifier un compte administrateur.
        $staff = User::factory()->create(['global_role' => 'staff', 'permissions' => ['users.read'], 'is_active' => true]);
        $this->supervisor(['users.write'], 'chef2');
        $this->actingAs($staff)->get(route('admin.utilisateurs.edit', $this->admin))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.utilisateurs.edit', $contributor))->assertRedirect(route('supervision.show'));
    }

    public function test_pin_rules_follow_the_platform(): void
    {
        $this->supervisor(['skills.write'], '0012', true);
        $this->platformSupervisors['0012']['pin'] = '123456789012';
        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go']);

        $this->post(route('supervision.store'), ['username' => '0012', 'pin' => '123'])->assertSessionHasErrors('pin');
        $this->post(route('supervision.store'), ['username' => '0012', 'pin' => '1234567890123'])->assertSessionHasErrors('pin');
        $this->assertSame([], $this->platformCalls); // refusés avant tout appel
        $this->post(route('supervision.store'), ['username' => '0012', 'pin' => '123456789012'])->assertOk();
    }

    public function test_every_supervision_step_is_logged(): void
    {
        $this->supervisor();
        $log = fn (string $action) => AuditLog::where('action', $action)->latest('id')->first();

        $this->actingAs($this->staff)->post(route('admin.competences.store'), ['name' => 'Go']);
        foreach (range(1, 5) as $i) {
            $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '0000']);
        }
        $this->assertSame(5, AuditLog::where('action', 'supervision.failed')->count());
        $this->assertSame('identifiant ou PIN invalide', $log('supervision.failed')->meta['raison']);
        $this->assertSame($this->staff->id, $log('supervision.failed')->user_id); // compte demandeur
        $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '4821'])->assertSessionHasErrors('pin');
        $this->assertNotNull($log('supervision.locked')); // verrouillé par la plateforme

        $this->supervisor(['skills.write'], 'chef2');
        $html = $this->post(route('supervision.store'), ['username' => 'chef2', 'pin' => '4821'])->assertOk()->getContent();
        preg_match('/action="([^"]+)" id="supervision-replay"/', $html, $m);
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $html, $f, PREG_SET_ORDER);
        [$action, $fields] = [html_entity_decode($m[1]), collect($f)->mapWithKeys(fn ($x) => [html_entity_decode($x[1]) => html_entity_decode($x[2])])->all()];
        $granted = $log('supervision.granted');
        $this->assertSame('chef2 (Superviseur chef2)', $granted->meta['superviseur']);
        $this->assertSame('api', $granted->meta['source']);
        $this->assertSame('POST /admin/competences', $granted->meta['requête']);

        $this->post($action, $fields);
        $used = $log('supervision.used');
        $this->assertSame(['skills.write'], $used->meta['opérations']);
        $this->assertSame('chef2 (Superviseur chef2)', $used->meta['superviseur']);

        $this->post($action, $fields); // jeton réutilisé
        $this->assertSame('jeton inconnu, expiré ou déjà utilisé', $log('supervision.rejected')->meta['raison']);

        $this->delete(route('supervision.destroy'));
        $this->assertNotNull($log('supervision.cancelled'));
        $this->assertStringNotContainsString('4821', AuditLog::all()->toJson()); // jamais le PIN
    }

    public function test_super_admin_pages_are_unlocked_by_a_supervisor_of_the_platform(): void
    {
        $superAdmin = User::factory()->create(['global_role' => 'superadmin']);
        $route = route('admin.audit.index');

        // Sans superviseur habilité : refus habituel.
        $this->actingAs($this->admin)->get($route)->assertForbidden();

        $this->supervisor(['audit.read']);
        $this->get($route)->assertRedirect(route('supervision.show'));
        $redirect = $this->post(route('supervision.store'), ['username' => 'chef', 'pin' => '4821'])->assertRedirect()->headers->get('Location');
        $this->get($redirect)->assertOk();
        $this->get($route)->assertRedirect(route('supervision.show')); // une seule requête

        // Un bot y accède de la même façon ; le super-admin, directement.
        $this->post(route('supervision.destroy'));
        $this->actingAs($this->staff)->get(route('admin.diagnostics'))->assertForbidden(); // opération non confiée au superviseur
        $this->actingAs($this->staff)->get($route)->assertRedirect(route('supervision.show'));
        $this->actingAs($superAdmin)->get($route)->assertOk();
    }

    public function test_privileged_2fa_reset_stays_closed(): void
    {
        $this->supervisor(['two_factor.reset', 'ip_bans.manage']);

        $contributor = User::factory()->create(['global_role' => 'user']);
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAs($this->admin)->delete(route('admin.utilisateurs.two-factor.reset', $otherAdmin))->assertForbidden();
        $this->delete(route('admin.utilisateurs.two-factor.reset', $contributor))->assertRedirect(route('supervision.show'));
        $this->get(route('admin.ip-bans.index'))->assertRedirect(route('supervision.show'));
    }

    public function test_read_only_accounts_see_actions_a_supervisor_can_unlock(): void
    {
        $skill = Skill::create(['name' => 'Docker', 'category' => 'DevOps']);

        // Sans superviseur : formulaire en lecture seule.
        $this->actingAs($this->staff)->get(route('admin.competences.edit', $skill))
            ->assertOk()->assertSee('Lecture seule');

        // Superviseur habilité : actions affichées, enregistrement soumis à validation.
        $this->supervisor(['skills.write']);
        $this->get(route('admin.competences.edit', $skill))
            ->assertOk()->assertDontSee('Lecture seule')->assertSee('soumis à la validation');
        $this->put(route('admin.competences.update', $skill), ['name' => 'Docker Swarm', 'category' => 'DevOps'])
            ->assertRedirect(route('supervision.show'));
        [$action, $fields] = $this->approve();
        $this->post($action, $fields)->assertRedirect();
        $this->assertSame('Docker Swarm', $skill->fresh()->name);
    }
}
