@php
    $latValue = old('lat', $lat ?? null);
    $lngValue = old('lng', $lng ?? null);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="lat" class="block text-sm font-medium text-gray-700">Latitude</label>
        <input type="number" step="any" min="-90" max="90" id="lat" name="lat" value="{{ $latValue }}"
               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20"
               placeholder="23.810300">
    </div>
    <div>
        <label for="lng" class="block text-sm font-medium text-gray-700">Longitude</label>
        <input type="number" step="any" min="-180" max="180" id="lng" name="lng" value="{{ $lngValue }}"
               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20"
               placeholder="90.412500">
    </div>
</div>

<div class="space-y-2">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-muted mb-0">Click the map or drag the pin to set the exact property location.</p>
        <button type="button" id="locationPickerLocate"
                class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-primary hover:text-primary">
            Use my location
        </button>
    </div>
    <div id="locationPickerMap" class="h-72 w-full rounded-xl border border-gray-200 bg-gray-100"></div>
    <p class="text-xs text-muted mb-0">Coordinates are optional but help tenants find the property in map search.</p>
</div>

@push('scripts')
    <script>
        (function () {
            const mapEl = document.getElementById('locationPickerMap');
            const latInput = document.getElementById('lat');
            const lngInput = document.getElementById('lng');
            const locateBtn = document.getElementById('locationPickerLocate');

            if (!mapEl || !latInput || !lngInput || !window.L) {
                return;
            }

            const config = window.BARIKOI_CONFIG || {};
            const configuredCenter = config.center || { lat: 23.8103, lng: 90.4125 };
            const parsedLat = parseFloat(latInput.value);
            const parsedLng = parseFloat(lngInput.value);
            const hasInitial = Number.isFinite(parsedLat) && Number.isFinite(parsedLng)
                && latInput.value !== '' && lngInput.value !== '';

            const start = hasInitial ? [parsedLat, parsedLng] : [configuredCenter.lat, configuredCenter.lng];
            const map = L.map(mapEl, { scrollWheelZoom: false }).setView(start, hasInitial ? 15 : (config.zoom || 12));

            L.tileLayer(
                config.tile_url || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                { maxZoom: 19, attribution: config.tile_url ? '&copy; Barikoi' : '&copy; OpenStreetMap' }
            ).addTo(map);

            const pin = L.divIcon({
                className: '',
                html: '<div style="width:22px;height:22px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:#10b981;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35)"></div>',
                iconSize: [22, 22],
                iconAnchor: [11, 22],
            });

            let marker = null;

            function syncInputs(lat, lng) {
                latInput.value = lat.toFixed(6);
                lngInput.value = lng.toFixed(6);
            }

            function placeMarker(lat, lng, recenter) {
                if (!marker) {
                    marker = L.marker([lat, lng], { draggable: true, icon: pin }).addTo(map);
                    marker.on('dragend', function () {
                        const position = marker.getLatLng();
                        syncInputs(position.lat, position.lng);
                    });
                } else {
                    marker.setLatLng([lat, lng]);
                }

                if (recenter) {
                    map.setView([lat, lng], Math.max(map.getZoom(), 15));
                }
            }

            if (hasInitial) {
                placeMarker(parsedLat, parsedLng, false);
            }

            map.on('click', function (event) {
                syncInputs(event.latlng.lat, event.latlng.lng);
                placeMarker(event.latlng.lat, event.latlng.lng, false);
            });

            function onInputChange() {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);

                if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                    placeMarker(lat, lng, true);
                }
            }

            latInput.addEventListener('change', onInputChange);
            lngInput.addEventListener('change', onInputChange);

            if (locateBtn) {
                locateBtn.addEventListener('click', function () {
                    if (!navigator.geolocation) {
                        return;
                    }

                    locateBtn.disabled = true;
                    navigator.geolocation.getCurrentPosition(function (position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        syncInputs(lat, lng);
                        placeMarker(lat, lng, true);
                        locateBtn.disabled = false;
                    }, function () {
                        locateBtn.disabled = false;
                    }, { enableHighAccuracy: true, timeout: 10000 });
                });
            }

            setTimeout(function () { map.invalidateSize(); }, 150);
        })();
    </script>
@endpush
