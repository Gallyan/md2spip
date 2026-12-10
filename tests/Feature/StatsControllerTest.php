<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Stats;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StatsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('stats');
    }

    public function test_stats_page_loads_successfully(): void
    {
        $response = $this->get('/stats');

        $response->assertStatus(200);
        $response->assertSee('Statistiques d\'usage');
    }

    public function test_stats_page_is_noindex(): void
    {
        $response = $this->get('/stats');

        $response->assertSee('noindex', false);
    }

    public function test_stats_page_shows_empty_state_when_no_data(): void
    {
        $response = $this->get('/stats');

        $response->assertSee('Aucune donnée pour l\'instant');
    }

    public function test_stats_page_renders_chart_when_data_exists(): void
    {
        $today = date('Y-m-d');
        Storage::disk('stats')->put('stats.json', json_encode([
            $today => [
                'sessions' => 42,
                'conversions' => 18,
                'copies' => 25,
                'total_chars' => 1234,
            ],
        ], JSON_THROW_ON_ERROR));

        $response = $this->get('/stats');

        $response->assertStatus(200);
        $response->assertSee('Activité par jour');
        $response->assertDontSee('Aucune donnée pour l\'instant');
    }

    public function test_chart_axis_labels_are_distinct_with_small_counts(): void
    {
        Stats::write([now()->toDateString() => ['sessions' => 1]]);

        preg_match_all('#translate-y-1/2" style="bottom: [\d.]+%">([^<]+)</span>#', (string) $this->get('/stats')->getContent(), $matches);

        $this->assertSame(['0', '1', '0', '1', '0', '1'], $matches[1]);
    }

    public function test_stats_page_aggregates_totals_across_days(): void
    {
        Storage::disk('stats')->put('stats.json', json_encode([
            '2026-05-01' => ['sessions' => 100, 'conversions' => 40, 'copies' => 60, 'total_chars' => 5000],
            '2026-05-02' => ['sessions' => 200, 'conversions' => 80, 'copies' => 120, 'total_chars' => 10000],
        ], JSON_THROW_ON_ERROR));

        $response = $this->get('/stats');

        $response->assertSee('300', false); // sessions
        $response->assertSee('120', false); // conversions
        $response->assertSee('180', false); // copies
    }

    public function test_totals_state_since_when_they_are_kept(): void
    {
        Stats::write(['2026-05-08' => ['sessions' => 1]]);

        $this->get('/stats')->assertSee('depuis le 8 mai 2026, sans enregistrer', false);
        $this->get('/en/stats')->assertSee('since May 8, 2026, without recording', false);
    }

    public function test_api_conversions_are_shown_apart_from_the_page_ones(): void
    {
        Stats::write([now()->toDateString() => ['conversions' => 5, 'api_conversions' => 2]]);

        $this->get('/stats')->assertSee('+ 2 via l\'API, comptées à part');
    }

    public function test_day_figures_use_a_written_date_and_plural_forms(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        Stats::write(['2026-12-10' => ['sessions' => 3, 'copies' => 1]]);

        $this->get('/stats')
            ->assertSee('10 décembre (en cours) : 3 visites', false)
            ->assertSee('10 décembre (en cours) : 0 conversion', false)
            ->assertSee('9 décembre : 0 copie', false);

        $this->get('/en/stats')
            ->assertSee('December 10 (in progress): 1 copy', false)
            ->assertSee('December 9: 0 copies', false);
    }

    public function test_period_can_be_chosen_among_the_offered_ones(): void
    {
        Stats::write([now()->toDateString() => ['sessions' => 1]]);

        $this->get('/stats?days=7')->assertSee('1 en 7 jours', false);
        $this->get('/stats?days=12')->assertSee('1 en 30 jours', false);
    }

    public function test_language_switch_keeps_the_period(): void
    {
        $this->get('/stats?days=90')->assertSee('href="'.url('/en/stats?days=90').'"', false);
        $this->get('/en/stats?days=12')->assertDontSee('stats?days=12', false);
    }

    public function test_counters_are_served_as_json(): void
    {
        Stats::write([
            '2026-05-02' => ['sessions' => 2],
            '2026-05-01' => ['sessions' => 1, 'copies' => 4],
        ]);

        $this->getJson('/stats.json')
            ->assertOk()
            ->assertExactJson([
                'since' => '2026-05-01',
                'totals' => ['sessions' => 3, 'conversions' => 0, 'copies' => 4, 'total_chars' => 0, 'api_conversions' => 0],
                'days' => [
                    '2026-05-01' => ['sessions' => 1, 'conversions' => 0, 'copies' => 4, 'total_chars' => 0, 'api_conversions' => 0],
                    '2026-05-02' => ['sessions' => 2, 'conversions' => 0, 'copies' => 0, 'total_chars' => 0, 'api_conversions' => 0],
                ],
            ]);
    }

    public function test_counters_json_is_empty_without_data(): void
    {
        $this->getJson('/stats.json')->assertExactJson(['since' => null, 'totals' => ['sessions' => 0, 'conversions' => 0, 'copies' => 0, 'total_chars' => 0, 'api_conversions' => 0], 'days' => []]);
    }
}
