<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { Calendar, Users, ArrowUpRight, MapPin } from 'lucide-vue-next'
import { categoryMeta, formatDateId } from '../utils/format'

const props = defineProps({
  events: { type: Array, required: true }
})

const emit = defineEmits(['select'])

const mapContainer = ref(null)
const focusedId = ref(null)
let mapInstance = null
let markersLayer = null
let resizeObserver = null
const markerById = new Map()
const eventById = new Map()

const createPinIcon = (category, isActive = false) => {
  const meta = categoryMeta(category)
  const size = isActive ? 32 : 24
  return L.divIcon({
    className: 'ak-map-pin-wrap',
    iconSize: [size, size],
    iconAnchor: [size / 2, size / 2],
    popupAnchor: [0, -size / 2],
    html: `<div style="
      width:${size}px;height:${size}px;border-radius:50%;
      background:${meta.color};border:2.5px solid #ffffff;
      box-shadow:0 3px 10px rgba(15,23,42,0.34);
      display:flex;align-items:center;justify-content:center;
      color:#fff;font-weight:800;font-size:${isActive ? 12 : 10}px;
      transition:transform 140ms ease;
    ">•</div>`
  })
}

const buildPopupElement = (ev) => {
  const wrap = document.createElement('div')
  wrap.style.cssText = "padding:10px 12px;font-family:'Plus Jakarta Sans',sans-serif;min-width:210px;"

  const cat = document.createElement('div')
  cat.style.cssText = `font-size:10px;font-weight:800;color:${categoryMeta(ev.category).color};text-transform:uppercase;margin-bottom:3px;`
  cat.textContent = `${ev.category} · ${ev.area}`

  const title = document.createElement('div')
  title.style.cssText = 'font-weight:800;font-size:13px;color:#0f172a;line-height:1.28;margin-bottom:4px;'
  title.textContent = ev.title

  const meta = document.createElement('div')
  meta.style.cssText = 'font-size:11px;color:#475569;margin-bottom:8px;'
  meta.textContent = `${formatDateId(ev.date, true)} · ${ev.status === 'completed' ? 'Kegiatan Selesai' : `Sisa ${ev.slots} slot`}`

  const btn = document.createElement('button')
  btn.type = 'button'
  btn.style.cssText = 'width:100%;padding:6px 10px;border:0;border-radius:7px;background:#065f46;color:#fff;font-weight:700;font-size:11.5px;cursor:pointer;'
  btn.textContent = ev.status === 'completed' ? 'Lihat Detail Kegiatan →' : 'Pilih Peran & Shift →'
  btn.addEventListener('click', (e) => {
    e.preventDefault()
    e.stopPropagation()
    emit('select', ev)
  })

  wrap.append(cat, title, meta, btn)
  return wrap
}

const updateActivePins = (prevId, nextId) => {
  if (prevId && markerById.has(prevId) && eventById.has(prevId)) {
    markerById.get(prevId).setIcon(createPinIcon(eventById.get(prevId).category, false))
  }
  if (nextId && markerById.has(nextId) && eventById.has(nextId)) {
    markerById.get(nextId).setIcon(createPinIcon(eventById.get(nextId).category, true))
  }
}

const renderMarkers = () => {
  if (!mapInstance || !markersLayer) return
  markersLayer.clearLayers()
  markerById.clear()
  eventById.clear()

  const bounds = []
  props.events.forEach((ev) => {
    const lat = Number(ev.latitude)
    const lng = Number(ev.longitude)
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return

    eventById.set(ev.id, ev)
    const marker = L.marker([lat, lng], {
      icon: createPinIcon(ev.category, focusedId.value === ev.id)
    })

    marker.bindPopup(() => buildPopupElement(ev))
    marker.on('click', () => {
      const prev = focusedId.value
      focusedId.value = ev.id
      updateActivePins(prev, ev.id)
    })

    marker.addTo(markersLayer)
    markerById.set(ev.id, marker)
    bounds.push([lat, lng])
  })

  if (bounds.length === 1) {
    mapInstance.setView(bounds[0], 13)
  } else if (bounds.length > 1) {
    mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 12 })
  } else {
    mapInstance.setView([-6.24, 106.84], 10)
  }
}

const focusEvent = (ev) => {
  const prev = focusedId.value
  focusedId.value = ev.id
  updateActivePins(prev, ev.id)
  const marker = markerById.get(ev.id)
  if (marker && mapInstance) {
    mapInstance.setView([Number(ev.latitude), Number(ev.longitude)], 13, { animate: true })
    marker.openPopup()
  }
}

onMounted(async () => {
  await nextTick()
  if (!mapContainer.value) return

  mapInstance = L.map(mapContainer.value, {
    center: [-6.24, 106.84],
    zoom: 10,
    scrollWheelZoom: true
  })

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
    maxZoom: 18
  }).addTo(mapInstance)

  markersLayer = L.layerGroup().addTo(mapInstance)
  renderMarkers()

  // Ensure Leaflet recalculates container dimensions cleanly after mount & responsive resize
  requestAnimationFrame(() => {
    mapInstance?.invalidateSize()
  })
  setTimeout(() => {
    mapInstance?.invalidateSize()
  }, 120)

  if (typeof ResizeObserver !== 'undefined') {
    resizeObserver = new ResizeObserver(() => {
      mapInstance?.invalidateSize()
    })
    resizeObserver.observe(mapContainer.value)
  }
})

