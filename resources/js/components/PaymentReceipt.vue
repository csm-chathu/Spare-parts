<template>
  <teleport to="body">
    <div class="payment-receipt-overlay fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="payment-receipt-box bg-white rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto p-5">
        <p class="no-print text-sm font-semibold text-green-700 text-center mb-3">Payment saved</p>

        <div id="payment-receipt">
          <div class="pr-center">
            <img v-if="shop.logo_url" :src="shop.logo_url" alt="logo" class="pr-logo" />
            <div v-else class="pr-shop">{{ shop.shop_name }}</div>
            <div v-if="shop.address">{{ shop.address }}</div>
            <div v-if="shop.phone">{{ shop.phone }}</div>
            <div class="pr-title">PAYMENT RECEIPT</div>
          </div>

          <div class="pr-block">
            <div class="pr-row"><span>Receipt No.</span><span>{{ receipt.receipt_no }}</span></div>
            <div class="pr-row"><span>Date</span><span>{{ fmtDate(receipt.date) }} {{ time }}</span></div>
            <div class="pr-row"><span>Customer</span><span>{{ receipt.customer.name }}</span></div>
            <div v-if="receipt.customer.phone" class="pr-row"><span>Phone</span><span>{{ receipt.customer.phone }}</span></div>
            <div v-if="receipt.customer.vehicle_number" class="pr-row"><span>Vehicle</span><span>{{ receipt.customer.vehicle_number }}</span></div>
          </div>

          <table class="pr-table">
            <thead><tr><th>Invoice</th><th>Paid</th><th>Balance</th></tr></thead>
            <tbody>
              <tr v-for="i in receipt.invoices" :key="i.invoice_number">
                <td>{{ i.invoice_number }}</td><td>{{ lkr(i.paid) }}</td><td>{{ lkr(i.balance) }}</td>
              </tr>
            </tbody>
          </table>

          <div class="pr-block">
            <div class="pr-row"><span>Previous Outstanding</span><span>{{ lkr(receipt.previous_outstanding) }}</span></div>
            <div class="pr-row pr-total"><span>Amount Received</span><span>Rs. {{ lkr(receipt.amount) }}</span></div>
            <div class="pr-row"><span>Payment Method</span><span class="capitalize">{{ receipt.payment_method.replace('_', ' ') }}</span></div>
            <div class="pr-row pr-strong"><span>Balance Outstanding</span><span>{{ lkr(receipt.balance) }}</span></div>
          </div>

          <div class="pr-center pr-thanks">Thank you!</div>
        </div>

        <div class="no-print flex justify-end gap-3 mt-4">
          <button @click="$emit('close')" class="btn-secondary">Close</button>
          <button @click="printElement('payment-receipt')" class="btn-primary px-6">Print Receipt</button>
        </div>
      </div>
    </div>
  </teleport>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import axios from 'axios'
import { fmtDate } from '../utils/date.js'
import { usePrint } from '../composables/usePrint.js'

const props = defineProps({ receipt: { type: Object, required: true } })
defineEmits(['close'])

const { printElement } = usePrint()
const shop = ref({})
const time = computed(() => new Date(props.receipt.date).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }))

function lkr(v) {
  return Number(v || 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

onMounted(async () => {
  const { data } = await axios.get('/api/shop-settings').catch(() => ({ data: {} }))
  shop.value = data
})
</script>

<style>
#payment-receipt { width: 72mm; font-family: Arial, Helvetica, sans-serif; font-size: 11px; font-weight: 600; color: #000; }
#payment-receipt .pr-center { text-align: center; }
#payment-receipt .pr-logo { width: 100%; max-height: 80px; object-fit: contain; }
#payment-receipt .pr-shop { font-size: 17px; font-weight: 800; text-transform: uppercase; }
#payment-receipt .pr-title { margin-top: 4px; font-size: 13px; font-weight: 800; letter-spacing: 1px; }
#payment-receipt .pr-block { border-top: 1px dashed #000; margin-top: 6px; padding-top: 4px; }
#payment-receipt .pr-row { display: flex; justify-content: space-between; gap: 8px; padding: 1px 0; }
#payment-receipt .pr-row span:last-child { text-align: right; }
#payment-receipt .pr-total { font-size: 14px; font-weight: 900; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 0; margin: 2px 0; }
#payment-receipt .pr-strong { font-weight: 800; }
#payment-receipt .pr-table { width: 100%; margin-top: 6px; border-collapse: collapse; font-size: 10px; }
#payment-receipt .pr-table th { border-bottom: 1px solid #000; }
#payment-receipt .pr-table th, #payment-receipt .pr-table td { text-align: right; padding: 2px 0; }
#payment-receipt .pr-table th:first-child, #payment-receipt .pr-table td:first-child { text-align: left; }
#payment-receipt .pr-thanks { border-top: 1px dashed #000; margin-top: 6px; padding-top: 4px; }

/* Print only the receipt, not the page behind it */
@media print {
  body[data-print-target="payment-receipt"] { margin: 0 !important; background: #fff !important; }
  body[data-print-target="payment-receipt"] > *:not(.payment-receipt-overlay),
  body[data-print-target="payment-receipt"] .no-print { display: none !important; }
  body[data-print-target="payment-receipt"] .payment-receipt-overlay { position: static !important; display: block !important; padding: 0 !important; background: #fff !important; }
  body[data-print-target="payment-receipt"] .payment-receipt-box { max-height: none !important; overflow: visible !important; padding: 1mm 2mm !important; box-shadow: none !important; border-radius: 0 !important; }
}
</style>
