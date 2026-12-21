@props(['pad' => 'p-5'])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-card '.$pad]) }}>{{ $slot }}</div>