watch(() => props.events, () => {
  renderMarkers()
}, { deep: true })

onBeforeUnmount(() => {
  if (resizeObserver) {
    resizeObserver.disconnect()
    resizeObserver = null
  }
  if (mapInstance) {
    mapInstance.remove()
    mapInstance = null
  }
})
</script>

<template>
  <div class="map-shell">
    <div class="map-stage">
      <div ref="mapContainer" class="leaflet-canvas"></div>
      <div class="map-legend">
        <span><i style="background:#059669"></i> Lingkungan</span>
        <span><i style="background:#2563eb"></i> Pendidikan</span>
        <span><i style="background:#e11d48"></i> Kesehatan</span>
        <span><i style="background:#ea580c"></i> Sosial</span>
      </div>
    </div>

    <aside class="map-list">
      <div class="list-head">
        <strong>{{ events.length }} Titik Aksi</strong>
        <small>Ketuk untuk fokus lokasi</small>
      </div>
      <div class="list-scroll hide-scrollbar">
        <div v-if="events.length === 0" class="map-empty">
          <MapPin :size="18" />
          <span>Tidak ada titik aksi sesuai filter.</span>
        </div>
        <article
          v-for="ev in events"
          :key="ev.id"
          class="map-item"
          :class="{ focused: focusedId === ev.id }"
          @click="focusEvent(ev)"
        >
          <div class="mi-top">
            <span class="ak-pill" :class="categoryMeta(ev.category).pill">{{ ev.category }}</span>
            <span class="mi-area">{{ ev.area }}</span>
          </div>
          <h4>{{ ev.title }}</h4>
          <p class="mi-meta">
            <span><Calendar :size="11" /> {{ formatDateId(ev.date, true) }}</span>
            <span><Users :size="11" /> {{ ev.status === 'completed' ? 'Selesai' : `Sisa ${ev.slots}` }}</span>
          </p>
          <button type="button" class="mi-btn" @click.stop="emit('select', ev)">
            Detail & Shift <ArrowUpRight :size="12" />
          </button>
        </article>
      </div>
    </aside>
  </div>
</template>

<style scoped>
.map-shell {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 19rem;
  grid-template-rows: minmax(0, 1fr);
  height: 29.5rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  overflow: hidden;
}

.map-stage {
  position: relative;
  width: 100%;
  height: 100%;
  min-height: 29.4rem;
}

.leaflet-canvas {
  width: 100%;
  height: 100%;
  min-height: 29.4rem;
  background: #e5e7eb;
}

.map-legend {
  position: absolute;
  bottom: 10px;
  left: 10px;
  z-index: 400;
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  padding: 0.32rem 0.65rem;
  border-radius: var(--r-full);
  background: rgba(255, 255, 255, 0.94);
  border: 1px solid var(--border);
  font-size: 0.66rem;
  font-weight: 700;
  color: var(--ink-secondary);
}

.map-legend span { display: inline-flex; align-items: center; gap: 0.25rem; }
.map-legend i { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }

.map-list {
  display: flex;
  flex-direction: column;
  border-left: 1px solid var(--border);
  min-height: 0;
}

.list-head {
  padding: 0.65rem 0.85rem;
  border-bottom: 1px solid var(--border);
  background: var(--canvas);
  display: flex;
  justify-content: space-between;
  align-items: baseline;
}

.list-head strong { font-size: 0.82rem; }
.list-head small { font-size: 0.68rem; color: var(--ink-muted); }

.list-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 0.55rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.map-empty {
  padding: 2rem 1rem;
  text-align: center;
  color: var(--ink-muted);
  font-size: 0.78rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
}

.map-item {
  padding: 0.6rem 0.7rem;
  border-radius: var(--r-md);
  border: 1px solid var(--border);
  background: #ffffff;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.map-item.focused { border-color: var(--brand); background: var(--brand-soft); }
.mi-top { display: flex; justify-content: space-between; align-items: center; }
.mi-area { font-size: 0.68rem; font-weight: 700; color: var(--ink-muted); }
.map-item h4 { font-size: 0.8rem; line-height: 1.25; }
.mi-meta { display: flex; gap: 0.5rem; font-size: 0.69rem; color: var(--ink-secondary); }
.mi-meta span { display: inline-flex; align-items: center; gap: 0.2rem; }
.mi-btn {
  align-self: flex-start;
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  border: 0;
  background: transparent;
  color: var(--brand);
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
}

@media (max-width: 768px) {
  .map-shell {
    grid-template-columns: 1fr;
    grid-template-rows: auto auto;
    height: auto;
  }
  .map-stage, .leaflet-canvas {
    height: 300px;
    min-height: 300px;
  }
  .map-list {
    border-left: 0;
    border-top: 1px solid var(--border);
  }
  .list-scroll {
    flex-direction: row;
    overflow-x: auto;
    padding: 0.55rem;
  }
  .map-empty {
    width: 100%;
    padding: 1.2rem;
  }
  .map-item {
    min-width: 215px;
    max-width: 215px;
    flex-shrink: 0;
  }
}
</style>
