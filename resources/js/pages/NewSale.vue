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
                <p class="text-sm font-semibold truncate">{{ p.name }}</p>
                <p class="text-[11px] text-gray-400">{{ p.part_number || p.sku }} · Stock: {{ p.stock_quantity }}</p>
              </div>
              <span class="font-bold text-blue-700 text-sm shrink-0">LKR {{ Number(p.selling_price).toLocaleString() }}</span>
            </button>
            <div v-if="!newItemLoading && !newItemResults.length" class="px-3 py-3 text-sm text-gray-400 text-center">No parts found</div>
          </div>
        </Teleport>
      </div>
      <!-- Browse by supplier -->
      <button @click="openBrowse"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 shrink-0">
        <BuildingStorefrontIcon class="w-4 h-4" /> Browse
      </button>
      <!-- Custom item -->
      <button @click="openCustomItem()"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 shrink-0">
        <PlusIcon class="w-4 h-4" /> Custom
      </button>
      <!-- Quick Sale -->
      <button @click="showQuickSale = true"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shrink-0 transition-colors">
        <BoltIcon class="w-4 h-4" /> Quick Sale
      </button>
    </div>

    <!-- ── Draft edit banner ── -->
    <div v-if="editId" class="flex items-center gap-3 px-4 py-2 bg-yellow-50 border-b border-yellow-200 shrink-0">
      <router-link to="/sales" class="inline-flex items-center gap-1 text-xs text-gray-500 hover:text-gray-800">
        <ChevronLeftIcon class="w-3.5 h-3.5" /> Back to Sales
      </router-link>
      <span class="text-gray-300">/</span>
      <span class="text-xs font-bold bg-yellow-400 text-yellow-900 px-2 py-0.5 rounded uppercase tracking-wide">{{ editingFinal ? 'Editing sale' : 'Draft' }}</span>
      <span class="text-sm font-semibold text-gray-700">{{ draftInvoiceNumber }}</span>
      <span class="ml-auto text-xs text-yellow-700">{{ editingFinal ? 'Saving updates stock and accounts' : 'Stock is not deducted until you finalize' }}</span>
    </div>

    <!-- ── Quick Sale modal ── -->
    <Teleport to="body">
      <div v-if="showQuickSale"
        class="fixed inset-0 z-[9999] bg-black/60 flex items-center justify-center p-4"
        @mousedown.self="showQuickSale = false">
        <div class="bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden" style="width:1380px;max-width:calc(100vw - 32px);height:calc(100vh - 40px)">

          <!-- Header -->
          <div class="flex items-center justify-between px-6 py-3.5 border-b border-gray-100 bg-indigo-700 text-white shrink-0">
            <div class="flex items-center gap-2">
              <BoltIcon class="w-5 h-5" />
              <h3 class="text-base font-bold">Quick Sale</h3>
              <span class="text-xs bg-indigo-500 px-2 py-0.5 rounded-full font-normal opacity-80">Separate from main cart</span>
            </div>
            <button @click="showQuickSale = false" class="w-7 h-7 rounded-full bg-indigo-600 hover:bg-indigo-500 flex items-center justify-center text-white text-sm">✕</button>
          </div>

          <!-- Search bar -->
          <div class="px-4 py-2.5 border-b border-gray-200 bg-gray-50 shrink-0 flex items-center gap-3">
            <div class="flex-1 relative" ref="qsSearchContainer">
              <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input v-model="qsSearch" ref="qsSearchRef"
                class="form-input pl-9 w-full text-sm py-2"
                placeholder="Search part name, SKU or barcode…"
                @input="onQsInput" @focus="onQsFocus"
                @keydown.esc="qsShowDd=false"
                @keydown.enter.prevent="onQsEnter"
                @keydown.arrow-down.prevent="qsDdIdx=Math.min(qsResults.length-1,qsDdIdx+1)"
                @keydown.arrow-up.prevent="qsDdIdx=Math.max(0,qsDdIdx-1)" />
              <Teleport to="body">
                <div v-if="qsShowDd && qsDdPos.width" ref="qsDdRef"
                  class="fixed z-[10000] max-h-60 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-xl"
                  :style="{top:qsDdPos.top+'px',left:qsDdPos.left+'px',width:qsDdPos.width+'px'}">
                  <div v-if="qsLoading" class="px-3 py-3 text-sm text-gray-400 text-center">Searching…</div>
                  <button v-for="(p,idx) in qsResults" :key="p.id" type="button"
                    class="flex w-full items-center gap-3 px-3 py-2.5 text-left border-b border-gray-100 last:border-b-0 transition-colors"
                    :class="idx===qsDdIdx?'bg-blue-100 text-blue-800':'hover:bg-blue-50 text-gray-700'"
                    @mousedown.prevent="qsPick(p)" @mousemove="qsDdIdx=idx">
                    <div class="min-w-0 flex-1">
                      <p class="text-sm font-semibold truncate">{{ p.name }}</p>
                      <p class="text-[11px] text-gray-400"><template v-if="p.part_number">{{ p.part_number }} · </template>Stock: {{ p.stock_quantity }}</p>
                    </div>
                    <span class="font-bold text-blue-700 text-sm shrink-0">LKR {{ Number(p.selling_price).toLocaleString() }}</span>
                  </button>
                  <div v-if="!qsLoading&&!qsResults.length" class="px-3 py-3 text-sm text-gray-400 text-center">No parts found</div>
                </div>
              </Teleport>
            </div>
            <button @click="openCustomItem(true)" type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white text-sm text-gray-600 hover:bg-gray-50 font-medium shrink-0">
              <PlusIcon class="w-4 h-4" /> Custom
            </button>
          </div>

          <!-- Body: items + sidebar -->
          <div class="flex flex-1 min-h-0">

            <!-- Items -->
            <div class="flex-1 flex flex-col min-w-0">
              <!-- Table header -->
              <div class="flex items-center px-5 py-2 bg-gray-100 border-b border-gray-200 text-[10px] font-bold text-gray-500 uppercase tracking-widest shrink-0">
                <span class="w-16 shrink-0">Type</span>
                <span class="flex-1">Description</span>
                <span class="w-24 shrink-0 text-center">Qty</span>
                <span class="w-28 shrink-0 text-right">Unit Price</span>
                <span class="w-24 shrink-0 text-right">Discount</span>
                <span class="w-28 shrink-0 text-right">Total</span>
                <span class="w-14 shrink-0"></span>
              </div>
              <!-- Rows -->
              <div class="flex-1 overflow-y-auto">
                <div v-for="(item,i) in qsForm.items" :key="i"
                  class="flex items-center px-5 py-3 border-b border-gray-100 hover:bg-gray-50 transition-colors">
                  <div class="w-16 shrink-0">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full capitalize"
                      :class="item.type==='part'?'bg-blue-100 text-blue-700':item.type==='labour'?'bg-green-100 text-green-700':'bg-gray-100 text-gray-600'">
                      {{ item.type }}
                    </span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="font-medium text-gray-900 text-sm truncate">{{ item.description }}</p>
                    <p v-if="item.product_ref?.sku" class="text-[10px] text-gray-400">SKU: {{ item.product_ref.sku }}</p>
                  </div>
                  <div class="w-24 shrink-0 flex items-center gap-1">
                    <button @click="qsChangeQty(i,-1)" class="w-6 h-6 flex items-center justify-center rounded bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold text-sm shrink-0">−</button>
                    <span class="flex-1 text-center text-sm font-semibold">{{ item.quantity }}</span>
                    <button @click="qsChangeQty(i,1)"  class="w-6 h-6 flex items-center justify-center rounded bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold text-sm shrink-0">+</button>
                  </div>
                  <span class="w-28 shrink-0 text-right text-sm text-gray-700">{{ lkr(item.unit_price) }}</span>
                  <div class="w-24 shrink-0">
                    <input v-model.number="item.discount" type="number" min="0"
                      @input="qsUpdateDiscount(i)" @focus="$event.target.select()"
                      class="w-full text-right text-sm rounded px-1.5 py-0.5 border border-transparent focus:border-gray-300 focus:outline-none bg-transparent hover:bg-gray-100 focus:bg-white"
                      :class="item.discount>0?'text-red-500 font-medium':'text-gray-400'" />
                  </div>
                  <span class="w-28 shrink-0 text-right text-sm font-bold text-blue-700">LKR {{ lkr(item._lineTotal) }}</span>
                  <div class="w-14 shrink-0 flex justify-center">
                  <button @click="qsForm.items.splice(i,1);qsRecalc()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-100 text-red-600 hover:bg-red-600 hover:text-white transition-colors">
                    <TrashIcon class="w-4 h-4" />
                  </button>
                  </div>
                </div>
                <div v-if="!qsForm.items.length" class="flex flex-col items-center justify-center py-16 text-gray-400">
                  <div class="w-16 h-16 rounded-2xl bg-gray-100 flex items-center justify-center mb-3">
                    <BoltIcon class="w-8 h-8 text-gray-300" />
                  </div>
                  <p class="font-medium text-gray-500 mb-1">No items yet</p>
                  <p class="text-sm">Search for a part above to add it</p>
                </div>
              </div>
              <!-- Subtotal bar -->
              <div class="shrink-0 flex items-center justify-between px-5 py-2 border-t border-gray-200 bg-gray-100">
                <span class="text-xs text-gray-500 uppercase font-semibold tracking-wider">{{ qsForm.items.length }} item{{ qsForm.items.length!==1?'s':'' }}</span>
                <div class="flex items-center gap-2">
                  <span class="text-xs text-gray-400 uppercase font-semibold">Subtotal</span>
                  <span class="text-base font-bold text-gray-800">LKR {{ lkr(qsSubtotal) }}</span>
                </div>
              </div>
            </div>

            <!-- Right sidebar -->
            <div class="w-96 shrink-0 border-l border-gray-200 flex flex-col bg-gray-50">

              <!-- Customer -->
              <div class="px-4 py-3 border-b border-gray-200">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Customer</p>
                <button @click="qsShowCustomer=true" type="button"
                  class="w-full flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-white hover:border-blue-400 transition-colors text-left">
                  <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-sm font-bold"
                    :class="qsForm.customer_id?'bg-blue-600 text-white':'bg-gray-100 text-gray-400'">
                    {{ qsForm.customer_id ? (customers.find(c=>c.id==qsForm.customer_id)?.name||'?').charAt(0).toUpperCase() : '?' }}
                  </div>
                  <span class="flex-1 text-sm font-medium text-gray-700 truncate">
                    {{ qsForm.customer_id ? customers.find(c=>c.id==qsForm.customer_id)?.name : 'Walk-in Customer' }}
                  </span>
                  <span v-if="qsForm.customer_id" @click.stop="qsForm.customer_id=''" class="text-[10px] text-red-400 hover:text-red-600 font-semibold">✕</span>
                </button>
                <!-- inline customer search -->
                <div v-if="qsShowCustomer" class="mt-2 border border-gray-200 rounded-lg bg-white overflow-hidden shadow-lg">
                  <div class="relative p-2 border-b border-gray-100">
                    <MagnifyingGlassIcon class="w-3.5 h-3.5 text-gray-400 absolute left-4 top-1/2 -translate-y-1/2" />
                    <input v-model="qsCustQ" ref="qsCustRef" class="form-input pl-8 w-full text-xs py-1.5" placeholder="Search customer…" />
                  </div>
                  <div class="max-h-40 overflow-y-auto">
                    <button @click="qsForm.customer_id='';qsShowCustomer=false" type="button"
                      class="flex w-full items-center gap-2 px-3 py-2 hover:bg-gray-50 text-xs border-b border-gray-50"
                      :class="!qsForm.customer_id?'bg-blue-50':''">
                      <UserIcon class="w-4 h-4 text-gray-400" /> Walk-in
                      <span v-if="!qsForm.customer_id" class="ml-auto text-blue-600 font-semibold text-[10px]">✓</span>
                    </button>
                    <button v-for="c in qsFilteredCustomers" :key="c.id"
                      @click="qsForm.customer_id=c.id;qsShowCustomer=false" type="button"
                      class="flex w-full items-center gap-2 px-3 py-2 hover:bg-blue-50 text-xs"
                      :class="qsForm.customer_id==c.id?'bg-blue-50':''">
                      <span class="w-5 h-5 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0">{{ c.name.charAt(0) }}</span>
                      <div class="flex-1 min-w-0 text-left">
                        <p class="font-semibold truncate">{{ c.name }}</p>
                        <p v-if="c.phone" class="text-gray-400 text-[10px]">{{ c.phone }}</p>
                      </div>
                      <span v-if="qsForm.customer_id==c.id" class="text-blue-600 font-semibold text-[10px]">✓</span>
                    </button>
                    <p v-if="!qsFilteredCustomers.length" class="text-center text-xs text-gray-400 py-3">No results</p>
                  </div>
                </div>
              </div>

              <!-- Payment method -->
              <div class="px-4 py-3 border-b border-gray-200">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Payment Method</p>
                <div class="flex gap-1.5">
                  <button v-for="m in [{v:'cash',label:'Cash',cls:'green'},{v:'card',label:'Card',cls:'blue'},{v:'cheque',label:'Cheque',cls:'orange'},{v:'credit',label:'Credit',cls:'purple'}]" :key="m.v"
                    @click="qsForm.payment_method=m.v;qsOnStatusChange()" type="button"
                    class="flex-1 py-2 rounded-lg text-xs font-bold transition-all border"
                    :class="qsForm.payment_method===m.v
                      ? m.v==='cash'   ?'bg-green-600 text-white border-green-600 shadow'
                      : m.v==='card'   ?'bg-blue-600 text-white border-blue-600 shadow'
                      : m.v==='credit' ?'bg-purple-600 text-white border-purple-600 shadow'
                                       :'bg-orange-500 text-white border-orange-500 shadow'
                      : 'bg-white text-gray-500 border-gray-200 hover:border-gray-400'">
                    {{ m.label }}
                  </button>
                </div>
              </div>

              <!-- Payment status -->
              <div class="px-4 py-3 border-b border-gray-200">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Payment Status</p>
                <div class="flex gap-1.5">
                  <button v-for="s in [{v:'paid',label:'Paid'},{v:'pending',label:'Pending'},{v:'partial',label:'Partial'}]" :key="s.v"
                    @click="qsForm.payment_status=s.v;qsOnStatusChange()" type="button"
                    class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition-colors border"
                    :class="qsForm.payment_status===s.v
                      ? s.v==='paid'   ?'bg-green-500 text-white border-green-500'
                      : s.v==='pending'?'bg-yellow-500 text-white border-yellow-500'
                                       :'bg-orange-500 text-white border-orange-500'
                      : 'bg-white text-gray-500 border-gray-200 hover:border-gray-300'">
                    {{ s.label }}
                  </button>
                </div>
              </div>

              <!-- Discount + totals -->
              <div class="px-4 py-3 border-b border-gray-200 space-y-2 flex-1">
                <div class="flex items-center justify-between">
                  <span class="text-xs text-gray-500">Discount (LKR)</span>
                  <input v-model.number="qsForm.discount" type="number" min="0"
                    class="w-24 text-right text-sm font-bold text-red-600 rounded border border-red-200 bg-white px-2 py-0.5 focus:outline-none focus:border-red-400"
                    @input="qsRecalc" @focus="$event.target.select()" />
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-xs text-gray-500">Amount Paid</span>
                  <input :value="qsAmtDisplay" type="text" inputmode="numeric"
                    @focus="e=>{e.target.value=qsForm.amount_paid||'';e.target.select()}"
                    @blur="qsAmtDisplay=lkr(qsForm.amount_paid)"
                    @input="e=>{const n=parseFloat(e.target.value.replace(/,/g,''))||0;qsForm.amount_paid=n;qsAmtDisplay=e.target.value}"
                    class="w-28 text-right text-sm font-bold border-2 border-green-400 rounded-lg px-2 py-1 text-green-700 focus:outline-none focus:border-green-600 bg-white" />
                </div>
                <div v-if="qsForm.payment_status==='paid'&&qsForm.amount_paid>qsTotal"
                  class="text-xs text-green-600 font-semibold text-right">Change: LKR {{ lkr(qsForm.amount_paid-qsTotal) }}</div>
                <div v-if="qsForm.payment_status==='partial'&&qsForm.amount_paid<qsTotal"
                  class="text-xs text-yellow-600 font-semibold text-right">Balance: LKR {{ lkr(qsTotal-qsForm.amount_paid) }}</div>
              </div>

              <!-- Grand total + action -->
              <div class="shrink-0">
                <div class="bg-gray-900 text-white px-4 py-3 text-center">
                  <p class="text-[10px] text-gray-400 uppercase font-semibold tracking-wider mb-0.5">Grand Total</p>
                  <p class="text-2xl font-black"><span class="text-sm font-normal text-gray-400 mr-1">LKR</span>{{ lkr(qsTotal) }}</p>
                </div>
                <p v-if="qsError" class="px-4 py-1.5 text-xs text-red-600 bg-red-50 text-center">{{ qsError }}</p>
                <button @click="qsSubmit" :disabled="qsSaving||!qsForm.items.length"
                  class="w-full flex items-center justify-center gap-2 py-5 bg-green-600 hover:bg-green-700 disabled:opacity-40 text-white font-bold text-lg transition-colors">
                  <ArrowPathIcon v-if="qsSaving" class="w-5 h-5 animate-spin" />
                  <CheckCircleIcon v-else class="w-5 h-5" />
                  {{ qsSaving ? 'Processing…' : 'Complete Sale' }}
                </button>
              </div>

            </div>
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

    <!-- ── Browse Supplier → Products modal ── -->
    <Teleport to="body">
      <div v-if="showBrowse"
        class="fixed inset-0 z-[9999] bg-black/60 flex items-center justify-center p-4"
        @mousedown.self="showBrowse=false">
        <div class="bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden" style="width:1000px;max-width:calc(100vw - 32px);height:85vh">

          <!-- Header -->
          <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 shrink-0">
            <button v-if="browseStep==='products'" @click="browseStep='suppliers';browseSearch=''"
              class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-500 shrink-0">
              <ChevronLeftIcon class="w-5 h-5" />
            </button>
            <BuildingStorefrontIcon class="w-5 h-5 text-gray-400 shrink-0" />
            <div class="flex-1 min-w-0">
              <h3 class="text-base font-bold text-gray-800">
                {{ browseStep==='suppliers' ? 'Browse by Supplier' : browseActiveSupplier?.name }}
              </h3>
              <p class="text-xs text-gray-400">{{ browseStep==='suppliers' ? 'Select a supplier to view their products' : 'Click a product to add it to the cart' }}</p>
            </div>
            <button @click="showBrowse=false" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 text-sm shrink-0">✕</button>
          </div>

          <!-- Search -->
          <div class="px-6 py-3 border-b border-gray-100 shrink-0">
            <div class="relative">
              <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input v-model="browseSearch" class="form-input pl-9 w-full text-sm"
                :placeholder="browseStep==='suppliers' ? 'Search suppliers…' : 'Search by name, SKU, part number…'"
                @input="browseStep==='products' && debouncedBrowseProducts()" />
            </div>
          </div>

          <!-- Supplier list -->
          <div v-if="browseStep==='suppliers'" class="flex-1 overflow-y-auto p-4">
            <div v-if="browseSuppliersLoading" class="flex items-center justify-center py-16 text-gray-400 text-sm">Loading…</div>
            <div v-else class="grid grid-cols-3 gap-3">
              <button v-for="s in filteredBrowseSuppliers" :key="s.id"
                @click="selectBrowseSupplier(s)"
                class="flex items-center gap-3 p-4 rounded-xl border border-gray-200 hover:border-blue-400 hover:bg-blue-50 transition-colors text-left group">
                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-lg shrink-0 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                  {{ s.name.charAt(0).toUpperCase() }}
                </div>
                <div class="min-w-0">
                  <p class="font-semibold text-sm text-gray-800 truncate">{{ s.name }}</p>
                  <p v-if="s.products_count != null" class="text-xs text-gray-400">{{ s.products_count }} products</p>
                </div>
              </button>
              <div v-if="!filteredBrowseSuppliers.length" class="col-span-3 text-center text-gray-400 text-sm py-12">No suppliers found</div>
            </div>
          </div>

          <!-- Products list -->
          <div v-else class="flex-1 overflow-y-auto">
            <div v-if="browseProductsLoading" class="flex items-center justify-center py-16 text-gray-400 text-sm">Loading…</div>
            <table v-else class="w-full">
              <thead class="bg-gray-50 border-b sticky top-0">
                <tr>
                  <th class="table-th w-1/2">Name</th>
                  <th class="table-th w-36">Part No.</th>
                  <th class="table-th text-right w-20">Stock</th>
                  <th class="table-th text-right w-32">Price</th>
                  <th class="table-th w-32"></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr v-for="p in browseProducts.data" :key="p.id" class="hover:bg-gray-50">
                  <td class="table-td">
                    <div class="font-medium leading-snug">{{ p.name }}</div>
                    <div v-if="p.sku" class="text-[11px] font-mono text-gray-400 mt-0.5 truncate max-w-xs">{{ p.sku }}</div>
                  </td>
                  <td class="table-td max-w-[144px]">
                    <span :title="p.part_number" class="block truncate text-sm text-gray-500 font-mono">{{ p.part_number || '—' }}</span>
                  </td>
                  <td class="table-td text-right">
                    <span :class="p.stock_quantity <= 0 ? 'text-red-600 font-medium' : 'text-gray-800'">{{ p.stock_quantity }}</span>
                  </td>
                  <td class="table-td text-right font-semibold text-blue-700">
                    LKR {{ Number(p.selling_price).toLocaleString() }}
                  </td>
                  <td class="table-td">
                    <button @click="browseAddToCart(p)"
                      :class="browseAddedIds.has(p.id)
                        ? 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap bg-green-100 text-green-700'
                        : 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap bg-blue-600 text-white hover:bg-blue-700 transition-colors'">
                      <CheckIcon v-if="browseAddedIds.has(p.id)" class="w-3.5 h-3.5" />
                      <PlusIcon v-else class="w-3.5 h-3.5" />
                      {{ browseAddedIds.has(p.id) ? 'Added' : 'Add to Cart' }}
                    </button>
                  </td>
                </tr>
                <tr v-if="!browseProducts.data?.length">
                  <td colspan="5" class="table-td text-center text-gray-400 py-10">No products found</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Products pagination -->
          <div v-if="browseStep==='products' && browseProducts.last_page > 1"
            class="flex items-center justify-between px-6 py-3 border-t border-gray-100 shrink-0 text-sm text-gray-600">
            <span class="text-xs text-gray-400">Page {{ browseProducts.current_page }} of {{ browseProducts.last_page }} — {{ browseProducts.total }} products</span>
            <div class="flex gap-1">
              <button v-for="pg in browsePageRange" :key="pg"
                @click="pg!=='…'&&(browsePage=pg,fetchBrowseProducts())"
                :disabled="pg==='…'"
                :class="['px-3 py-1 rounded-md border text-xs font-medium transition',
                  pg===browseProducts.current_page?'bg-blue-600 text-white border-blue-600':
                  pg==='…'?'cursor-default border-transparent text-gray-400':
                  'bg-white hover:bg-gray-50 border-gray-200']">{{ pg }}</button>
            </div>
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
        <div ref="cartListRef" class="flex-1 overflow-y-auto">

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
            data-cart-row
            class="flex items-center scroll-mt-10 px-5 py-1.5 border-b border-gray-100 transition-colors duration-1000"
            :class="flashRows.has(item) ? 'bg-green-100' : 'hover:bg-gray-50'">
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
              <div v-if="item.product_ref" class="flex items-center gap-2 text-[10px] text-gray-400">
                <span v-if="item.product_ref.sku">SKU: {{ item.product_ref.sku }}</span>
                <button type="button" @click="toggleCost(item)"
                  :title="shownCosts.has(item) ? 'Hide cost price' : 'Show cost price'"
                  class="p-0.5 rounded text-gray-400 hover:bg-gray-200 hover:text-gray-700 transition-colors">
                  <EyeSlashIcon v-if="shownCosts.has(item)" class="w-3.5 h-3.5" />
                  <EyeIcon v-else class="w-3.5 h-3.5" />
                </button>
                <span v-if="shownCosts.has(item)" class="text-xs font-semibold text-amber-600">Cost: LKR {{ lkr(item.product_ref.purchase_price) }}</span>
              </div>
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
              class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-100 text-red-600 hover:bg-red-600 hover:text-white transition-colors shrink-0">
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


        <!-- ── Error banner ── -->
        <div v-if="error" class="shrink-0 px-5 py-2 bg-red-50 border-t border-red-200 text-red-600 text-xs font-medium text-center">
          {{ error }}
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
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow relative"
                :class="form.payment_method === 'cash' ? 'bg-green-600 ring-2 ring-white ring-offset-2 ring-offset-green-600 scale-110' : 'bg-green-500 hover:bg-green-600 opacity-60 hover:opacity-100'">
                <BanknotesIcon class="w-5 h-5 mb-0.5" />
                Cash
                <span class="text-[9px] font-normal opacity-75">F2</span>
              </button>
              <button @click="form.payment_method = 'card'; onPaymentStatusChange()"
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow relative"
                :class="form.payment_method === 'card' ? 'bg-blue-700 ring-2 ring-white ring-offset-2 ring-offset-blue-700 scale-110' : 'bg-blue-600 hover:bg-blue-700 opacity-60 hover:opacity-100'">
                <CreditCardIcon class="w-5 h-5 mb-0.5" />
                Card
                <span class="text-[9px] font-normal opacity-75">F3</span>
              </button>
              <button @click="form.payment_method = 'cheque'; onPaymentStatusChange()"
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow relative"
                :class="form.payment_method === 'cheque' ? 'bg-orange-600 ring-2 ring-white ring-offset-2 ring-offset-orange-600 scale-110' : 'bg-orange-500 hover:bg-orange-600 opacity-60 hover:opacity-100'">
                <DocumentTextIcon class="w-5 h-5 mb-0.5" />
                Cheque
                <span class="text-[9px] font-normal opacity-75">F4</span>
              </button>
              <button @click="form.payment_method = 'credit'; onPaymentStatusChange()"
                class="flex flex-col items-center justify-center w-16 py-2 rounded-lg text-white font-bold text-xs transition-all shadow relative"
                :class="form.payment_method === 'credit' ? 'bg-purple-700 ring-2 ring-white ring-offset-2 ring-offset-purple-700 scale-110' : 'bg-purple-600 hover:bg-purple-700 opacity-60 hover:opacity-100'">
                <ClockIcon class="w-5 h-5 mb-0.5" />
                Credit
                <span class="text-[9px] font-normal opacity-75">F5</span>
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
            <button v-if="!editingFinal" @click="submit(true)" :disabled="saving || !form.items.length"
              class="flex-1 flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-600 disabled:opacity-40 text-white font-bold text-sm transition-colors">
              <DocumentTextIcon class="w-5 h-5" />
              {{ saving ? 'Saving…' : 'Save Draft' }}
              <span class="text-xs opacity-70 font-normal">F11</span>
            </button>
            <button @click="submit(false)" :disabled="saving || !form.items.length"
              class="flex-[2] flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 disabled:opacity-40 text-white font-bold text-sm transition-colors">
              <CheckCircleIcon v-if="!saving" class="w-5 h-5" />
              <ArrowPathIcon v-else class="w-5 h-5 animate-spin" />
              {{ saving ? 'Processing…' : editingFinal ? 'Update Sale' : 'Complete & Print' }}
              <span class="text-xs opacity-70 font-normal">F10 / F12</span>
            </button>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
