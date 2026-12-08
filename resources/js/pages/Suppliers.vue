<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <input v-model="search" type="search" placeholder="Search suppliers…" class="form-input w-64" @input="debouncedFetch" />
      <div class="flex items-center gap-3">
        <div v-if="holdInfo" class="flex items-center rounded-lg border border-amber-300 overflow-hidden">
          <button @click="openHeldGRN" type="button"
            class="flex items-center gap-2 px-4 py-2 text-sm font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9V5a1 1 0 00-1-1H6a1 1 0 00-1 1v14a1 1 0 001 1h3a1 1 0 001-1v-4m4-10v14m0 0h3a1 1 0 001-1V5a1 1 0 00-1-1h-3a1 1 0 00-1 1v14a1 1 0 001 1z"/></svg>
            Held GRN
            <span v-if="holdInfo.supplierName" class="font-normal text-amber-600 text-xs">({{ holdInfo.supplierName }})</span>
          </button>
          <button @click="clearHeldGRN" type="button" title="Clear held GRN"
            class="flex items-center gap-1 px-3 py-2 bg-red-50 hover:bg-red-100 text-red-600 border-l border-amber-300 transition-colors text-xs font-semibold leading-none">
            ✕ Clear
          </button>
        </div>
        <button @click="openCreate" class="btn-primary flex items-center gap-2">
          <PlusIcon class="w-4 h-4" /> Add Supplier
        </button>
      </div>
    </div>

    <div class="card p-0 overflow-hidden">
      <table class="w-full">
        <thead class="bg-gray-50 border-b"><tr>
          <th class="table-th">Name</th><th class="table-th">Company</th>
          <th class="table-th">Email</th><th class="table-th">Phone</th>
          <th class="table-th">Products</th><th class="table-th">Status</th>
          <th class="table-th">Actions</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="s in suppliers.data" :key="s.id" class="hover:bg-gray-50">
            <td class="table-td font-medium">{{ s.name }}</td>
            <td class="table-td text-gray-500">{{ s.company }}</td>
            <td class="table-td">{{ s.email }}</td>
            <td class="table-td">{{ s.phone }}</td>
            <td class="table-td">
              <button @click="openProducts(s)" class="text-blue-600 hover:underline font-medium">
                {{ s.products_count }}
              </button>
            </td>
            <td class="table-td">
              <span :class="s.is_active ? 'badge bg-green-100 text-green-700' : 'badge bg-gray-100 text-gray-500'">
                {{ s.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td class="table-td">
              <div class="flex gap-2">
                <button @click="openProducts(s)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-purple-100 text-purple-700 hover:bg-purple-200">
                  <EyeIcon class="w-3.5 h-3.5" /> View
                </button>
                <button @click="openEdit(s)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-blue-100 text-blue-700 hover:bg-blue-200">
                  <PencilSquareIcon class="w-3.5 h-3.5" /> Edit
                </button>
                <button @click="openGRN(s)"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-amber-100 text-amber-700 hover:bg-amber-200">
                  <ClipboardDocumentListIcon class="w-3.5 h-3.5" /> GRN
                </button>
                <button @click="del(s)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-red-100 text-red-700 hover:bg-red-200">
                  <TrashIcon class="w-3.5 h-3.5" /> Delete
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!suppliers.data?.length"><td colspan="7" class="table-td text-center text-gray-400 py-8">No suppliers</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="suppliers.last_page > 1" class="flex items-center justify-between text-sm text-gray-600">
      <span>Page {{ suppliers.current_page }} of {{ suppliers.last_page }} &mdash; {{ suppliers.total }} suppliers</span>
      <div class="flex gap-1">
        <button
          v-for="p in pageRange(suppliers.last_page, suppliers.current_page)"
          :key="p"
          @click="p !== '…' && goPage(p)"
          :disabled="p === '…'"
          :class="[
            'px-3 py-1 rounded-md border text-xs font-medium transition',
            p === suppliers.current_page
              ? 'bg-blue-600 text-white border-blue-600'
              : p === '…'
                ? 'cursor-default border-transparent text-gray-400'
                : 'bg-white hover:bg-gray-50 border-gray-200'
          ]"
        >{{ p }}</button>
      </div>
    </div>

    <!-- Add / Edit Supplier Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6">
        <h3 class="text-lg font-semibold mb-4">{{ editing ? 'Edit' : 'Add' }} Supplier</h3>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="form-label">Name *</label><input v-model="form.name" required class="form-input" /></div>
          <div><label class="form-label">Company</label><input v-model="form.company" class="form-input" /></div>
          <div><label class="form-label">Email</label><input v-model="form.email" type="email" class="form-input" /></div>
          <div><label class="form-label">Phone</label><input v-model="form.phone" class="form-input" /></div>
          <div><label class="form-label">City</label><input v-model="form.city" class="form-input" /></div>
          <div><label class="form-label">Country</label><input v-model="form.country" class="form-input" /></div>
          <div class="col-span-2"><label class="form-label">Address</label><textarea v-model="form.address" rows="2" class="form-input"></textarea></div>
          <div class="col-span-2"><label class="form-label">Notes</label><textarea v-model="form.notes" rows="2" class="form-input"></textarea></div>
          <div class="col-span-2"><label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="form.is_active" class="rounded text-blue-600" /> Active</label></div>
        </div>
        <p v-if="error" class="text-sm text-red-600 mt-2">{{ error }}</p>
        <div class="flex justify-end gap-3 mt-5">
          <button @click="showModal=false" class="btn-secondary">Cancel</button>
          <button @click="save" :disabled="saving" class="btn-primary">{{ saving ? 'Saving…' : 'Save' }}</button>
        </div>
      </div>
    </div>

    <!-- Add Product Modal (pre-filled with active supplier) -->
    <ProductModal
      v-if="showProductModal"
      :product="null"
      :default-supplier-id="activeSupplier?.id"
      :suppliers="refData.suppliers"
      :vehicle-types="refData.vehicleTypes"
      :brands="refData.brands"
      :vehicle-models="refData.vehicleModels"
      :part-categories="refData.partCategories"
      :part-brands="refData.partBrands"
      :quality-types="refData.qualityTypes"
      @close="showProductModal=false"
      @saved="onProductSaved"
    />

    <!-- Products Modal -->
    <div v-if="showProducts" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-6xl flex flex-col max-h-[95vh] relative">
        <!-- Header -->
        <div class="flex items-center justify-between p-5 border-b shrink-0">
          <div>
            <h3 class="text-lg font-semibold">{{ activeSupplier?.name }}</h3>
            <p class="text-sm text-gray-500">Product List</p>
          </div>
          <div class="flex items-center gap-3">
            <button @click="openAddProduct" :disabled="refsLoading" class="btn-primary flex items-center gap-2 text-sm">
              <PlusIcon class="w-4 h-4" />
              {{ refsLoading ? 'Loading…' : 'Add Product' }}
            </button>
            <button @click="showProducts=false" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-500">
              <XMarkIcon class="w-5 h-5" />
            </button>
          </div>
        </div>

        <!-- Search -->
        <div class="p-4 border-b shrink-0">
          <input
            v-model="productSearch"
            type="search"
            placeholder="Search by name, SKU, part number…"
            class="form-input w-full max-w-sm"
            @input="debouncedProductFetch"
          />
        </div>

        <!-- Cart toast -->
        <Transition enter-from-class="opacity-0 translate-y-2" enter-active-class="transition duration-200" leave-to-class="opacity-0 translate-y-2" leave-active-class="transition duration-200">
          <div v-if="cartToast" class="absolute bottom-20 left-1/2 -translate-x-1/2 z-10 flex items-center gap-3 bg-gray-900 text-white text-sm px-4 py-2.5 rounded-xl shadow-lg">
            <CheckIcon class="w-4 h-4 text-green-400 shrink-0" />
            <span><strong>{{ cartToast }}</strong> added to cart</span>
            <router-link to="/sales/new" @click="showProducts=false" class="ml-1 text-blue-300 hover:text-blue-200 font-medium underline underline-offset-2">Go to sale →</router-link>
          </div>
        </Transition>

        <!-- Table -->
        <div class="overflow-auto flex-1 relative">
          <table class="w-full">
            <thead class="bg-gray-50 border-b sticky top-0">
              <tr>
                <th class="table-th w-1/2">Name</th>
                <th class="table-th w-40">Part No.</th>
                <th class="table-th text-right w-20">Stock</th>
                <th class="table-th text-right w-32">Price</th>
                <th class="table-th w-24">Status</th>
                <th class="table-th w-32"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="productsLoading"><td colspan="6" class="table-td text-center text-gray-400 py-8">Loading…</td></tr>
              <template v-else-if="products.data?.length">
                <tr v-for="p in products.data" :key="p.id" class="hover:bg-gray-50">
                  <td class="table-td">
                    <div class="font-medium leading-snug">{{ p.name }}</div>
                    <div v-if="p.sku" class="text-[11px] font-mono text-gray-400 mt-0.5 truncate max-w-xs">{{ p.sku }}</div>
                  </td>
                  <td class="table-td max-w-[160px]">
                    <span :title="p.part_number" class="block truncate text-sm text-gray-500 font-mono">{{ p.part_number || '—' }}</span>
                  </td>
                  <td class="table-td text-right">
                    <span :class="p.stock_quantity <= 0 ? 'text-red-600 font-medium' : 'text-gray-800'">
                      {{ p.stock_quantity }}
                    </span>
                  </td>
                  <td class="table-td text-right font-medium">{{ formatPrice(p.selling_price) }}</td>
                  <td class="table-td">
                    <span :class="p.is_active ? 'badge bg-green-100 text-green-700' : 'badge bg-gray-100 text-gray-500'">
                      {{ p.is_active ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="table-td">
                    <button
                      @click="addToCart(p)"
                      :class="addedIds.has(p.id)
                        ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium whitespace-nowrap bg-green-100 text-green-700'
                        : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium whitespace-nowrap bg-orange-100 text-orange-700 hover:bg-orange-200'"
                    >
                      <CheckIcon v-if="addedIds.has(p.id)" class="w-3.5 h-3.5" />
                      <ShoppingCartIcon v-else class="w-3.5 h-3.5" />
                      {{ addedIds.has(p.id) ? 'Added' : 'Add to Cart' }}
                    </button>
                  </td>
                </tr>
              </template>
              <tr v-else><td colspan="6" class="table-td text-center text-gray-400 py-8">No products found</td></tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="products.last_page > 1" class="flex items-center justify-between p-4 border-t shrink-0 text-sm text-gray-600">
          <span>Page {{ products.current_page }} of {{ products.last_page }} &mdash; {{ products.total }} products</span>
          <div class="flex gap-1">
            <button
              v-for="p in pageRange(products.last_page, products.current_page)"
              :key="p"
              @click="p !== '…' && goProductPage(p)"
              :disabled="p === '…'"
              :class="[
                'px-3 py-1 rounded-md border text-xs font-medium transition',
                p === products.current_page
                  ? 'bg-blue-600 text-white border-blue-600'
                  : p === '…'
                    ? 'cursor-default border-transparent text-gray-400'
                    : 'bg-white hover:bg-gray-50 border-gray-200'
              ]"
            >{{ p }}</button>
          </div>
        </div>

        <!-- Footer count when no pagination -->
        <div v-else-if="products.data?.length" class="p-4 border-t shrink-0 text-sm text-gray-500 select-none">
          {{ products.total }} product{{ products.total !== 1 ? 's' : '' }}
        </div>
      </div>
    </div>

    <!-- Direct GRN Modal -->
    <DirectGRNModal
      v-if="grn.open"
      :locked-supplier-id="grn.supplierId"
      :locked-supplier-name="grn.supplierName"
      :auto-restore-hold="grn.autoRestoreHold"
      @close="grn.open = false; scanHold()"
      @saved="fetchSuppliers; grn.open = false; scanHold()"
    />
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import axios from 'axios'
import { PlusIcon, PencilSquareIcon, TrashIcon, EyeIcon, XMarkIcon, ShoppingCartIcon, CheckIcon, ClipboardDocumentListIcon } from '@heroicons/vue/24/outline'
import ProductModal from '@/components/ProductModal.vue'
import SearchableSelect from '@/components/SearchableSelect.vue'
import DirectGRNModal from '@/components/DirectGRNModal.vue'

const suppliers     = ref({ data: [], last_page: 1, current_page: 1, total: 0 })
const search        = ref('')
const page          = ref(1)
const showModal     = ref(false)
const editing       = ref(null)
const saving        = ref(false)
const error         = ref('')
const form          = reactive({ name:'',company:'',email:'',phone:'',address:'',city:'',country:'',is_active:true,notes:'' })

// Products panel state
const showProducts    = ref(false)
const activeSupplier  = ref(null)
const products        = ref({ data: [], last_page: 1, current_page: 1, total: 0 })
const productSearch   = ref('')
const productPage     = ref(1)
const productsLoading = ref(false)

// Cart state
const addedIds  = ref(new Set())
const cartToast = ref('')
let toastTimer  = null

// Add product modal state
const showProductModal = ref(false)
const refsLoading      = ref(false)
const refsLoaded       = ref(false)
const refData          = reactive({
  suppliers: [], vehicleTypes: [], brands: [], vehicleModels: [],
  partCategories: [], partBrands: [], qualityTypes: [],
})

// GRN modal state
const grn = reactive({ open: false, supplierId: null, supplierName: '', autoRestoreHold: false })

function openGRN(s) {
  grn.supplierId      = s.id
  grn.supplierName    = s.name
  grn.autoRestoreHold = false
  grn.open            = true
}

// Hold detection
const holdInfo = ref(null)

function scanHold() {
  for (let i = 0; i < localStorage.length; i++) {
    const key = localStorage.key(i)
    if (!key?.startsWith('grn_hold')) continue
    try {
      const data = JSON.parse(localStorage.getItem(key) || 'null')
      if (!data) continue
      const supplierId = key.includes('supplier_') ? Number(key.split('supplier_')[1]) : null
      const supplierName = supplierId
        ? (suppliers.value.data?.find(s => s.id === supplierId)?.name ?? '')
        : ''
      holdInfo.value = { key, supplierId, supplierName }
      return
    } catch {}
  }
  holdInfo.value = null
}

function openHeldGRN() {
  if (!holdInfo.value) return
  grn.supplierId      = holdInfo.value.supplierId
  grn.supplierName    = holdInfo.value.supplierName
  grn.autoRestoreHold = true
  grn.open            = true
}

function clearHeldGRN() {
  if (!holdInfo.value) return
  localStorage.removeItem(holdInfo.value.key)
  holdInfo.value = null
}

let debounceTimer        = null
let productDebounceTimer = null

function debouncedFetch() { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => { page.value=1; fetchSuppliers() }, 400) }
function debouncedProductFetch() { clearTimeout(productDebounceTimer); productDebounceTimer = setTimeout(() => { productPage.value=1; fetchProducts() }, 400) }

async function fetchSuppliers() {
  const { data } = await axios.get('/api/suppliers', { params: { page: page.value, search: search.value, sort: 'name', direction: 'asc' } })
  suppliers.value = data
  scanHold()
}

function openCreate() { editing.value=null; Object.assign(form,{name:'',company:'',email:'',phone:'',address:'',city:'',country:'',is_active:true,notes:''}); showModal.value=true }
function openEdit(s)  { editing.value=s; Object.assign(form,s); showModal.value=true }

async function save() {
  saving.value=true; error.value=''
  try {
    if (editing.value) await axios.put(`/api/suppliers/${editing.value.id}`, form)
    else               await axios.post('/api/suppliers', form)
    showModal.value=false; fetchSuppliers()
  } catch(e) { error.value = Object.values(e.response?.data?.errors??{}).flat().join(', ')||'Error' }
  finally { saving.value=false }
}

async function del(s) {
  if (!confirm(`Delete "${s.name}"?`)) return
  await axios.delete(`/api/suppliers/${s.id}`); fetchSuppliers()
}

function goPage(p) { page.value = p; fetchSuppliers() }

async function openProducts(s) {
  activeSupplier.value = s
  productSearch.value  = ''
  productPage.value    = 1
  showProducts.value   = true
  await fetchProducts()
}

async function fetchProducts() {
  if (!activeSupplier.value) return
  productsLoading.value = true
  try {
    const { data } = await axios.get(`/api/suppliers/${activeSupplier.value.id}/products`, {
      params: { page: productPage.value, search: productSearch.value }
    })
    products.value = data
  } finally {
    productsLoading.value = false
  }
}

function goProductPage(p) { productPage.value = p; fetchProducts() }

const CART_KEY = 'siril_pos_cart'

function addToCart(p) {
  let cart = { items: [], customer_id: '', payment_method: 'cash', payment_status: 'paid', discount: 0, amount_paid: 0 }
  try { const raw = localStorage.getItem(CART_KEY); if (raw) cart = { ...cart, ...JSON.parse(raw) } } catch {}

  const existing = cart.items.find(i => i.product_id === p.id)
  if (existing) {
    existing.quantity += 1
    existing._lineTotal = (existing.our_price || existing.unit_price) * existing.quantity - (existing.discount || 0)
  } else {
    const price = Number(p.selling_price) || 0
    const ourPrice = Number(p.our_price) || 0
    cart.items.push({
      type: 'part',
      description: p.name,
      product_id:  p.id,
      product_ref: p,
      quantity:    1,
      unit_price:  price,
      our_price:   ourPrice,
      discount:    0,
      _lineTotal:  ourPrice || price,
    })
  }

  try { localStorage.setItem(CART_KEY, JSON.stringify(cart)) } catch {}

  // Flash button green
  addedIds.value = new Set([...addedIds.value, p.id])
  setTimeout(() => {
    addedIds.value = new Set([...addedIds.value].filter(id => id !== p.id))
  }, 2000)

  // Toast
  clearTimeout(toastTimer)
  cartToast.value = p.name.length > 30 ? p.name.slice(0, 30) + '…' : p.name
  toastTimer = setTimeout(() => { cartToast.value = '' }, 3000)
}

async function fetchRefs() {
  if (refsLoaded.value) return
  refsLoading.value = true
  try {
    const [s, vt, b, vm, pc, pb, qt] = await Promise.all([
      axios.get('/api/suppliers/all'),
      axios.get('/api/vehicle-types'),
      axios.get('/api/brands'),
      axios.get('/api/vehicle-models'),
      axios.get('/api/part-categories'),
      axios.get('/api/part-brands'),
      axios.get('/api/quality-types'),
    ])
    refData.suppliers      = s.data
    refData.vehicleTypes   = vt.data
    refData.brands         = b.data
    refData.vehicleModels  = vm.data
    refData.partCategories = pc.data
    refData.partBrands     = pb.data
    refData.qualityTypes   = qt.data
    refsLoaded.value = true
  } finally {
    refsLoading.value = false
  }
}

async function openAddProduct() {
  await fetchRefs()
  showProductModal.value = true
}

async function onProductSaved() {
  showProductModal.value = false
  // Refresh both the products list and the supplier row count
  await Promise.all([fetchProducts(), fetchSuppliers()])
}

function formatPrice(v) {
  if (v == null) return '—'
  return new Intl.NumberFormat('en-LK', { style: 'currency', currency: 'LKR', maximumFractionDigits: 2 }).format(v)
}

function pageRange(last, cur) {
  if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1)
  const pages = new Set([1, last, cur, cur-1, cur+1].filter(n => n >= 1 && n <= last))
  const sorted = [...pages].sort((a,b) => a-b)
  const result = []
  let prev = 0
  for (const n of sorted) {
    if (n - prev > 1) result.push('…')
    result.push(n)
    prev = n
  }
  return result
}

onMounted(fetchSuppliers)
</script>
