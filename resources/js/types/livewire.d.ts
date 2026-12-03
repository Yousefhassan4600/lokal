/** Livewire ships its ESM build without types; the storefront only needs these two handles. */
declare module '*livewire.esm' {
    type AlpineGlobal = { data(name: string, factory: (...args: never[]) => object): void };
    export const Alpine: AlpineGlobal;
    export const Livewire: { start(): void };
}
