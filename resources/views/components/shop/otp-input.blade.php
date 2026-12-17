@props(['devCode' => null, 'autoSubmit' => true])

{{-- Six boxes that act like one field: type, paste, backspace and arrow keys all work. --}}
<div x-data="{
        digits: ['', '', '', '', '', ''],
        get code() { return this.digits.join('') },
        focus(i) { this.$nextTick(() => this.$root.querySelectorAll('[data-otp]')[Math.max(0, Math.min(5, i))]?.focus()) },
        submit() { if ({{ $autoSubmit ? 'true' : 'false' }} && this.code.length === 6) this.$nextTick(() => this.$root.closest('form').requestSubmit()) },
        input(i, e) {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length >= 6) { this.fill(v); return; } // phone autofill puts the whole code in one box
            v = v.slice(-1);
            e.target.value = v;
            this.digits[i] = v;
            if (v && i < 5) this.focus(i + 1);
            this.submit();
        },
        fill(v) {
            v.slice(0, 6).split('').forEach((d, k) => this.digits[k] = d);
            this.focus(Math.min(v.length, 5));
            this.submit();
        },
        back(i, e) { if (!this.digits[i] && i > 0) { e.preventDefault(); this.digits[i - 1] = ''; this.focus(i - 1); } },
     }" x-init="focus(0)" class="space-y-3">
    <label class="field-label" for="otp-0">6-digit code</label>
    <div class="flex justify-between gap-2 sm:gap-3" @paste.prevent="fill(($event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, ''))">
        <template x-for="(d, i) in digits" :key="i">
            <input data-otp :id="'otp-' + i" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                   :value="digits[i]" @input="input(i, $event)" @keydown.backspace="back(i, $event)"
                   @keydown.left.prevent="focus(i - 1)" @keydown.right.prevent="focus(i + 1)" @focus="$event.target.select()"
                   :aria-label="'Digit ' + (i + 1)"
                   class="h-14 w-full min-w-0 rounded-2xl border-0 bg-cream-100 text-center font-display text-2xl font-semibold text-plum-900 shadow-inner ring-1 ring-plum-900/10 transition focus:bg-white focus:ring-2 focus:ring-rose-500 sm:h-16 sm:text-3xl @error('code') ring-rose-400 @enderror"
                   :class="digits[i] && 'bg-white ring-rose-300 -translate-y-0.5'">
        </template>
    </div>
    <input type="hidden" name="code" :value="code">
    @error('code') <p class="error">{{ $message }}</p> @enderror

    @if ($devCode)
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-dashed border-gold-500/60 bg-gold-100/60 px-4 py-3 text-sm">
            <span class="text-gold-700"><span class="font-bold">Test mode</span> · emails go to the log on this computer. Your code:</span>
            <button type="button" @click="fill('{{ $devCode }}')" class="rounded-full bg-white px-3 py-1 font-mono text-base font-bold tracking-widest text-plum-900 shadow-card hover:shadow-lift">{{ $devCode }}</button>
        </div>
    @endif
</div>
