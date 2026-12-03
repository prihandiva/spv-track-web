@props([
    'model',
    'name' => null,
    'optionsExpr' => '[]',
    'placeholder' => '-- Pilih Opsi --',
    'searchPlaceholder' => 'Ketik untuk mencari...',
    'requiredExpr' => 'false',
    'onChange' => null,
    'mono' => false,
    'bold' => true,
    'accentBorder' => null,
])

@once
<style>
    .ss-wrap {
        position: relative;
        width: 100%;
    }
    .ss-trigger {
        width: 100%;
        min-height: 40px;
        background: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        padding: 8px 12px;
        font-size: 13px;
        color: #1f2937;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        text-align: left;
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .ss-trigger:hover {
        border-color: #285491;
    }
    .ss-trigger.ss-open {
        border-color: #285491;
        box-shadow: 0 0 0 3px rgba(40, 84, 145, 0.12);
    }
    .ss-trigger-label {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        text-transform: none;
    }
    .ss-trigger-label.ss-placeholder {
        color: #9ca3af;
        font-weight: 500;
    }
    .ss-panel {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        min-width: 220px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 14px 32px -6px rgba(15, 23, 42, 0.18), 0 4px 10px -2px rgba(15, 23, 42, 0.06);
        z-index: 140;
        overflow: hidden;
    }
    .ss-search-box {
        padding: 8px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        position: relative;
    }
    .ss-search-input {
        width: 100%;
        box-sizing: border-box;
        padding: 7px 28px 7px 30px;
        font-size: 12px;
        border: 1px solid #dbe2ea;
        border-radius: 8px;
        background: #ffffff;
        color: #1e293b;
        outline: none;
        text-transform: none !important;
        box-shadow: none !important;
    }
    .ss-search-input:focus {
        border-color: #285491 !important;
        box-shadow: 0 0 0 2px rgba(40, 84, 145, 0.1) !important;
    }
    .ss-list {
        max-height: 230px;
        overflow-y: auto;
        padding: 5px;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .ss-option {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #1e293b;
        font-size: 12.5px;
        font-weight: 500;
        text-align: left;
        cursor: pointer;
        transition: background 0.12s ease, color 0.12s ease;
        text-transform: none;
    }
    .ss-option:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .ss-option.ss-selected {
        background: #eff6ff;
        color: #1e40af;
        font-weight: 700;
    }
    .ss-option-text {
        flex: 1;
        min-width: 0;
        line-height: 1.35;
        word-break: break-word;
    }
    .ss-empty {
        padding: 16px 10px;
        text-align: center;
        font-size: 12px;
        color: #94a3b8;
    }
</style>
@endonce

<div class="ss-wrap"
    x-data="{
        ddOpen: false,
        ddSearch: '',
        get ddOptions() {
            return {{ $optionsExpr }};
        },
        get ddFiltered() {
            const q = (this.ddSearch || '').trim().toLowerCase();
            if (!q) return this.ddOptions;
            return this.ddOptions.filter(o =>
                String(o.search || o.label || '').toLowerCase().includes(q)
                || String(o.value || '').toLowerCase().includes(q)
            );
        },
        get ddSelectedLabel() {
            const cur = String({{ $model }} ?? '');
            const found = this.ddOptions.find(o => String(o.value) === cur);
            return found ? found.label : {{ Js::from($placeholder) }};
        },
        ddSelect(opt) {
            {{ $model }} = String(opt.value);
            this.ddOpen = false;
            this.ddSearch = '';
            @if($onChange)
                {{ $onChange }};
            @endif
        }
    }"
    @click.outside="ddOpen = false">

    @if($name)
        <input type="text"
               name="{{ $name }}"
               :value="{{ $model }}"
               :required="{{ $requiredExpr }}"
               tabindex="-1"
               aria-hidden="true"
               style="position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px; bottom: 0; left: 50%; border: 0; padding: 0;">
    @endif

    <button type="button"
            @click="ddOpen = !ddOpen; if (ddOpen) $nextTick(() => $refs.ddSearchInput?.focus())"
            class="ss-trigger"
            :class="{ 'ss-open': ddOpen }"
            @if($accentBorder || $mono || $bold)
            style="{{ $bold ? 'font-weight: 600;' : '' }} {{ $mono ? 'font-family: ui-monospace, SFMono-Regular, Menlo, monospace;' : '' }} {{ $accentBorder ? 'border-color: '.$accentBorder.';' : '' }}"
            @endif>
        <span class="ss-trigger-label"
              :class="{ 'ss-placeholder': !({{ $model }}) }"
              x-text="ddSelectedLabel"></span>
        <i class="ph-bold" :class="ddOpen ? 'ph-caret-up' : 'ph-caret-down'" style="font-size: 12px; color: #64748b; flex-shrink: 0;"></i>
    </button>

    <div x-cloak
         x-show="ddOpen"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-1"
         class="ss-panel">
        <div class="ss-search-box">
            <i class="ph-bold ph-magnifying-glass" style="position: absolute; left: 17px; top: 50%; transform: translateY(-50%); font-size: 13px; color: #64748b; pointer-events: none;"></i>
            <input type="text"
                   x-ref="ddSearchInput"
                   x-model="ddSearch"
                   @keydown.escape.stop="ddOpen = false"
                   @keydown.enter.prevent="if (ddFiltered.length > 0) ddSelect(ddFiltered[0])"
                   placeholder="{{ $searchPlaceholder }}"
                   class="ss-search-input no-uppercase">
            <button type="button" x-show="ddSearch" @click="ddSearch = ''"
                    style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 15px; color: #94a3b8; cursor: pointer; line-height: 1; padding: 0;">&times;</button>
        </div>
        <div class="ss-list">
            <template x-for="opt in ddFiltered.slice(0, 120)" :key="opt.value">
                <button type="button"
                        @click="ddSelect(opt)"
                        class="ss-option"
                        :class="{ 'ss-selected': String({{ $model }} ?? '') === String(opt.value) }"
                        @if($mono) style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;" @endif>
                    <span class="ss-option-text" x-text="opt.label"></span>
                    <i x-show="String({{ $model }} ?? '') === String(opt.value)" class="ph-bold ph-check" style="color: #059e3d; font-size: 14px; flex-shrink: 0;"></i>
                </button>
            </template>
            <div x-show="ddFiltered.length > 120" class="ss-empty" style="padding: 8px 10px; font-size: 10.5px; border-top: 1px solid #f1f5f9;">
                Menampilkan 120 dari <span x-text="ddFiltered.length"></span> hasil — ketik kata kunci untuk menyaring.
            </div>
            <div x-show="ddFiltered.length === 0" class="ss-empty">
                Tidak ditemukan hasil yang cocok
            </div>
        </div>
    </div>
</div>
