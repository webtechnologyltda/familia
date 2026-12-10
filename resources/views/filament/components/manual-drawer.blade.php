@php
    use App\Support\Manual\PanelManual;

    $manualHome = PanelManual::url();
    $topicUrl = PanelManual::url(request()->route()?->getName());
@endphp

<div
    x-data="{
        url: @js($topicUrl),
        title: '',
        html: '',
        loading: false,
        failed: false,
        revision: 0,

        async load(url) {
            const revision = ++this.revision
            this.url = url.href
            this.title = ''
            this.html = ''
            this.loading = true
            this.failed = false

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/vnd.larecipe.page+json' },
                })
                if (!response.ok) throw new Error()

                const { page } = await response.json()
                if (revision !== this.revision) return

                this.title = page.title
                this.html = this.sectionHtml(page.html, url.hash)
                this.loading = false

                this.$nextTick(() => {
                    if (revision !== this.revision) return

                    const title = this.$root.querySelector('.panel-manual-title')
                    title.closest('.fi-modal-window').scrollTop = 0
                    title.focus({ preventScroll: true })
                })
            } catch {
                if (revision !== this.revision) return

                this.loading = false
                this.failed = true
            }
        },

        sectionHtml(html, hash) {
            if (!hash) return html

            const article = document.createElement('template')
            article.innerHTML = html

            const heading = article.content.getElementById(decodeURIComponent(hash.slice(1)))
            if (!heading?.matches('h2, h3, h4, h5, h6')) return html

            const section = document.createElement('template')
            const level = Number(heading.tagName[1])

            for (let node = heading; node; node = node.nextSibling) {
                if (node !== heading && node instanceof HTMLHeadingElement && Number(node.tagName[1]) <= level) break
                section.content.append(node.cloneNode(true))
            }

            return section.innerHTML
        },

        follow(event) {
            const link = event.target.closest('a[href]')
            if (!link || link.target || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return

            const url = new URL(link.getAttribute('href'), this.url)
            if (url.origin !== location.origin || !(
                url.pathname === @js($manualHome) || url.pathname.startsWith(@js($manualHome.'/'))
            )) return

            event.preventDefault()
            if (url.href !== this.url) this.load(url)
        },
    }"
    x-on:open-panel-manual.window="
        $dispatch('open-modal', { id: 'panel-manual' })
        load(new URL(@js($topicUrl), location.origin))
    "
    x-on:x-modal-opened.window="
        if ($event.detail.id === 'panel-manual') {
            $nextTick(() => $el.querySelector('.fi-modal-close-btn').focus({ preventScroll: true }))
        }
    "
    x-on:modal-closed.window="if ($event.detail.id === 'panel-manual') revision++"
>
    <x-filament::modal id="panel-manual" heading="Ajuda desta tela" width="3xl" :autofocus="false" slide-over sticky-header sticky-footer>
        <div class="panel-manual">
            <p x-show="loading" x-cloak role="status">Carregando o guia…</p>
            <p x-show="failed" x-cloak role="alert">Não foi possível carregar o guia. Abra o guia completo para continuar.</p>

            <div x-show="!loading && !failed && title" x-cloak>
                <h2 class="panel-manual-title" tabindex="-1" x-text="title"></h2>
                <article class="panel-manual-article" x-html="html" x-on:click="follow($event)"></article>
            </div>
        </div>

        <x-slot name="footer">
            <div class="panel-manual-footer">
                <x-filament::link
                    :href="$manualHome"
                    color="gray"
                    target="_blank"
                    rel="noopener"
                    icon="heroicon-o-book-open"
                >
                    Índice do manual
                </x-filament::link>

                <x-filament::link
                    :href="$topicUrl"
                    x-bind:href="url"
                    target="_blank"
                    rel="noopener"
                    icon="heroicon-o-arrow-top-right-on-square"
                    icon-position="after"
                >
                    Abrir guia completo
                </x-filament::link>
            </div>
        </x-slot>
    </x-filament::modal>
</div>
