<template>
  <!-- Full-height POS layout, -6 to offset the parent p-6 padding -->
  <div class="-m-6 flex flex-col" style="height: calc(100vh - 57px);">

    <!-- ── Top search bar ── -->
    <div class="flex items-center gap-2 px-4 py-2.5 bg-white border-b border-gray-200 shrink-0">
      <!-- Barcode input -->
      <div class="relative">
        <QrCodeIcon class="w-4 h-4 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
        <input v-model="barcodeInput" ref="barcodeRef"
          placeholder="Barcode…"
          class="form-input pl-8 text-sm w-36 py-2"
          @keydown.enter.prevent="onBarcodeEnter" />
      </div>
      <!-- Part search -->
      <div class="flex-1 relative" ref="newItemSearchContainer">
        <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
        <input v-model="newItemSearch" ref="newItemDescRef"
          class="form-input pl-9 text-sm w-full py-2"
          placeholder="Search part name, SKU or barcode… (F1)"
          @input="onNewItemInput" @focus="onNewItemFocus"
          @keydown.esc="showNewItemDd = false; newItemDdIndex = -1"
          @keydown.enter.prevent="onNewItemEnter"
          @keydown.arrow-down.prevent="onNewItemArrow(1)"
          @keydown.arrow-up.prevent="onNewItemArrow(-1)" />
        <Teleport to="body">
          <div v-if="showNewItemDd && newItemDdPos.width" ref="newItemDdRef"
            class="fixed z-[9999] max-h-60 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-xl"
            :style="{ top: newItemDdPos.top + 'px', left: newItemDdPos.left + 'px', width: newItemDdPos.width + 'px' }">
            <div v-if="newItemLoading" class="px-3 py-3 text-sm text-gray-400 text-center">Searching…</div>
            <button v-for="(p, idx) in newItemResults" :key="p.id" type="button"
              class="flex w-full items-center gap-3 px-3 py-2.5 text-left border-b border-gray-100 last:border-b-0 transition-colors"
              :class="idx === newItemDdIndex ? 'bg-blue-100 text-blue-800' : 'hover:bg-blue-50 text-gray-700'"
              @mousedown.prevent="pickNewItemProduct(p)" @mousemove="newItemDdIndex = idx">
              <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold truncate">{{ p.part_number || p.name }}</p>
                <p class="text-[11px] text-gray-400">{{ p.name }} · Stock: {{ p.stock_quantity }}</p>
              </div>
              <span class="font-bold text-blue-700 text-sm shrink-0">LKR {{ Number(p.selling_price).toLocaleString() }}</span>
            </button>
            <div v-if="!newItemLoading && !newItemResults.length" class="px-3 py-3 text-sm text-gray-400 text-center">No parts found</div>
          </div>
        </Teleport>
      </div>
      <!-- Custom item -->
      <button @click="openCustomItem"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 shrink-0">
        <PlusIcon class="w-4 h-4" /> Custom
      </button>
      <!-- Quick Sale -->
      <button @click="showQuickSale = true"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shrink-0 transition-colors">
        <BoltIcon class="w-4 h-4" /> Quick Sale
      </button>
    </div>

    <!-- ── Quick Sale modal ── -->
    <Teleport to="body">
      <div v-if="showQuickSale"
        class="fixed inset-0 z-[9999] bg-black/60 flex items-center justify-center p-6"
        @mousedown.self="showQuickSale = false">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg flex flex-col overflow-hidden" style="max-height: 80vh">
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
              <BoltIcon class="w-5 h-5 text-indigo-600" />
              <h3 class="text-base font-bold text-gray-800">Quick Sale</h3>
            </div>
            <button @click="showQuickSale = false" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 text-sm">✕</button>
          </div>
          <div class="flex-1 flex flex-col items-center justify-center px-8 py-16 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-100 flex items-center justify-center mb-4">
              <BoltIcon class="w-8 h-8 text-indigo-500" />
            </div>
            <h4 class="text-lg font-bold text-gray-700 mb-2">Quick Sale</h4>
            <p class="text-sm text-gray-400 max-w-xs">This feature is coming soon. Quick sale will let you process simple cash transactions without a full cart.</p>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ── Custom Item modal ── -->
    <Teleport to="body">
      <div v-if="showCustomItemModal"
        class="fixed inset-0 z-[9999] bg-black/50 flex items-center justify-center p-6"
        @mousedown.self="showCustomItemModal = false">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-800">Add Custom Item</h3>
            <button @click="showCustomItemModal = false" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 text-sm">✕</button>
          </div>
          <div class="px-5 py-4 flex flex-col gap-3">
            <!-- Type -->
            <div>
              <label class="text-xs font-semibold text-gray-500 uppercase mb-1 block">Type</label>
              <div class="flex gap-2">
                <button v-for="t in ['part','labour','other']" :key="t"
                  @click="customItem.type = t" type="button"
                  class="flex-1 py-1.5 rounded-lg text-sm font-semibold capitalize border transition-colors"
                  :class="customItem.type === t ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-500 border-gray-200 hover:border-gray-400'">
                  {{ t }}
                </button>
              </div>
            </div>
            <!-- Name -->
            <div>
              <label class="text-xs font-semibold text-gray-500 uppercase mb-1 block">Item Name *</label>
              <input v-model="customItem.description" ref="customItemNameRef" type="text"
                class="form-input w-full text-sm" placeholder="e.g. Labour charge, Oil filter…"
                @keydown.enter="submitCustomItem" />
            </div>
            <!-- Prices row -->
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="text-xs font-semibold text-gray-500 uppercase mb-1 block">Unit Price (LKR) *</label>
                <input v-model.number="customItem.unit_price" type="number" min="0"
                  class="form-input w-full text-sm" placeholder="0.00"
                  @focus="$event.target.select()" @keydown.enter="submitCustomItem" />
              </div>
              <div>
                <label class="text-xs font-semibold text-gray-500 uppercase mb-1 block">Our Price (LKR)</label>
                <input v-model.number="customItem.our_price" type="number" min="0"
                  class="form-input w-full text-sm" placeholder="0.00"
                  @focus="$event.target.select()" @keydown.enter="submitCustomItem" />
              </div>
            </div>
            <!-- Qty + Discount row -->
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="text-xs font-semibold text-gray-500 uppercase mb-1 block">Quantity</label>
                <input v-model.number="customItem.quantity" type="number" min="1"
                  class="form-input w-full text-sm" @focus="$event.target.select()" @keydown.enter="submitCustomItem" />
              </div>
              <div>
                <label class="text-xs font-semibold text-gray-500 uppercase mb-1 block">Discount (LKR)</label>
                <input v-model.number="customItem.discount" type="number" min="0"
                  class="form-input w-full text-sm" placeholder="0.00"
                  @focus="$event.target.select()" @keydown.enter="submitCustomItem" />
              </div>
            </div>
            <!-- Error -->
            <p v-if="customItemError" class="text-xs text-red-600">{{ customItemError }}</p>
          </div>
          <div class="flex gap-2 px-5 pb-5">
            <button @click="showCustomItemModal = false" type="button"
              class="flex-1 py-2 rounded-xl border border-gray-200 text-sm text-gray-600 hover:bg-gray-50 font-medium">Cancel</button>
            <button @click="submitCustomItem" type="button"
              class="flex-1 py-2 rounded-xl bg-gray-900 text-white text-sm font-bold hover:bg-gray-700 transition-colors">
              Add to Cart
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Cart restored toast -->
    <Teleport to="body">
      <div v-if="cartRestored"
        class="fixed top-4 right-4 z-[9999] flex items-center gap-2 bg-gray-900 text-white text-sm px-4 py-2.5 rounded-xl shadow-lg">
        <CheckCircleIcon class="w-4 h-4 text-green-400 shrink-0" />
        Cart restored from your last session
      </div>
    </Teleport>

    <!-- ── Main 2-column body ── -->
    <div class="flex flex-1 min-h-0">

      <!-- ═══ LEFT: Cart ═══ -->
      <div class="flex-1 flex flex-col min-w-0 bg-white">

        <!-- Items table -->
        <div class="flex-1 overflow-y-auto">

          <!-- Table header (always visible) -->
          <div class="flex items-center px-5 py-2.5 bg-gray-100 border-b border-gray-200 text-[10px] font-bold text-gray-500 uppercase tracking-widest sticky top-0 z-10">
            <span class="w-16 shrink-0">Type</span>
            <span class="flex-1">Description</span>
            <span class="w-24 shrink-0 text-center">Qty</span>
            <span class="w-28 shrink-0 text-right">Unit Price</span>
            <span class="w-28 shrink-0 text-right">Our Price</span>
            <span class="w-24 shrink-0 text-right">Discount</span>
            <span class="w-28 shrink-0 text-right">Total</span>
            <span class="w-8 shrink-0"></span>
          </div>

          <!-- Item rows -->
          <div v-for="(item, i) in form.items" :key="i"
            class="flex items-center px-5 py-3 border-b border-gray-100 hover:bg-gray-50 transition-colors">
            <!-- Type badge -->
            <div class="w-16 shrink-0">
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full capitalize"
                :class="item.type === 'part' ? 'bg-blue-100 text-blue-700' : item.type === 'labour' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'">
                {{ item.type }}
              </span>
            </div>
            <!-- Description -->
            <div class="flex-1 min-w-0">
              <p class="font-medium text-gray-900 text-sm truncate">{{ item.description || '—' }}</p>
              <p v-if="item.product_ref?.sku" class="text-[10px] text-gray-400">SKU: {{ item.product_ref.sku }}</p>
            </div>
            <!-- Qty -->
            <div class="w-24 shrink-0 flex items-center gap-1">
              <button @click="changeQty(i, -1)"
                class="w-6 h-6 flex items-center justify-center rounded bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold text-sm transition-colors shrink-0">−</button>
              <span class="flex-1 text-center text-sm font-semibold text-gray-800">{{ item.quantity }}</span>
              <button @click="changeQty(i, 1)"
                class="w-6 h-6 flex items-center justify-center rounded bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold text-sm transition-colors shrink-0">+</button>
            </div>
            <!-- Unit price -->
            <span class="w-28 shrink-0 text-right text-sm text-gray-700">{{ lkr(item.unit_price) }}</span>
            <!-- Our price -->
            <div class="w-28 shrink-0">
              <input v-model.number="item.our_price" type="number" min="0"
                @input="updateItemOurPrice(i)"
                @focus="$event.target.select()"
                class="w-full text-right text-sm rounded px-1.5 py-0.5 border border-transparent focus:border-purple-300 focus:outline-none bg-transparent hover:bg-purple-50 focus:bg-white transition-colors text-purple-600 font-medium" />
            </div>
            <!-- Discount -->
            <div class="w-24 shrink-0">
              <input v-model.number="item.discount" type="number" min="0"
                @input="updateItemDiscount(i)"
                @focus="$event.target.select()"
                class="w-full text-right text-sm rounded px-1.5 py-0.5 border border-transparent focus:border-gray-300 focus:outline-none bg-transparent hover:bg-gray-100 focus:bg-white transition-colors"
                :class="item.discount > 0 ? 'text-red-500 font-medium' : 'text-gray-400'" />
            </div>
            <!-- Total -->
            <span class="w-28 shrink-0 text-right text-sm font-bold text-blue-700">LKR {{ lkr(item._lineTotal) }}</span>
            <!-- Delete -->
            <button @click="removeItem(i)"
              class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-300 hover:bg-red-50 hover:text-red-500 transition-colors shrink-0">
              <TrashIcon class="w-4 h-4" />
            </button>
          </div>

          <p v-if="addItemError" class="px-5 py-1.5 text-xs text-red-600 flex items-center gap-1 bg-red-50">
            <ExclamationTriangleIcon class="w-3.5 h-3.5 shrink-0" /> {{ addItemError }}
          </p>

          <!-- Empty state -->
          <div v-if="!form.items.length"
            class="flex flex-col items-center justify-center py-16 text-gray-400">
            <div class="w-16 h-16 rounded-2xl bg-gray-100 flex items-center justify-center mb-3">
              <ShoppingCartIcon class="w-8 h-8 text-gray-300" />
            </div>
            <p class="font-medium text-gray-500 mb-1">Cart is empty</p>
            <p class="text-sm">Search for a part or type a description above</p>
          </div>
        </div>


        <!-- ── Subtotal bar ── -->
        <div class="shrink-0 flex items-center justify-between px-5 py-2 border-t border-gray-200 bg-gray-100">
          <span class="text-xs text-gray-500 uppercase font-semibold tracking-wider">{{ form.items.length }} item{{ form.items.length !== 1 ? 's' : '' }}</span>
          <div class="flex items-center gap-2">
            <span class="text-xs text-gray-400 uppercase font-semibold">Subtotal</span>
            <span class="text-base font-bold text-gray-800">LKR {{ lkr(subtotal) }}</span>
          </div>
        </div>

        <!-- ── POS Bottom panel ── -->
        <div class="shrink-0 border-t border-gray-200 bg-gray-50">

          <!-- Quick-add customer (slides in above) -->
          <div v-if="showNewCustomer" class="px-4 py-3 border-b border-blue-100 bg-blue-50 flex items-end gap-3 flex-wrap">
            <input v-model="newCustomer.name" type="text" placeholder="Full name *" class="form-input text-sm w-44" @keyup.enter="saveNewCustomer" />
            <input v-model="newCustomer.phone" type="tel" placeholder="Phone" class="form-input text-sm w-36" @keyup.enter="saveNewCustomer" />
            <input v-model="newCustomer.vehicle_number" type="text" placeholder="Vehicle no." class="form-input text-sm w-32 font-mono uppercase" @keyup.enter="saveNewCustomer" />
            <button @click="saveNewCustomer" :disabled="savingCustomer || !newCustomer.name.trim()" type="button"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded-lg text-sm font-semibold">
              <ArrowPathIcon v-if="savingCustomer" class="w-3.5 h-3.5 animate-spin" />
              <CheckCircleIcon v-else class="w-3.5 h-3.5" />
              {{ savingCustomer ? 'Saving…' : 'Save & Select' }}
            </button>
            <button @click="showNewCustomer = false" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-sm text-gray-600 hover:bg-gray-50 font-medium">Cancel</button>
            <p v-if="newCustomerError" class="text-xs text-red-600 w-full">{{ newCustomerError }}</p>
          </div>

          <!-- Middle: payment methods + totals -->
          <div class="flex items-stretch border-b border-gray-200 overflow-hidden">

            <!-- Payment method buttons -->
            <div class="flex items-center gap-2 px-3 py-2 border-r border-gray-200 shrink-0">
              <button @click="form.payment_method = 'cash'; onPaymentStatusChange()"
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow"
                :class="form.payment_method === 'cash' ? 'bg-green-600 ring-2 ring-green-400' : 'bg-green-500 hover:bg-green-600'">
                <BanknotesIcon class="w-5 h-5 mb-0.5" />
                Cash
                <span class="text-[9px] font-normal opacity-75">F2</span>
              </button>
              <button @click="form.payment_method = 'card'; onPaymentStatusChange()"
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow"
                :class="form.payment_method === 'card' ? 'bg-blue-700 ring-2 ring-blue-400' : 'bg-blue-600 hover:bg-blue-700'">
                <CreditCardIcon class="w-5 h-5 mb-0.5" />
                Card
                <span class="text-[9px] font-normal opacity-75">F3</span>
              </button>
              <button @click="form.payment_method = 'cheque'; onPaymentStatusChange()"
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow"
                :class="form.payment_method === 'cheque' ? 'bg-orange-600 ring-2 ring-orange-400' : 'bg-orange-500 hover:bg-orange-600'">
                <DocumentTextIcon class="w-5 h-5 mb-0.5" />
                Cheque
                <span class="text-[9px] font-normal opacity-75">F4</span>
              </button>
            </div>

            <!-- Customer + Status -->
            <div class="flex items-center gap-3 px-4 py-2 border-r border-gray-200 w-64 shrink-0">
              <!-- Avatar / select button -->
              <button @click="showCustomerSearch = true" type="button" class="shrink-0 relative group">
                <div v-if="selectedCustomerName"
                  class="w-12 h-12 rounded-full bg-blue-600 flex items-center justify-center text-white font-bold text-lg shadow">
                  {{ selectedCustomerName.charAt(0).toUpperCase() }}
                </div>
                <div v-else class="w-12 h-12 rounded-full bg-gray-100 border-2 border-dashed border-gray-300 flex flex-col items-center justify-center hover:border-blue-400 hover:bg-blue-50 transition-colors">
                  <UserIcon class="w-6 h-6 text-gray-400 group-hover:text-blue-500" />
                </div>
                <!-- Clear badge -->
                <button v-if="form.customer_id" @click.stop="form.customer_id = ''" type="button"
                  class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-red-500 text-white text-[9px] flex items-center justify-center hover:bg-red-600">✕</button>
              </button>
              <!-- Info -->
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-1.5 mb-1">
                  <button @click="showCustomerSearch = true" type="button" class="text-sm font-semibold text-gray-800 truncate hover:text-blue-600 transition-colors text-left">
                    {{ selectedCustomerName || 'Select Customer' }}
                  </button>
                </div>
                <!-- Status pills -->
                <div class="flex items-center gap-1">
                  <button @click="form.payment_status = 'paid'; onPaymentStatusChange()" type="button"
                    class="text-[10px] px-2 py-0.5 rounded-full font-semibold transition-colors"
                    :class="form.payment_status === 'paid' ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'">Paid</button>
                  <button @click="form.payment_status = 'pending'; onPaymentStatusChange()" type="button"
                    class="text-[10px] px-2 py-0.5 rounded-full font-semibold transition-colors"
                    :class="form.payment_status === 'pending' ? 'bg-yellow-500 text-white' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'">Pending</button>
                  <button @click="form.payment_status = 'partial'; onPaymentStatusChange()" type="button"
                    class="text-[10px] px-2 py-0.5 rounded-full font-semibold transition-colors"
                    :class="form.payment_status === 'partial' ? 'bg-orange-500 text-white' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'">Partial</button>
                </div>
              </div>
              <!-- Add customer -->
              <button @click="showNewCustomer = true" type="button" title="Add new customer"
                class="shrink-0 w-7 h-7 rounded-full bg-blue-50 hover:bg-blue-100 flex items-center justify-center text-blue-600 transition-colors">
                <UserPlusIcon class="w-3.5 h-3.5" />
              </button>
            </div>
            <!-- Customer search full-screen modal -->
            <Teleport to="body">
              <div v-if="showCustomerSearch"
                class="fixed inset-0 z-[9999] bg-black/50 flex items-center justify-center p-4"
                @mousedown.self="showCustomerSearch = false">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md flex flex-col overflow-hidden" style="max-height: 80vh">
                  <!-- Modal header -->
                  <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                    <h3 class="text-base font-bold text-gray-800">Select Customer</h3>
                    <button @click="showCustomerSearch = false" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 text-sm">✕</button>
                  </div>
                  <!-- Search input -->
                  <div class="px-4 py-3 border-b border-gray-100">
                    <div class="relative">
                      <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                      <input v-model="customerSearchQuery" ref="customerSearchRef"
                        class="form-input pl-9 w-full text-sm"
                        placeholder="Search by name or phone…"
                        @keydown.esc="showCustomerSearch = false" />
                    </div>
                  </div>
                  <!-- Walk-in option -->
                  <button @click="form.customer_id = ''; showCustomerSearch = false" type="button"
                    class="flex items-center gap-3 px-5 py-3 hover:bg-gray-50 border-b border-gray-100 transition-colors"
                    :class="!form.customer_id ? 'bg-blue-50' : ''">
                    <div class="w-9 h-9 rounded-full bg-gray-200 flex items-center justify-center shrink-0">
                      <UserIcon class="w-5 h-5 text-gray-400" />
                    </div>
                    <div class="text-left">
                      <p class="text-sm font-semibold text-gray-700">Walk-in Customer</p>
                      <p class="text-xs text-gray-400">No customer account</p>
                    </div>
                    <span v-if="!form.customer_id" class="ml-auto text-xs text-blue-600 font-semibold">Selected</span>
                  </button>
                  <!-- Customer list -->
                  <div class="flex-1 overflow-y-auto">
                    <button v-for="c in filteredCustomers" :key="c.id"
                      @click="form.customer_id = c.id; showCustomerSearch = false" type="button"
                      class="flex items-center gap-3 px-5 py-3 w-full hover:bg-blue-50 border-b border-gray-50 transition-colors text-left"
                      :class="form.customer_id == c.id ? 'bg-blue-50' : ''">
                      <div class="w-9 h-9 rounded-full bg-blue-600 flex items-center justify-center text-white font-bold text-sm shrink-0">
                        {{ c.name.charAt(0).toUpperCase() }}
                      </div>
                      <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-800 truncate">{{ c.name }}</p>
                        <p v-if="c.phone" class="text-xs text-gray-400">{{ c.phone }}</p>
                      </div>
                      <span v-if="form.customer_id == c.id" class="text-xs text-blue-600 font-semibold shrink-0">Selected</span>
                    </button>
                    <p v-if="!filteredCustomers.length" class="text-center text-sm text-gray-400 py-8">No customers found</p>
                  </div>
                </div>
              </div>
            </Teleport>

            <!-- Totals -->
            <div class="flex-1 flex items-stretch min-w-0">
              <!-- Discount -->
              <div class="flex flex-col items-center justify-center px-3 py-2 border-r border-gray-200 bg-red-50 shrink-0">
                <label class="text-[9px] text-red-400 uppercase font-semibold tracking-wider block mb-0.5">Discount</label>
                <input v-model.number="form.discount" type="number" min="0"
                  class="w-20 text-center text-sm font-bold text-red-600 rounded border border-red-200 bg-white px-1 py-0.5 focus:outline-none focus:border-red-400"
                  @input="recalc" @focus="$event.target.select()" />
              </div>
              <!-- Amount Paid -->
              <div class="flex flex-col items-center justify-center px-4 py-2 border-r border-gray-200 bg-green-50 shrink-0">
                <label class="text-[9px] text-green-600 uppercase font-semibold tracking-wider block mb-1">Amount Paid</label>
                <input :value="amountPaidDisplay" type="text" inputmode="numeric" @focus="onAmountPaidFocus" @blur="onAmountPaidBlur" @input="onAmountPaidInput"
                  class="w-36 border-2 border-green-400 rounded-lg px-3 py-1.5 text-center text-lg font-black bg-white text-green-700 focus:outline-none focus:border-green-600" />
              </div>
              <!-- Grand Total -->
              <div class="flex flex-col items-center justify-center px-6 py-2 bg-gray-900 text-white flex-1">
                <p class="text-[9px] text-gray-400 uppercase font-semibold tracking-wider mb-0.5">Grand Total</p>
                <p class="text-2xl font-black whitespace-nowrap text-white"><span class="text-sm font-semibold text-gray-400 mr-1">LKR</span>{{ lkr(total) }}</p>
              </div>
            </div>
          </div>

          <!-- Change / balance alert -->
          <div v-if="form.payment_status === 'partial' && form.amount_paid < total"
            class="px-6 py-1.5 bg-yellow-50 border-t border-yellow-100 text-sm font-semibold text-yellow-700 flex items-center justify-end gap-2">
            <ExclamationTriangleIcon class="w-4 h-4" /> Balance due: LKR {{ lkr(total - form.amount_paid) }}
          </div>
          <div v-if="form.payment_status === 'paid' && form.amount_paid > total"
            class="px-6 py-1.5 bg-green-50 border-t border-green-100 text-sm font-semibold text-green-700 flex items-center justify-end gap-2">
            <CheckCircleIcon class="w-4 h-4" /> Change to return: LKR {{ lkr(form.amount_paid - total) }}
          </div>

          <!-- Action bar -->
          <div class="flex items-stretch h-14">
            <button @click="clearSale"
              class="flex items-center gap-2 px-6 bg-red-600 hover:bg-red-700 text-white font-bold text-sm transition-colors shrink-0">
              <TrashIcon class="w-5 h-5" /> Clear
            </button>
            <button @click="submit(true)" :disabled="saving || !form.items.length"
              class="flex-1 flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-600 disabled:opacity-40 text-white font-bold text-sm transition-colors">
              <DocumentTextIcon class="w-5 h-5" />
              {{ saving ? 'Saving…' : 'Save Draft' }}
              <span class="text-xs opacity-70 font-normal">F11</span>
            </button>
            <button @click="submit(false)" :disabled="saving || !form.items.length"
              class="flex-[2] flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 disabled:opacity-40 text-white font-bold text-sm transition-colors">
              <CheckCircleIcon v-if="!saving" class="w-5 h-5" />
              <ArrowPathIcon v-else class="w-5 h-5 animate-spin" />
              {{ saving ? 'Processing…' : 'Complete & Print' }}
              <span class="text-xs opacity-70 font-normal">F10 / F12</span>
            </button>
          </div>
          <p v-if="error" class="px-4 py-1 text-xs text-red-600 bg-red-50 text-center">{{ error }}</p>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import SearchableSelect from '@/components/SearchableSelect.vue'
