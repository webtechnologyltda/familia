<span style="display:inline-flex;flex-wrap:wrap;gap:.375rem .75rem;">
    @foreach ($categories as $category)
        <x-financial-category :category="$category" :show-name="$showName" />
    @endforeach
</span>
