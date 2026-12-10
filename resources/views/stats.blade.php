@use('Illuminate\Support\Number')
@use('App\Support\StatsCounter')
@php
    $isEn = \App\Support\LocaleUrls::isEnglish();
    $statsRoute = $isEn ? 'en.stats' : 'stats';
    $guideRoute = $isEn ? 'en.guide' : 'guide';
    $isEmpty = $since === null;
    $card = 'bg-white dark:bg-slate-800/50 border border-gray-200 dark:border-slate-700 rounded-xl p-6 sm:p-8';
    $link = 'text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-300 underline underline-offset-2 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500';
    $bar = [
        StatsCounter::Sessions->value => 'bg-slate-500 dark:bg-slate-400',
        StatsCounter::Conversions->value => 'bg-emerald-700 dark:bg-emerald-400',
        StatsCounter::Copies->value => 'bg-sky-600 dark:bg-sky-400',
    ];
    $todayBar = [
        StatsCounter::Sessions->value => 'border-slate-500 dark:border-slate-400',
        StatsCounter::Conversions->value => 'border-emerald-700 dark:border-emerald-400',
        StatsCounter::Copies->value => 'border-sky-600 dark:border-sky-400',
    ];
    $kpis = [
        [StatsCounter::Sessions, 'kpi_visits'],
        [StatsCounter::Conversions, 'kpi_conversions'],
        [StatsCounter::Copies, 'kpi_copies'],
        [StatsCounter::TotalChars, 'kpi_chars'],
    ];
    $count = count($days);
    $labelIndices = $count === 0 ? [] : range($count - 1, 0, -$labelStep);
    $dayLabel = fn (array $day): string => $day['date']->translatedFormat(__('messages.stats.date_long'))
        .($day['today'] ? ' ('.__('messages.stats.today').')' : '');
