@props([
    'variant' => 'dark', // 'dark' = #14140f text on light bg; 'light' = #ffffff text on dark bg
    'size' => 'md',      // 'sm' | 'md' | 'lg'
])

@php
    $textColor = $variant === 'light' ? 'text-[#ffffff]' : 'text-[#14140f]';
    $sizeClasses = match($size) {
        'sm' => ['text' => 'text-[19px] gap-[0.12em]', 'bar' => 'h-[3px] -bottom-[6px] w-[105%]', 'pad' => 'pb-2'],
        'lg' => ['text' => 'text-[28px] gap-[0.13em]', 'bar' => 'h-[4px] -bottom-[8px] w-[108%]', 'pad' => 'pb-2.5'],
        default => ['text' => 'text-[23px] gap-[0.12em]', 'bar' => 'h-[3.5px] -bottom-[7px] w-[106%]', 'pad' => 'pb-2'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-baseline select-none leading-none font-bold uppercase tracking-normal {$textColor} {$sizeClasses['text']} {$sizeClasses['pad']}"]) }}
      style="font-family: 'Outfit', 'Inter', system-ui, sans-serif;">
    <span>A</span><span>L</span><span class="relative inline-block"><span>O</span><span aria-hidden="true"
          class="pointer-events-none absolute left-1/2 -translate-x-1/2 rounded-full bg-[#beff50] {{ $sizeClasses['bar'] }}"
          style="box-shadow: 0 0 6px rgba(190, 255, 80, 0.95), 0 0 14px rgba(190, 255, 80, 0.75), 0 0 24px rgba(163, 230, 53, 0.45);"></span></span><span>R</span><span>A</span>
</span>