import {
  PlusIcon, TrashIcon, BoltIcon,
  ShoppingCartIcon, UserIcon, UserPlusIcon,
  CheckCircleIcon, ArrowPathIcon, MagnifyingGlassIcon,
  ExclamationTriangleIcon, DocumentTextIcon, QrCodeIcon,
  BanknotesIcon, CreditCardIcon, BuildingLibraryIcon,
} from '@heroicons/vue/24/outline'

const router        = useRouter()
const customers     = ref([])
const customerOptions = computed(() =>
  customers.value.map(c => ({ id: c.id, name: c.name, sub: c.phone || '' }))
)
const taxes         = ref([])
const saving        = ref(false)
const error         = ref('')
const selectedTaxId    = ref('')
const showNewCustomer    = ref(false)
const showCustomerSearch = ref(false)
const showQuickSale      = ref(false)
const cartRestored       = ref(false)
const customerSearchQuery = ref('')
const customerSearchRef   = ref(null)
const savingCustomer   = ref(false)
const newCustomerError = ref('')
const newCustomer      = reactive({ name: '', phone: '', vehicle_number: '' })

const selectedCustomerName = computed(() => {
  if (!form.customer_id) return ''
  const c = customers.value.find(c => c.id == form.customer_id)
  return c?.name || ''
})

