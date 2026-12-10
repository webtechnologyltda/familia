function previewError(status) {
    if (status === 415) {
        return 'Este formato está disponível para download.';
    }

    return 'Não foi possível visualizar o comprovante. Você pode baixá-lo pelo botão acima.';
}

async function renderPage(pdf, canvas, pageNumber) {
    const page = await pdf.getPage(pageNumber);
    const originalSize = page.getViewport({ scale: 1 });
    const scale = Math.min(2, 1800 / Math.max(originalSize.width, originalSize.height));
    const viewport = page.getViewport({ scale });

    canvas.style.width = `${originalSize.width * 1.2}px`;
    canvas.style.aspectRatio = `${originalSize.width} / ${originalSize.height}`;
    canvas.width = Math.ceil(viewport.width);
    canvas.height = Math.ceil(viewport.height);
    await page.render({ canvas, viewport }).promise;
    page.cleanup();
}

function observePages(pdf, container, viewport, size, reportError) {
    const observer = new IntersectionObserver((entries) => {
        for (const { isIntersecting, target } of entries) {
            if (isIntersecting) {
                observer.unobserve(target);
                renderPage(pdf, target, Number(target.dataset.page)).catch(reportError);
            }
        }
    }, { root: viewport, rootMargin: '200px 0px' });

    const pages = document.createDocumentFragment();
    for (let number = 1; number <= pdf.numPages; number++) {
        const canvas = document.createElement('canvas');
        canvas.className = 'ledger-proof-pdf-page';
        canvas.dataset.page = String(number);
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', `Página ${number} de ${pdf.numPages}`);
        canvas.textContent = `Página ${number} de ${pdf.numPages}`;
        canvas.style.width = `${size.width * 1.2}px`;
        canvas.style.aspectRatio = `${size.width} / ${size.height}`;
        // Reserve space for every page while allocating pixels only as the reader scrolls.
        canvas.width = canvas.height = 0;
        pages.append(canvas);
        observer.observe(canvas);
    }
    container.replaceChildren(pages);

    return observer;
}

export default function ledgerProofPreview() {
    let activeRequest = null;

    return {
        downloadUrl: null,
        imageUrl: null,
        loading: false,
        error: null,
        proofIndex: null,

        async openProof(previewUrl, downloadUrl, index, modalId) {
            this.closeProof();
            this.loading = true;
            this.downloadUrl = downloadUrl;
            this.proofIndex = index;
            const modal = document.getElementById(modalId);
            const viewport = modal?.querySelector('.ledger-proof-viewport');
            const container = modal?.querySelector('.ledger-proof-pdf-pages');
            const request = { controller: new AbortController(), container };
            activeRequest = request;

            try {
                if (!viewport || !container) {
                    this.error = previewError();
                    return;
                }

                viewport.scrollTop = 0;
                const response = await fetch(previewUrl, { signal: request.controller.signal });
                if (!response.ok) {
                    if (activeRequest === request) this.error = previewError(response.status);
                    return;
                }

                const type = response.headers.get('Content-Type')?.split(';')[0];
                if (type?.startsWith('image/')) {
                    const blob = await response.blob();
                    if (activeRequest === request) this.imageUrl = URL.createObjectURL(blob);
                    return;
                }
                if (type !== 'application/pdf') {
                    if (activeRequest === request) this.error = previewError();
                    return;
                }

                const [{ getDocument, GlobalWorkerOptions }, { default: workerUrl }, bytes] = await Promise.all([
                    import('pdfjs-dist/legacy/build/pdf.mjs'),
                    import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?worker&url'),
                    response.arrayBuffer(),
                ]);
                if (activeRequest !== request) return;

                GlobalWorkerOptions.workerSrc = workerUrl;
                request.pdf = getDocument({ data: new Uint8Array(bytes), isEvalSupported: false });
                const pdf = await request.pdf.promise;
                const firstPage = await pdf.getPage(1);
                if (activeRequest !== request) return;

                request.observer = observePages(pdf, container, viewport, firstPage.getViewport({ scale: 1 }), () => {
                    if (activeRequest === request) this.error = previewError();
                });
            } catch {
                if (activeRequest === request) this.error = previewError();
            } finally {
                if (activeRequest === request) this.loading = false;
            }
        },

        imageFailed() {
            if (!this.imageUrl) return;

            URL.revokeObjectURL(this.imageUrl);
            this.imageUrl = null;
            this.error = previewError();
        },

        closeProof() {
            const request = activeRequest;
            activeRequest = null;
            request?.controller.abort();
            request?.observer?.disconnect();
            request?.pdf?.destroy().catch(() => {});
            if (this.imageUrl) URL.revokeObjectURL(this.imageUrl);

            request?.container?.replaceChildren();
            this.imageUrl = null;
            this.downloadUrl = null;
            this.proofIndex = null;
            this.loading = false;
            this.error = null;
        },

        destroy() {
            this.closeProof();
        },
    };
}
