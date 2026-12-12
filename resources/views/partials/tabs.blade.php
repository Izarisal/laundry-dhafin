{{--
    Komponen tab bersama (admin).
    Input:
      $tabs  : array of ['key', 'label', 'url' (untuk varian tautan), 'count' (opsional)]
      $aktif : key tab yang aktif
      $tipe  : 'link' (default, tautan biasa tanpa JS) | 'button' (panel client-side)
      $label : (opsional) label aksesibilitas untuk <nav>
      $panelPrefix : (varian button) awalan id panel; panel = "{$panelPrefix}-{key}"
--}}
@php
    $tipe        = $tipe ?? 'link';
    $label       = $label ?? 'Tab';
    $panelPrefix = $panelPrefix ?? 'panel';
@endphp
<nav class="dl-tabs" role="tablist" aria-label="{{ $label }}" @if ($tipe === 'button') data-dl-tabs @endif>
    @foreach ($tabs as $t)
        @php $on = (string) $t['key'] === (string) $aktif; @endphp
        @if ($tipe === 'button')
            <button type="button" role="tab" id="tab-{{ $panelPrefix }}-{{ $t['key'] }}"
                class="dl-tab {{ $on ? 'is-active' : '' }}" aria-selected="{{ $on ? 'true' : 'false' }}"
                aria-controls="{{ $panelPrefix }}-{{ $t['key'] }}" tabindex="{{ $on ? '0' : '-1' }}"
                data-tab="{{ $t['key'] }}">
                <span>{{ $t['label'] }}</span>
                @isset($t['count'])<span class="dl-tab__count">{{ number_format($t['count'], 0, ',', '.') }}</span>@endisset
            </button>
        @else
            <a href="{{ $t['url'] }}" role="tab" class="dl-tab {{ $on ? 'is-active' : '' }}"
                aria-selected="{{ $on ? 'true' : 'false' }}" @if ($on) aria-current="page" @endif>
                <span>{{ $t['label'] }}</span>
                @isset($t['count'])<span class="dl-tab__count">{{ number_format($t['count'], 0, ',', '.') }}</span>@endisset
            </a>
        @endif
    @endforeach
</nav>
