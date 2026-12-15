@props([
    'role' => 'tablist',
])

<ul {{ $attributes->merge(['role' => $role])->class(['nav', 'nav-tabs', 'ds-tabs']) }}>
    {{ $slot }}
</ul>