const filteredCustomers = computed(() => {
  const q = customerSearchQuery.value.trim().toLowerCase()
  if (!q) return customers.value
  return customers.value.filter(c =>
    c.name.toLowerCase().includes(q) || (c.phone && c.phone.includes(q))
  )
})

watch(showCustomerSearch, (val) => {
  if (val) {
    customerSearchQuery.value = ''
    nextTick(() => customerSearchRef.value?.focus())
  }
})

// Barcode scanner input
const barcodeInput = ref('')
const barcodeRef   = ref(null)

async function onBarcodeEnter() {
  const val = barcodeInput.value.trim()
  if (!val) return
  try {
    const { data } = await axios.get('/api/products', { params: { search: val, per_page: 5 } })
    const p = (data.data ?? data).find(x => x.barcode === val || x.sku === val) ?? (data.data ?? data)[0]
    if (p) { pickNewItemProduct(p); addNewItem() }
    else addItemError.value = `No part found for barcode: ${val}`
  } catch { addItemError.value = 'Barcode lookup failed.' }
  barcodeInput.value = ''
}

const showCustomItemModal = ref(false)
const customItemNameRef   = ref(null)
const customItemError     = ref('')
const customItem = reactive({ type: 'other', description: '', unit_price: 0, our_price: 0, quantity: 1, discount: 0 })

