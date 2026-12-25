<script setup>
import { ref, watch } from 'vue'
import { X, Plus, Trash2, MapPin, Save } from 'lucide-vue-next'
import { AREAS, CATEGORIES, SKILL_OPTIONS, AREA_COORDS } from '../utils/format'

const props = defineProps({
  show: { type: Boolean, default: false },
  editing: { type: Object, default: null },
  saving: { type: Boolean, default: false },
  error: { type: String, default: '' }
})

const emit = defineEmits(['close', 'submit'])

const blankForm = () => ({
  eventId: null,
  title: '',
  category: 'Lingkungan',
  area: 'Jakarta',
  date: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10),
  time: '08:00 - 12:00 WIB',
  hours: 4,
  location: '',
  latitude: AREA_COORDS.Jakarta.lat,
  longitude: AREA_COORDS.Jakarta.lng,
  description: '',
  image: '',
  requiredSkills: ['Koordinasi Lapangan', 'Logistik'],
  roles: [
    { roleName: 'Relawan Lapangan', shiftLabel: 'Shift Pagi (08:00 - 12:00)', description: 'Mendukung pelaksanaan kegiatan utama', quota: 20 },
    { roleName: 'Dokumentasi & Publikasi', shiftLabel: 'Shift Pagi (08:00 - 12:00)', description: 'Foto & laporan visual aksi', quota: 6 }
  ]
})

const form = ref(blankForm())

watch(
  () => [props.show, props.editing],
  ([visible, ev]) => {
    if (!visible) return
    if (ev) {
      form.value = {
        eventId: ev.id,
        title: ev.title,
        category: ev.category,
        area: ev.area,
        date: ev.date,
        time: ev.time,
        hours: ev.hours,
        location: ev.location,
        latitude: ev.latitude || AREA_COORDS[ev.area]?.lat || -6.2088,
        longitude: ev.longitude || AREA_COORDS[ev.area]?.lng || 106.8456,
        description: ev.description || '',
        image: ev.image || '',
        requiredSkills: [...(ev.requiredSkills || [])],
        roles: (ev.roles || []).map(r => ({ ...r }))
      }
    } else {
      form.value = blankForm()
    }
  },
  { immediate: true }
)

const applyAreaCoords = () => {
  const c = AREA_COORDS[form.value.area]
  if (c) {
    form.value.latitude = Number((c.lat + (Math.random() - 0.5) * 0.03).toFixed(6))
    form.value.longitude = Number((c.lng + (Math.random() - 0.5) * 0.03).toFixed(6))
  }
}

const addRole = () => {
  form.value.roles.push({ roleName: '', shiftLabel: `Shift (${form.value.time})`, description: '', quota: 10 })
}

const removeRole = (idx) => {
  if (form.value.roles.length > 1) form.value.roles.splice(idx, 1)
}

const toggleSkill = (s) => {
  const i = form.value.requiredSkills.indexOf(s)
  if (i >= 0) form.value.requiredSkills.splice(i, 1)
  else form.value.requiredSkills.push(s)
}

const handleSubmit = () => emit('submit', { ...form.value })
</script>

