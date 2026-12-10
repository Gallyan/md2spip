@props(['target'])
<div
    x-data="{
        copied: false,
        failed: false,
        async copy() {
            const source = document.getElementById(@js($target));
            try {
                await navigator.clipboard.writeText(source.innerText);
            } catch (error) {
                const range = document.createRange();
                range.selectNodeContents(source);
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
                this.failed = true;
                setTimeout(() => this.failed = false, 6000);
                return;
            }
            this.copied = true;
            setTimeout(() => this.copied = false, 1500);
        }
    }"
    {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}
>
    <span x-show="failed" x-cloak class="text-xs text-amber-700 dark:text-amber-400">{{ __('messages.guide.copy_failed') }}</span>
    <button
        type="button"
        @click="copy()"
        class="cursor-pointer inline-flex items-center gap-1.5 rounded px-2 py-1 text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
        :class="copied ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-700 dark:text-slate-200 hover:bg-gray-200 dark:hover:bg-slate-700 hover:text-emerald-700 dark:hover:text-emerald-400'"
    >
        <x-icon.clipboard x-show="!copied" />
        <x-icon.check-circle x-show="copied" x-cloak />
        <span x-text="copied ? @js(__('messages.guide.copied')) : @js(__('messages.guide.copy'))">{{ __('messages.guide.copy') }}</span>
    </button>
    <span class="sr-only" role="status" aria-live="polite" x-text="copied ? @js(__('messages.guide.copied_status')) : (failed ? @js(__('messages.guide.copy_failed')) : '')"></span>
</div>
