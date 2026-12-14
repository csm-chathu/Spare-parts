<template>
  <div>

    <!-- ── Screen toolbar (no-print) ── -->
    <div class="no-print flex flex-wrap items-center justify-between gap-3 mb-6">
      <div class="flex items-center gap-3">
        <router-link to="/sales"
          class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800 transition-colors">
          <ArrowLeftIcon class="w-4 h-4" /> Back to Sales
        </router-link>
        <span class="text-gray-300">/</span>
        <span class="text-sm font-medium text-gray-700">{{ sale?.invoice_number }}</span>
        <span v-if="sale?.is_draft" class="inline-flex items-center gap-1 text-xs font-bold px-2 py-0.5 rounded-full bg-yellow-100 text-yellow-800 border border-yellow-300 uppercase tracking-wide">
          Draft
        </span>
        <span v-else-if="sale?.sale_type === 'booking'" class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full"
          :class="sale.delivery_status === 'booked' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700'">
          {{ sale.delivery_status === 'booked' ? 'Booking — Pending Collection' : 'Booking — Collected' }}
        </span>
      </div>

      <!-- Draft actions -->
      <div v-if="sale?.is_draft" class="flex flex-wrap gap-2 items-center">
        <router-link :to="`/sales/${sale.id}/edit`"
          class="inline-flex items-center gap-2 px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <PencilSquareIcon class="w-4 h-4" /> Edit Draft
        </router-link>
        <button @click="finalizeDraft"
          :disabled="finalizing"
          class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <ArrowPathIcon v-if="finalizing" class="w-4 h-4 animate-spin" />
          <CheckCircleIcon v-else class="w-4 h-4" />
          {{ finalizing ? 'Finalizing…' : 'Finalize & Print' }}
        </button>
      </div>

      <!-- Normal sale actions -->
      <div v-else class="flex flex-wrap gap-2 items-center">
        <!-- Settle shortcut for pending bookings -->
        <button v-if="sale?.sale_type === 'booking' && sale?.delivery_status === 'booked'"
          @click="settleModal = true"
          class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <CheckCircleIcon class="w-4 h-4" /> Settle &amp; Deliver
        </button>


    

        <!-- Edit completed sale -->
        <router-link v-if="canEdit" :to="`/sales/${sale.id}/edit`"
          class="inline-flex items-center gap-2 px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <PencilSquareIcon class="w-4 h-4" /> Edit Sale
        </router-link>

        <!-- Return Items -->
        <button v-if="sale && !sale.is_draft && sale.payment_status !== 'refunded'" @click="openReturnModal"
          class="inline-flex items-center gap-2 px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <ArrowUturnLeftIcon class="w-4 h-4" /> Return Items
        </button>

        <!-- Send SMS -->
        <button v-if="sale" @click="openSmsModal"
          class="inline-flex items-center gap-2 px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
          </svg>
          Send SMS
        </button>

        <!-- Customer Bill -->
        <button v-if="sale && !showBill" @click="createCustomerBill"
          class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <PrinterIcon class="w-4 h-4" />
          Customer Bill
          <span v-if="billExists" class="text-[10px] bg-white/30 px-1.5 py-0.5 rounded-full font-semibold">Saved</span>
        </button>

        <!-- Standard Print -->
        <button @click="printReceipt" :disabled="loading || !sale || printing"
          class="inline-flex items-center gap-2 px-4 py-2 bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-white rounded-lg font-medium text-sm shadow-sm transition-colors">
          <svg v-if="printing" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
          </svg>
          <PrinterIcon v-else class="w-4 h-4" />
          {{ printing ? 'Printing…' : 'Print Receipt' }}
        </button>
      </div>
    </div>

    <!-- Draft banner -->
    <div v-if="sale?.is_draft" class="no-print mb-6 bg-yellow-50 border border-yellow-300 rounded-xl p-4 flex items-start gap-3">
      <div class="w-9 h-9 rounded-full bg-yellow-200 flex items-center justify-center shrink-0 text-yellow-700 font-bold text-lg">!</div>
      <div>
        <p class="font-semibold text-yellow-900">This is a draft — not yet invoiced</p>
        <p class="text-sm text-yellow-700 mt-0.5">Stock has not been deducted and no accounting entry has been posted. Add parts as they are picked from the shop, then click <strong>Finalize &amp; Print</strong> when the repair is complete.</p>
      </div>
    </div>

    <div v-if="directPrintError" class="no-print mb-4 px-3 py-2 rounded-lg border border-red-200 bg-red-50 text-red-700 text-sm">
      {{ directPrintError }}
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex items-center justify-center py-20 text-gray-400">
      <ArrowPathIcon class="w-5 h-5 animate-spin mr-2" /> Loadingâ€¦
    </div>

    <template v-else-if="sale">

      <!-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
           POS / 80mm Thermal Receipt (POS-80)
      â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• -->
      <div class="flex flex-col lg:flex-row gap-8 items-start justify-center">

        <!-- ── POS 80 mm Thermal Receipt ── -->
        <div>
          <p class="no-print text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 text-center">POS Receipt (80 mm)</p>
          <div id="receipt-wrapper">
            <div id="receipt" class="receipt-paper">

          <!-- HEADER -->
          <div style="text-align:center; margin-bottom:6px;">
            <img v-if="shop.logo_url" :src="shop.logo_url" alt="logo"
              style="width:100%; max-height:80px; object-fit:contain; display:block; margin:0 auto 4px;" />
            <div v-if="!shop.logo_url" style="font-size:18px; font-weight:bold; letter-spacing:1px; text-transform:uppercase;">
              {{ shop.shop_name || appName }}
            </div>
            <div v-if="shop.address || shop.phone" style="font-size:13px; color:#555; margin-top:2px;">
              <div v-if="shop.address">{{ shop.address }}</div>
              <div v-if="shop.phone"><span v-for="(p, i) in shop.phone.split(',')" :key="i" style="display:block;">{{ p.trim() }}</span></div>
            </div>
            <div v-if="shop.br_number" style="font-size:13px; color:#555;">BR: {{ shop.br_number }}</div>
            <div style="font-size:11px; font-weight:bold; margin-top:3px;">{{ sale.invoice_number }}<span v-if="sale.edited_at"> (EDITED)</span></div>
          </div>

          <div v-if="sale.sale_type === 'booking'" style="text-align:center; font-weight:bold; font-size:12px; background:#111; color:#fff; padding:2px 0; margin-bottom:4px; letter-spacing:1px;">&#9733; BOOKING ADVANCE &#9733;</div>

          <!-- INVOICE META + CUSTOMER two-column -->
          <table style="width:100%; font-size:inherit; border-collapse:collapse; border-top:1px dashed #555; border-bottom:1px dashed #555; margin-bottom:6px;">
            <tbody>
              <tr>
                <td style="padding:3px 5px; vertical-align:top; border-right:1px dashed #555; width:50%;">
                  <table style="border-collapse:collapse; font-size:inherit;">
                    <tbody>
                      <tr><td style="white-space:nowrap; padding-right:2px;">Date</td><td style="padding:0 3px;">:</td><td style="font-weight:bold;">{{ fmtDate(sale.sold_at) }}</td></tr>
                      <tr><td style="white-space:nowrap; padding-right:2px;">Time</td><td style="padding:0 3px;">:</td><td style="font-weight:bold;">{{ formatTime(sale.sold_at) }}</td></tr>
                      <tr v-if="sale.sale_type === 'booking' && sale.booking_expires_at"><td style="white-space:nowrap; color:#b91c1c; font-weight:bold;">Expires</td><td style="padding:0 3px; color:#b91c1c;">:</td><td style="color:#b91c1c; font-weight:bold;">{{ fmtDate(sale.booking_expires_at) }}</td></tr>
                    </tbody>
                  </table>
                </td>
                <td style="padding:3px 5px; vertical-align:top;">
                  <table style="border-collapse:collapse; font-size:inherit;">
                    <tbody>
                      <tr><td style="font-weight:bold; white-space:nowrap; padding-right:2px;">Customer</td><td style="padding:0 3px;">:</td><td style="font-weight:bold;">{{ sale.customer?.name ?? 'Walk-in' }}</td></tr>
                      <tr><td style="white-space:nowrap; padding-right:2px;">Phone</td><td style="padding:0 3px;">:</td><td><span v-for="(p, i) in (sale.customer?.phone ?? '—').split(',')" :key="i" style="display:block;">{{ p.trim() }}</span></td></tr>
                      <tr v-if="sale.customer?.vehicle_number"><td style="white-space:nowrap; padding-right:2px;">Vehicle</td><td style="padding:0 3px;">:</td><td>{{ sale.customer.vehicle_number }}</td></tr>
                    </tbody>
                  </table>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- ITEMS -->
          <table style="width:100%; font-size:10.5px; border-collapse:collapse; margin-bottom:4px; border:1px solid #333; border-top:none; border-bottom:1px dotted #333;">
            <thead>
              <tr style="border-bottom:1px solid #333;">
                <th style="text-align:center; padding:2px 2px; width:20px; font-weight:bold; border-right:1px solid #333;">No.</th>
                <th style="text-align:left; padding:2px 2px; font-weight:bold; border-right:1px solid #333;">Description</th>
                <th style="text-align:center; padding:2px 2px; width:22px; font-weight:bold; border-right:1px solid #333;">Qty</th>
                <th style="text-align:center; padding:2px 2px; width:56px; font-weight:bold; line-height:1.2; border-right:1px solid #333;">Selling<br/>Price</th>
                <th style="text-align:center; padding:2px 2px; width:56px; font-weight:bold; line-height:1.2;">Our<br/>Price</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, idx) in sale.items" :key="item.id" :style="idx < sale.items.length - 1 ? 'border-bottom:1px solid #ccc' : ''">
                <td style="text-align:center; padding:2px 2px; vertical-align:middle; border-right:1px solid #ccc;">{{ idx + 1 }}</td>
                <td style="text-align:left; padding:2px 2px; word-break:break-word; border-right:1px solid #ccc; vertical-align:middle;">
                  {{ item.description || item.product?.name || 'Item' }}
                  <div v-if="Number(item.discount) > 0" style="font-size:10px; color:#555;">Disc: -{{ lkr(item.discount) }}</div>
                </td>
                <td style="text-align:center; padding:2px 2px; vertical-align:middle; border-right:1px solid #ccc;">{{ item.quantity }}</td>
                <td style="text-align:center; padding:2px 2px; vertical-align:middle; border-right:1px solid #ccc;">{{ lkrInt(item.unit_price) }}</td>
                <td style="text-align:center; padding:2px 2px; vertical-align:middle; font-weight:bold;">{{ item.our_price ? lkrInt(item.our_price * item.quantity) : lkrInt(item.unit_price * item.quantity) }}</td>
              </tr>
            </tbody>
          </table>

          <!-- TOTALS -->
          <div style="font-size:inherit; padding-top:4px;">
            <div style="display:flex; justify-content:flex-end; gap:4px; margin-bottom:2px; font-weight:bold;">
              <span>Subtotal</span><span>: Rs.</span><span style="min-width:68px; text-align:right;">{{ lkr(sale.subtotal) }}</span>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:4px; margin-bottom:2px; font-weight:bold;">
              <span>Discount</span><span>: Rs.</span><span style="min-width:68px; text-align:right;">{{ lkr(sale.discount || 0) }}</span>
            </div>
            <div v-if="Number(sale.tax) > 0" style="display:flex; justify-content:flex-end; gap:4px; margin-bottom:2px; font-weight:bold;">
              <span>Tax ({{ sale.tax_rate }}%)</span><span>: Rs.</span><span style="min-width:68px; text-align:right;">{{ lkr(sale.tax) }}</span>
            </div>
            <div v-if="Number(sale.maintenance_amount) > 0" style="display:flex; justify-content:flex-end; gap:4px; margin-bottom:2px; font-weight:bold;">
              <span>Maintenance</span><span>: Rs.</span><span style="min-width:68px; text-align:right;">{{ lkr(sale.maintenance_amount) }}</span>
            </div>
            <div style="margin-top:2px;">
              <span class="net-total-box" style="display:flex; justify-content:space-between; gap:4px; padding:3px 8px; background:#111; color:#fff; font-weight:900; font-size:15px; width:100%; box-sizing:border-box;">
                <span>Net Total</span><span style="margin-left:auto;">Rs. {{ lkr(sale.total) }}</span>
              </span>
            </div>
          </div>

          <div style="font-size:inherit; margin-top:4px; border-top:1px solid #333; border-bottom:1px dotted #333; padding:3px 5px;">
            <table style="border-collapse:collapse; font-size:inherit; width:100%;">
              <tbody>
                <tr>
                  <td style="white-space:nowrap; padding-right:2px; font-weight:bold;">Payment Method</td>
                  <td style="padding:0 3px; font-weight:bold;">:</td>
                  <td style="font-weight:bold; text-transform:capitalize;">{{ sale.payment_method?.replace('_',' ') }}</td>
                </tr>
                <tr>
                  <td style="white-space:nowrap; padding-right:2px;">Received</td>
                  <td style="padding:0 3px;">:</td>
                  <td>Rs. {{ lkr(sale.amount_paid) }}</td>
                </tr>
                <tr>
                  <td style="white-space:nowrap; padding-right:2px;">Balance</td>
                  <td style="padding:0 3px;">:</td>
                  <td v-if="Number(sale.amount_paid) >= Number(sale.total)">Rs. {{ lkr(Number(sale.amount_paid) - Number(sale.total)) }}</td>
                  <td v-else style="font-weight:bold; color:#b91c1c;">Rs. {{ lkr(Number(sale.total) - Number(sale.amount_paid)) }} Due</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- NOTES -->
          <div v-if="sale.notes" style="margin-top:6px; font-size:10px; color:#555;">
            <hr class="receipt-divider" />
            Note: {{ sale.notes }}
          </div>

          <!-- FOOTER -->
          <img v-if="shop.footer_logo_url" :src="shop.footer_logo_url" alt="footer logo"
            style="width:100%; max-height:60px; object-fit:contain; display:block; margin:4px auto 2px;" />
          <div style="text-align:center; margin:4px 0 2px; font-size:10px; font-weight:bold; letter-spacing:0.4px;">
            {{ shop.shop_name || appName }} &mdash; Your Ride... Our Care...
          </div>

          <div style="text-align:center; font-size:9px; color:#aaa; margin:3px 0 2px;">Powered by lumac.lk</div>

            </div>
          </div>
        </div><!-- /POS column -->

        <!-- ── Customer Bill (80 mm) ── -->
        <div v-if="showBill">
          <div class="no-print flex items-center justify-between mb-2 gap-2">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5">
              Customer Bill (80 mm)
              <span v-if="billExists" class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded-full font-semibold normal-case">Saved</span>
            </p>
            <div class="flex items-center gap-2">
              <span v-if="billSaveErr" class="text-xs text-red-500">{{ billSaveErr }}</span>
              <span v-if="billSaved" class="text-xs text-green-600 font-semibold">✓ Saved!</span>
              <button @click="saveCustomerBill" :disabled="billSaving"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-semibold rounded-lg transition-colors">
                <ArrowPathIcon v-if="billSaving" class="w-3 h-3 animate-spin" />
                {{ billSaving ? 'Saving…' : billExists ? 'Update & Print Bill' : 'Save & Print Bill' }}
              </button>
            </div>
          </div>
          <div id="customer-bill-wrapper">
            <div id="customer-bill" class="bill-paper">

              <!-- HEADER -->
              <div style="text-align:center; margin-bottom:6px;">
                <img v-if="shop.logo_url" :src="shop.logo_url" alt="logo"
                  style="width:100%; max-height:80px; object-fit:contain; display:block; margin:0 auto 4px;" />
                <div v-if="!shop.logo_url" style="font-size:17px; font-weight:bold; letter-spacing:1px; text-transform:uppercase;">
                  {{ shop.shop_name || appName }}
                </div>
                <div v-if="shop.address || shop.phone" style="font-size:12px; color:#555; margin-top:2px;">
                  <div v-if="shop.address">{{ shop.address }}</div>
                  <div v-if="shop.phone"><span v-for="(p, i) in shop.phone.split(',')" :key="i" style="display:block;">{{ p.trim() }}</span></div>
                </div>
                <div v-if="shop.br_number" style="font-size:12px; color:#555;">BR: {{ shop.br_number }}</div>
                <div style="font-size:12px; margin-top:3px;">Customer Bill</div>
              </div>

              <hr class="receipt-divider-double" />

              <!-- INVOICE META + CUSTOMER two-column -->
              <table style="width:100%; font-size:inherit; border-collapse:collapse; border-top:1px dashed #555; border-bottom:1px dashed #555; margin-bottom:6px;">
                <tbody>
                  <tr>
                    <td style="padding:3px 5px; vertical-align:top; border-right:1px dashed #555; width:50%;">
                      <table style="border-collapse:collapse; font-size:inherit;">
                        <tbody>
                          <tr><td style="white-space:nowrap; padding-right:2px;">Date</td><td style="padding:0 3px;">:</td><td style="font-weight:bold;">{{ fmtDate(sale.sold_at) }}</td></tr>
                          <tr><td style="white-space:nowrap; padding-right:2px;">Time</td><td style="padding:0 3px;">:</td><td style="font-weight:bold;">{{ formatTime(sale.sold_at) }}</td></tr>
                        </tbody>
                      </table>
                    </td>
                    <td style="padding:3px 5px; vertical-align:top;">
                      <table style="border-collapse:collapse; font-size:inherit;">
                        <tbody>
                          <tr><td style="font-weight:bold; white-space:nowrap; padding-right:2px;">Customer</td><td style="padding:0 3px;">:</td><td style="font-weight:bold;">{{ sale.customer?.name ?? 'Walk-in' }}</td></tr>
                          <tr><td style="white-space:nowrap; padding-right:2px;">Phone</td><td style="padding:0 3px;">:</td><td><span v-for="(p, i) in (sale.customer?.phone ?? '—').split(',')" :key="i" style="display:block;">{{ p.trim() }}</span></td></tr>
                          <tr v-if="sale.customer?.vehicle_number"><td style="white-space:nowrap; padding-right:2px;">Vehicle</td><td style="padding:0 3px;">:</td><td>{{ sale.customer.vehicle_number }}</td></tr>
                        </tbody>
                      </table>
                    </td>
                  </tr>
                </tbody>
              </table>

              <!-- ITEMS — price is editable on screen -->
              <table style="width:100%; font-size:inherit; border-collapse:collapse; margin-bottom:4px; border:1px solid #333; border-top:none; border-bottom:1px dotted #333;">
                <thead>
                  <tr style="border-bottom:1px solid #333;">
                    <th style="text-align:center; padding:3px 2px; width:20px; font-weight:bold; border-right:1px solid #333;">No.</th>
                    <th style="text-align:left; padding:3px 2px; font-weight:bold; border-right:1px solid #333;">Description</th>
                    <th style="text-align:center; padding:3px 2px; width:26px; font-weight:bold; border-right:1px solid #333;">Qty</th>
                    <th style="text-align:center; padding:3px 2px; width:66px; font-weight:bold; line-height:1.2; border-right:1px solid #333;">Unit Price<br/>(Rs.)</th>
                    <th style="text-align:center; padding:3px 2px; width:60px; font-weight:bold; line-height:1.2;">Amount<br/>(Rs.)</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in billItems" :key="item.id" :style="idx < billItems.length - 1 ? 'border-bottom:1px solid #ccc' : ''">
                    <td style="text-align:center; padding:3px 2px; vertical-align:middle; border-right:1px solid #ccc;">{{ idx + 1 }}</td>
                    <td style="text-align:left; padding:3px 2px; word-break:break-word; border-right:1px solid #ccc; vertical-align:middle;">{{ item.description }}</td>
                    <td style="text-align:center; padding:3px 2px; vertical-align:middle; border-right:1px solid #ccc;">{{ item.quantity }}</td>
                    <td style="text-align:center; padding:3px 2px; vertical-align:middle; border-right:1px solid #ccc;">
                      <span class="no-print">
                        <input v-model.number="item.bill_price" type="number" min="0" step="1"
                          style="width:62px; text-align:right; border:1px solid #d1d5db; border-radius:3px; padding:1px 3px; font-family:inherit; font-size:inherit;" />
                      </span>
                      <span class="print-only">{{ lkrInt(item.bill_price) }}</span>
                    </td>
                    <td style="text-align:center; padding:3px 2px; vertical-align:middle; font-weight:bold;">{{ lkrInt(item.bill_price * item.quantity) }}</td>
                  </tr>
                </tbody>
              </table>

              <!-- TOTALS -->
              <div style="font-size:inherit; border-top:1px dashed #333; padding-top:4px;">
                <div style="margin-top:2px;">
                  <span class="net-total-box" style="display:flex; justify-content:space-between; gap:4px; padding:3px 8px; background:#111; color:#fff; font-weight:900; font-size:14px; width:100%; box-sizing:border-box;">
                    <span>Net Total</span><span style="margin-left:auto;">Rs. {{ lkrInt(billTotal) }}</span>
                  </span>
                </div>
              </div>

              <div style="font-size:inherit; margin-top:4px; border-top:1px solid #333; border-bottom:1px dotted #333; padding:3px 5px;">
                <table style="border-collapse:collapse; font-size:inherit; width:100%;">
                  <tbody>
                    <tr>
                      <td style="white-space:nowrap; padding-right:2px; font-weight:bold;">Payment Method</td>
                      <td style="padding:0 3px; font-weight:bold;">:</td>
                      <td style="font-weight:bold; text-transform:capitalize;">{{ sale.payment_method?.replace('_',' ') }}</td>
                    </tr>
                    <tr>
                      <td style="white-space:nowrap; padding-right:2px;">Received</td>
                      <td style="padding:0 3px;">:</td>
                      <td>Rs. {{ lkrInt(billTotal) }}</td>
                    </tr>
                    <tr>
                      <td style="white-space:nowrap; padding-right:2px;">Balance</td>
                      <td style="padding:0 3px;">:</td>
                      <td v-if="Number(sale.amount_paid) >= Number(sale.total)">Rs. {{ lkrInt(Number(sale.amount_paid) - Number(sale.total)) }}</td>
                      <td v-else style="font-weight:bold; color:#b91c1c;">Rs. {{ lkrInt(Number(sale.total) - Number(sale.amount_paid)) }} Due</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div v-if="sale.notes" style="margin-top:6px; font-size:9px; color:#555;">
                <hr class="receipt-divider" />
                Note: {{ sale.notes }}
              </div>

              <img v-if="shop.footer_logo_url" :src="shop.footer_logo_url" alt="footer logo"
                style="width:100%; max-height:60px; object-fit:contain; display:block; margin:4px auto 2px;" />
              <div style="text-align:center; font-size:10px; line-height:1.6;">
                <div style="font-weight:bold;">*** Thank You! Come Again ***</div>
              </div>
              <div style="text-align:center; font-size:10px; font-weight:bold; letter-spacing:0.5px; margin:4px 0 2px;">lumac.lk | 076 464 3050</div>

            </div>
          </div>
        </div><!-- /Customer Bill column -->

      </div><!-- /flex wrapper -->

      <!-- ── Returns Section ── -->
      <div v-if="sale.returns && sale.returns.length" class="no-print mt-6 max-w-xl">
        <h3 class="text-sm font-bold text-gray-500 uppercase tracking-widest mb-3 flex items-center gap-2">
          <ArrowUturnLeftIcon class="w-4 h-4 text-red-500" /> Returns
        </h3>
        <div v-for="ret in sale.returns" :key="ret.id" class="mb-4 border border-red-100 rounded-xl overflow-hidden">
          <!-- Return header -->
          <div class="flex items-center justify-between px-4 py-2.5 bg-red-50 border-b border-red-100">
            <div>
              <span class="font-bold text-sm text-red-700">{{ ret.return_number }}</span>
              <span class="ml-2 text-xs text-gray-400">{{ fmtDate(ret.created_at) }}</span>
            </div>
            <div class="text-right">
              <span class="text-xs text-gray-500 capitalize mr-2">{{ ret.refund_method?.replace('_', ' ') }}</span>
              <span class="font-bold text-sm text-red-600">LKR {{ lkr(ret.total) }}</span>
            </div>
          </div>
          <!-- Returned items -->
          <table class="w-full text-xs">
            <thead>
              <tr class="bg-gray-50 text-gray-400 uppercase tracking-wide">
                <th class="text-left px-4 py-1.5">Item</th>
                <th class="text-center px-3 py-1.5">Qty</th>
                <th class="text-right px-4 py-1.5">Refund</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in ret.items" :key="item.id" class="border-t border-gray-100">
                <td class="px-4 py-2 text-gray-700">{{ item.description }}</td>
                <td class="px-3 py-2 text-center text-gray-600">{{ item.quantity }}</td>
                <td class="px-4 py-2 text-right font-semibold text-gray-800">LKR {{ lkr(item.total) }}</td>
              </tr>
            </tbody>
          </table>
          <!-- Reason -->
          <div v-if="ret.reason" class="px-4 py-2 bg-gray-50 border-t border-gray-100 text-xs text-gray-500">
            Reason: {{ ret.reason }}
          </div>
        </div>
      </div>

    </template>

    <!-- Error -->
    <div v-if="!loading && !sale" class="text-center py-20 text-gray-400">
      <p>Sale not found.</p>
      <router-link to="/sales" class="text-amber-600 hover:underline text-sm mt-2 inline-block">â† Back to Sales</router-link>
    </div>

    <!-- Settle Modal (accessible from receipt page for pending bookings) -->
    <!-- ── Return Items Modal ── -->
    <teleport to="body">
      <div v-if="showReturnModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 no-print" @mousedown.self="showReturnModal = false">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl flex flex-col overflow-hidden" style="max-height:85vh">
          <!-- Header -->
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 shrink-0">
            <div>
              <h3 class="text-base font-bold text-gray-800">Return Items</h3>
              <p class="text-xs text-gray-400 mt-0.5">{{ sale?.invoice_number }}</p>
            </div>
            <button @click="showReturnModal = false" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500">✕</button>
          </div>

          <div class="flex-1 overflow-y-auto px-6 py-4 space-y-4">
            <!-- Items -->
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Select Items to Return</p>
              <div class="border border-gray-200 rounded-xl overflow-hidden">
                <div class="grid grid-cols-12 gap-2 px-4 py-2 bg-gray-50 text-[10px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-200">
                  <div class="col-span-1"></div>
                  <div class="col-span-5">Item</div>
                  <div class="col-span-2 text-center">Sold</div>
                  <div class="col-span-2 text-center">Return Qty</div>
                  <div class="col-span-2 text-right">Refund</div>
                </div>
                <div v-for="(item, i) in returnItemRows" :key="item.sale_item_id"
                  class="grid grid-cols-12 gap-2 items-center px-4 py-3 border-b border-gray-100 last:border-0"
                  :class="item.included ? 'bg-red-50' : ''">
                  <div class="col-span-1">
                    <input type="checkbox" v-model="item.included" class="rounded" />
                  </div>
                  <div class="col-span-5">
                    <p class="text-sm font-medium text-gray-800 truncate">{{ item.description }}</p>
                    <p class="text-[10px] text-gray-400">LKR {{ lkr(item.unit_price) }} each</p>
                  </div>
                  <div class="col-span-2 text-center text-sm text-gray-600">{{ item.max_qty }}</div>
                  <div class="col-span-2">
                    <input v-model.number="item.return_qty" type="number" :min="1" :max="item.max_qty"
                      :disabled="!item.included"
                      class="w-full text-center text-sm rounded-lg border border-gray-200 px-2 py-1 focus:outline-none focus:border-red-400 disabled:opacity-40" />
                  </div>
                  <div class="col-span-2 text-right text-sm font-bold" :class="item.included ? 'text-red-600' : 'text-gray-300'">
                    {{ item.included ? 'LKR ' + lkr(item.unit_price * item.return_qty) : '—' }}
                  </div>
                </div>
              </div>
            </div>

            <!-- Refund method -->
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Refund Method</p>
              <div class="flex gap-2 flex-wrap">
                <button v-for="m in returnMethods" :key="m.value" @click="returnForm.refund_method = m.value" type="button"
                  class="px-4 py-2 rounded-xl text-sm font-semibold transition-all border"
                  :class="returnForm.refund_method === m.value ? m.activeClass : 'bg-white text-gray-500 border-gray-200 hover:border-gray-400'">
                  {{ m.label }}
                </button>
              </div>
            </div>

            <!-- Reason -->
            <div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Reason</p>
              <textarea v-model="returnForm.reason" rows="2" class="form-input w-full text-sm resize-none" placeholder="e.g. Wrong part, defective item…"></textarea>
            </div>

            <p v-if="returnError" class="text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg">{{ returnError }}</p>
            <p v-if="returnSuccess" class="text-sm text-green-700 bg-green-50 px-3 py-2 rounded-lg flex items-center gap-2">
              <CheckCircleIcon class="w-4 h-4 shrink-0" /> Return processed successfully! Stock restocked.
            </p>
          </div>

          <!-- Footer -->
          <div class="shrink-0 border-t border-gray-100 px-6 py-4 flex items-center justify-between bg-gray-50">
            <div>
              <p class="text-xs text-gray-400 uppercase font-semibold">Total Refund</p>
              <p class="text-2xl font-black text-red-600">LKR {{ lkr(returnTotal) }}</p>
            </div>
            <div class="flex gap-2">
              <button @click="showReturnModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-sm text-gray-600 hover:bg-gray-100 font-medium">Cancel</button>
              <button @click="processReturn" :disabled="processingReturn || returnTotal <= 0 || returnSuccess === true"
                class="px-6 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white text-sm font-bold flex items-center gap-2 transition-colors">
                <ArrowPathIcon v-if="processingReturn" class="w-4 h-4 animate-spin" />
                {{ processingReturn ? 'Processing…' : 'Process Return' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </teleport>

    <teleport to="body">
      <div v-if="settleModal" class="fixed inset-0 z-50 bg-black/40 p-4 flex items-center justify-center no-print">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 space-y-4">
          <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <CheckCircleIcon class="w-5 h-5 text-purple-600" /> Settle Booking &amp; Deliver
          </h3>
          <div class="bg-purple-50 border border-purple-200 rounded-lg p-3 text-sm">
            <div class="font-medium text-purple-900">{{ sale?.invoice_number }}</div>
            <div class="text-purple-700 mt-1">Remaining: <strong>LKR {{ settleRemaining }}</strong></div>
          </div>
          <div>
            <label class="form-label">Payment Method</label>
            <select v-model="settleForm.payment_method" class="form-input">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="cheque">Cheque</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div>
            <label class="form-label">Payment Amount (LKR)</label>
            <input v-model.number="settleForm.payment_amount" type="number" min="0" step="0.01" class="form-input" />
          </div>
          <div>
            <label class="form-label">Delivered At</label>
            <input v-model="settleForm.delivered_at" type="datetime-local" class="form-input" />
          </div>
          <p v-if="settleError" class="text-sm text-red-600 bg-red-50 px-3 py-2 rounded">{{ settleError }}</p>
          <div class="flex justify-end gap-2">
            <button @click="settleModal = false" class="px-4 py-2 text-sm text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
            <button @click="submitSettle" :disabled="settling" class="px-4 py-2 text-sm bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50 font-medium">
              {{ settling ? 'Posting…' : 'Settle & Deliver' }}
            </button>
          </div>
        </div>
      </div>
    </teleport>


    <!-- SMS Modal -->
    <teleport to="body">
      <div v-if="smsModal" class="fixed inset-0 z-50 bg-black/40 p-4 flex items-center justify-center no-print">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 space-y-4">
          <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
            </svg>
            Send Receipt SMS
          </h3>

          <!-- Recipient -->
          <div>
            <label class="form-label">Recipient Phone Number</label>
            <input v-model="smsPhone" type="tel" placeholder="e.g. 0771234567"
              class="form-input" />
            <p v-if="sale?.customer?.name" class="text-xs text-gray-400 mt-1">
              Customer: {{ sale.customer.name }}
            </p>
          </div>

          <!-- Message -->
          <div>
            <label class="form-label">Message</label>
            <textarea v-model="smsMessage" rows="4"
              class="form-input resize-none text-sm font-mono"></textarea>
            <p class="text-xs text-gray-400 mt-1">{{ smsMessage.length }} characters</p>
          </div>

          <p v-if="smsError" class="text-sm text-red-600 bg-red-50 px-3 py-2 rounded">{{ smsError }}</p>
          <p v-if="smsSent" class="text-sm text-green-700 bg-green-50 px-3 py-2 rounded flex items-center gap-1.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            SMS sent successfully!
          </p>
          <div class="flex justify-end gap-2">
            <button @click="smsModal = false; smsSent = false" class="px-4 py-2 text-sm text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">Close</button>
            <button @click="submitSms" :disabled="sendingSms || smsSent || !smsPhone.trim()"
              class="px-4 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 font-medium flex items-center gap-2">
              <svg v-if="sendingSms" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
              </svg>
              {{ sendingSms ? 'Sending…' : smsSent ? 'Sent' : 'Send SMS' }}
            </button>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue'
import { useRoute } from 'vue-router'
import axios from 'axios'
import QRCode from 'qrcode'
import { ArrowLeftIcon, PrinterIcon, ArrowPathIcon, CheckCircleIcon, PencilSquareIcon, ArrowUturnLeftIcon } from '@heroicons/vue/24/outline'
import { fmtDate } from '../utils/date.js'
import { usePrint } from '../composables/usePrint.js'
import { useAuthStore } from '@/stores/auth'

const WHATSAPP_URL = 'https://wa.me/94764643050'

const route           = useRoute()
const sale            = ref(null)
const auth            = useAuthStore()

// Same rules as the Sales list: needs delete permission; bookings and returned sales are locked
const now = ref(Date.now())   // ticks so the button disappears when the edit time runs out
let clock = null
onMounted(() => { clock = setInterval(() => { now.value = Date.now() }, 5000) })
onUnmounted(() => clearInterval(clock))
const editUntil = computed(() => Date.now() + (sale.value?.edit_seconds_left ?? 0) * 1000)

const canEdit = computed(() => sale.value && !sale.value.is_draft && sale.value.sale_type !== 'booking' &&
  now.value < editUntil.value &&
  !sale.value.returns?.length && (auth.user?.role === 'admin' || !!auth.user?.can_delete_transactions))
const loading         = ref(true)
const qrDataUrl       = ref('')
const { printing, printElement } = usePrint()
const appName         = import.meta.env.VITE_APP_NAME ?? 'LUMAC'
const preferredPrinter = import.meta.env.VITE_THERMAL_PRINTER ?? ''
const directPrinting  = ref(false)
const directPrintError = ref('')

// Finalize draft
const finalizing = ref(false)
async function finalizeDraft() {
  if (!sale.value) return
  finalizing.value = true
  try {
    const { data } = await axios.post(`/api/sales/${sale.value.id}/finalize`)
    sale.value = data
    await nextTick()
    await generateQr()
  } catch (e) {
    alert(e.response?.data?.message ?? 'Could not finalize draft.')
  } finally {
    finalizing.value = false
  }
}

// Settle booking
const settleModal  = ref(false)
const settling     = ref(false)
const settleError  = ref('')
const settleForm   = ref({ payment_method: 'cash', payment_amount: 0, delivered_at: '' })

// ── Return / Refund ─────────────────────────────────────────────────────────
const showReturnModal  = ref(false)
const returnItemRows   = ref([])
const returnForm       = ref({ reason: '', refund_method: 'cash' })
const processingReturn = ref(false)
const returnError      = ref('')
const returnSuccess    = ref(false)


const returnMethods = [
  { value: 'cash',           label: 'Cash',           activeClass: 'bg-green-600 text-white border-green-600' },
  { value: 'card',           label: 'Card',           activeClass: 'bg-blue-600 text-white border-blue-600' },
  { value: 'bank_transfer',  label: 'Bank Transfer',  activeClass: 'bg-indigo-600 text-white border-indigo-600' },
  { value: 'store_credit',   label: 'Store Credit',   activeClass: 'bg-purple-600 text-white border-purple-600' },
]

const returnTotal = computed(() =>
  returnItemRows.value.filter(i => i.included).reduce((s, i) => s + i.unit_price * i.return_qty, 0)
)

function openReturnModal() {
  returnItemRows.value = (sale.value?.items ?? []).map(i => ({
    sale_item_id: i.id,
    description:  i.description || i.product?.name || 'Item',
    unit_price:   Number(i.our_price || i.product?.selling_price || i.unit_price || 0),
    max_qty:      i.quantity,
    return_qty:   1,
    included:     true,
  }))
  returnForm.value      = { reason: '', refund_method: 'cash' }
  returnError.value     = ''
  returnSuccess.value   = false
  processingReturn.value = false
  showReturnModal.value = true
}

async function processReturn() {
  processingReturn.value = true
  returnError.value = ''
  try {
    await axios.post('/api/sale-returns', {
      sale_id:       sale.value.id,
      reason:        returnForm.value.reason,
      refund_method: returnForm.value.refund_method,
      items: returnItemRows.value.filter(i => i.included).map(i => ({
        sale_item_id: i.sale_item_id,
        quantity:     i.return_qty,
      })),
    })
    returnSuccess.value = true
    const { data } = await axios.get(`/api/sales/${sale.value.id}`)
    sale.value = data
    setTimeout(() => { showReturnModal.value = false }, 1500)
  } catch (e) {
    returnError.value = e.response?.data?.message ?? 'Failed to process return.'
  } finally {
    processingReturn.value = false
  }
}

// SMS
const smsModal    = ref(false)
const sendingSms  = ref(false)
const smsSent     = ref(false)
const smsError    = ref('')
const smsMessage  = ref('')
const smsPhone    = ref('')

function openSmsModal() {
  if (!sale.value) return
  smsSent.value = false
  smsError.value = ''
  smsPhone.value = sale.value.customer?.phone ?? ''
  const appUrl = window.location.origin
  const link = `${appUrl}/receipt/${sale.value.view_token}`
  const type = sale.value.sale_type === 'booking' ? 'Booking' : 'Invoice'
  const name = sale.value.customer?.name ?? 'Customer'
  smsMessage.value = `Dear ${name}, your ${type} ${sale.value.invoice_number} of LKR ${Number(sale.value.total).toLocaleString('en-LK', { minimumFractionDigits: 2 })} has been created. View receipt: ${link} . Thank you!`
  smsModal.value = true
}

async function submitSms() {
  sendingSms.value = true; smsError.value = ''
  try {
    await axios.post(`/api/sales/${sale.value.id}/send-sms`, {
      message: smsMessage.value,
      phone:   smsPhone.value.trim(),
    })
    smsSent.value = true
  } catch (e) {
    smsError.value = e.response?.data?.message ?? 'Failed to send SMS'
  } finally {
    sendingSms.value = false
  }
}

const settleRemaining = computed(() => {
  if (!sale.value) return '0.00'
  return Number(Math.max(0, Number(sale.value.total) - Number(sale.value.amount_paid)))
    .toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
})

watch(settleModal, (open) => {
  if (open && sale.value) {
    settleForm.value = {
      payment_method: 'cash',
      payment_amount: Math.max(0, Number(sale.value.total) - Number(sale.value.amount_paid)),
      delivered_at: new Date().toISOString().slice(0, 16),
    }
    settleError.value = ''
  }
})

async function submitSettle() {
  settling.value = true
  settleError.value = ''
  try {
    const { data } = await axios.post(`/api/sales/${sale.value.id}/settle-booking`, settleForm.value)
    sale.value = data
    settleModal.value = false
    await nextTick()
    await generateQr()
  } catch (e) {
    settleError.value = e.response?.data?.message
      ?? Object.values(e.response?.data?.errors ?? {}).flat().join(', ')
      ?? 'Failed to settle booking'
  } finally {
    settling.value = false
  }
}

const shop = ref({ shop_name: '', address: '', phone: '', br_number: '', logo_url: '', footer_logo_url: '' })

// ── Editable Customer Bill items ─────────────────────────────────────────────
const billItems   = ref([])
const billSaving  = ref(false)
const billSaved   = ref(false)
const billSaveErr = ref('')
const billExists  = ref(false)
const showBill    = ref(false)

const billTotal = computed(() =>
  billItems.value.reduce((sum, i) => sum + i.bill_price * i.quantity, 0)
)

function initBillItems(saleItems) {
  billItems.value = (saleItems ?? []).map(item => ({
    id:          item.id,
    description: item.description || item.product?.name || 'Item',
    sku:         item.product?.sku ?? '',
    quantity:    item.quantity,
    bill_price:  Number(item.unit_price),
  }))
}

function loadBillFromSaved(saved) {
  if (saved.items && saved.items.length > 0) {
    billItems.value = saved.items.map(i => ({ ...i, bill_price: Number(i.bill_price) }))
  } else {
    initBillItems(sale.value.items)
  }
  billExists.value = true
  // do NOT auto-show; user must click the button
}

function createCustomerBill() {
  if (!billItems.value.length) initBillItems(sale.value.items)
  showBill.value = true
}

async function saveCustomerBill() {
  if (!billItems.value.length) return
  billSaving.value = true
  billSaveErr.value = ''
  billSaved.value = false
  try {
    await axios.post(`/api/sales/${sale.value.id}/customer-bill`, {
      items: billItems.value,
      total: billTotal.value,
    })
    billSaved.value  = true
    billExists.value = true
    setTimeout(() => { billSaved.value = false }, 3000)
    printElement('customer-bill-wrapper')
  } catch (e) {
    billSaveErr.value = e.response?.data?.message ?? 'Failed to save customer bill.'
  } finally {
    billSaving.value = false
  }
}

function lkr(val) {
  return Number(val || 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}
function lkrInt(val) {
  const n = Number(val || 0)
  return n % 1 === 0
    ? n.toLocaleString('en-LK', { minimumFractionDigits: 0, maximumFractionDigits: 0 })
    : n.toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}
function formatTime(d) {
  return new Date(d).toLocaleTimeString('en-LK', { hour: '2-digit', minute: '2-digit' })
}

async function generateQr() {
  qrDataUrl.value = await QRCode.toDataURL(WHATSAPP_URL, { width: 128, margin: 1 })
}

function printReceipt()     { printElement('receipt-wrapper') }
function openCustomerBill() { printElement('customer-bill-wrapper') }

function buildDirectPrintHtml() {
  const receipt = document.getElementById('receipt')
  if (!receipt) return ''
  return `<!doctype html><html><head><meta charset="utf-8">
<style>
  html,body{margin:0;padding:0;background:#fff;}
  .receipt-paper{width:80mm;max-width:80mm;margin:0;padding:3mm 4mm;box-sizing:border-box;
    font-family:Arial,Helvetica,sans-serif;font-size:11pt;line-height:1.45;color:#000;background:#fff;}
  .receipt-divider{border:none;border-top:1px dashed #aaa;margin:6px 0;}
  .receipt-divider-solid{border:none;border-top:1px solid #555;margin:6px 0;}
  .receipt-divider-double{border:none;border-top:3px double #333;margin:6px 0;}
  canvas{max-width:100%;}
</style></head><body>${receipt.outerHTML}</body></html>`
}

function qzScriptLoaded() { return typeof window !== 'undefined' && !!window.qz }

function loadQzScript() {
  return new Promise((resolve, reject) => {
    if (qzScriptLoaded()) return resolve()
    const existing = document.querySelector('script[data-qz-tray="1"]')
    if (existing) {
      existing.addEventListener('load', resolve, { once: true })
      existing.addEventListener('error', () => reject(new Error('Failed to load QZ Tray library.')), { once: true })
      return
    }
    const script = document.createElement('script')
    script.src = 'https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.js'
    script.async = true; script.dataset.qzTray = '1'
    script.onload = resolve
    script.onerror = () => reject(new Error('Failed to load QZ Tray library.'))
    document.head.appendChild(script)
  })
}

async function ensureQzConnected() {
  await loadQzScript()
  const qz = window.qz
  if (!qz) throw new Error('QZ Tray library is not available.')
  qz.api.setPromiseType(Promise)
  qz.security.setCertificatePromise(() => Promise.resolve(null))
  qz.security.setSignaturePromise(() => Promise.resolve(''))
  if (!qz.websocket.isActive()) await qz.websocket.connect({ retries: 2, delay: 0.5 })
  return qz
}

async function resolvePrinter(qz) {
  if (preferredPrinter) {
    const exact = await qz.printers.find(preferredPrinter).catch(() => null)
    if (exact) return exact
  }
  const fallback = await qz.printers.getDefault().catch(() => null)
  if (fallback) return fallback
  throw new Error('No printer found. Set a default printer or configure VITE_THERMAL_PRINTER.')
}

async function directPrint() {
  if (!sale.value) return
  directPrintError.value = ''; directPrinting.value = true
  try {
    const html = buildDirectPrintHtml()
    if (!html) throw new Error('Receipt content is not ready yet.')
    const qz = await ensureQzConnected()
    const printer = await resolvePrinter(qz)
    const config = qz.configs.create(printer, {
      units: 'mm', copies: 1, scaleContent: true, rasterize: true,
      jobName: `Sale-${sale.value.invoice_number ?? sale.value.id}`,
    })
    await qz.print(config, [{ type: 'html', format: 'plain', data: html }])
  } catch (err) {
    directPrintError.value = `${err?.message || 'Direct print failed.'} Install/open QZ Tray, trust this site, then try again.`
  } finally {
    directPrinting.value = false
  }
}

onMounted(async () => {
  try {
    const [saleRes, settingsRes] = await Promise.all([
      axios.get(`/api/sales/${route.params.id}`),
      axios.get('/api/shop-settings').catch(() => ({ data: {} })),
    ])
    sale.value = saleRes.data
    const billRes = await axios.get(`/api/sales/${sale.value.id}/customer-bill`).catch(() => ({ data: null }))
    if (billRes.data) {
      loadBillFromSaved(billRes.data)
    } else {
      initBillItems(sale.value.items)
    }
    const s = settingsRes.data
    Object.keys(shop.value).forEach(k => { if (s[k] != null) shop.value[k] = s[k] })
    await generateQr()
    if (route.query.print === '1') {
      await nextTick()
      setTimeout(() => printReceipt(), 600)
    }
  } catch {
    sale.value = null
  } finally {
    loading.value = false
  }
})
</script>

<style>
/* â"€â"€ Screen: POS preview â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€ */
.receipt-paper {
  width: 287px;
  padding: 16px 18px 16px 14px;
  margin: 0 auto 32px;
  background: #fff;
  box-shadow: 0 0 0 1px #e5e7eb, 0 4px 24px rgba(0,0,0,0.08);
  border-radius: 4px;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.5;
  color: #111;
}
.receipt-divider        { border: none; border-top: 1px dashed #aaa; margin: 6px 0; }
.receipt-divider-solid  { border: none; border-top: 1px solid #555; margin: 6px 0; }
.receipt-divider-double { border: none; border-top: 3px double #333; margin: 6px 0; }

/* ── Customer Bill — same 80 mm thermal style as POS receipt ── */
.bill-paper {
  width: 287px;
  padding: 16px 18px 16px 14px;
  margin: 0 auto 32px;
  background: #fff;
  box-shadow: 0 0 0 1px #e5e7eb, 0 4px 24px rgba(0,0,0,0.08);
  border-radius: 4px;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.5;
  color: #111;
}
.print-only { display:none; }

@page { margin: 2mm 1mm; }

@media print {
  .no-print, aside, nav, header, footer { display: none !important; }
  html, body { margin:0 !important; padding:0 !important; height:auto !important; overflow:visible !important; background:#fff !important; }
  #app, #app > div, #app main { width:auto !important; min-width:0 !important; height:auto !important; min-height:0 !important; overflow:visible !important; padding:0 !important; margin:0 !important; background:#fff !important; }

  /* hide all print wrappers by default when a target is set */
  body[data-print-target] #receipt-wrapper,
  body[data-print-target] #customer-bill-wrapper { display:none !important; }

  /* show only the targeted wrapper */
  body[data-print-target="receipt-wrapper"] #receipt-wrapper,
  body[data-print-target="customer-bill-wrapper"] #customer-bill-wrapper { display:block !important; }

  /* swap editable input for static text when printing customer bill */
  body[data-print-target="customer-bill-wrapper"] .no-print { display:none !important; }
  body[data-print-target="customer-bill-wrapper"] .print-only { display:inline !important; }

  /* shared POS print styles — apply to whichever wrapper is shown */
  #receipt-wrapper { position:static !important; width:80mm !important; padding:0 !important; margin:0 !important; overflow:visible !important; }
  .receipt-paper { width:80mm !important; max-width:80mm !important; margin:0 !important; padding:3mm 8mm 3mm 4mm !important; box-shadow:none !important; border-radius:0 !important; font-size:9pt !important; font-weight:600 !important; font-family:Arial,Helvetica,sans-serif !important; color:#000 !important; background:#fff !important; padding:1mm 2mm !important; }
  #receipt-wrapper * { color:#000 !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; background:transparent !important; border-color:#000 !important; }
  #receipt-wrapper table, #receipt-wrapper td, #receipt-wrapper th { border-color:#000 !important; }
  #receipt-wrapper .receipt-divider, #receipt-wrapper .receipt-divider-double, #receipt-wrapper .receipt-divider-solid { border-top:1.5px solid #000 !important; }
  #receipt-wrapper .net-total-box,
  #receipt-wrapper .net-total-box * { background:#000 !important; color:#fff !important; font-family:Arial,Helvetica,sans-serif !important; font-size:13pt !important; font-weight:900 !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }

  /* customer bill — same 80mm rules as POS receipt */
  #customer-bill-wrapper { position:static !important; width:80mm !important; padding:0 !important; margin:0 !important; overflow:visible !important; }
  .bill-paper { width:80mm !important; max-width:80mm !important; margin:0 !important; padding:3mm 8mm 3mm 4mm !important; box-shadow:none !important; border-radius:0 !important; font-size:9pt !important; font-weight:600 !important; font-family:Arial,Helvetica,sans-serif !important; color:#000 !important; background:#fff !important; }
  #customer-bill-wrapper * { color:#000 !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; background:transparent !important; border-color:#000 !important; }
  #customer-bill-wrapper table, #customer-bill-wrapper td, #customer-bill-wrapper th { border-color:#000 !important; }
  #customer-bill-wrapper .receipt-divider, #customer-bill-wrapper .receipt-divider-double, #customer-bill-wrapper .receipt-divider-solid { border-top:1.5px solid #000 !important; }
  #customer-bill-wrapper .net-total-box,
  #customer-bill-wrapper .net-total-box * { background:#000 !important; color:#fff !important; font-family:Arial,Helvetica,sans-serif !important; font-size:13pt !important; font-weight:900 !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
}
</style>
