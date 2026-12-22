<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[200] flex items-start justify-center bg-black/40 overflow-y-auto py-4">
      <div class="bg-white rounded-xl shadow-2xl w-full max-w-[96vw] mx-4 min-h-[calc(100vh-2rem)] flex flex-col">

        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b">
          <div>
            <h3 class="text-lg font-semibold">New Direct GRN (Walk-in Delivery)</h3>
            <p v-if="lockedSupplierName" class="text-sm text-gray-500">{{ lockedSupplierName }}</p>
          </div>
          <div class="flex items-center gap-3">
            <button v-if="hasHold" @click="restoreHold" type="button"
              class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium bg-amber-50 border border-amber-300 text-amber-700 rounded-lg hover:bg-amber-100 transition-colors">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
              Restore Hold
            </button>
            <button @click="holdGRN" type="button"
              class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium bg-indigo-50 border border-indigo-300 text-indigo-700 rounded-lg hover:bg-indigo-100 transition-colors">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9V5a1 1 0 00-1-1H6a1 1 0 00-1 1v14a1 1 0 001 1h3a1 1 0 001-1v-4m4-10v14m0 0h3a1 1 0 001-1V5a1 1 0 00-1-1h-3a1 1 0 00-1 1v14a1 1 0 001 1z"/></svg>
              Hold
            </button>
            <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 text-xl leading-none ml-1">✕</button>
          </div>
        </div>

        <!-- Hold restored notice -->
        <div v-if="holdRestored" class="mx-6 mt-4 flex items-center gap-2 px-3 py-2 bg-amber-50 border border-amber-200 rounded-lg text-amber-700 text-sm">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          Hold data restored. Continue editing or Post GRN.
          <button @click="holdRestored = false" class="ml-auto text-amber-500 hover:text-amber-700 text-xs">Dismiss</button>
        </div>

        <div class="p-6 flex gap-6 min-h-0 flex-1">

          <!-- Left: GRN details -->
          <div class="w-80 flex-shrink-0 space-y-4">
            <div v-if="!lockedSupplierId">
              <label class="form-label">Supplier *</label>
              <SearchableSelect v-model="form.supplier_id" :options="suppliers" placeholder="Search supplier…" />
            </div>
            <div>
              <label class="form-label">Supplier Invoice / Ref No.</label>
              <input v-model="form.supplier_ref" class="form-input" placeholder="e.g. INV-2024-001" />
            </div>
            <div>
              <label class="form-label">GRN Date</label>
              <input v-model="form.grn_date" type="date" class="form-input" />
            </div>
            <div>
              <label class="form-label">Payment Method</label>
              <select v-model="form.payment_method" class="form-input">
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="cheque">Cheque</option>
                <option value="credit">Credit (Pay Later)</option>
              </select>
            </div>
            <template v-if="form.payment_method === 'cheque'">
              <div>
                <label class="form-label">Cheque Number *</label>
                <input v-model="form.cheque_number" class="form-input" />
              </div>
              <div>
                <label class="form-label">Cheque Date *</label>
                <input v-model="form.cheque_date" type="date" class="form-input" />
              </div>
              <div>
                <label class="form-label">Bank Name *</label>
                <input v-model="form.cheque_bank_name" class="form-input" />
              </div>
            </template>
            <template v-if="form.payment_method === 'credit'">
              <div>
                <label class="form-label">Payment Due Date *</label>
                <input v-model="form.credit_due_date" type="date" class="form-input" />
                <p v-if="form.credit_due_date && isOverdue(form.credit_due_date)"
                  class="text-xs text-amber-600 mt-1">⚠ Due date is in the past</p>
              </div>
            </template>
            <div>
              <label class="form-label">Notes</label>
              <textarea v-model="form.notes" class="form-input" rows="3" />
            </div>
            <div v-if="error" class="text-red-600 text-sm bg-red-50 px-3 py-2 rounded">{{ error }}</div>
          </div>

          <!-- Right: Items -->
          <div class="flex-1 min-w-0 flex flex-col">
            <div class="flex items-center justify-between mb-2">
              <h4 class="font-semibold text-gray-700">Items Received</h4>
              <div class="flex gap-2">
                <button @click="openNewProduct" type="button"
                  class="px-3 py-1.5 text-sm font-medium bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 rounded-lg transition-colors">
                  + New Product
                </button>
                <button @click="addItem" type="button"
                  class="px-3 py-1.5 text-sm font-medium bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                  + Add Item
                </button>
              </div>
            </div>
            <div class="overflow-auto flex-1">
              <table class="min-w-full text-base border rounded-lg overflow-hidden">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-3 py-2 text-left w-[28rem]">Product</th>
                    <th class="px-3 py-2 text-left w-36">Batch No.</th>
                    <th class="px-3 py-2 text-right w-28">Qty</th>
                    <th class="px-3 py-2 text-right w-32">Selling Price</th>
                    <th class="px-3 py-2 text-right w-24">
                      Disc %
                      <div class="text-[10px] font-normal text-gray-400 leading-tight">Selling × (1 - %)</div>
                    </th>
                    <th class="px-3 py-2 text-right w-32">Cost Price</th>
                    <th class="w-8"></th>
                  </tr>
                </thead>
                <tbody class="divide-y" ref="tableBody">
                  <tr v-for="(item, idx) in items" :key="idx">
                    <td class="px-3 py-2">
                      <SearchableSelect v-model="item.product_id" :async-search="searchProducts"
                        placeholder="Search name or part no…" @select="(opt) => prefill(item, opt)"
                        :initial-option="item.product_id && item.product_name ? { id: item.product_id, name: item.product_name } : null" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model="item.batch_number" class="form-input" placeholder="Optional" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.ordered_quantity" type="number" min="1" class="form-input text-right" @focus="$event.target.select()" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.selling_price" type="number" min="0" step="1" class="form-input text-right"
                        @focus="$event.target.select()" @input="recalcCost(item)" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.discount_pct" type="number" min="0" max="100" step="0.5" class="form-input text-right" placeholder="0"
                        @focus="$event.target.select()" @input="recalcCost(item)" />
                    </td>
                    <td class="px-3 py-2">
                      <input v-model.number="item.unit_cost" type="number" min="0" step="1" class="form-input text-right" @focus="$event.target.select()" />
                    </td>
                    <td class="px-3 py-2 text-center">
                      <button v-if="items.length > 1" @click="items.splice(idx, 1)"
                        class="text-red-400 hover:text-red-600">✕</button>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="3" class="py-3"></td>
                    <td colspan="4" class="px-4 py-3 bg-gray-900 text-right">
                      <span class="text-gray-400 text-sm font-medium mr-3">Total</span>
                      <span class="text-white font-bold text-lg">{{ total }}</span>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 border-t flex items-center justify-end gap-3">
          <button @click="clearDraft" class="px-4 py-2 rounded-lg border border-dashed border-gray-300 text-xs text-gray-400 hover:text-gray-600 hover:border-gray-400 mr-auto">
            Clear draft
          </button>
          <button @click="$emit('close')" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50">Cancel</button>
          <button @click="submit" :disabled="submitting" class="btn-primary">
            {{ submitting ? 'Saving…' : 'Post GRN' }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>

  <ProductModal
    v-if="showProductModal"
    z-class="z-[400]"
    :suppliers="refs.suppliers"
    :default-supplier-id="lockedSupplierId ?? form.supplier_id ?? undefined"
    :grn-mode="true"
    @close="showProductModal = false"
    @saved="onProductSaved"
  />
</template>

<script setup>
import { ref, reactive, computed, watchEffect, nextTick } from 'vue'
import axios from 'axios'
import SearchableSelect from '@/components/SearchableSelect.vue'
import ProductModal from '@/components/ProductModal.vue'

const props = defineProps({
  lockedSupplierId:   { type: [Number, String], default: null },
  lockedSupplierName: { type: String, default: '' },
  suppliers:          { type: Array, default: () => [] },
  autoRestoreHold:    { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'saved'])

const draftKey = props.lockedSupplierId
  ? `grn_direct_draft_supplier_${props.lockedSupplierId}`
  : 'grn_direct_draft'

const holdKey = props.lockedSupplierId
  ? `grn_hold_supplier_${props.lockedSupplierId}`
  : 'grn_hold'

function loadDraft() {
  try { return JSON.parse(localStorage.getItem(draftKey) || 'null') } catch { return null }
}

function saveDraft() {
  try { localStorage.setItem(draftKey, JSON.stringify({ ...form, items: items.map(i => ({ ...i })) })) } catch {}
}

function clearDraft() {
  localStorage.removeItem(draftKey)
  Object.assign(form, defaultForm())
  items.splice(0, items.length, blankItem())
}

const hasHold      = ref(!!localStorage.getItem(holdKey))
const holdRestored = ref(false)

if (props.autoRestoreHold && hasHold.value) {
  // defer so reactive state is fully initialised before we splice items
  Promise.resolve().then(() => restoreHold())
}

function holdGRN() {
  try {
    localStorage.setItem(holdKey, JSON.stringify({ ...form, items: items.map(i => ({ ...i })) }))
    hasHold.value = true
    emit('close')
  } catch {}
}

function restoreHold() {
  try {
    const held = JSON.parse(localStorage.getItem(holdKey) || 'null')
    if (!held) return
    Object.assign(form, { ...defaultForm(), ...held })
    const heldItems = (held.items ?? []).filter(i => i.product_id)
    items.splice(0, items.length, ...(heldItems.length ? heldItems : [blankItem()]))
    localStorage.removeItem(holdKey)
    hasHold.value = false
    holdRestored.value = true
  } catch {}
}

function defaultForm() {
  return {
    supplier_id: props.lockedSupplierId ?? '',
    supplier_ref: '', grn_date: new Date().toISOString().slice(0, 10),
    payment_method: 'cash', cheque_number: '', cheque_date: '',
    cheque_bank_name: '', credit_due_date: '', notes: '',
  }
}

const draft     = loadDraft()
const form      = reactive(draft ? { ...defaultForm(), ...draft } : defaultForm())
const draftItems = draft?.items?.filter(i => i.product_id) ?? []
const items     = reactive(draftItems.length ? draftItems : [blankItem()])
const error     = ref('')
const submitting = ref(false)

const total = computed(() =>
  items.reduce((s, i) => s + (i.unit_cost || 0) * (i.ordered_quantity || 0), 0)
    .toLocaleString('en-LK', { minimumFractionDigits: 2 })
)

const tableBody = ref(null)

async function addItem() {
  items.push(blankItem())
  await nextTick()
  const rows = tableBody.value?.querySelectorAll('tr')
  const lastRow = rows?.[rows.length - 1]
  lastRow?.querySelector('input')?.focus()
}

function blankItem() {
  return { product_id: '', product_name: '', ordered_quantity: 1, selling_price: 0, discount_pct: 0, unit_cost: 0, batch_number: '' }
}

function recalcCost(item) {
  item.unit_cost = Math.round((item.selling_price || 0) * (1 - (item.discount_pct || 0) / 100))
}

function isOverdue(date) { return new Date(date) < new Date(new Date().toDateString()) }

async function searchProducts(q) {
  const { data } = await axios.get('/api/products', { params: { search: q, per_page: 30 } })
  const results = (data.data ?? data).map(p => ({ ...p, name: p.name, sub: p.part_number }))
  // Prepend any newly created products that match the query
  const cached = Object.values(newProductsCache).filter(p =>
    !q || p.name.toLowerCase().includes(q.toLowerCase()) || p.sub?.toLowerCase().includes(q.toLowerCase())
  )
  const cachedIds = new Set(cached.map(p => p.id))
  return [...cached, ...results.filter(r => !cachedIds.has(r.id))]
}

function prefill(item, opt) {
  if (opt) {
    item.product_name     = opt.name ?? ''
    item.selling_price    = opt.selling_price  ?? 0
    item.unit_cost        = opt.purchase_price ?? 0
    item.discount_pct     = 0
  } else {
    item.product_name     = ''
    item.batch_number     = ''
    item.ordered_quantity = 1
    item.selling_price    = 0
    item.discount_pct     = 0
    item.unit_cost        = 0
  }
}

watchEffect(() => {
  // access all reactive properties so Vue tracks them
  JSON.stringify({ ...form, items: items.map(i => ({ ...i })) })
  saveDraft()
})

async function submit() {
  error.value = ''
  if (!form.supplier_id && !props.lockedSupplierId) { error.value = 'Please select a supplier.'; return }
  if (items.some(i => !i.product_id)) { error.value = 'All items need a product.'; return }
  submitting.value = true
  let posted = false
  try {
    await axios.post('/api/purchases', {
      supplier_id:      props.lockedSupplierId ?? form.supplier_id,
      supplier_ref:     form.supplier_ref     || null,
      payment_method:   form.payment_method,
      cheque_number:    form.cheque_number    || null,
      cheque_date:      form.cheque_date      || null,
      cheque_bank_name: form.cheque_bank_name || null,
      credit_due_date:  form.credit_due_date  || null,
      notes:            form.notes            || null,
      status: 'received', tax: 0,
      items: items.map(i => ({
        product_id:        i.product_id,
        ordered_quantity:  i.ordered_quantity,
        received_quantity: i.ordered_quantity,
        unit_cost:         i.unit_cost        || 0,
        selling_price:     i.selling_price   || 0,
        batch_number:      i.batch_number   || null,
      })),
    })
    posted = true
    localStorage.removeItem(draftKey)
    emit('saved')
    emit('close')
  } catch (e) {
    if (!posted) {
      error.value = e.response?.data?.message ?? 'Failed to post GRN.'
    }
    console.error('[DirectGRNModal] submit error:', e)
  } finally {
    submitting.value = false
  }
}

// New Product modal
const showProductModal = ref(false)
const refsLoaded       = ref(false)
const newProductsCache = reactive({}) // id → product, so searchProducts can resolve labels
const refs = reactive({ suppliers: [] })

async function openNewProduct() {
  if (!refsLoaded.value) {
    const { data } = await axios.get('/api/suppliers', { params: { per_page: 500 } })
    refs.suppliers   = data.data ?? data
    refsLoaded.value = true
  }
  showProductModal.value = true
}

function onProductSaved({ product, grnQty }) {
  showProductModal.value = false
  // Cache so searchProducts returns it for label display
  newProductsCache[product.id] = { ...product, name: product.name, sub: product.part_number }
  items.push({
    product_id:       product.id,
    product_name:     product.name,
    ordered_quantity: grnQty ?? 1,
    unit_cost:        product.purchase_price ?? 0,
    selling_price:    product.selling_price  ?? 0,
    discount_pct:     0,
    batch_number:     '',
  })
}
</script>
