<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center justify-end gap-4 pt-2">
            <x-filament::button type="submit" color="primary" size="lg">
                Simpan Pengaturan Navbar & Footer
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
