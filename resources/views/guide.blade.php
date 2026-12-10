@use('App\Http\Controllers\Api\ConvertController')
@use('App\Livewire\MarkdownToSpipPage')
@use('App\Support\Faq')
@use('App\Support\LocaleUrls')
@use('App\Support\MarkdownToSpipConverter')
@use('App\Support\SyntaxReference')
@use('Illuminate\Support\Number')
@php
    $isEn = LocaleUrls::isEnglish();
    $homeUrl = route($isEn ? 'en.home' : 'home');
    $exampleMarkdown = (string) __('messages.guide.example_markdown');
    $max = (string) Number::format(MarkdownToSpipPage::MAX_LENGTH);
    $section = 'bg-white dark:bg-slate-800/50 rounded-xl p-4 sm:p-8 border border-gray-200 dark:border-slate-700 transition-colors scroll-mt-8';
    $h2 = 'text-2xl font-semibold text-gray-900 dark:text-white mb-5 text-balance';
    $text = 'text-gray-700 dark:text-slate-200 text-lg max-w-[68ch] text-pretty';
    $link = 'text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-300 underline underline-offset-2 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500';
    $sample = 'font-mono text-sm whitespace-pre-wrap bg-gray-100 dark:bg-slate-900/50 border border-gray-300 dark:border-slate-600 rounded-lg p-4';
    $toc = [
        'use-cases' => __('messages.guide.use_cases_title'),
        'example' => __('messages.guide.example_title'),
        'syntax' => __('messages.guide.syntax_title'),
        'limits' => __('messages.guide.limits_title'),
        'privacy' => __('messages.guide.privacy_title'),
        'faq' => __('messages.guide.faq_title'),
        'api' => __('messages.guide.api_title'),
        'project' => __('messages.guide.project_title'),
    ];