function openCustomItem() {
  customItem.type        = 'other'
  customItem.description = ''
  customItem.unit_price  = 0
  customItem.our_price   = 0
  customItem.quantity    = 1
  customItem.discount    = 0
  customItemError.value  = ''
  showCustomItemModal.value = true
  nextTick(() => customItemNameRef.value?.focus())
}

function submitCustomItem() {
  customItemError.value = ''
  if (!customItem.description.trim()) { customItemError.value = 'Item name is required.'; return }
  if (!customItem.unit_price) { customItemError.value = 'Unit price is required.'; return }
  const effectivePrice = customItem.our_price || customItem.unit_price
  const lineTotal = (effectivePrice * customItem.quantity) - (customItem.discount || 0)
  form.items.push({
    type:        customItem.type,
    description: customItem.description.trim(),
    product_id:  null,
    product_ref: null,
    quantity:    customItem.quantity,
    unit_price:  customItem.unit_price,
    our_price:   customItem.our_price || 0,
    discount:    customItem.discount  || 0,
    _lineTotal:  lineTotal,
  })
  recalc()
  showCustomItemModal.value = false
}

function clearSale() {
  form.items = []
  form.customer_id = ''; form.discount = 0; form.tax = 0; form.tax_rate = 0
  form.payment_method = 'cash'; form.payment_status = 'paid'; form.amount_paid = 0
  amountPaidDisplay.value = '0'
  showCustomerSearch.value = false
  clearCart()
  recalc()
}

