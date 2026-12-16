class SosLocation extends HTMLElement {
    connectedCallback() {
        this.listeners = new AbortController();
        const options = { signal: this.listeners.signal };
        this.lat = this.querySelector('[name="lat"]');
        this.lng = this.querySelector('[name="lng"]');
        this.message = this.querySelector('[data-location-message]');
        const locate = this.querySelector('[data-locate]');

        locate.addEventListener('click', () => {
            if (!navigator.geolocation) {
                this.message.textContent = 'GPS tidak tersedia. Pilih titik di peta atau isi koordinat.';
                return;
            }
            locate.disabled = true;
            this.message.textContent = 'Mencari lokasi perangkat…';
            navigator.geolocation.getCurrentPosition(position => {
                if (options.signal.aborted) return;
                locate.disabled = false;
                this.setPoint(position.coords.latitude, position.coords.longitude);
                this.message.textContent = 'Lokasi perangkat terisi. Periksa titik sebelum mengirim.';
            }, () => {
                if (options.signal.aborted) return;
                locate.disabled = false;
                this.message.textContent = 'Lokasi perangkat belum tersedia. Pilih titik di peta atau isi koordinat.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        }, options);

        for (const field of [this.lat, this.lng]) {
            field.addEventListener('change', () => this.drawPoint(), options);
        }
        if (window.L || document.readyState === 'complete') {
            this.openMap();
        } else {
            window.addEventListener('load', () => this.openMap(), { ...options, once: true });
        }
    }

    openMap() {
        if (!window.L || this.map) return;
        const canvas = this.querySelector('[data-location-map]');
        canvas.hidden = false;
        this.map = window.L.map(canvas, { scrollWheelZoom: false }).setView([-6.9175, 107.6191], 11);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(this.map);
        this.map.on('click', event => {
            this.setPoint(event.latlng.lat, event.latlng.lng);
            this.message.textContent = 'Lokasi dipilih dari peta.';
        });
        this.drawPoint();
    }

    setPoint(lat, lng) {
        this.lat.value = lat.toFixed(7);
        this.lng.value = lng.toFixed(7);
        this.drawPoint();
    }

    drawPoint() {
        if (!this.map) return;
        if (!this.lat.validity.valid || !this.lng.validity.valid) {
            this.marker?.remove();
            this.marker = null;
            return;
        }
        const point = [this.lat.valueAsNumber, this.lng.valueAsNumber];
        if (this.marker) {
            this.marker.setLatLng(point);
        } else {
            this.marker = window.L.marker(point).addTo(this.map);
        }
        this.map.setView(point, Math.max(15, this.map.getZoom()));
    }

    disconnectedCallback() {
        this.listeners.abort();
        this.map?.remove();
        this.map = null;
        this.marker = null;
    }
}

if (!customElements.get('sos-location')) {
    customElements.define('sos-location', SosLocation);
}