defineOptions({ name: 'NewSale' })
import { ref, reactive, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import SearchableSelect from '@/components/SearchableSelect.vue'
import {
  PlusIcon, TrashIcon, BoltIcon,
  ShoppingCartIcon, UserIcon, UserPlusIcon,
  CheckCircleIcon, ArrowPathIcon, MagnifyingGlassIcon,
  ExclamationTriangleIcon, DocumentTextIcon, QrCodeIcon,
  BanknotesIcon, CreditCardIcon, BuildingLibraryIcon, ClockIcon,
  BuildingStorefrontIcon, ChevronLeftIcon, CheckIcon,
  EyeIcon, EyeSlashIcon,
} from '@heroicons/vue/24/outline'

const router        = useRouter()
const route         = useRoute()
const editId        = computed(() => route.params?.id ?? null)
const draftInvoiceNumber = ref('')
const editingFinal       = ref(false)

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

// ── Quick Sale state ────────────────────────────────────────────────────────
const qsForm = reactive({
  customer_id: '', payment_method: 'cash', payment_status: 'paid',
  discount: 0, amount_paid: 0, items: [],
})
const qsSaving      = ref(false)
const qsError       = ref('')
const qsSearch      = ref('')
const qsResults     = ref([])
const qsLoading     = ref(false)
const qsShowDd      = ref(false)
const qsDdIdx       = ref(-1)
const qsDdPos       = ref({ top: 0, left: 0, width: 0 })
const qsSearchRef   = ref(null)
const qsSearchContainer = ref(null)
const qsDdRef       = ref(null)
const qsAmtDisplay  = ref('0')
const qsShowCustomer = ref(false)
const qsCustQ       = ref('')
const qsCustRef     = ref(null)
let qsTimer = null

const qsSubtotal = computed(() => qsForm.items.reduce((s, i) => s + (i._lineTotal || 0), 0))
const qsTotal    = computed(() => Math.max(0, qsSubtotal.value - (qsForm.discount || 0)))

const qsFilteredCustomers = computed(() => {
  const q = qsCustQ.value.trim().toLowerCase()
  if (!q) return customers.value
  return customers.value.filter(c => c.name.toLowerCase().includes(q) || (c.phone && c.phone.includes(q)))
})

watch(qsShowCustomer, v => { if (v) { qsCustQ.value = ''; nextTick(() => qsCustRef.value?.focus()) } })

function qsRecalc() {
  if (qsForm.payment_status === 'paid') {
    qsForm.amount_paid = qsTotal.value
    qsAmtDisplay.value = lkr(qsTotal.value)
  }
}

function qsOnStatusChange() {
  if (qsForm.payment_status === 'paid')    { qsForm.amount_paid = qsTotal.value; qsAmtDisplay.value = lkr(qsTotal.value) }
  if (qsForm.payment_status === 'pending') { qsForm.amount_paid = 0; qsAmtDisplay.value = '0' }
}

function qsUpdateDdPos() {
  const el = qsSearchContainer.value
  if (!el) return
  const r = el.getBoundingClientRect()
  qsDdPos.value = { top: r.bottom + 4, left: r.left, width: r.width }
}

function onQsFocus() { if (qsSearch.value.trim()) { qsUpdateDdPos(); qsShowDd.value = true } }

function onQsInput() {
  clearTimeout(qsTimer)
  const q = qsSearch.value.trim()
  if (!q) { qsShowDd.value = false; qsResults.value = []; return }
  qsUpdateDdPos(); qsShowDd.value = true; qsLoading.value = true
  qsTimer = setTimeout(async () => {
    try {
      const { data } = await axios.get('/api/products', { params: { search: q, per_page: 20 } })
      qsResults.value = data.data ?? data; qsDdIdx.value = -1
    } finally { qsLoading.value = false }
  }, 300)
}

function onQsEnter() {
  if (qsShowDd.value && qsDdIdx.value >= 0 && qsResults.value[qsDdIdx.value]) {
    qsPick(qsResults.value[qsDdIdx.value])
  }
}

function qsPick(p) {
  const price = Number(p.selling_price) || 0
  const ourPrice = Number(p.our_price) || 0
  const lineTotal = ourPrice || price
  const existing = qsForm.items.find(i => i.product_id === p.id)
  if (existing) {
    existing.quantity++
    existing._lineTotal = ((existing.our_price || existing.unit_price) * existing.quantity) - (existing.discount || 0)
  } else {
    qsForm.items.push({
      type: 'part', description: p.name, product_id: p.id, product_ref: p,
      quantity: 1, unit_price: price, our_price: ourPrice, discount: 0, _lineTotal: lineTotal,
    })
  }
  qsSearch.value = ''; qsShowDd.value = false; qsResults.value = []
  qsRecalc()
  nextTick(() => qsSearchRef.value?.focus())
}

function qsChangeQty(i, delta) {
  const item = qsForm.items[i]
  const next = item.quantity + delta
  if (next < 1) return
  item.quantity = next
  item._lineTotal = ((item.our_price || item.unit_price) * item.quantity) - (item.discount || 0)
  qsRecalc()
}

function qsUpdateDiscount(i) {
  const item = qsForm.items[i]
  item.discount = Math.max(0, item.discount || 0)
  item._lineTotal = ((item.our_price || item.unit_price) * item.quantity) - item.discount
  qsRecalc()
}

async function qsSubmit() {
  qsSaving.value = true; qsError.value = ''
  try {
    const { data } = await axios.post('/api/sales', {
      customer_id:    qsForm.customer_id || null,
      payment_method: qsForm.payment_method,
      payment_status: qsForm.payment_status,
      sale_type:      'instant',
      discount:       qsForm.discount,
      tax: 0, tax_rate: 0,
      amount_paid:    qsForm.amount_paid,
      total:          qsTotal.value,
      subtotal:       qsSubtotal.value,
      is_draft:       false,
      items: qsForm.items.map(i => ({
        product_id: i.product_id || null, type: i.type, description: i.description,
        quantity: i.quantity, unit_price: i.unit_price, our_price: i.our_price || null, discount: i.discount,
      })),
    })
    // Reset quick sale
    qsForm.items = []; qsForm.customer_id = ''; qsForm.discount = 0
    qsForm.payment_method = 'cash'; qsForm.payment_status = 'paid'; qsForm.amount_paid = 0
    qsAmtDisplay.value = '0'
    showQuickSale.value = false
    // Print the receipt. The desktop app blocks pop-up windows (and a pop-up blocked by the browser returns null),
    // so open the receipt page in this window instead. The main cart is saved locally and is restored on return.
    const receiptUrl = `/sales/${data.id}?print=1`
    const popup = window.electronAPI ? null : window.open(receiptUrl, '_blank')
    if (!popup) router.push(receiptUrl)
  } catch (e) {
    qsError.value = e.response?.data?.message
      ?? Object.values(e.response?.data?.errors ?? {}).flat().join(', ')
      ?? 'An error occurred.'
  } finally { qsSaving.value = false }
}
// ── End Quick Sale ───────────────────────────────────────────────────────────

// ── Browse Supplier → Products ───────────────────────────────────────────────
const showBrowse            = ref(false)
const browseStep            = ref('suppliers')   // 'suppliers' | 'products'
const browseSuppliers       = ref([])
const browseSuppliersLoading = ref(false)
const browseActiveSupplier  = ref(null)
const browseProducts        = ref({ data: [], last_page: 1, current_page: 1, total: 0 })
const browseProductsLoading = ref(false)
const browseSearch          = ref('')
const browsePage            = ref(1)
const browseAddedIds        = ref(new Set())
let browseProductsTimer     = null

const filteredBrowseSuppliers = computed(() => {
  const q = browseSearch.value.trim().toLowerCase()
  if (!q) return browseSuppliers.value
  return browseSuppliers.value.filter(s => s.name.toLowerCase().includes(q))
})

const browsePageRange = computed(() => {
  const last = browseProducts.value.last_page
  const cur  = browseProducts.value.current_page
  if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1)
  const pages = new Set([1, last, cur, cur - 1, cur + 1].filter(n => n >= 1 && n <= last))
  const sorted = [...pages].sort((a, b) => a - b)
  const result = []
  let prev = 0
  for (const n of sorted) { if (n - prev > 1) result.push('…'); result.push(n); prev = n }
  return result
})

