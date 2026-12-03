<div>
<div class="showroom3d" wire:ignore x-data="showroom(@js($boot))" :class="{ 'no-3d': !webgl }">
    <div class="s3d-canvas" x-ref="host"></div>

    {{-- No WebGL: a plain product grid that opens the same product card. --}}
    <template x-if="!webgl">
        <div class="s3d-grid">
            <template x-for="category in categories" :key="category.id">
                <section>
                    <h2 x-text="category.name"></h2>
                    <div>
                        <template x-for="item in category.products" :key="item.id">
                            <button type="button" @click="pick(item)">
                                <img :src="item.thumb || item.image" alt="" loading="lazy">
                                <strong x-text="item.name"></strong>
                                <span><span x-text="fmt(item.price)"></span> <small x-text="currency"></small></span>
                            </button>
                        </template>
                    </div>
                </section>
            </template>
        </div>
    </template>

    <div class="s3d-loading" x-show="loading" x-transition:leave.duration.600ms aria-hidden="true">
        @if ($boot['store']['logo'])<img src="{{ $boot['store']['logo'] }}" alt="">@else<strong>{{ $boot['store']['name'] }}</strong>@endif
        <i></i>
    </div>
    <div x-ref="street" class="s3d-street" :class="{ 'is-night': night }" x-show="outside" @click="enter()"
         role="button" tabindex="0" aria-label="{{ tr('Enter the shop', 'ادخل المتجر') }}"
         @keydown.enter="enter()" @keydown.space.prevent="enter()">
        <div class="s3d-facade">
            <div x-ref="doorway" class="s3d-doorway">
                <div x-ref="shutter" class="s3d-shutter">
                    <div class="s3d-poster">
                        @if ($boot['store']['logo'])<img src="{{ $boot['store']['logo'] }}" alt="{{ $boot['store']['name'] }}">@else<strong>{{ $boot['store']['name'] }}</strong>@endif
                    </div>
                </div>
            </div>
        </div>
        <div class="s3d-rain" x-show="night" aria-hidden="true">
            @for ($i = 0; $i < 65; $i++)
                <i style="left: {{ ($i * 37) % 100 }}%; animation-delay: {{ -($i % 13) * .17 }}s; animation-duration: {{ .65 + ($i % 5) * .12 }}s"></i>
            @endfor
        </div>
    </div>

    <button type="button" class="s3d-back" x-show="showBack" x-cloak @click="back()">
        <x-store.icon name="arrow-left" :size="16"/><span x-text="mode === 'booth' ? @js(tr('Sections', 'الأقسام')) : @js(tr('Back', 'رجوع'))"></span>
    </button>

    <p class="s3d-hint" :class="{ 'is-top': mode === 'product' }" x-show="hint" x-text="hint" x-cloak></p>

    <nav class="s3d-tabs" x-show="narrow && multi && mode === 'hall'" x-cloak aria-label="{{ tr('Sections', 'الأقسام') }}">
        <template x-for="(category, i) in categories" :key="category.id">
            <button type="button" :aria-current="i === hallAt ? 'true' : null" @click="tab(i)" x-text="category.name"></button>
        </template>
    </nav>

    <template x-if="product">
        <aside class="s3d-panel">
            <button type="button" class="s3d-close" @click="close()" aria-label="{{ tr('Close', 'إغلاق') }}"><x-store.icon name="x" :size="15"/></button>
            <h2 x-text="product.name"></h2>
            <p class="s3d-price"><span x-text="fmt(shownPrice)"></span> <small x-text="currency"></small>
                <s x-show="product.was && shownPrice === product.price" x-text="product.was ? fmt(product.was) : ''"></s></p>
            <template x-if="product.colors.length">
                <div>
                    <p class="s3d-label">{{ tr('Colour', 'اللون') }} <span x-text="swatch?.name"></span></p>
                    <div class="s3d-swatches" role="radiogroup" aria-label="{{ tr('Colour', 'اللون') }}">
                        <template x-for="(c, i) in product.colors" :key="c.hex">
                            <button type="button" role="radio" :aria-checked="i === color ? 'true' : 'false'" :aria-label="c.name" :title="c.name"
                                    :style="{ background: c.hex }" @click="pickColor(i)"></button>
                        </template>
                    </div>
                </div>
            </template>
            <div class="s3d-sizes" x-show="sizing">
                <p class="s3d-label">{{ tr('Choose your size', 'اختر المقاس') }}</p>
                <div>
                    <template x-for="v in sizes" :key="v.id">
                        <button type="button" :disabled="!v.available || busy !== null" :class="{ 'is-busy': busy === v.id }"
                                :title="v.available ? '' : @js(tr('Sold out', 'نفد'))" @click="add(v.id)" x-text="v.size ?? @js(tr('One size', 'مقاس واحد'))"></button>
                    </template>
                </div>
            </div>
            <button type="button" class="s3d-add" :disabled="!live.length || busy !== null" @click="addToBag()" x-text="addLabel"></button>
            <p class="s3d-notice" :class="{ 'is-ok': notice?.ok }" x-show="notice" role="status">
                <x-store.icon name="check" :size="14" x-show="notice?.ok"/><span x-text="notice?.text"></span>
            </p>
            <p class="s3d-count" x-show="total > 1" x-text="countText"></p>
        </aside>
    </template>

    <x-store.account-icon class="s3d-account"/>
    <a :href="checkout" class="s3d-bag" x-show="!outside && count > 0" x-cloak
       :aria-label="@js(tr('Bag — checkout', 'الحقيبة — إتمام الطلب')) + ' (' + count + ')'">
        <img src="/showroom/bag.webp" alt="" width="64" height="93" decoding="async">
        <span x-text="count > 99 ? '99+' : count"></span>
    </a>
</div>
</div>
