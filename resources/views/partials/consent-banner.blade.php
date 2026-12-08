{{-- Consent banner for the Meta Pixel; rendered only when a pixel ID is set.
     Hidden until resources/js/consent.js finds no stored decision, so without
     JavaScript it never shows and nothing from Meta loads. The two choices
     carry the same weight on purpose: same size, same style. --}}
<div id="consent-banner" data-pixel-id="{{ $pixelId }}" hidden
     role="dialog" aria-live="polite" aria-labelledby="consent-title"
     class="fixed inset-x-0 bottom-0 z-50 px-4 pb-4 sm:pb-6">
    <div class="max-w-3xl mx-auto bg-inkSoft border border-gold/30 rounded-xs p-5 sm:p-6 shadow-[0_0_40px_rgba(0,0,0,0.6)]
                flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6">
        <p id="consent-title" class="text-cream/90 text-[15px] leading-relaxed flex-1">
            Za Twoją zgodą używamy plików cookies Meta, żeby mierzyć skuteczność naszych reklam.
            Możesz zmienić decyzję w&nbsp;każdej chwili w&nbsp;stopce.
            <a href="/privacy" class="text-gold underline underline-offset-2 hover:text-goldLight">Polityka prywatności</a>
        </p>
        <div class="flex gap-3 shrink-0">
            <button type="button" data-consent="reject"
                    class="flex-1 sm:flex-none min-w-32 border border-gold text-gold font-bold px-5 py-2.5 rounded-xs tracking-wide transition-colors hover:bg-gold hover:text-ink">
                Odrzucam
            </button>
            <button type="button" data-consent="accept"
                    class="flex-1 sm:flex-none min-w-32 border border-gold text-gold font-bold px-5 py-2.5 rounded-xs tracking-wide transition-colors hover:bg-gold hover:text-ink">
                Akceptuję
            </button>
        </div>
    </div>
</div>
