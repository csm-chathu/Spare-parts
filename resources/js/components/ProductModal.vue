<template>
  <teleport to="body">
  <div class="fixed inset-0 flex items-center justify-center bg-black/50 p-4" :class="zClass">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-6xl max-h-[95vh] flex flex-col">

      <!-- Header -->
      <div class="flex items-center justify-between px-6 py-4 border-b shrink-0">
        <h3 class="text-lg font-semibold">{{ product ? 'Edit Part' : 'Add Part' }}</h3>
        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 text-xl leading-none">✕</button>
      </div>

      <form @submit.prevent="submit" class="overflow-y-auto flex-1">
        <div class="flex min-h-0">

          <!-- LEFT: Part identification -->
          <div class="flex-1 px-6 py-5 space-y-4 border-r border-gray-100">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Part Info</p>

            <div class="grid grid-cols-2 gap-4">
              <div class="col-span-2">
                <label class="form-label"><span class="text-red-500 mr-0.5">*</span> Part Name</label>
                <input v-model="form.name" required class="form-input" placeholder="e.g. Water Pump" />
              </div>
              <div>
                <label class="form-label">Part Number</label>
                <input v-model="form.part_number" class="form-input font-mono" placeholder="e.g. WP-1234" />
              </div>
              <div>
                <label class="form-label">Barcode <span class="text-xs font-normal text-gray-400">(optional)</span></label>
                <input v-model="form.barcode" class="form-input font-mono" placeholder="e.g. 8901234567890" />
              </div>
              <div class="col-span-2">
                <label class="form-label">Supplier</label>
                <div v-if="defaultSupplierId" class="form-input flex items-center justify-between bg-gray-50 cursor-not-allowed select-none">
                  <span class="text-gray-700 font-medium">{{ lockedSupplierName }}</span>
                  <span class="text-[10px] font-semibold uppercase tracking-wide text-gray-400 bg-gray-200 px-2 py-0.5 rounded-full">Locked</span>
                </div>
                <SearchableSelect v-else v-model="form.supplier_id" :options="suppliers" placeholder="Search supplier…" />
              </div>
            </div>

            <!-- Part Classification accordion -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
              <button type="button" @click="toggleClass"
                class="w-full flex items-center justify-between px-4 py-2.5 bg-gray-50 hover:bg-gray-100 transition-colors">
                <div class="flex items-center gap-2">
                  <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Classification</p>
                  <span v-if="form.part_category_id || form.part_brand_id || form.quality_type_id"
                    class="text-[10px] bg-blue-100 text-blue-600 font-semibold px-1.5 py-0.5 rounded-full">filled</span>
                </div>
                <svg class="w-4 h-4 text-gray-400 transition-transform" :class="classOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>
              <div v-if="classOpen" class="px-4 py-4 space-y-4 border-t border-gray-200">
                <div v-if="_classLoading" class="text-xs text-gray-400 text-center py-2">Loading…</div>
                <template v-else>
                  <div>
                    <label class="form-label">Part Category</label>
                    <SearchableSelect v-model="form.part_category_id" :options="partCategories" placeholder="Search category…" />
                  </div>
                  <div>
                    <label class="form-label">Part Brand</label>
                    <SearchableSelect v-model="form.part_brand_id" :options="partBrands" placeholder="Search part brand…" />
                  </div>
                  <div>
                    <label class="form-label">Quality Grade</label>
                    <SearchableSelect v-model="form.quality_type_id" :options="qualityTypes" placeholder="Search quality grade…" />
                  </div>
                </template>
              </div>
            </div>

            <div>
              <label class="form-label">Description</label>
              <textarea v-model="form.description" rows="2" class="form-input"></textarea>
            </div>

            <div class="flex items-center gap-2">
              <input id="active" type="checkbox" v-model="form.is_active" class="rounded text-blue-600" />
              <label for="active" class="text-sm text-gray-700">Active</label>
            </div>
          </div>

          <!-- RIGHT: Vehicle + Stock & Pricing -->
          <div class="w-80 xl:w-96 shrink-0 px-6 py-5 space-y-5">

            <!-- Vehicle accordion -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
              <button type="button" @click="toggleVehicle"
                class="w-full flex items-center justify-between px-4 py-2.5 bg-gray-50 hover:bg-gray-100 transition-colors">
                <div class="flex items-center gap-2">
                  <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Vehicle</p>
                  <span v-if="form.vehicle_type_id || form.brand_id || form.model_id"
                    class="text-[10px] bg-blue-100 text-blue-600 font-semibold px-1.5 py-0.5 rounded-full">filled</span>
                </div>
                <svg class="w-4 h-4 text-gray-400 transition-transform" :class="vehicleOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>
              <div v-if="vehicleOpen" class="px-4 py-4 space-y-4 border-t border-gray-200">
                <div v-if="_vehicleLoading" class="text-xs text-gray-400 text-center py-2">Loading…</div>
                <template v-else>
                  <div>
                    <label class="form-label">Vehicle Type</label>
                    <SearchableSelect v-model="form.vehicle_type_id" :options="vehicleTypes" placeholder="Search vehicle type…" @update:modelValue="onVehicleTypeChange" />
                  </div>
                  <div>
                    <label class="form-label">Brand</label>
                    <SearchableSelect v-model="form.brand_id" :options="filteredBrands" placeholder="Search brand…" @update:modelValue="onBrandChange" />
                  </div>
                  <div>
                    <label class="form-label">Vehicle Model</label>
                    <SearchableSelect v-model="form.model_id" :options="filteredModels" placeholder="Search model…" />
                  </div>
                </template>
              </div>
            </div>

            <div class="border-t border-gray-100 pt-5 space-y-4">
              <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Stock & Pricing</p>
              <div>
                <label class="form-label">Rack / Shelf Location</label>
                <input v-model="form.rack_location" class="form-input" placeholder="e.g. A-12, Shelf 3" />
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="form-label"><span class="text-red-500 mr-0.5">*</span> Purchase Price (LKR)</label>
                  <input v-model="form.purchase_price" type="number" step="0.01" min="0" required class="form-input" @focus="$event.target.select()" />
                </div>
                <div>
                  <label class="form-label"><span class="text-red-500 mr-0.5">*</span> Selling Price (LKR)</label>
                  <input v-model="form.selling_price" type="number" step="0.01" min="0" required class="form-input" @focus="$event.target.select()" />
                </div>
                <div>
                  <label class="form-label">Our Price (LKR)</label>
                  <input v-model="form.our_price" type="number" step="0.01" min="0" class="form-input" @focus="$event.target.select()" />
                </div>
                <div>
                  <label class="form-label"><span class="text-red-500 mr-0.5">*</span> Stock Quantity</label>
                  <input v-model="form.stock_quantity" type="number" min="0" required class="form-input" @focus="$event.target.select()" />
                </div>
                <div>
                  <label class="form-label">Min Stock Alert</label>
                  <input v-model="form.min_stock_level" type="number" min="0" class="form-input" @focus="$event.target.select()" />
                </div>
              </div>
            </div>

          </div>
        </div>

        <p v-if="error" class="mx-6 mb-4 text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg">{{ error }}</p>
      </form>

      <div class="flex justify-end gap-3 px-6 py-4 border-t shrink-0">
        <button type="button" @click="$emit('close')" class="btn-secondary">Cancel</button>
        <button @click="submit" :disabled="saving" class="btn-primary">{{ saving ? 'Saving…' : 'Save' }}</button>
      </div>
    </div>
  </div>
  </teleport>