<template>
  <transition name="fade">
    <div v-if="show" class="mask" @click.self="$emit('close')">
      <div class="dialog" role="dialog" aria-modal="true">
        <div class="head">
          <div>
            <h3>{{ editing ? 'Edit Kegiatan & Shift' : 'Buat Kegiatan Baru' }}</h3>
            <p>Atur informasi aksi, lokasi peta, serta pembagian divisi & kuota shift.</p>
          </div>
          <button type="button" class="x-btn" @click="$emit('close')"><X :size="16" /></button>
        </div>

        <form @submit.prevent="handleSubmit" class="body">
          <div class="ak-field">
            <label class="ak-label">Judul Kegiatan</label>
            <input v-model="form.title" type="text" class="ak-input" placeholder="Aksi Bersih Sungai & Edukasi Warga" required minlength="6" />
          </div>

          <div class="grid-3">
            <div class="ak-field">
              <label class="ak-label">Kategori</label>
              <select v-model="form.category" class="ak-select"><option v-for="c in CATEGORIES" :key="c" :value="c">{{ c }}</option></select>
            </div>
            <div class="ak-field">
              <label class="ak-label">Wilayah</label>
              <select v-model="form.area" class="ak-select" @change="applyAreaCoords"><option v-for="a in AREAS" :key="a" :value="a">{{ a }}</option></select>
            </div>
            <div class="ak-field">
              <label class="ak-label">Durasi (Jam)</label>
              <input v-model.number="form.hours" type="number" min="1" max="24" class="ak-input" required />
            </div>
          </div>

          <div class="grid-2">
            <div class="ak-field"><label class="ak-label">Tanggal</label><input v-model="form.date" type="date" class="ak-input" required /></div>
            <div class="ak-field"><label class="ak-label">Jam</label><input v-model="form.time" type="text" class="ak-input" placeholder="08:00 - 12:00 WIB" required /></div>
          </div>

          <div class="ak-field">
            <label class="ak-label">Lokasi Titik Kumpul</label>
            <input v-model="form.location" type="text" class="ak-input" placeholder="Taman Tebet Eco Park, Jakarta Selatan" required />
          </div>

          <div class="coords-row">
            <div class="ak-field"><label class="ak-label"><MapPin :size="12" /> Latitude</label><input v-model.number="form.latitude" type="number" step="0.000001" class="ak-input" /></div>
            <div class="ak-field"><label class="ak-label">Longitude</label><input v-model.number="form.longitude" type="number" step="0.000001" class="ak-input" /></div>
            <button type="button" class="ak-btn ak-btn-outline ak-btn-sm coord-btn" @click="applyAreaCoords">Pin {{ form.area }}</button>
          </div>

          <div class="ak-field">
            <label class="ak-label">Deskripsi Kegiatan</label>
            <textarea v-model="form.description" class="ak-textarea" rows="2" minlength="15" required placeholder="Tujuan aksi & perlengkapan..."></textarea>
          </div>

          <div class="ak-field">
            <label class="ak-label">Keahlian Relevan</label>
            <div class="chips">
              <button
                v-for="s in SKILL_OPTIONS"
                :key="s"
                type="button"
                class="chip"
                :class="{ on: form.requiredSkills.includes(s) }"
                :aria-pressed="form.requiredSkills.includes(s)"
                @click="toggleSkill(s)"
              >
                {{ form.requiredSkills.includes(s) ? '✓ ' : '+ ' }}{{ s }}
              </button>
            </div>
          </div>

          <div class="roles-builder">
            <div class="rb-head">
              <strong>Divisi & Kuota Shift</strong>
              <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="addRole"><Plus :size="13" /> Divisi</button>
            </div>

            <div v-for="(r, idx) in form.roles" :key="idx" class="rb-row">
              <div class="grid-3-role">
                <input v-model="r.roleName" type="text" class="ak-input" placeholder="Nama Peran" required />
                <input v-model="r.shiftLabel" type="text" class="ak-input" placeholder="Jadwal Shift" required />
                <div class="quota-del">
                  <input v-model.number="r.quota" type="number" min="1" max="300" class="ak-input" placeholder="Kuota" required />
                  <button v-if="form.roles.length > 1 && (!r.filledCount || r.filledCount === 0)" type="button" class="del-ic" @click="removeRole(idx)"><Trash2 :size="14" /></button>
                </div>
              </div>
              <input v-model="r.description" type="text" class="ak-input rb-desc" placeholder="Tugas singkat (opsional)" />
            </div>
          </div>

          <div class="ak-field">
            <label class="ak-label">URL Foto Sampul (Opsional)</label>
            <input v-model="form.image" type="text" class="ak-input" placeholder="Kosongkan untuk foto lokal Indonesia sesuai kategori" />
          </div>

          <p v-if="error" class="err-box">{{ error }}</p>

          <div class="foot">
            <button type="button" class="ak-btn ak-btn-ghost" @click="$emit('close')">Batal</button>
            <button type="submit" class="ak-btn ak-btn-primary" :disabled="saving">
              <Save :size="14" /> {{ saving ? 'Menyimpan...' : (editing ? 'Simpan' : 'Ajukan ke Admin') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.mask { position: fixed; inset: 0; z-index: 410; background: rgba(15, 23, 42, 0.6); display: flex; align-items: center; justify-content: center; padding: 0.75rem; }
.dialog { width: 100%; max-width: 42rem; max-height: 90vh; background: var(--surface); border-radius: var(--r-xl); overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-lg); animation: popIn 150ms ease-out; }
.head { padding: 0.9rem 1.15rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; }
.head h3 { font-size: 1.05rem; }
.head p { font-size: 0.73rem; color: var(--ink-muted); }
.x-btn { width: 30px; height: 30px; border-radius: 50%; border: 1px solid var(--border); background: var(--canvas); cursor: pointer; display: grid; place-items: center; }
.body { padding: 0.95rem 1.15rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.7rem; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.6rem; }
.coords-row { display: grid; grid-template-columns: 1fr 1fr auto; gap: 0.6rem; align-items: end; }
.coord-btn { height: 36px; }
.chips { display: flex; flex-wrap: wrap; gap: 0.3rem; }
.chip { padding: 0.3rem 0.62rem; border-radius: var(--r-full); border: 1.5px solid var(--border-strong); background: #fff; color: var(--ink-secondary); font-size: 0.72rem; font-weight: 600; cursor: pointer; user-select: none; transition: all 120ms ease; }
.chip:hover { border-color: var(--brand); color: var(--brand); }
.chip.on { background: var(--brand); border-color: var(--brand); color: #fff; }
.roles-builder { background: var(--canvas); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.75rem; display: flex; flex-direction: column; gap: 0.55rem; }
.rb-head { display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; }
.rb-row { background: #fff; border: 1px solid var(--border); border-radius: var(--r-md); padding: 0.55rem; display: flex; flex-direction: column; gap: 0.4rem; }
.grid-3-role { display: grid; grid-template-columns: 1.2fr 1.2fr 0.75fr; gap: 0.45rem; }
.quota-del { display: flex; gap: 0.3rem; }
.del-ic { width: 34px; border-radius: var(--r-sm); border: 1px solid #fecaca; background: #fff5f5; color: var(--danger); cursor: pointer; display: grid; place-items: center; flex-shrink: 0; }
.rb-desc { font-size: 0.76rem; padding: 0.4rem 0.6rem; }
.err-box { padding: 0.55rem 0.75rem; border-radius: var(--r-md); background: var(--danger-soft); color: #991b1b; font-size: 0.76rem; font-weight: 600; }
.foot { display: flex; justify-content: flex-end; gap: 0.5rem; padding-top: 0.65rem; border-top: 1px solid var(--border); }

@media (max-width: 680px) {
  .mask { align-items: flex-end; padding: 0; }
  .dialog { max-width: none; max-height: 92dvh; border-radius: 18px 18px 0 0; animation: sheetUp 170ms ease-out; }
  .body { padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px)); }
  .grid-2, .grid-3, .coords-row, .grid-3-role { grid-template-columns: 1fr; }
}
</style>
