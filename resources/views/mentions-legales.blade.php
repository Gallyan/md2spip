@use('App\Support\LocaleUrls')
<x-layouts.app :title="__('messages.legal.page_title')" robots="noindex, nofollow">
    <x-slot:head>
        <style>
            .protected-email { font-size: 0; }
            .protected-email::before {
                font-size: 1.125rem;
                content: attr(data-email-user) "@" attr(data-email-domain);
            }
        </style>
    </x-slot:head>
    @php
        $isEn = LocaleUrls::isEnglish();
        $email = (string) config('legal.contact_email');
        [$emailUser, $emailDomain] = str_contains($email, '@')
            ? explode('@', $email, 2)
            : [null, null];
        $website = (string) (config('legal.social.website') ?? '');
        $website = preg_match('#^https?://#i', $website) ? $website : '';
        $h2 = 'text-2xl font-semibold text-gray-900 dark:text-white mt-12 mb-4 text-balance';
        $h3 = 'text-lg font-semibold text-gray-900 dark:text-white mt-6 mb-2';
        $text = 'text-gray-700 dark:text-slate-200 text-lg max-w-[68ch] text-pretty';
        $link = 'text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-300 underline underline-offset-2 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500';
        $address = 'not-italic text-gray-700 dark:text-slate-200 text-lg';
    @endphp
    <main class="flex-1 w-full min-w-0 max-w-4xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <x-page-header :back="__('messages.legal.back')" :title="__('messages.legal.h1')" margin="mb-10" />

        <article class="leading-relaxed">
            <section aria-labelledby="publisher">
                <h2 id="publisher" class="{{ $h2 }} mt-0">{{ __('messages.legal.publisher') }}</h2>

                <h3 class="{{ $h3 }}">{{ __('messages.legal.editor') }}</h3>
                <address class="{{ $address }}">
                    <span class="text-gray-900 dark:text-white">{{ config('legal.editor_name') ?: __('messages.legal.not_set') }}</span><br>
                    @if (config('legal.editor_address'))
                        {{ config('legal.editor_address') }}<br>
                    @endif
                    @if (config('legal.editor_phone'))
                        {{ __('messages.legal.editor_phone_label') }} {{ config('legal.editor_phone') }}<br>
                    @endif
                    @if ($emailUser && $emailDomain)
                        {{ __('messages.legal.editor_email_label') }}
                        <a href="{{ route($isEn ? 'en.contact' : 'contact') }}" aria-label="{{ __('messages.legal.editor_email_aria') }}" class="{{ $link }}"><span class="protected-email" data-email-user="{{ $emailUser }}" data-email-domain="{{ $emailDomain }}" aria-hidden="true">[email protected]</span></a><br>
                    @endif
                    @if ($website)
                        {{ __('messages.legal.editor_website_label') }} <a href="{{ $website }}" target="_blank" rel="noopener" class="{{ $link }}">{{ preg_replace('#^https?://#', '', $website) }}<span class="sr-only"> {{ __('messages.guide.new_tab') }}</span></a>
                    @endif
                </address>

                <h3 class="{{ $h3 }}">{{ __('messages.legal.hosting') }}</h3>
                <address class="{{ $address }}">
                    <span class="text-gray-900 dark:text-white">{{ config('legal.hosting.name') ?: __('messages.legal.not_set') }}</span><br>
                    @if (config('legal.hosting.address'))
                        {{ config('legal.hosting.address') }}<br>
                    @endif
                    @if (config('legal.hosting.phone'))
                        {{ __('messages.legal.hosting_phone_label') }} {{ config('legal.hosting.phone') }}
                    @endif
                </address>
            </section>

            <section aria-labelledby="data">
                <h2 id="data" class="{{ $h2 }}">{{ __('messages.legal.data') }}</h2>
                <p class="{{ $text }}">{{ __('messages.guide.privacy_server') }} {{ __('messages.legal.data_theme') }}</p>
                <p class="{{ $text }} mt-4">
                    {{ __('messages.guide.privacy_stats') }}
                    <a href="{{ route($isEn ? 'en.stats' : 'stats') }}" class="{{ $link }}">{{ __('messages.guide.privacy_stats_link') }}</a>.
                </p>
                <p class="{{ $text }} mt-4">{{ __('messages.legal.data_ip') }}</p>
                <p class="{{ $text }} mt-4">{{ __('messages.legal.data_basis') }}</p>

                <h3 class="{{ $h3 }}">{{ __('messages.legal.rights') }}</h3>
                <p class="{{ $text }}">
                    {{ __('messages.legal.rights_text') }}
                    <a href="https://www.cnil.fr/fr/plaintes" target="_blank" rel="noopener" class="{{ $link }}">{{ __('messages.legal.rights_cnil') }}<span class="sr-only"> {{ __('messages.guide.new_tab') }}</span></a>.
                </p>
            </section>

            <section aria-labelledby="cookies">
                <h2 id="cookies" class="{{ $h2 }}">{{ __('messages.legal.cookies') }}</h2>
                <p class="{{ $text }}">{{ __('messages.legal.cookies_intro') }}</p>
                <ul class="list-disc pl-6 mt-3 space-y-2 {{ $text }}">
                    <li><code class="font-mono text-base text-gray-900 dark:text-white">{{ config('session.cookie') }}</code> {{ __('messages.legal.cookie_session', ['minutes' => config('session.lifetime')]) }}</li>
                    <li><code class="font-mono text-base text-gray-900 dark:text-white">XSRF-TOKEN</code> {{ __('messages.legal.cookie_xsrf') }}</li>
                </ul>
                <p class="{{ $text }} mt-4">{{ __('messages.legal.cookies_consent') }}</p>
            </section>

            <section aria-labelledby="free-software">
                <h2 id="free-software" class="{{ $h2 }}">{{ __('messages.legal.free_software') }}</h2>
                <p class="{{ $text }}">{{ __('messages.legal.free_software_text') }}</p>
                <p class="{{ $text }} mt-4">
                    {{ __('messages.legal.free_software_source') }}
                    <a href="https://github.com/Gallyan/md2spip" target="_blank" rel="noopener" class="{{ $link }}">github.com/Gallyan/md2spip<span class="sr-only"> {{ __('messages.guide.new_tab') }}</span></a>
                </p>
            </section>

            <section aria-labelledby="responsibility">
                <h2 id="responsibility" class="{{ $h2 }}">{{ __('messages.legal.responsibility') }}</h2>
                <p class="{{ $text }}">{{ __('messages.legal.responsibility_text') }}</p>
            </section>

            <p class="mt-12 pt-6 border-t border-gray-300 dark:border-slate-700 text-sm text-gray-600 dark:text-slate-400">{{ __('messages.legal.last_update') }}</p>
        </article>
    </main>

    <x-site-footer />
</x-layouts.app>