// ADD ITEM bar state
const newItemSearch        = ref('')
const showNewItemDd        = ref(false)
const newItemResults       = ref([])
const newItemLoading       = ref(false)
const selectedProduct      = ref(null)
const newItemSearchContainer = ref(null)
const newItemDdPos         = ref({ top: 0, left: 0, width: 0 })
const newItemDescRef       = ref(null)
const newItemQtyRef        = ref(null)
const newItemPriceRef      = ref(null)
const newItemDiscRef       = ref(null)
const newItemDdRef         = ref(null)
const newItemDdIndex       = ref(-1)
const addItemError         = ref('')
const newItem = reactive({ type: 'part', description: '', product_id: '', quantity: 1, unit_price: 0, our_price: 0, discount: 0 })
let newItemTimer = null

function updateNewItemDdPos() {
  const el = newItemSearchContainer.value
  if (!el) return
  const rect = el.getBoundingClientRect()
  newItemDdPos.value = { top: rect.bottom + 4, left: rect.left, width: rect.width }
}

function onNewItemFocus() {
  if (newItemSearch.value.trim()) {
    updateNewItemDdPos()
    showNewItemDd.value = true
  }
}

function onNewItemArrow(dir) {
  if (!showNewItemDd.value || !newItemResults.value.length) return
  newItemDdIndex.value = Math.max(0, Math.min(newItemResults.value.length - 1, newItemDdIndex.value + dir))
  // scroll highlighted row into view
  nextTick(() => {
    const rows = newItemDdRef.value?.querySelectorAll('button')
    rows?.[newItemDdIndex.value]?.scrollIntoView({ block: 'nearest' })
  })
}

