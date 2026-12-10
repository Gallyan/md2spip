@php
    $isEn = \App\Support\LocaleUrls::isEnglish();
    $locale = $isEn ? 'en-GB' : 'fr-FR';
    $maxLength = \App\Livewire\MarkdownToSpipPage::MAX_LENGTH;
    $retentionMs = \App\Livewire\MarkdownToSpipPage::STORAGE_RETENTION_DAYS * 86400 * 1000;
@endphp
<div class="flex flex-col h-dvh"
    x-data="{
        retryTimer: null,
        undoText: null,
        undoLabel: '',
        undoTimer: null,
        copied: false,
        copyFailed: false,
        online: navigator.onLine,
        status: '',
        statusTimer: null,
        init() {
            $wire.$watch('spip', () => {
                clearTimeout(this.statusTimer);
                this.statusTimer = setTimeout(() => this.announce(@js(__('messages.home.up_to_date'))), 1000);
            });

            if (window.matchMedia('(min-width: 768px)').matches && !location.hash) {
                this.$nextTick(() => document.getElementById('markdown-input')?.focus());
            }

            let saved = localStorage.getItem('md2spip-markdown');
            const savedAt = Number(localStorage.getItem('md2spip-saved-at'));

            if (!Number.isFinite(savedAt) || Date.now() - savedAt > {{ $retentionMs }}) {
                localStorage.removeItem('md2spip-markdown');
                localStorage.removeItem('md2spip-saved-at');
                localStorage.removeItem('md2spip-converted');
                saved = null;
            }

            if (new URLSearchParams(location.search).has('example')) {
                history.replaceState(null, '', location.pathname);
                if (saved) {
                    this.offerUndo(saved, @js(__('messages.home.draft_replaced')));
                }
                this.tryExample();
                return;
            }

            if (saved) {
                $wire.$set('markdown', saved);
            }
        },
        offerUndo(text, label) {
            this.undoText = text;
            this.undoLabel = label;
            clearTimeout(this.undoTimer);
            this.undoTimer = setTimeout(() => this.undoText = null, 8000);
        },
        get charCount() {
            return [...($wire.markdown || '')].length;
        },
        get counterClass() {
            if (this.charCount > {{ $maxLength }}) {
                return 'text-red-700 dark:text-red-400';
            }
            return this.charCount >= {{ $maxLength * 0.9 }} ? 'text-amber-700 dark:text-amber-400' : 'text-slate-600 dark:text-slate-400';
        },
        get canCopy() {
            return Boolean($wire.spip) && !$wire.error && this.online;
        },
        announce(message) {
            this.status = '';
            setTimeout(() => this.status = message, 50);
        },
        clearText() {
            if (!$wire.markdown) {
                return;
            }
            this.offerUndo($wire.markdown, @js(__('messages.home.cleared_status')));
            $wire.markdown = '';
            $wire.spip = '';
            $wire.error = '';
            this.announce(@js(__('messages.home.cleared_status')));
        },
        undoClear() {
            clearTimeout(this.undoTimer);
            $wire.$set('markdown', this.undoText);
            this.undoText = null;
            document.getElementById('markdown-input')?.focus();
        },
        tryExample() {
            $wire.$set('markdown', @js(__('messages.guide.example_markdown')));
            document.getElementById('markdown-input')?.focus();
        },
        async copyOutput() {
            if (!this.canCopy) {
                return;
            }
            const output = document.getElementById('spip-output');
            try {
                await navigator.clipboard.writeText(output.innerText);
            } catch (error) {
                const range = document.createRange();
                range.selectNodeContents(output);
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
                this.copyFailed = true;
                this.announce(@js(__('messages.home.copy_failed')));
                setTimeout(() => this.copyFailed = false, 6000);
                return;
            }
            $wire.countCopy();
            this.copied = true;
            this.announce(@js(__('messages.home.copied_status')));
            setTimeout(() => this.copied = false, 1500);
        }
    }"
    x-on:online.window="online = true"
    x-on:offline.window="online = false"
    x-on:keydown.window="if ($event.altKey && $event.shiftKey && $event.code === 'KeyC') { $event.preventDefault(); copyOutput(); }"
    x-on:rate-limited.window="
        clearTimeout(retryTimer);
        retryTimer = setTimeout(() => $wire.convert(), ($event.detail.retryIn + 1) * 1000);
    "
    x-effect="
        if (localStorage.getItem('md2spip-markdown') !== ($wire.markdown || '')) {
            localStorage.setItem('md2spip-markdown', $wire.markdown || '');
            localStorage.setItem('md2spip-saved-at', String(Date.now()));
        }
        if ($wire.markdown) {
            if (!localStorage.getItem('md2spip-converted')) {
                localStorage.setItem('md2spip-converted', '1');
                $wire.trackConversion();
            }
        } else {
            localStorage.removeItem('md2spip-converted');
        }
    ">
    <a href="#markdown-input" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-emerald-700 focus:text-white focus:rounded">{{ __('messages.skip_to_content') }}</a>

    <p class="sr-only" role="status" aria-live="polite" x-text="status"></p>

    {{-- Session expired banner --}}
    <div
        x-data="{ show: false }"
        x-init="window.addEventListener('session-expired', () => show = true)"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-full"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-full"
        x-cloak
        class="fixed top-0 inset-x-0 z-50"
        role="alert"
        aria-live="assertive"
    >
        <div class="bg-amber-50 dark:bg-amber-900/90 border-b border-amber-200 dark:border-amber-700 px-4 py-3 shadow-lg">
            <div class="max-w-4xl mx-auto flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <x-icon.exclamation-circle class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0" />
                    <p class="text-sm text-amber-800 dark:text-amber-100">
                        <strong>{{ __('messages.session.expired_strong') }}</strong> — {{ __('messages.session.expired_text') }}
                    </p>
                </div>
                <button
                    @click="window.location.reload()"
                    class="shrink-0 px-3 py-1.5 text-sm font-medium text-white bg-amber-600 hover:bg-amber-700 dark:bg-amber-500 dark:hover:bg-amber-600 rounded transition-colors focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 dark:focus:ring-offset-amber-900"
                >
                    {{ __('messages.session.reload') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Header --}}
    <header class="bg-gray-100 dark:bg-slate-800 border-b border-gray-300 dark:border-slate-700 px-4 sm:px-6 py-3 flex items-center justify-between gap-2 sm:gap-3 transition-colors">
        <div class="flex items-center gap-2 sm:gap-3">
            <x-logo />
            <div>
                <h1 class="text-gray-900 dark:text-white font-semibold text-base sm:text-lg leading-tight whitespace-nowrap">Markdown to SPIP</h1>
                <p class="hidden md:block text-gray-600 dark:text-slate-300 text-xs">{{ __('messages.home.subtitle') }}</p>
            </div>

            <x-help-modal />
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            <x-language-switcher />
            <x-theme-toggle />
        </div>
    </header>

    {{-- Main content --}}
    <main class="flex-1 grid grid-cols-1 md:grid-cols-2 min-h-0">
        {{-- Markdown input --}}
        <div class="relative flex flex-col border-b md:border-b-0 md:border-r border-gray-300 dark:border-slate-700 min-h-0">
            <div class="bg-gray-100 dark:bg-slate-800 px-4 py-2 border-b border-gray-300 dark:border-slate-700 flex items-center justify-between gap-3 transition-colors">
                <label for="markdown-input" id="markdown-label" class="text-gray-700 dark:text-slate-300 text-sm font-semibold uppercase tracking-wide">{{ __('messages.home.markdown_label') }}</label>

                <div class="flex items-center gap-3">
                    <span
                        class="text-xs font-mono tabular-nums"
                        :class="counterClass"
                        x-text="charCount.toLocaleString('{{ $locale }}') + ' / ' + ({{ $maxLength }}).toLocaleString('{{ $locale }}') + ' {{ __('messages.home.counter_unit') }}'"
                    ></span>

                    <button
                        @click="clearText()"
                        :disabled="!$wire.markdown"
                        class="p-1.5 -m-1.5 rounded text-gray-600 dark:text-slate-300 enabled:hover:text-red-700 dark:enabled:hover:text-red-400 enabled:cursor-pointer disabled:text-gray-400 dark:disabled:text-slate-500 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        title="{{ __('messages.home.clear_title') }}"
                        aria-label="{{ __('messages.home.clear_aria') }}"
                    >
                        <x-icon.trash />
                    </button>
                </div>
            </div>
            <textarea
                wire:model.live.debounce.75ms="markdown"
                class="flex-1 w-full bg-white dark:bg-slate-900 text-gray-900 dark:text-slate-100 p-4 font-mono text-sm resize-none focus:outline-none focus:ring-2 focus:ring-inset focus:ring-emerald-500 placeholder-gray-500 dark:placeholder-slate-500 transition-colors"
                placeholder="{{ __('messages.home.placeholder') }}"
                spellcheck="false"
                id="markdown-input"
            ></textarea>

            {{-- Undo after clearing --}}
            <div
                x-show="undoText !== null"
                x-cloak
                x-transition.opacity
                class="absolute bottom-4 left-4 right-4 sm:right-auto flex items-center justify-between gap-4 rounded-lg border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-800 pl-4 pr-2 py-2 text-sm text-gray-700 dark:text-slate-200 shadow-lg"
            >
                <span x-text="undoLabel"></span>
                <button
                    @click="undoClear()"
                    class="cursor-pointer rounded px-2 py-1 font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500"
                >{{ __('messages.home.undo') }}</button>
            </div>
        </div>

        {{-- SPIP output --}}
        <div class="flex flex-col min-h-0">
            <div class="bg-gray-100 dark:bg-slate-800 px-4 py-2 border-b border-gray-300 dark:border-slate-700 flex items-center justify-between gap-3 transition-colors">
                <div class="flex items-center gap-3">
                    <span id="spip-label" class="text-gray-700 dark:text-slate-300 text-sm font-semibold uppercase tracking-wide">{{ __('messages.home.spip_label') }}</span>
                    <span wire:loading.delay wire:target="markdown" class="text-xs text-gray-600 dark:text-slate-400">{{ __('messages.home.converting') }}</span>
                    <span x-show="!online" x-cloak class="text-xs font-medium text-amber-700 dark:text-amber-400">{{ __('messages.home.offline') }}</span>
                </div>

                <button
                    @click="copyOutput()"
                    :disabled="!canCopy"
                    class="inline-flex items-center gap-1.5 -my-1 px-2 py-1 rounded text-sm font-medium transition-colors enabled:cursor-pointer disabled:cursor-not-allowed disabled:text-gray-400 dark:disabled:text-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    :class="copied ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-700 dark:text-slate-200 enabled:hover:bg-gray-200 dark:enabled:hover:bg-slate-700 enabled:hover:text-emerald-700 dark:enabled:hover:text-emerald-400'"
                    title="{{ __('messages.home.copy_title') }}"
                >
                    <x-icon.clipboard x-show="!copied" />
                    <x-icon.check-circle x-show="copied" x-cloak />
                    <span x-text="copied ? @js(__('messages.home.copied_label')) : @js(__('messages.home.copy_label'))">{{ __('messages.home.copy_label') }}</span>
                </button>
            </div>
            <div
                class="flex-1 w-full bg-gray-50 dark:bg-slate-950 p-4 overflow-auto transition-colors relative focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"
                role="region"
                aria-labelledby="spip-label"
                tabindex="0"
            >
                <div x-show="$wire.error" x-cloak role="alert" class="mb-3 flex items-start gap-2 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/40 px-3 py-2 text-sm text-amber-800 dark:text-amber-100">
                    <x-icon.exclamation-circle class="w-5 h-5 shrink-0 text-amber-600 dark:text-amber-400" />
                    <p x-text="$wire.error">{{ $error }}</p>
                </div>

                <p x-show="copyFailed" x-cloak class="mb-3 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/40 px-3 py-2 text-sm text-amber-800 dark:text-amber-100">{{ __('messages.home.copy_failed') }}</p>

                {{-- Empty state --}}
                <div
                    x-show="!$wire.spip && !$wire.error"
                    class="absolute inset-0 flex items-center justify-center p-6"
                >
                    <div class="max-w-xs text-center space-y-4">
                        <x-icon.arrow-left class="w-6 h-6 mx-auto text-gray-500 dark:text-slate-400 -rotate-90 md:rotate-180" />
                        <p class="text-gray-700 dark:text-slate-300">{{ __('messages.home.empty_state') }}</p>
                        <button
                            @click="tryExample()"
                            class="cursor-pointer rounded-lg border border-gray-300 dark:border-slate-600 px-3 py-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        >{{ __('messages.home.try_example') }}</button>
                        <p class="text-xs text-gray-600 dark:text-slate-400">
                            {{ __('messages.home.privacy_note') }}
                            <a href="{{ $isEn ? '/en/guide' : '/guide' }}#privacy" class="underline underline-offset-2 hover:text-gray-900 dark:hover:text-slate-200">{{ __('messages.home.privacy_link') }}</a>
                        </p>
                    </div>
                </div>

                <pre
                    id="spip-output"
                    class="font-mono text-sm text-emerald-700 dark:text-emerald-400 whitespace-pre-wrap transition-opacity"
                    :class="$wire.error ? 'opacity-50' : ''"
                    wire:loading.delay.class="opacity-60"
                    wire:target="markdown"
                    x-show="$wire.spip"
                >{{ $spip }}</pre>
            </div>
        </div>
    </main>

    <x-site-footer :converter-link="false" />
</div>
