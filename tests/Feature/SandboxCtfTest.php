<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\AchievementVisitor;
use App\Models\Page;
use App\Services\Achievements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SandboxCtfTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0'];

    protected function setUp(): void
    {
        parent::setUp();
        Page::where('key', 'machine-ssh')->update(['status' => Page::PUBLIC]);
        Page::flushCache();
    }

    private function asVisitor(): static
    {
        return $this->withCredentials()->withCookie(Achievements::COOKIE, AchievementVisitor::sole()->token);
    }

    public function test_hints_reduce_points_and_flags_are_scored_once(): void
    {
        $this->get(route('sandbox.show'), self::BROWSER)->assertOk()->assertSee('Défis CTF');

        $this->postJson(route('sandbox.ctf.hint'), ['number' => 1], self::BROWSER)->assertOk()
            ->assertJsonPath('challenges.0.hintsLeft', 1)
            ->assertJsonPath('challenges.0.available', 75);

        $this->asVisitor()->postJson(route('sandbox.ctf.submit'), ['number' => 1, 'flag' => 'FLAG{faux}'], self::BROWSER)->assertUnprocessable();
        $this->asVisitor()->postJson(route('sandbox.ctf.submit'), ['number' => 1, 'flag' => ' FLAG{b4se64_n3st_p4s_du_chiffr3m3nt} '], self::BROWSER)
            ->assertOk()->assertJsonPath('score', 75)->assertJsonPath('challenges.0.solved', true);

        // Deuxième validation et indice après résolution : sans effet.
        $this->asVisitor()->postJson(route('sandbox.ctf.hint'), ['number' => 1], self::BROWSER)->assertOk();
        $this->asVisitor()->postJson(route('sandbox.ctf.submit'), ['number' => 1, 'flag' => 'FLAG{b4se64_n3st_p4s_du_chiffr3m3nt}'], self::BROWSER)
            ->assertOk()->assertJsonPath('score', 75);

        $this->asVisitor()->postJson(route('sandbox.ctf.submit'), ['number' => 6, 'flag' => 'FLAG{f1nd_n3w3rmt_3t_l3_b0g_d3_l_4n_2000}'], self::BROWSER)
            ->assertOk()->assertJsonPath('score', 275);

        $this->assertSame(1, Achievement::where('title', 'Premier drapeau')->sole()->unlocks()->count());
    }

    public function test_every_flag_matches_its_hash(): void
    {
        $flags = [
            1 => 'FLAG{b4se64_n3st_p4s_du_chiffr3m3nt}', 2 => 'FLAG{r0t13_c_3st_d3_l_h1st01r3}', 3 => 'FLAG{l_h1st0r1qu3_n_0ubl13_r13n}',
            4 => 'FLAG{m4tr10chk4_d3_f0rm4ts}', 5 => 'FLAG{gr3p_4_tr4v3rs_l3s_b1n41r3s}', 6 => 'FLAG{f1nd_n3w3rmt_3t_l3_b0g_d3_l_4n_2000}',
        ];
        foreach ($flags as $number => $flag) {
            $this->assertTrue(\App\Achievements\SandboxCtf::check($number, $flag), "Drapeau {$number}");
            $this->assertStringContainsString($flag, file_get_contents(base_path('sandbox/ssh/ctf/build.sh')));
        }
    }
}