</template>

<script setup>
import { reactive, ref, computed, onMounted, watch } from 'vue'

import axios from 'axios'
import SearchableSelect from '@/components/SearchableSelect.vue'

const props = defineProps({
  zClass:            { type: String, default: 'z-50' },
  product:           Object,
  defaultSupplierId: { type: [Number, String], default: null },
  suppliers:         { type: Array, default: () => [] },
  vehicleTypes:      { type: Array, default: () => [] },
  brands:            { type: Array, default: () => [] },
  vehicleModels:     { type: Array, default: () => [] },
  partCategories:    { type: Array, default: () => [] },
  partBrands:        { type: Array, default: () => [] },
  qualityTypes:      { type: Array, default: () => [] },
  grnMode:           { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'saved'])

const form = reactive({
  name: '', part_number: '', description: '', barcode: '',
  part_category_id: '', part_brand_id: '', quality_type_id: '',
  vehicle_type_id: '', brand_id: '', model_id: '',
  supplier_id: '', rack_location: '',
  purchase_price: 0, selling_price: 0, our_price: 0,
  stock_quantity: 0, min_stock_level: 5,
  is_active: true,
})

const saving      = ref(false)
const vehicleOpen = ref(false)
const classOpen   = ref(false)
const error       = ref('')

// Internal lazy-loaded data (used when parent passes empty arrays)
const _vehicleTypes  = ref([])
const _brands        = ref([])
const _vehicleModels = ref([])
const _partCategories = ref([])
const _partBrands    = ref([])
const _qualityTypes  = ref([])
const _classLoading  = ref(false)
const _vehicleLoading = ref(false)
const _classLoaded   = ref(false)
const _vehicleLoaded = ref(false)

const vehicleTypes   = computed(() => props.vehicleTypes.length  ? props.vehicleTypes  : _vehicleTypes.value)
const brands         = computed(() => props.brands.length        ? props.brands        : _brands.value)
const vehicleModels  = computed(() => props.vehicleModels.length ? props.vehicleModels : _vehicleModels.value)
const partCategories = computed(() => props.partCategories.length ? props.partCategories : _partCategories.value)
const partBrands     = computed(() => props.partBrands.length    ? props.partBrands    : _partBrands.value)
const qualityTypes   = computed(() => props.qualityTypes.length  ? props.qualityTypes  : _qualityTypes.value)

async function toggleClass() {
  classOpen.value = !classOpen.value
  if (classOpen.value && !props.partCategories.length && !_classLoaded.value && !_classLoading.value) {
    _classLoading.value = true
    try {
      const [pc, pb, qt] = await Promise.all([
        axios.get('/api/part-categories'),
        axios.get('/api/part-brands'),
        axios.get('/api/quality-types'),
      ])
      _partCategories.value = pc.data.data ?? pc.data
      _partBrands.value     = pb.data.data ?? pb.data
      _qualityTypes.value   = qt.data.data ?? qt.data
      _classLoaded.value    = true
    } finally { _classLoading.value = false }
  }
}

async function toggleVehicle() {
  vehicleOpen.value = !vehicleOpen.value
  if (vehicleOpen.value && !props.vehicleTypes.length && !_vehicleLoaded.value && !_vehicleLoading.value) {
    _vehicleLoading.value = true
    try {
      const [vt, br, vm] = await Promise.all([
        axios.get('/api/vehicle-types'),
        axios.get('/api/brands'),
        axios.get('/api/vehicle-models'),
      ])
      _vehicleTypes.value  = vt.data.data ?? vt.data
      _brands.value        = br.data.data ?? br.data
      _vehicleModels.value = vm.data.data ?? vm.data
      _vehicleLoaded.value = true
    } finally { _vehicleLoading.value = false }
  }
}

const lockedSupplierName = computed(() => {
  if (!props.defaultSupplierId) return ''
  const s = props.suppliers.find(x => x.id == props.defaultSupplierId)
  return s?.name ?? `Supplier #${props.defaultSupplierId}`
})

const filteredBrands = computed(() => {
  if (!form.vehicle_type_id) return brands.value
  return brands.value.filter(b =>
    b.models?.some(m => m.vehicle_type_id == form.vehicle_type_id)
  )
})

const filteredModels = computed(() => {
  return vehicleModels.value.filter(m => {
    if (form.brand_id && m.brand_id != form.brand_id) return false
    if (form.vehicle_type_id && m.vehicle_type_id != form.vehicle_type_id) return false
    return true
  })
})

function onVehicleTypeChange() {
  form.brand_id = ''
  form.model_id = ''
}

function onBrandChange() {
  form.model_id = ''
}

onMounted(() => {
  if (props.product) {
    Object.assign(form, props.product)
    if (props.product.vehicle_type_id || props.product.brand_id || props.product.model_id) {
      toggleVehicle()
    }
    if (props.product.part_category_id || props.product.part_brand_id || props.product.quality_type_id) {
      toggleClass()
    }
  } else if (props.defaultSupplierId) {
    form.supplier_id = props.defaultSupplierId
  }
})

async function submit() {
  saving.value = true
  error.value  = ''
  try {
    const idFields = ['part_category_id','part_brand_id','quality_type_id','supplier_id','vehicle_type_id','brand_id','model_id']
    const payload = { ...form }
    idFields.forEach(f => { if (payload[f] === '') payload[f] = null })

    // In GRN mode, stock is received via the GRN — save product with 0 stock
    const grnQty = props.grnMode ? (payload.stock_quantity || 1) : undefined
    if (props.grnMode) payload.stock_quantity = 0

    let savedProduct
    if (props.product) {
      const { data } = await axios.put(`/api/products/${props.product.id}`, payload)
      savedProduct = data
    } else {
      const { data } = await axios.post('/api/products', payload)
      savedProduct = data
    }
    emit('saved', { product: savedProduct, isNew: !props.product, grnQty })
  } catch (e) {
    const errs = e.response?.data?.errors
    error.value = errs ? Object.values(errs).flat().join(', ') : (e.response?.data?.message ?? 'Error saving')
  } finally {
    saving.value = false
  }
}
</script>
