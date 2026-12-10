import { circleMarker, control, geoJSON, layerGroup, map as createMap, tooltip } from 'leaflet';

const padding = [22, 22];
const wheelZoomStep = 0.5;
const municipalBoundaryZoom = 6;
const cityLabelZoom = 8.5;
const numberFormat = new Intl.NumberFormat('pt-BR');

function cityLabel(city) {
    const name = city.state ? `${city.city}, ${city.state}` : city.city;
    const quantity = city.total === 1 ? '1 inscrição' : `${numberFormat.format(city.total)} inscrições`;

    return { name, quantity };
}

function cityPopup({ name, quantity }) {
    const popup = document.createElement('div');
    const heading = document.createElement('strong');
    heading.textContent = name;
    popup.append(heading, document.createElement('br'), document.createTextNode(quantity));

    return popup;
}

function labelsOverlap(first, second) {
    const gap = 4;

    return first.left < second.right + gap && first.right + gap > second.left
        && first.top < second.bottom + gap && first.bottom + gap > second.top;
}

export default function registrationOrigins() {
    let root;
    let map;
    let brazil;
    let santaCatarina;
    let states;
    let stateOutline;
    let municipalities;
    let markers;
    let labels;
    let cityLabels = [];
    let request;
    let municipalitiesRequest;
    let resizeObserver;
    let dataObserver;

    return {
        view: 'chart',
        ready: false,
        error: false,
        expanded: false,
        fallbackFullscreen: false,

        init() {
            root = this.$el;
            dataObserver = new MutationObserver(() => {
                if (this.ready) this.refreshMarkers();
            });
            dataObserver.observe(root, { attributes: true, attributeFilter: ['data-origins'] });
        },

        destroy() {
            request?.abort();
            municipalitiesRequest?.abort();
            dataObserver?.disconnect();
            resizeObserver?.disconnect();
            map?.remove();
        },

        show(view) {
            this.view = view;

            if (view === 'map') {
                this.$nextTick(() => this.ready ? this.resizeMap() : this.loadMap());
            }
        },

        async loadMap() {
            if (request || this.ready) return;

            this.error = false;
            request = new AbortController();

            try {
                const response = await fetch(root.dataset.boundaries, { signal: request.signal });
                if (!response.ok) throw new Error('Map boundaries unavailable');

                const boundaries = await response.json();
                if (request.signal.aborted || this.view !== 'map') return;

                map = createMap(this.$refs.map, {
                    attributionControl: false,
                    zoomControl: false,
                    scrollWheelZoom: false,
                    zoomSnap: 0.25,
                    zoomDelta: 0.75,
                    maxZoom: 14,
                    maxBoundsViscosity: 0.85,
                });
                map.createPane('registration-states').style.zIndex = 380;
                map.createPane('registration-municipalities').style.zIndex = 390;

                states = geoJSON(boundaries, {
                    pane: 'registration-states',
                    interactive: false,
                    style: ({ properties }) => ({
                        color: properties.uf === 'SC' ? '#487760' : '#9cae9d',
                        weight: properties.uf === 'SC' ? 1.5 : 1,
                        fillColor: properties.uf === 'SC' ? '#bdd9bd' : '#dce8d8',
                        fillOpacity: 1,
                    }),
                }).addTo(map);
                brazil = states.getBounds();
                stateOutline = states.getLayers().find(layer => layer.feature.properties.uf === 'SC');
                santaCatarina = stateOutline?.getBounds() ?? brazil;
                map.setMaxBounds(brazil.pad(0.25));

                control.zoom({
                    position: 'topright',
                    zoomInTitle: 'Aumentar zoom',
                    zoomOutTitle: 'Diminuir zoom',
                }).addTo(map);

                markers = layerGroup().addTo(map);
                labels = layerGroup().addTo(map);
                this.fit('sc');
                map.on('zoomend', () => this.updateMunicipalities());
                map.on('moveend', () => this.updateCityLabels());
                this.refreshMarkers();
                this.updateMunicipalities();
                resizeObserver = new ResizeObserver(() => this.resizeMap());
                resizeObserver.observe(this.$refs.map);
                this.ready = true;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Não foi possível carregar o mapa de inscrições.', error);
                    map?.remove();
                    map = null;
                    this.error = true;
                }
            } finally {
                request = null;
            }
        },

        refreshMarkers() {
            markers.clearLayers();
            cityLabels = [];
            const cities = JSON.parse(root.dataset.origins);
            const largest = cities.reduce((max, city) => Math.max(max, city.total), 1);

            for (const city of cities.sort((first, second) => second.total - first.total)) {
                const label = cityLabel(city);
                const coordinates = [city.lat, city.lng];
                const radius = 6 + 13 * Math.sqrt(city.total / largest);
                const point = circleMarker(coordinates, {
                    radius,
                    color: '#fff',
                    weight: 2,
                    fillColor: '#235f4b',
                    fillOpacity: 0.88,
                }).bindPopup(cityPopup(label)).addTo(markers);

                const element = point.getElement();
                element.setAttribute('tabindex', '0');
                element.setAttribute('role', 'button');
                element.setAttribute('aria-label', `${label.name}: ${label.quantity}`);
                element.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter' && event.key !== ' ') return;

                    event.preventDefault();
                    event.stopPropagation();
                    point.openPopup();
                });

                const cityName = document.createElement('span');
                cityName.textContent = city.city;
                cityLabels.push(tooltip({
                    className: 'registration-origins-city-label',
                    permanent: true,
                    offset: [radius, 0],
                    opacity: 1,
                }).setLatLng(coordinates).setContent(cityName));
            }

            this.updateCityLabels();
        },

        async loadMunicipalities() {
            if (municipalitiesRequest) return;

            const controller = new AbortController();
            municipalitiesRequest = controller;

            try {
                const response = await fetch(root.dataset.municipalities, { signal: controller.signal });
                if (!response.ok) throw new Error('Municipal boundaries unavailable');

                const boundaries = await response.json();
                if (controller.signal.aborted) return;

                municipalities = geoJSON(boundaries, {
                    pane: 'registration-municipalities',
                    interactive: false,
                    style: { color: '#5d806c', weight: 0.8, fillColor: '#bdd9bd', fillOpacity: 1 },
                });

                this.updateMunicipalities();
            } catch (error) {
                if (!controller.signal.aborted) console.warn('Não foi possível carregar os limites municipais.', error);
            } finally {
                municipalitiesRequest = null;
            }
        },

        updateMunicipalities() {
            if (!stateOutline || !this.$refs.map.clientWidth || !this.$refs.map.clientHeight) return;

            const stateZoom = map.getBoundsZoom(santaCatarina, false, padding.map(value => value * 2));
            if (map.getZoom() < Math.min(municipalBoundaryZoom, stateZoom)) {
                if (municipalities && map.hasLayer(municipalities)) {
                    municipalities.remove();
                    states.addLayer(stateOutline);
                }

                return;
            }

            if (!municipalities) {
                void this.loadMunicipalities();
            } else if (!map.hasLayer(municipalities)) {
                municipalities.addTo(map);
                states.removeLayer(stateOutline);
            }
        },

        updateCityLabels() {
            labels.clearLayers();
            if (map.getZoom() < cityLabelZoom || !this.$refs.map.clientWidth) return;

            const bounds = map.getBounds();
            const candidates = cityLabels.filter(label => bounds.contains(label.getLatLng()));
            candidates.forEach(label => labels.addLayer(label));

            const viewport = this.$refs.map.getBoundingClientRect();
            const areas = candidates.map(label => label.getElement().getBoundingClientRect());
            const visible = [];

            for (const [index, area] of areas.entries()) {
                if (area.left < viewport.left || area.right > viewport.right
                    || area.top < viewport.top || area.bottom > viewport.bottom
                    || visible.some(other => labelsOverlap(area, other))) {
                    labels.removeLayer(candidates[index]);
                } else {
                    visible.push(area);
                }
            }
        },

        resizeMap() {
            if (!map || !this.$refs.map.clientWidth || !this.$refs.map.clientHeight) return;

            map.invalidateSize({ debounceMoveend: true });
            map.setMinZoom(map.getBoundsZoom(brazil, false, padding));

            if (this.ready) {
                this.updateMunicipalities();
                this.updateCityLabels();
            }
        },

        zoomWithWheel(event) {
            if (!this.ready || !event.ctrlKey || event.deltaY === 0) return;

            event.preventDefault();

            const currentZoom = map.getZoom();
            const requestedZoom = currentZoom - Math.sign(event.deltaY) * wheelZoomStep;
            const zoom = Math.max(map.getMinZoom(), Math.min(map.getMaxZoom(), requestedZoom));

            if (zoom !== currentZoom) {
                map.setZoomAround(map.mouseEventToContainerPoint(event), zoom, { animate: false });
            }
        },

        fit(extent) {
            if (!map) return;

            this.resizeMap();
            map.fitBounds(extent === 'br' ? brazil : santaCatarina, { padding, animate: false });
        },

        async toggleFullscreen() {
            if (this.expanded) {
                if (this.fallbackFullscreen) {
                    this.fallbackFullscreen = false;
                    this.expanded = false;
                } else {
                    await document.exitFullscreen();
                }

                return;
            }

            const frame = this.$refs.frame;
            if (frame.requestFullscreen) {
                try {
                    await frame.requestFullscreen();
                    return;
                } catch {
                    // Fall back to an expanded panel when the browser denies fullscreen.
                }
            }

            this.fallbackFullscreen = true;
            this.expanded = true;
        },

        updateFullscreen() {
            this.expanded = document.fullscreenElement === this.$refs.frame;
        },
    };
}