async function openBrowse() {
  showBrowse.value   = true
  browseStep.value   = 'suppliers'
  browseSearch.value = ''
  if (browseSuppliers.value.length) return
  browseSuppliersLoading.value = true
  try {
    const { data } = await axios.get('/api/suppliers', { params: { per_page: 100 } })
    browseSuppliers.value = data.data ?? data
  } finally { browseSuppliersLoading.value = false }
}

async function selectBrowseSupplier(s) {
  browseActiveSupplier.value = s
  browseStep.value  = 'products'
  browseSearch.value = ''
  browsePage.value  = 1
  browseAddedIds.value = new Set()
  await fetchBrowseProducts()
}

async function fetchBrowseProducts() {
  browseProductsLoading.value = true
  try {
    const { data } = await axios.get(`/api/suppliers/${browseActiveSupplier.value.id}/products`, {
      params: { page: browsePage.value, search: browseSearch.value, per_page: 15 },
    })
    browseProducts.value = data
  } finally { browseProductsLoading.value = false }
}

function debouncedBrowseProducts() {
  clearTimeout(browseProductsTimer)
  browseProductsTimer = setTimeout(() => { browsePage.value = 1; fetchBrowseProducts() }, 350)
}

function browseAddToCart(p) {
  const price    = Number(p.selling_price) || 0
  const ourPrice = Number(p.our_price) || 0
  const existing = form.items.find(i => i.product_id === p.id)
  if (existing) {
    existing.quantity++
    existing._lineTotal = ((existing.our_price || existing.unit_price) * existing.quantity) - (existing.discount || 0)
    flashRow(existing)
  } else {
    form.items.push({
      type: 'part', description: p.name, product_id: p.id, product_ref: p,
      quantity: 1, unit_price: price, our_price: ourPrice, discount: 0,
      _lineTotal: ourPrice || price,
    })
    flashRow(form.items[form.items.length - 1])
  }
  recalc()
  browseAddedIds.value = new Set([...browseAddedIds.value, p.id])
  setTimeout(() => {
    browseAddedIds.value = new Set([...browseAddedIds.value].filter(id => id !== p.id))
  }, 2000)
}
// ── End Browse ───────────────────────────────────────────────────────────────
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

