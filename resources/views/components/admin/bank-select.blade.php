@props([
    'accounts' => [],
    'name' => 'rekening_tujuan',
    'label' => 'Rekening Tujuan',
    'value' => '',
    'disabledExpr' => null,
    'compact' => false,
])

@php
    $options = collect($accounts)->map(function ($acc) {
        if (!empty($acc['label'])) {
            return $acc['label'];
        }
        $bank = trim((string) ($acc['bank'] ?? ''));
        $number = trim((string) ($acc['number'] ?? ''));
        $holder = trim((string) ($acc['holder'] ?? ''));

        return trim($bank . ($number !== '' ? " — {$number}" : '') . ($holder !== '' ? " (a.n. {$holder})" : ''));
    })->filter()->values()->all();

    $initialValue = (string) $value;
    if ($initialValue === '' && count($options) > 0) {
        $initialValue = $options[0];
    }

    $presetList = array_merge($options, ['Tunai / Cash di Lokasi']);
    $isCustomInitial = $initialValue !== '' && ! in_array($initialValue, $presetList, true);
    $initialChoice = $isCustomInitial ? '__custom__' : ($initialValue ?: ($options[0] ?? '__custom__'));
@endphp

<div
    x-data="{
        choice: @js($initialChoice),
        customValue: @js($isCustomInitial ? $initialValue : ''),
        get resolvedValue() {
            return this.choice === '__custom__' ? this.customValue : this.choice;
        }
    }"
    class="space-y-1.5"
>
    @if ($label)
        <div class="flex items-center justify-between gap-2">
            <label class="block text-[11px] font-semibold text-[#4A5043]">{{ $label }}</label>
            @if (count($options) === 0 && auth()->user()?->isOwner())
                <a href="{{ route('admin.settings.edit') }}" class="text-[10px] font-semibold text-[#A8763E] hover:underline">Atur Rekening &nearr;</a>
            @endif
        </div>
    @endif

    <select
        x-model="choice"
        @if ($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
        class="w-full {{ $compact ? 'min-h-[38px] text-xs' : 'min-h-[40px] text-xs sm:text-sm' }} px-3 rounded-xl border border-[#D8CEBC] bg-white text-[#16231D] focus:border-[#172A22] focus:outline-none transition"
    >
        @if (count($options) > 0)
            <optgroup label="Rekening dari Pengaturan Situs">
                @foreach ($options as $opt)
                    <option value="{{ $opt }}">{{ $opt }}</option>
                @endforeach
            </optgroup>
        @endif
        <option value="Tunai / Cash di Lokasi">Tunai / Cash di Lokasi</option>
        <option value="__custom__">Rekening Lain / Input Manual...</option>
    </select>

    <input
        x-show="choice === '__custom__'"
        x-cloak
        type="text"
        x-model="customValue"
        @if ($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
        placeholder="cth. Transfer ke BRI 0123456 a.n. Nama Tamu"
        class="w-full min-h-[38px] px-3 rounded-xl border border-[#D8CEBC] bg-[#FAF8F4] focus:bg-white text-xs text-[#16231D] focus:border-[#172A22] focus:outline-none"
    >

    <input
        type="hidden"
        name="{{ $name }}"
        :value="resolvedValue"
        @if ($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
    >
</div>
