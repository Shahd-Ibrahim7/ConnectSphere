{{-- Desktop sidebar + mobile drawer (same content) --}}
<aside class="fixed inset-y-0 left-0 z-30 hidden w-[280px] border-r border-line bg-sidebar px-5 py-7 lg:block">
    <x-sidebar-nav />
</aside>
<div id="drawer" class="fixed inset-0 z-50 hidden lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
    <div data-drawer-close class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>
    <aside class="fade-in absolute inset-y-0 left-0 w-[290px] max-w-[85vw] overflow-y-auto border-r border-line bg-sidebar px-5 py-6">
        <button type="button" data-drawer-close class="absolute right-3 top-3 grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated" aria-label="Close menu"><x-icon name="x" /></button>
        <x-sidebar-nav />
    </aside>
</div>