function onNewItemEnter() {
  if (showNewItemDd.value && newItemDdIndex.value >= 0 && newItemResults.value[newItemDdIndex.value]) {
    pickNewItemProduct(newItemResults.value[newItemDdIndex.value])
  } else if (!showNewItemDd.value) {
    newItemQtyRef.value?.focus()
  }
}

function onNewItemInput() {
  newItem.product_id  = ''
  newItem.description = newItemSearch.value
  selectedProduct.value = null
  clearTimeout(newItemTimer)
  const q = newItemSearch.value.trim()
  if (!q) { showNewItemDd.value = false; newItemResults.value = []; return }
  updateNewItemDdPos()
  showNewItemDd.value  = true
  newItemLoading.value = true
  newItemTimer = setTimeout(async () => {
    try {
      const { data } = await axios.get('/api/products', { params: { search: q, per_page: 20 } })
      newItemResults.value = data.data ?? data
      newItemDdIndex.value = -1
    } finally {
      newItemLoading.value = false
    }
  }, 300)
}

function onNewItemTypeChange() {
  newItem.product_id  = ''
  newItem.description = ''
  newItemSearch.value = ''
  showNewItemDd.value = false
  newItemResults.value = []
  selectedProduct.value = null
  newItem.unit_price  = 0
  newItem.discount    = 0
  newItem.quantity    = 1
}

