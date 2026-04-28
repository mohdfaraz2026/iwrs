@props([
    'target' => '_blank',
])

<a href="{{ $url }}" target="{{ $target }}"
  class="waves-effect waves-light btn {{ $btnSize }} {{ $btnColor }}">
  {{ $label }}
  @if ($count > 0)
    <span class="badge {{ $badgeClass }}">{{ $count }}</span>
  @endif
</a>
