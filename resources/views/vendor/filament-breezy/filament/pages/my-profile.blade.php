<x-filament::page>
    <div class="family-profile-settings">
        @foreach ($this->getRegisteredMyProfileComponents() as $component)
            @unless (is_null($component))
                @livewire($component)
            @endunless
        @endforeach
    </div>
</x-filament::page>
