{{-- Liste déroulante stylée. Props : options (valeur => libellé), selected, tone = dark|light. --}}
@props(['options', 'selected' => null, 'tone' => 'dark', 'label'])
<label class="u-select u-select--{{ $tone }}">
    <span class="u-sr-only">{{ $label }}</span>
    <select {{ $attributes->merge(['class' => 'u-select__field']) }}>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $value === (string) $selected)>{{ $text }}</option>
        @endforeach
    </select>
    <i class="fa-solid fa-chevron-down u-select__chevron" aria-hidden="true"></i>
</label>
