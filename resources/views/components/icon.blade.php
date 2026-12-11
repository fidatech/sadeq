{{-- <x-icon name="house" /> : an icon of public/fida/icons.svg (Font Awesome, solid; set="regular" for the outline style) --}}
@props(['name', 'set' => 'solid'])
<i {{ $attributes->class('fi') }}><svg aria-hidden="true"><use href="{{ asset_v('fida/icons.svg') }}#{{ $set === 'regular' ? 'r' : 's' }}-{{ $name }}"/></svg></i>
