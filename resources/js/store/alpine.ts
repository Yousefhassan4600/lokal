/** What Alpine adds to `this` inside a component. */
export type Magic = {
    $refs: Record<string, HTMLElement>;
    $wire: Record<string, (...args: unknown[]) => Promise<unknown>>;
    $watch(name: string, callback: (value: unknown) => void): void;
    $nextTick(callback?: () => void): Promise<void>;
    $el: HTMLElement;
    $root: HTMLElement;
};

/** Small toast for storefront messages (session flash or `toast` events from Livewire). */
export function toast(initial: string | null) {
    let timer = 0;
    return {
        text: '' as string,
        init(this: { show(m: string | null): void }) { if (initial) this.show(initial); },
        show(this: { text: string }, message: string | null) {
            if (!message) return;
            this.text = message;
            window.clearTimeout(timer);
            timer = window.setTimeout(() => { this.text = ''; }, 3200);
        },
    };
}

/** Four code boxes: auto-advance, paste, Arabic digits, auto-submit through Livewire. */
export function otp() {
    return {
        digits: ['', '', '', ''] as string[],
        // $root, not $el: inside an @input handler $el is the input itself.
        boxes(this: Magic) { return Array.from(this.$root.querySelectorAll<HTMLInputElement>('input[data-digit]')); },
        init(this: Magic & { boxes(): HTMLInputElement[] }) { this.$nextTick(() => this.boxes()[0]?.focus()); },
        put(this: Magic & { digits: string[]; boxes(): HTMLInputElement[]; submit(): void }, index: number, value: string) {
            const clean = value.replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d))).replace(/\D/g, '');
            const next = [...this.digits];
            if (!clean) { next[index] = ''; this.digits = next; return; }
            clean.slice(0, 4 - index).split('').forEach((d, k) => { next[index + k] = d; });
            this.digits = next;
            this.boxes().forEach((box, i) => { box.value = next[i]; });
            if (next.join('').length === 4) this.submit();
            else this.boxes()[Math.min(3, index + clean.length)]?.focus();
        },
        back(this: { digits: string[]; boxes(): HTMLInputElement[] }, index: number, event: KeyboardEvent) {
            if (event.key === 'Backspace' && !this.digits[index] && index > 0) this.boxes()[index - 1]?.focus();
        },
        async submit(this: Magic & { digits: string[]; boxes(): HTMLInputElement[] }) {
            const ok = await this.$wire.verify(this.digits.join(''));
            if (!ok) { // wrong code: clear the boxes and start again
                this.digits = ['', '', '', ''];
                this.boxes().forEach(box => { box.value = ''; });
                this.boxes()[0]?.focus();
            }
        },
    };
}