function pickNewItemProduct(p) {
  selectedProduct.value = p
  newItem.product_id  = p.id
  newItem.description = p.name
  newItem.unit_price  = p.selling_price
  newItem.our_price   = p.our_price || 0
  newItem.quantity    = 1
  newItem.discount    = 0
  newItemSearch.value  = ''
  showNewItemDd.value  = false
  newItemResults.value = []
  addNewItem()
  nextTick(() => newItemDescRef.value?.focus())
}

function addNewItem() {
  addItemError.value = ''
  if (newItem.type === 'part' && !newItem.product_id) {
    addItemError.value = 'Please select a part from the dropdown.'
    return
  }
  if (newItem.type !== 'part' && !newItem.description.trim()) {
    addItemError.value = 'Please enter a description.'
    return
  }
  if (!newItem.unit_price) {
    addItemError.value = 'Unit price is required.'
    return
  }
  const effectivePrice = newItem.our_price || newItem.unit_price
  const lineTotal = (effectivePrice * newItem.quantity) - (newItem.discount || 0)
  const p = newItem.type === 'part' ? selectedProduct.value : null
  form.items.push({
    type:        newItem.type,
    description: newItem.description,
    product_id:  newItem.product_id || null,
    product_ref: p ?? null,
    quantity:    newItem.quantity,
    unit_price:  newItem.unit_price,
    our_price:   newItem.our_price || 0,
    discount:    newItem.discount || 0,
    _lineTotal:  lineTotal,
  })
  recalc()
  // Reset bar
  newItem.product_id  = ''
  newItem.description = ''
  newItem.unit_price  = 0
  newItem.discount    = 0
  newItem.quantity    = 1
  newItemSearch.value   = ''
  newItemResults.value  = []
  selectedProduct.value = null
  showNewItemDd.value   = false
  newItemDdIndex.value  = -1
  nextTick(() => newItemDescRef.value?.focus())
}

const form = reactive({
  customer_id: '', payment_method: 'cash', payment_status: 'paid',
  discount: 0, tax: 0, tax_rate: 0, amount_paid: 0, notes: '',
  items: [],
})


function removeItem(i) { form.items.splice(i, 1); recalc() }

function changeQty(i, delta) {
  const item = form.items[i]
  const next = item.quantity + delta
  if (next < 1) return
  item.quantity = next
  item._lineTotal = ((item.our_price || item.unit_price) * item.quantity) - (item.discount || 0)
  recalc()
}

function updateItemDiscount(i) {
  const item = form.items[i]
  item.discount = Math.max(0, item.discount || 0)
  item._lineTotal = ((item.our_price || item.unit_price) * item.quantity) - item.discount
  recalc()
}

function updateItemOurPrice(i) {
  const item = form.items[i]
  item.our_price = Math.max(0, item.our_price || 0)
  item._lineTotal = ((item.our_price || item.unit_price) * item.quantity) - (item.discount || 0)
  recalc()
}

const selectedCustomer = computed(() =>
  customers.value.find(c => c.id == form.customer_id) ?? null
)

async function saveNewCustomer() {
  if (!newCustomer.name.trim()) return
  savingCustomer.value = true; newCustomerError.value = ''
  try {
    const { data } = await axios.post('/api/customers', {
      name:           newCustomer.name.trim(),
      phone:          newCustomer.phone.trim() || null,
      vehicle_number: newCustomer.vehicle_number.trim() || null,
    })
    customers.value.unshift(data)
    form.customer_id = data.id
    showNewCustomer.value = false
    newCustomer.name = ''; newCustomer.phone = ''; newCustomer.vehicle_number = ''
  } catch (e) {
    newCustomerError.value = e.response?.data?.message
      ?? Object.values(e.response?.data?.errors ?? {}).flat().join(', ')
      ?? 'Could not save customer'
  } finally { savingCustomer.value = false }
}