const customItemForQs = ref(false)   // which cart the popup adds to: Quick Sale or main

function openCustomItem(forQuickSale = false) {
  customItemForQs.value  = forQuickSale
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
  const cart = customItemForQs.value ? qsForm : form
  cart.items.push({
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
  if (customItemForQs.value) {
    qsRecalc()
  } else {
    flashRow(form.items[form.items.length - 1])
    recalc()
  }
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
  flashRow(form.items[form.items.length - 1])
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

// Newly added rows are scrolled into view, stay green for 3 seconds, then fade out
const flashRows = ref(new Set())
const flashTimers = new WeakMap()
const cartListRef = ref(null)
function flashRow(item) {
  clearTimeout(flashTimers.get(item))
  flashRows.value.add(item)
  flashTimers.set(item, setTimeout(() => flashRows.value.delete(item), 3000))
  nextTick(() => {
    const row = cartListRef.value?.querySelectorAll('[data-cart-row]')[form.items.indexOf(item)]
    row?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  })
}

// Cost price is hidden by default; kept outside form.items so it is not saved with the cart
const shownCosts = ref(new Set())
function toggleCost(item) {
  if (!shownCosts.value.delete(item)) shownCosts.value.add(item)
}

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
    const payload = {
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
    }
    if (editId.value) {
      await axios.put(`/api/sales/${editId.value}`, payload)
      if (editingFinal.value) {
        router.push(`/sales/${editId.value}`)
      } else if (asDraft) {
        router.push('/sales')
      } else {
        const { data } = await axios.post(`/api/sales/${editId.value}/finalize`)
        router.push(`/sales/${data.id}`)
      }
    } else {
      const { data } = await axios.post('/api/sales', payload)
      clearCart()
      router.push(`/sales/${data.id}`)
    }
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
  if (e.key === 'F5')        { e.preventDefault(); form.payment_method = 'credit'; onPaymentStatusChange() }
  if (e.key === 'Backspace') { e.preventDefault(); if (form.items.length) removeItem(form.items.length - 1) }
  if (e.key === 'F10')       { e.preventDefault(); if (!saving.value && form.items.length) submit(false) }
  if (e.key === 'F11')       { e.preventDefault(); if (!saving.value && form.items.length) submit(!editingFinal.value) }
  if (e.key === 'F12')       { e.preventDefault(); if (!saving.value && form.items.length) submit(false) }
}

const CART_KEY = 'siril_pos_cart'

// The saved cart belongs to New Sale only; editing an existing sale must not touch it
function saveCart() {
  if (editId.value) return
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
  if (editId.value) return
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

  if (editId.value) {
    try {
      const { data: s } = await axios.get(`/api/sales/${editId.value}`)
      if (!s.is_draft && (s.sale_type === 'booking' || s.returns?.length || !s.edit_seconds_left)) { router.replace(`/sales/${s.id}`); return }
      editingFinal.value       = !s.is_draft
      form.tax_rate            = Number(s.tax_rate) || 0
      form.tax                 = Number(s.tax) || 0
      draftInvoiceNumber.value = s.invoice_number
      form.customer_id    = s.customer_id ?? ''
      form.payment_method = s.payment_method ?? 'cash'
      form.payment_status = s.payment_status ?? 'pending'
      form.discount       = Number(s.discount) || 0
      form.amount_paid    = Number(s.amount_paid) || 0
      form.notes          = s.notes ?? ''
      form.items = (s.items ?? []).map(si => {
        const effectivePrice = Number(si.our_price) || Number(si.unit_price)
        return {
          type:        si.type || 'part',
          description: si.description || si.product?.name || '',
          product_id:  si.product_id,
          product_ref: si.product ?? null,
          quantity:    si.quantity,
          unit_price:  Number(si.unit_price),
          our_price:   Number(si.our_price) || 0,
          discount:    Number(si.discount) || 0,
          _lineTotal:  (effectivePrice * si.quantity) - (Number(si.discount) || 0),
        }
      })
      recalc()
      amountPaidDisplay.value = formatAmountPaid(form.amount_paid)
    } catch { router.replace('/sales') }
  } else {
    const restored = restoreCart()
    if (restored) {
      cartRestored.value = true
      setTimeout(() => { cartRestored.value = false }, 4000)
    }
  }

  window.addEventListener('keydown', onKeyShortcut)
})

onUnmounted(() => window.removeEventListener('keydown', onKeyShortcut))
</script>
