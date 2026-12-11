{{-- <x-icon name="house" /> : an icon of public/fida/icons.svg (Font Awesome, solid; set="regular" for the outline style, set="brands" for logos) --}}
@props(['name', 'set' => 'solid'])
<i {{ $attributes->class('fi') }}><svg aria-hidden="true"><use href="{{ asset_v('fida/icons.svg') }}#{{ ['regular' => 'r', 'brands' => 'b'][$set] ?? 's' }}-{{ $name }}"/></svg></i>