function lkr(val) {
  return Number(val || 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const subtotal = computed(() => form.items.reduce((s, i) => s + (i._lineTotal || 0), 0))
const total    = computed(() => Math.max(0, subtotal.value - (form.discount || 0) + (form.tax || 0)))

// Amount paid display — formatted with thousand separators
const amountPaidDisplay = ref('0')

function formatAmountPaid(val) {
  const n = Number(val || 0)
  return n === 0 ? '0' : n.toLocaleString('en-LK', { maximumFractionDigits: 2 })
}

function onAmountPaidInput(e) {
  const raw = e.target.value.replace(/,/g, '').replace(/[^\d.]/g, '')
  const num = parseFloat(raw) || 0
  form.amount_paid = num
  // reformat with commas
  const parts = raw.split('.')
  const intPart = parseInt(parts[0] || '0', 10).toLocaleString('en-LK')
  amountPaidDisplay.value = parts.length > 1 ? `${intPart}.${parts[1]}` : intPart
}

function onAmountPaidFocus(e) {
  // show plain number for easy editing
  e.target.value = form.amount_paid || ''
  amountPaidDisplay.value = form.amount_paid ? String(form.amount_paid) : ''
  e.target.select()
}

function onAmountPaidBlur() {
  amountPaidDisplay.value = formatAmountPaid(form.amount_paid)
}

function recalc() {
  if (form.tax_rate > 0) {
    form.tax = Math.round(subtotal.value * (form.tax_rate / 100) * 100) / 100
  }
  if (form.payment_status === 'paid') {
    form.amount_paid = total.value
    amountPaidDisplay.value = formatAmountPaid(total.value)
  }
}

function onPaymentStatusChange() {
  if (form.payment_status === 'paid') { form.amount_paid = total.value; amountPaidDisplay.value = formatAmountPaid(total.value) }
  if (form.payment_status === 'pending') { form.amount_paid = 0; amountPaidDisplay.value = '0' }
}

function applyTax() {
  const t = taxes.value.find(x => x.id == selectedTaxId.value)
  if (t) { form.tax_rate = t.rate; recalc() }
  else   { form.tax_rate = 0; form.tax = 0 }
}

async function submit(asDraft = false) {
  saving.value = true; error.value = ''
  try {
    const { data } = await axios.post('/api/sales', {
      customer_id:    form.customer_id || null,
      payment_method: form.payment_method,
      payment_status: form.payment_status,
      sale_type:      'instant',
      discount:       form.discount,
      tax:            form.tax,
      tax_rate:       form.tax_rate,
      amount_paid:    form.amount_paid,
      notes:          form.notes,
      total:          total.value,
      subtotal:       subtotal.value,
      is_draft:       asDraft,
      items: form.items.map(i => ({
        product_id:  i.product_id  || null,
        type:        i.type,
        description: i.description,
        quantity:    i.quantity,
        unit_price:  i.unit_price,
        our_price:   i.our_price   || null,
        discount:    i.discount,
      })),
    })
    clearCart()
    router.push(`/sales/${data.id}`)
  } catch (e) {
    error.value = e.response?.data?.message
      ?? Object.values(e.response?.data?.errors ?? {}).flat().join(', ')
      ?? 'An error occurred. Please try again.'
  } finally { saving.value = false }
}

function onKeyShortcut(e) {
  if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') return
  if (e.key === 'F1')        { e.preventDefault(); newItemDescRef.value?.focus() }
  if (e.key === 'F2')        { e.preventDefault(); form.payment_method = 'cash';   onPaymentStatusChange() }
  if (e.key === 'F3')        { e.preventDefault(); form.payment_method = 'card';   onPaymentStatusChange() }
  if (e.key === 'F4')        { e.preventDefault(); form.payment_method = 'cheque'; onPaymentStatusChange() }
  if (e.key === 'Backspace') { e.preventDefault(); if (form.items.length) removeItem(form.items.length - 1) }
  if (e.key === 'F10')       { e.preventDefault(); if (!saving.value && form.items.length) submit(false) }
  if (e.key === 'F11')       { e.preventDefault(); if (!saving.value && form.items.length) submit(true)  }
  if (e.key === 'F12')       { e.preventDefault(); if (!saving.value && form.items.length) submit(false) }
}

const CART_KEY = 'siril_pos_cart'

function saveCart() {
  try {
    localStorage.setItem(CART_KEY, JSON.stringify({
      items:          form.items,
      customer_id:    form.customer_id,
      payment_method: form.payment_method,
      payment_status: form.payment_status,
      discount:       form.discount,
      amount_paid:    form.amount_paid,
    }))
  } catch {}
}

function clearCart() {
  try { localStorage.removeItem(CART_KEY) } catch {}
}

function restoreCart() {
  try {
    const raw = localStorage.getItem(CART_KEY)
    if (!raw) return false
    const saved = JSON.parse(raw)
    if (!saved?.items?.length) return false
    form.items          = saved.items
    form.customer_id    = saved.customer_id    || ''
    form.payment_method = saved.payment_method || 'cash'
    form.payment_status = saved.payment_status || 'paid'
    form.discount       = saved.discount       || 0
    form.amount_paid    = saved.amount_paid    || 0
    amountPaidDisplay.value = formatAmountPaid(form.amount_paid)
    recalc()
    return true
  } catch { return false }
}

watch(() => form.items, saveCart, { deep: true })
watch(() => [form.customer_id, form.payment_method, form.payment_status, form.discount, form.amount_paid], saveCart)

onMounted(async () => {
  const [c, t] = await Promise.all([
    axios.get('/api/customers/all'),
    axios.get('/api/tax-settings'),
  ])
  customers.value = c.data
  taxes.value     = t.data.filter(x => x.is_active)

  const restored = restoreCart()
  if (restored) {
    cartRestored.value = true
    setTimeout(() => { cartRestored.value = false }, 4000)
  }

  window.addEventListener('keydown', onKeyShortcut)
})

onUnmounted(() => window.removeEventListener('keydown', onKeyShortcut))
</script>
