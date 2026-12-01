<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <input v-model="search" type="search" placeholder="Search suppliers…" class="form-input w-64" @input="debouncedFetch" />
      <button @click="openCreate" class="btn-primary flex items-center gap-2">
        <PlusIcon class="w-4 h-4" /> Add Supplier
      </button>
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
    <div v-if="grn.open" class="fixed inset-0 z-[60] flex items-start justify-center bg-black/40 overflow-y-auto py-8">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-7xl mx-4">
        <div class="flex items-center justify-between px-6 py-4 border-b">
          <div>
            <h3 class="text-lg font-semibold">New Direct GRN</h3>
            <p class="text-sm text-gray-500">{{ grn.supplierName }}</p>
          </div>
          <button @click="grn.open = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">✕</button>
        </div>
        <div class="p-6 flex gap-6">
          <!-- Left: details -->
          <div class="w-72 flex-shrink-0 space-y-4">
            <div>
              <label class="form-label">Supplier Invoice / Ref No.</label>
              <input v-model="grn.supplier_ref" class="form-input" placeholder="e.g. INV-2024-001" />
            </div>
            <div>
              <label class="form-label">GRN Date</label>
              <input v-model="grn.grn_date" type="date" class="form-input" />
            </div>
            <div>
              <label class="form-label">Payment Method</label>
              <select v-model="grn.payment_method" class="form-input">
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cheque">Cheque</option>
                <option value="credit">Credit (Pay Later)</option>
              </select>
            </div>
            <template v-if="grn.payment_method === 'cheque'">
              <div>
                <label class="form-label">Cheque Number *</label>
                <input v-model="grn.cheque_number" class="form-input" />
              </div>
              <div>
                <label class="form-label">Cheque Date *</label>
                <input v-model="grn.cheque_date" type="date" class="form-input" />
              </div>
              <div>
                <label class="form-label">Bank Name *</label>
                <input v-model="grn.cheque_bank_name" class="form-input" />
              </div>
            </template>
            <template v-if="grn.payment_method === 'credit'">
              <div>
                <label class="form-label">Payment Due Date *</label>
                <input v-model="grn.credit_due_date" type="date" class="form-input" />
              </div>
            </template>
            <div>
              <label class="form-label">Notes</label>
              <textarea v-model="grn.notes" class="form-input" rows="3" />
            </div>
            <div v-if="grn.error" class="text-red-600 text-sm bg-red-50 px-3 py-2 rounded">{{ grn.error }}</div>
          </div>

          <!-- Right: items -->
          <div class="flex-1 min-w-0 flex flex-col">
            <div class="flex items-center justify-between mb-2">
              <h4 class="font-semibold text-gray-700">Items Received</h4>
              <button @click="grn.items.push(blankGrnItem())" type="button"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium bg-blue-600 text-white hover:bg-blue-700">
                + Add Item
              </button>
            </div>
            <div class="overflow-auto flex-1">
              <table class="min-w-full text-sm border rounded-lg overflow-hidden">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-3 py-2 text-left">Product</th>
                    <th class="px-3 py-2 text-right w-20">Qty</th>
                    <th class="px-3 py-2 text-right w-28">Unit Cost</th>
                    <th class="px-3 py-2 text-right w-28">Selling Price</th>
                    <th class="px-3 py-2 text-left w-28">Batch No.</th>
                    <th class="px-3 py-2 text-left w-28">Expiry</th>
                    <th class="w-8"></th>
                  </tr>
                </thead>
                <tbody class="divide-y">
                  <tr v-for="(item, idx) in grn.items" :key="idx">
                    <td class="px-3 py-2">
                      <SearchableSelect v-model="item.product_id" :async-search="grnSearchProducts"
                        placeholder="Search name or part no…" @select="(opt) => grnPrefill(item, opt)" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.ordered_quantity" type="number" min="1" class="form-input text-right" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.unit_cost" type="number" min="0" step="1" class="form-input text-right" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.selling_price" type="number" min="0" step="1" class="form-input text-right" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model="item.batch_number" class="form-input" placeholder="Optional" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model="item.expiry_date" type="date" class="form-input" />
                    </td>
                    <td class="px-3 py-2 text-center">
                      <button v-if="grn.items.length > 1" @click="grn.items.splice(idx, 1)"
                        class="text-red-400 hover:text-red-600">✕</button>
                    </td>
                  </tr>
                </tbody>
                <tfoot class="bg-gray-900">
                  <tr>
                    <td colspan="2" class="px-3 py-3 text-right font-semibold text-gray-300 text-sm">Total:</td>
                    <td colspan="5" class="px-3 py-3 text-right font-bold text-white text-lg">
                      {{ grn.items.reduce((s, i) => s + (i.unit_cost || 0) * (i.ordered_quantity || 0), 0).toLocaleString('en-LK', { minimumFractionDigits: 2 }) }}
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>
        <div class="px-6 py-4 border-t flex justify-end gap-3">
          <button @click="grn.open = false" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50">Cancel</button>
          <button @click="submitGRN" :disabled="grn.submitting" class="btn-primary">
            {{ grn.submitting ? 'Saving…' : 'Post GRN' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import axios from 'axios'
import { PlusIcon, PencilSquareIcon, TrashIcon, EyeIcon, XMarkIcon, ShoppingCartIcon, CheckIcon, ClipboardDocumentListIcon } from '@heroicons/vue/24/outline'
import ProductModal from '@/components/ProductModal.vue'
import SearchableSelect from '@/components/SearchableSelect.vue'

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
const blankGrnItem = () => ({ product_id: '', ordered_quantity: 1, unit_cost: 0, selling_price: 0, batch_number: '', expiry_date: '' })
const grn = reactive({
  open: false, supplierId: null, supplierName: '',
  supplier_ref: '', grn_date: new Date().toISOString().slice(0, 10),
  payment_method: 'cash', cheque_number: '', cheque_date: '', cheque_bank_name: '',
  credit_due_date: '', notes: '', items: [], error: '', submitting: false,
})

function openGRN(s) {
  Object.assign(grn, {
    open: true, supplierId: s.id, supplierName: s.name,
    supplier_ref: '', grn_date: new Date().toISOString().slice(0, 10),
    payment_method: 'cash', cheque_number: '', cheque_date: '', cheque_bank_name: '',
    credit_due_date: '', notes: '', items: [blankGrnItem()], error: '', submitting: false,
  })
}

async function grnSearchProducts(q) {
  const { data } = await axios.get('/api/products', { params: { search: q, per_page: 30 } })
  return (data.data ?? data).map(p => ({ ...p, name: p.part_number || p.name, sub: p.name }))
}

function grnPrefill(item, opt) {
  if (opt) { item.unit_cost = opt.purchase_price ?? 0; item.selling_price = opt.selling_price ?? 0 }
}

async function submitGRN() {
  grn.error = ''
  if (grn.items.some(i => !i.product_id)) { grn.error = 'All items need a product.'; return }
  grn.submitting = true
  try {
    await axios.post('/api/purchases', {
      supplier_id:      grn.supplierId,
      supplier_ref:     grn.supplier_ref || null,
      payment_method:   grn.payment_method,
      cheque_number:    grn.cheque_number || null,
      cheque_date:      grn.cheque_date || null,
      cheque_bank_name: grn.cheque_bank_name || null,
      credit_due_date:  grn.credit_due_date || null,
      notes:            grn.notes || null,
      status:           'received',
      tax:              0,
      items:            grn.items.map(i => ({
        product_id:        i.product_id,
        ordered_quantity:  i.ordered_quantity,
        received_quantity: i.ordered_quantity,
        unit_cost:         i.unit_cost,
        selling_price:     i.selling_price || 0,
        batch_number:      i.batch_number || null,
        expiry_date:       i.expiry_date || null,
      })),
    })
    grn.open = false
    fetchSuppliers()
  } catch (e) {
    grn.error = e.response?.data?.message ?? 'Failed to post GRN.'
  } finally {
    grn.submitting = false
  }
}

let debounceTimer        = null
let productDebounceTimer = null

function debouncedFetch() { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => { page.value=1; fetchSuppliers() }, 400) }
function debouncedProductFetch() { clearTimeout(productDebounceTimer); productDebounceTimer = setTimeout(() => { productPage.value=1; fetchProducts() }, 400) }

async function fetchSuppliers() {
  const { data } = await axios.get('/api/suppliers', { params: { page: page.value, search: search.value } })
  suppliers.value = data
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
