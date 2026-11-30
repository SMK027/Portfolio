<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\TerminalCommand;
use App\Models\User;
use App\Support\TerminalBuiltins;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TerminalCommandTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    public function test_admin_manages_custom_commands(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.terminal-commands.index'))->assertOk()->assertSee('Commandes intégrées');

        $this->actingAs($admin)->post(route('admin.terminal-commands.store'), [
            'name' => 'cafe', 'aliases' => 'coffee, kawa', 'description' => 'un café ?', 'type' => 'text',
            'content' => 'Voilà ton café, {user} ☕', 'is_active' => '1', 'is_hidden' => '1',
        ])->assertRedirect(route('admin.terminal-commands.index'));

        $command = TerminalCommand::sole();
        $this->assertSame(['coffee', 'kawa'], $command->aliasList());

        // Nom invalide, alias déjà pris, alias récursif, lien sans protocole.
        $this->actingAs($admin)->post(route('admin.terminal-commands.store'), ['name' => 'Bad Name', 'type' => 'text', 'content' => 'x'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.terminal-commands.store'), ['name' => 'the', 'aliases' => 'kawa', 'type' => 'text', 'content' => 'x'])->assertSessionHasErrors('aliases');
        $this->actingAs($admin)->post(route('admin.terminal-commands.store'), ['name' => 'boucle', 'type' => 'alias', 'target' => 'boucle'])->assertSessionHasErrors('target');
        $this->actingAs($admin)->post(route('admin.terminal-commands.store'), ['name' => 'lien', 'type' => 'link', 'target' => 'javascript:alert(1)'])->assertSessionHasErrors('target');

        $this->get(route('terminal'))->assertOk()->assertSee('"name":"cafe"', false)->assertSee('Voilà ton café', false)->assertDontSee('"description":"un caf');
    }

    public function test_builtins_can_be_disabled_hidden_and_edited(): void
    {
        $this->actingAs($this->admin())->put(route('admin.terminal-commands.builtins'), [
            'welcome'  => 'Salut {nom} !',
            'builtins' => [
                'help' => [],                                           // verrouillée : reste active
                'sudo' => ['enabled' => '1', 'message' => 'Non, {user}.'],
                'rm'   => [],                                           // décochée : désactivée
                'ls'   => ['enabled' => '1', 'hidden' => '1', 'description' => 'lister'],
            ],
        ])->assertRedirect();

        $settings = TerminalBuiltins::settings();
        $this->assertTrue($settings['help']['enabled']);
        $this->assertFalse($settings['rm']['enabled']);
        $this->assertTrue($settings['ls']['hidden']);
        $this->assertSame('Non, {user}.', $settings['sudo']['message']);
        $this->assertSame('Salut {nom} !', TerminalBuiltins::welcome());
        $this->get(route('terminal'))->assertSee('Salut {nom} !', false);
    }

    public function test_hidden_command_unlocks_secret_achievement_only_if_it_exists(): void
    {
        $browser = ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0'];
        TerminalCommand::create(['name' => 'xyzzy', 'aliases' => 'plugh', 'type' => 'text', 'content' => 'Rien ne se passe.', 'is_hidden' => true, 'is_active' => true]);

        $this->postJson(route('terminal.secret'), ['name' => 'inexistante'], $browser)->assertOk();
        $this->assertSame(0, Achievement::where('title', 'Initié')->sole()->unlocks()->count());

        $this->postJson(route('terminal.secret'), ['name' => 'plugh'], $browser)->assertOk();
        $this->assertSame(1, Achievement::where('title', 'Initié')->sole()->unlocks()->count());
    }
}
