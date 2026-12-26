import {
  Component,
  ElementRef,
  afterRenderEffect,
  inject,
  input,
  output,
  signal,
  viewChild,
  DestroyRef,
} from '@angular/core';
import type * as Leaflet from 'leaflet';
import { LatLng } from '../core/models';
import { Site } from '../core/site';

export interface Pin extends LatLng {
  id: string;
  label: string;
  title: string;
}

@Component({
  selector: 'app-map',
  template: '<div #box class="map-box"></div>',
})
export class MapView {
  readonly pins = input.required<Pin[]>();
  readonly selected = input<string | null>(null);
  readonly me = input<LatLng | null>(null);
  readonly pinSelected = output<string>();
  readonly mapClicked = output<LatLng>();

  private readonly site = inject(Site);
  private readonly box = viewChild.required<ElementRef<HTMLElement>>('box');
  private readonly ready = signal<{ L: typeof Leaflet; map: Leaflet.Map } | null>(null);
  private readonly markers = new Map<string, Leaflet.Marker>();
  private starting = false;
  private destroyed = false;
  private fitted = '';

  constructor() {
    afterRenderEffect(() => void this.start());
    afterRenderEffect(() => this.drawPins());
    afterRenderEffect(() => this.highlight());
    afterRenderEffect((onCleanup) => {
      const view = this.ready();
      const me = this.me();
      if (view && me) {
        const dot = view.L.circleMarker(me, { radius: 8, className: 'me-dot' }).addTo(view.map);
        onCleanup(() => dot.remove());
      }
    });
    inject(DestroyRef).onDestroy(() => {
      this.destroyed = true;
      this.ready()?.map.remove();
    });
  }

  private async start(): Promise<void> {
    const config = this.site.config()?.map;
    const box = this.box().nativeElement;
    if (!config || this.starting) {
      return;
    }
    this.starting = true;
    // Loaded separately so that the results appear before the map code arrives
    const module = await import('leaflet');
    if (this.destroyed) {
      return;
    }
    const L = (module as unknown as { default?: typeof Leaflet }).default ?? module;
    const map = L.map(box, { scrollWheelZoom: false }).setView(config.center, 15);
    map.attributionControl.setPrefix(false);
    L.tileLayer(config.tile_url, { maxZoom: 19, attribution: config.attribution }).addTo(map);
    map.on('click', (event) =>
      this.mapClicked.emit({ lat: event.latlng.lat, lng: event.latlng.lng }),
    );
    this.ready.set({ L, map });
  }

  private drawPins(): void {
    const view = this.ready();
    const pins = this.pins();
    if (!view) {
      return;
    }
    this.markers.forEach((marker) => marker.remove());
    this.markers.clear();
    for (const pin of pins) {
      // textContent, not HTML, so a shop name can never run as code
      const label = document.createElement('span');
      label.textContent = pin.label;
      const icon = view.L.divIcon({ className: 'pin', html: label, iconSize: undefined });
      const marker = view.L.marker(pin, {
        icon,
        title: pin.title,
        alt: pin.title,
        riseOnHover: true,
      })
        .on('click', () => this.pinSelected.emit(pin.id))
        .addTo(view.map);
      this.markers.set(pin.id, marker);
    }

    // Move the map only when the set of shops changed, not each time the page redraws
    const key = pins.map((pin) => pin.id + pin.lat + pin.lng).join();
    if (pins.length && key !== this.fitted) {
      this.fitted = key;
      view.map.fitBounds(view.L.latLngBounds(pins), {
        padding: [48, 48],
        maxZoom: 16,
        animate: false,
      });
    }
  }

  private highlight(): void {
    const selected = this.selected();
    this.ready();
    this.pins();
    this.markers.forEach((marker, id) => {
      marker.getElement()?.classList.toggle('is-selected', id === selected);
      marker.setZIndexOffset(id === selected ? 1000 : 0);
    });
  }
}