@endphp
<x-layouts.app :title="__('messages.stats.page_title')" robots="noindex, nofollow">
    <main class="flex-1 w-full min-w-0 max-w-4xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <x-page-header :back="__('messages.stats.back')" :title="__('messages.stats.h1')" margin="mb-10" />

        <p class="text-lg text-gray-700 dark:text-slate-200 max-w-[68ch] text-pretty mb-8">
            {{ $isEmpty ? __('messages.stats.intro') : __('messages.stats.intro_since', ['date' => $since->translatedFormat(__('messages.stats.date_since'))]) }}
            <a href="{{ route($guideRoute) }}#privacy" class="{{ $link }}">{{ __('messages.stats.privacy_link') }}</a>
            <span aria-hidden="true">·</span>
            <a href="https://github.com/Gallyan/md2spip/blob/main/app/Support/Stats.php" target="_blank" rel="noopener" class="{{ $link }}">{{ __('messages.stats.source_link') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('stats.json') }}" class="{{ $link }}">{{ __('messages.stats.json_link') }}</a>
        </p>

        <section class="grid sm:grid-cols-2 gap-6 mb-6" aria-label="{{ __('messages.stats.kpi_aria') }}">
            @foreach ($kpis as [$counter, $key])
                <div class="{{ $card }}">
                    <p class="font-mono tabular-nums text-3xl font-bold {{ $isEmpty ? 'text-gray-500 dark:text-slate-400' : 'text-emerald-700 dark:text-emerald-400' }}">{{ Number::format($totals[$counter->value]) }}</p>
                    <p class="mt-1 text-base font-semibold text-gray-900 dark:text-white">{{ __("messages.stats.{$key}") }}</p>
                    @if ($counter === StatsCounter::Conversions && $totals[StatsCounter::ApiConversions->value] > 0)
                        <p class="tabular-nums text-sm"><a href="{{ route($guideRoute) }}#api" class="{{ $link }}">{{ __('messages.stats.api_conversions', ['count' => Number::format($totals[StatsCounter::ApiConversions->value])]) }}</a></p>
                    @endif
                    <p class="mt-3 text-sm text-gray-600 dark:text-slate-300 text-pretty">{{ __("messages.stats.{$key}_def") }}</p>
                </div>
            @endforeach
        </section>

        <section class="{{ $card }}" aria-labelledby="activity-title">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
                <h2 id="activity-title" class="text-2xl font-semibold text-gray-900 dark:text-white">{{ __('messages.stats.activity_title') }}</h2>
                @unless ($isEmpty)
                    <nav aria-label="{{ __('messages.stats.period_aria') }}" class="inline-flex self-start rounded-lg border border-gray-200 dark:border-slate-700 p-1 gap-1">
                        @foreach (\App\Http\Controllers\StatsController::PERIODS as $option)
                            <a href="{{ route($statsRoute, $option === 30 ? [] : ['days' => $option]) }}"
                               @if ($option === $period) aria-current="page" @endif
                               class="px-3 py-1.5 rounded-md text-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ $option === $period ? 'bg-gray-200 dark:bg-slate-700 text-gray-900 dark:text-white font-medium' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700/50 hover:text-gray-900 dark:hover:text-white' }}">{{ __('messages.stats.period', ['count' => $option]) }}</a>
                        @endforeach
                    </nav>
                @endunless
            </div>

            @if ($isEmpty)
                <p class="text-gray-600 dark:text-slate-300">{{ __('messages.stats.empty') }}</p>
            @else
                <div class="space-y-8">
                    @foreach ($series as $serie)
                        @php
                            $key = $serie['counter']->value;
                            $top = end($serie['ticks']);
                        @endphp
                        <div>
                            <div class="flex items-baseline justify-between gap-4 mb-3">
                                <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __("messages.stats.series_title.{$key}") }}</h3>
                                <p class="tabular-nums text-sm text-gray-600 dark:text-slate-300">{{ __('messages.stats.series_total', ['total' => Number::format($serie['total']), 'days' => $period]) }}</p>
                            </div>
                            <div class="flex gap-2" aria-hidden="true">
                                <div class="relative w-8 shrink-0 h-24 font-mono tabular-nums text-xs text-gray-600 dark:text-slate-300">
                                    @foreach ($serie['ticks'] as $tick)
                                        <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $tick / $top * 100 }}%">{{ Number::format($tick) }}</span>
                                    @endforeach
                                </div>
                                <div class="relative flex-1 h-24">
                                    @foreach ($serie['ticks'] as $tick)
                                        <div class="absolute inset-x-0 border-t {{ $tick === 0 ? 'border-gray-300 dark:border-slate-600' : 'border-gray-100 dark:border-slate-700/60' }}" style="bottom: {{ $tick / $top * 100 }}%"></div>
                                    @endforeach
                                    <div class="absolute inset-0 flex items-end gap-px">
                                        @foreach ($days as $i => $day)
                                            @php
                                                $value = $day['values'][$key];
                                                $height = $value === 0 ? 0 : max(3, $value / $top * 100);
                                                $tipPosition = match (true) {
                                                    $i < $count / 3 => 'left-0',
                                                    $i >= $count * 2 / 3 => 'right-0',
                                                    default => 'left-1/2 -translate-x-1/2',
                                                };
                                            @endphp
                                            <div class="group relative flex-1 h-full flex items-end rounded-t-sm hover:bg-gray-100 dark:hover:bg-slate-700/50">
                                                <div class="w-full rounded-t-sm {{ $day['today'] ? "border-2 border-b-0 border-dashed {$todayBar[$key]}" : $bar[$key] }}" style="height: {{ round($height, 2) }}%"></div>
                                                <span class="pointer-events-none absolute bottom-full mb-1 {{ $tipPosition }} z-10 hidden group-hover:block whitespace-nowrap rounded-md bg-gray-900 dark:bg-slate-700 px-2 py-1 text-xs text-white">
                                                    {{ __('messages.stats.tip', ['date' => $dayLabel($day), 'value' => trans_choice("messages.stats.series_value.{$key}", $value, ['count' => Number::format($value)])]) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="flex gap-2 -mt-6" aria-hidden="true">
                        <div class="w-8 shrink-0"></div>
                        <div class="relative flex-1 h-5 font-mono tabular-nums text-xs text-gray-600 dark:text-slate-300">
                            @foreach ($labelIndices as $k => $i)
                                <span class="absolute top-0 -translate-x-1/2 whitespace-nowrap {{ $k % 2 === 1 ? 'max-sm:hidden' : '' }}" style="left: {{ round(($i + 0.5) / $count * 100, 3) }}%">{{ $days[$i]['date']->format(__('messages.stats.date_short')) }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <p class="mt-6 text-sm text-gray-600 dark:text-slate-300">{{ __('messages.stats.today_note') }}</p>

                <details class="mt-6">
                    <summary class="cursor-pointer text-sm font-medium text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-300 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">{{ __('messages.stats.data_toggle') }}</summary>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-slate-700 text-left text-gray-900 dark:text-white">
                                    <th scope="col" class="py-2 pr-4 font-semibold">{{ __('messages.stats.table_date') }}</th>
                                    @foreach ($series as $serie)
                                        <th scope="col" class="py-2 pl-4 font-semibold text-right">{{ __("messages.stats.series_title.{$serie['counter']->value}") }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="text-gray-700 dark:text-slate-200">
                                @foreach (array_reverse($days) as $day)
                                    <tr class="border-b border-gray-100 dark:border-slate-700/60">
                                        <th scope="row" class="py-1.5 pr-4 font-normal text-left whitespace-nowrap">{{ $dayLabel($day) }}</th>
                                        @foreach ($series as $serie)
                                            <td class="py-1.5 pl-4 text-right font-mono tabular-nums">{{ Number::format($day['values'][$serie['counter']->value]) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
        </section>
    </main>

    <x-site-footer />
</x-layouts.app>