@endphp
<x-layouts.app :title="__('messages.guide.page_title')" :description="__('messages.guide.description')">
    <a href="#guide-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-emerald-700 focus:text-white focus:rounded">{{ __('messages.guide.skip_to_content') }}</a>

    <main class="flex-1 w-full min-w-0 max-w-4xl lg:max-w-6xl mx-auto px-4 sm:px-6 pt-12 sm:pt-16 pb-24 lg:pb-16">
        <x-page-header :back="__('messages.guide.back')" :title="__('messages.guide.h1')" margin="mb-8" />

        <div class="lg:grid lg:grid-cols-[13rem_minmax(0,1fr)] lg:gap-x-12">
            <p class="text-xl text-gray-700 dark:text-slate-200 mb-10 sm:mb-12 leading-relaxed max-w-[68ch] text-pretty lg:col-start-2 lg:row-start-1">{{ __('messages.guide.lead') }}</p>

            <nav
                id="toc"
                aria-label="{{ __('messages.guide.toc') }}"
                class="scroll-mt-8 mb-10 lg:mb-0 lg:col-start-1 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-8 lg:self-start"
                x-data="{
                    active: 'use-cases',
                    clickedAt: 0,
                    wide: window.matchMedia('(min-width: 1024px)').matches,
                    open: false,
                    init() {
                        window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => this.wide = event.matches);
                        const sections = document.querySelectorAll('main section[id]');
                        const observer = new IntersectionObserver((entries) => {
                            if (Date.now() - this.clickedAt < 1000) {
                                return;
                            }
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    this.active = entry.target.id;
                                }
                            });
                        }, { rootMargin: '0px 0px -70% 0px' });
                        sections.forEach((section) => observer.observe(section));
                        window.addEventListener('scroll', () => {
                            if (Date.now() - this.clickedAt < 1000) {
                                return;
                            }
                            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
                                this.active = sections[sections.length - 1].id;
                            }
                        }, { passive: true });
                    },
                    go(id) {
                        this.active = id;
                        this.clickedAt = Date.now();
                        if (!this.wide) {
                            this.open = false;
                        }
                    }
                }"
                x-on:open-toc.window="open = true"
            >
                <p class="hidden lg:block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-slate-300 mb-3">{{ __('messages.guide.toc') }}</p>
                <button
                    type="button"
                    x-show="!wide"
                    @click="open = !open"
                    :aria-expanded="open"
                    aria-controls="toc-list"
                    class="lg:hidden cursor-pointer w-full flex items-center justify-between rounded-lg border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-800/50 px-4 py-3 text-sm font-semibold text-gray-900 dark:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                >
                    {{ __('messages.guide.toc_count', ['count' => count($toc)]) }}
                    <x-icon.arrow-left class="w-4 h-4 transition-transform" ::class="open ? 'rotate-90' : '-rotate-90'" />
                </button>
                <ul
                    id="toc-list"
                    x-show="wide || open"
                    class="mt-3 lg:mt-0 border-l border-gray-300 dark:border-slate-600 space-y-1 text-sm"
                >
                    @foreach ($toc as $id => $title)
                        <li>
                            <a
                                href="#{{ $id }}"
                                @click="go('{{ $id }}')"
                                class="block -ml-px border-l-2 pl-4 py-2 lg:py-1 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"
                                :class="active === '{{ $id }}'
                                    ? 'border-emerald-500 text-emerald-700 dark:text-emerald-400 font-medium'
                                    : 'border-transparent text-gray-700 dark:text-slate-300 hover:text-gray-900 dark:hover:text-white hover:border-gray-400 dark:hover:border-slate-400'"
                                :aria-current="active === '{{ $id }}' ? 'location' : null"
                            >{{ $title }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div id="guide-content" class="min-w-0 lg:col-start-2 scroll-mt-8" tabindex="-1">
                <div class="space-y-10 sm:space-y-12 leading-relaxed">
                    <section id="use-cases" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.use_cases_heading') }}</h2>
                        <p class="{{ $text }} mb-4">{{ __('messages.guide.use_cases_intro') }}</p>
                        <ul class="list-disc ml-6 space-y-2 {{ $text }}">
                            @foreach ((array) __('messages.guide.use_cases') as $useCase)
                                <li>{{ $useCase }}</li>
                            @endforeach
                        </ul>
                    </section>

                    <section id="example" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.example_heading') }}</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <figure class="min-w-0">
                                <figcaption class="h-7 flex items-center text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-slate-300 mb-2">{{ __('messages.home.markdown_label') }}</figcaption>
                                <pre class="{{ $sample }} text-gray-800 dark:text-slate-200">{{ $exampleMarkdown }}</pre>
                            </figure>
                            <figure class="min-w-0">
                                <figcaption class="h-7 flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-slate-300 mb-2">
                                    {{ __('messages.home.spip_label') }}
                                    <x-copy-button target="example-spip" class="normal-case tracking-normal" />
                                </figcaption>
                                <pre id="example-spip" class="{{ $sample }} text-emerald-700 dark:text-emerald-400">{{ MarkdownToSpipConverter::convert($exampleMarkdown) }}</pre>
                            </figure>
                        </div>
                        <p class="mt-5">
                            <a href="{{ $homeUrl }}?example" class="{{ $link }} font-medium">{{ __('messages.guide.try_example') }} →</a>
                        </p>
                    </section>

                    <section id="syntax" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.syntax_heading') }}</h2>
                        <div class="overflow-x-auto rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500" tabindex="0" role="region" aria-label="{{ __('messages.guide.syntax_caption') }}">
                            <table class="w-full text-left text-sm">
                                <caption class="sr-only">{{ __('messages.guide.syntax_caption') }}</caption>
                                <thead>
                                    <tr class="border-b border-gray-300 dark:border-slate-600 text-gray-900 dark:text-white">
                                        <th scope="col" class="py-2 pr-4 font-semibold">Markdown</th>
                                        <th scope="col" class="py-2 font-semibold">SPIP</th>
                                    </tr>
                                </thead>
                                @foreach (SyntaxReference::groups() as $group => $rows)
                                    <tbody class="text-gray-700 dark:text-slate-200">
                                        <tr>
                                            <th scope="rowgroup" colspan="2" class="pt-5 pb-2 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-slate-300">{{ __("messages.guide.syntax_groups.{$group}") }}</th>
                                        </tr>
                                        @foreach ($rows as $row)
                                            <tr class="border-t border-gray-200 dark:border-slate-700">
                                                <td class="py-2 pr-4 align-top">
                                                    @foreach ($row['md'] as $variant)
                                                        <code class="block whitespace-pre font-mono">{{ $variant }}</code>
                                                    @endforeach
                                                </td>
                                                <td class="py-2 align-top"><code class="block whitespace-pre font-mono text-emerald-700 dark:text-emerald-400">{{ $row['spip'] }}</code></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                            </table>
                        </div>
                    </section>

                    <section id="limits" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.limits_heading') }}</h2>
                        <ul class="space-y-3 {{ $text }}">
                            @foreach ((array) __('messages.guide.limits') as $limit)
                                <li><strong class="text-gray-900 dark:text-white">{{ $limit['label'] }}.</strong> {{ $limit['text'] }}</li>
                            @endforeach
                        </ul>
                    </section>

                    <section id="privacy" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.privacy_heading') }}</h2>
                        <p class="{{ $text }}">{{ __('messages.guide.privacy_server') }}</p>
                        <p class="{{ $text }} mt-4">
                            {{ __('messages.guide.privacy_stats') }}
                            <a href="{{ route($isEn ? 'en.stats' : 'stats') }}" class="{{ $link }}">{{ __('messages.guide.privacy_stats_link') }}</a>.
                        </p>
                    </section>

                    <section id="faq" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.faq_heading') }}</h2>
                        <div class="divide-y divide-gray-200 dark:divide-slate-700">
                            @foreach (Faq::all() as $faq)
                                <div class="py-6 first:pt-0 last:pb-0">
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white text-balance">{{ $faq['q'] }}</h3>
                                    <div class="mt-3 space-y-1">
                                        <p class="{{ $text }}">{{ $faq['a'] }}</p>
                                        @isset($faq['link'])
                                            @php($external = str_starts_with($faq['link']['url'], 'http'))
                                            <p class="{{ $text }}">
                                                <a
                                                    href="{{ $faq['link']['url'] }}"
                                                    @if ($external) target="_blank" rel="noopener" @endif
                                                    class="{{ $link }}"
                                                >{{ $faq['link']['label'] }}@if ($external)<span class="sr-only"> {{ __('messages.guide.new_tab') }}</span>@endif</a>
                                            </p>
                                        @endisset
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section id="api" class="{{ $section }}">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.api_heading') }}</h2>
                        <p class="{{ $text }}">{{ __('messages.guide.api_intro') }}</p>
                        <div class="relative my-4">
                            <pre id="api-curl" class="{{ $sample }} pr-24 break-all text-gray-800 dark:text-slate-200">curl -H 'Content-Type: text/plain' --data-binary @article.md {{ route('api.convert') }} > article.spip</pre>
                            <x-copy-button target="api-curl" class="absolute top-2 right-2" />
                        </div>
                        <p class="{{ $text }}">{{ __('messages.guide.api_limits', ['max' => $max, 'attempts' => ConvertController::MAX_ATTEMPTS]) }}</p>
                        <p class="{{ $text }} mt-4">{{ __('messages.guide.api_errors_intro') }}</p>
                        <ul class="mt-2 space-y-1 {{ $text }}">
                            @foreach ((array) __('messages.guide.api_errors') as $status => $meaning)
                                <li><code class="font-mono text-base text-gray-900 dark:text-white">{{ $status }}</code>{{ $isEn ? ':' : "\u{00A0}:" }} {{ str_replace([':max', ':attempts'], [$max, ConvertController::MAX_ATTEMPTS], $meaning) }}</li>
                            @endforeach
                        </ul>
                        <p class="{{ $text }} mt-4">
                            {{ __('messages.guide.api_docs_openapi') }} <a href="/openapi.json" class="{{ $link }}">openapi.json</a>{{ $isEn ? ';' : "\u{00A0};" }}
                            {{ __('messages.guide.api_docs_llms') }} <a href="/llms.txt" class="{{ $link }}">llms.txt</a>.
                        </p>
                    </section>

                    <section id="project" class="scroll-mt-8 border-t border-gray-300 dark:border-slate-700 pt-10">
                        <h2 class="{{ $h2 }}">{{ __('messages.guide.project_heading') }}</h2>
                        <p class="{{ $text }}">{!! str_replace(':author', '<a href="https://www.orsal.fr" class="'.$link.'">Guillaume Orsal</a>', e(__('messages.guide.project_text'))) !!}</p>
                        <p class="{{ $text }} mt-4">
                            <a href="https://github.com/Gallyan/md2spip" target="_blank" rel="noopener" class="{{ $link }}">github.com/Gallyan/md2spip<span class="sr-only"> {{ __('messages.guide.new_tab') }}</span></a>
                        </p>
                        <p class="mt-8">
                            <a href="{{ $homeUrl }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 px-5 py-3 font-semibold text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                                {{ __('messages.guide.closing_cta') }}
                                <x-icon.arrow-left class="w-4 h-4 rotate-180" />
                            </a>
                        </p>
                    </section>
                </div>
            </div>
        </div>

        <a
            href="#toc"
            @click="$dispatch('open-toc')"
            x-data="{ visible: false }"
            x-init="new IntersectionObserver(([entry]) => {
                visible = ! entry.isIntersecting && entry.boundingClientRect.top < 0;
            }).observe(document.getElementById('toc'))"
            x-show="visible"
            x-transition.opacity
            x-cloak
            class="lg:hidden fixed bottom-4 right-4 z-10 inline-flex items-center gap-2 rounded-full border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-800 px-4 py-2.5 text-sm font-semibold text-gray-900 dark:text-white shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
        >
            <x-icon.arrow-up class="w-4 h-4" />
            {{ __('messages.guide.toc') }}
        </a>
    </main>

    <x-site-footer />
</x-layouts.app>
