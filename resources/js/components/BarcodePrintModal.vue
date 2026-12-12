<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-xl shadow-2xl p-6 w-full max-w-2xl">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-semibold text-gray-800">Print Label — {{ product.name }}</h3>
          <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600 text-xl leading-none">✕</button>
        </div>

        <!-- Controls -->
        <div class="flex flex-wrap items-center gap-4 mb-4 p-3 bg-gray-50 rounded-lg">
          <div class="flex items-center gap-2">
            <label class="text-gray-500 text-xs font-medium">Size</label>
            <select v-model="opts.labelSize" @change="refresh"
              class="border border-gray-300 rounded px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-blue-300">
              <option v-for="s in LABEL_SIZES" :key="s.label" :value="s.label">{{ s.label }}</option>
            </select>
          </div>
          <label class="flex items-center gap-1.5 text-xs text-gray-600 cursor-pointer">
            <input type="checkbox" v-model="opts.twoUp" @change="refresh" class="accent-blue-600" /> 2-up
          </label>
          <div v-if="opts.twoUp" class="flex items-center gap-2">
            <label class="text-gray-500 text-xs font-medium">Col Gap (mm)</label>
            <input type="number" v-model.number="opts.gap" @change="refresh" min="0" max="20" step="1"
              class="w-14 border border-gray-300 rounded px-2 py-1 text-xs text-center focus:outline-none focus:ring-1 focus:ring-blue-300
                     [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
          </div>
          <div class="flex items-center gap-2">
            <label class="text-gray-500 text-xs font-medium">Row Gap (mm)</label>
            <input type="number" v-model.number="opts.rowGap" @change="refresh" min="0" max="10" step="0.5"
              class="w-14 border border-gray-300 rounded px-2 py-1 text-xs text-center focus:outline-none focus:ring-1 focus:ring-blue-300
                     [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
          </div>
          <label class="flex items-center gap-1.5 text-xs text-gray-600 cursor-pointer">
            <input type="checkbox" v-model="opts.price" @change="refresh" class="accent-blue-600" /> Price
          </label>
          <div class="flex items-center gap-2">
            <label class="text-gray-500 text-xs font-medium">Qty</label>
            <input type="number" v-model.number="qty" min="1" max="200"
              class="w-16 border border-gray-300 rounded px-2 py-1 text-xs text-center focus:outline-none focus:ring-1 focus:ring-blue-300
                     [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
          </div>
        </div>

        <!-- Label preview -->
        <div class="flex justify-center bg-gray-100 rounded-lg p-6 overflow-auto">
          <div :style="{ display: 'inline-block', zoom: zoom, lineHeight: 0 }">
            <iframe :srcdoc="previewHtml" scrolling="no"
              style="border:1px solid #bbb; display:block; pointer-events:none;"
              :style="{ width: previewWidth, height: previewHeight }" />
          </div>
        </div>
        <div class="flex items-center justify-center gap-1 mt-1">
          <span class="text-[10px] text-gray-400 mr-1">Zoom:</span>
          <button v-for="z in [1,2,3]" :key="z" @click="zoom = z"
            :class="zoom === z ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-300 hover:bg-gray-50'"
            class="text-[10px] font-semibold px-2 py-0.5 rounded transition-colors">
            {{ z }}×
          </button>
        </div>

        <!-- Print tips -->
        <div class="mt-3 flex items-start gap-2 px-3 py-2 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-700">
          <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <span>In the print dialog: set <strong>Margins → None</strong>, <strong>Scale → 100%</strong>, and <strong>Paper size</strong> to match your label ({{ currentSize.w }} × {{ currentSize.h }}).</span>
        </div>

        <div class="flex justify-end gap-2 mt-3">
          <button @click="$emit('close')" class="px-3 py-1.5 text-sm border rounded-lg text-gray-600 hover:bg-gray-50">Cancel</button>
          <button @click="doPrint"
            class="px-4 py-1.5 text-sm bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold">
            Print {{ qty }} Label{{ qty !== 1 ? 's' : '' }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import JsBarcode from 'jsbarcode'

const props = defineProps({
  product: { type: Object, required: true },
  initialQty: { type: Number, default: 1 },
})
const emit = defineEmits(['close'])

const LABEL_SIZES = [
  { label: '30×20mm', w: '30mm', h: '20mm', barcodeH: '9.5mm',  nameSize: '7pt' },
  { label: '40×20mm', w: '40mm', h: '20mm', barcodeH: '9.5mm',  nameSize: '8pt' },
  { label: '50×25mm', w: '50mm', h: '25mm', barcodeH: '12mm', nameSize: '8pt' },
  { label: '50×30mm', w: '50mm', h: '30mm', barcodeH: '15mm', nameSize: '9pt' },
  { label: '60×30mm', w: '60mm', h: '30mm', barcodeH: '15mm', nameSize: '9pt' },
  { label: '38×25mm', w: '38mm', h: '25mm', barcodeH: '12mm', nameSize: '7pt' },
]

const OPTS_KEY = 'barcode_print_opts'
function loadOpts() {
  try { return { labelSize: '40×20mm', twoUp: false, gap: 0, rowGap: 1, price: true, ...JSON.parse(localStorage.getItem(OPTS_KEY) || '{}') } }
  catch { return { labelSize: '40×20mm', twoUp: false, gap: 0, rowGap: 1, price: true } }
}

const opts        = reactive(loadOpts())
const qty         = ref(props.initialQty)
const zoom        = ref(2)
const previewHtml = ref('')
const SHOP_CACHE  = 'barcode_shop_name'
const shopName    = ref(localStorage.getItem(SHOP_CACHE) ?? '')

const currentSize    = computed(() => LABEL_SIZES.find(s => s.label === opts.labelSize) ?? LABEL_SIZES[1])
const previewWidth   = computed(() => opts.twoUp ? `calc(${currentSize.value.w} * 2 + ${opts.gap ?? 0}mm)` : currentSize.value.w)
const previewHeight  = computed(() => currentSize.value.h)

function saveOpts() { localStorage.setItem(OPTS_KEY, JSON.stringify({ labelSize: opts.labelSize, twoUp: opts.twoUp, gap: opts.gap, rowGap: opts.rowGap, price: opts.price })) }

// Label printers put down whole dots, so each bar is sized as an exact number of them
const PRINTER_DPI  = 203
const SHOP_STRIP   = 4   // mm, width of the vertical shop name
const QUIET_BARS   = 8   // blank space needed on each side, in thin-bar widths

function barcodeSvg(value) {
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
  JsBarcode(svg, String(value), { format: 'CODE128', width: 1, height: 72, margin: 0, displayValue: false })

  const bars      = parseFloat(svg.getAttribute('width'))   // total width in thin bars
  const available = parseFloat(currentSize.value.w) - (shopName.value ? SHOP_STRIP : 0)
  const dot       = 25.4 / PRINTER_DPI
  const dots      = Math.min(3, Math.floor(available / ((bars + QUIET_BARS * 2) * dot)))
  // Very long codes can't get 2 whole dots per bar: use all the width there is instead
  const width     = dots >= 2 ? bars * dots * dot : available - 4

  svg.setAttribute('preserveAspectRatio', 'none')
  svg.setAttribute('shape-rendering', 'crispEdges')
  svg.setAttribute('style', `width:${width.toFixed(3)}mm`)
  return svg.outerHTML
}

function labelHtml() {
  const p  = props.product
  const bv = p.barcode?.trim() || p.sku || ''
  if (!bv) return ''
  const bar      = barcodeSvg(bv)
  const safeName = (p.name ?? '').replace(/</g, '&lt;').replace(/>/g, '&gt;')
  const safeBv   = bv.replace(/</g, '&lt;').replace(/>/g, '&gt;')
  const nameLen  = (p.name ?? '').length
  const fs       = nameLen > 24 ? '5.5pt' : nameLen > 18 ? '6.5pt' : nameLen > 12 ? '7pt' : '8pt'
  const price    = Number(p.selling_price || 0).toLocaleString('en-LK', { minimumFractionDigits: 2 })
  const raw  = shopName.value
  const mid  = raw.lastIndexOf(' ', Math.ceil(raw.length / 2))
  const p1   = (mid > 0 ? raw.slice(0, mid) : raw).replace(/</g, '&lt;')
  const p2   = (mid > 0 ? raw.slice(mid + 1) : '').replace(/</g, '&lt;')
  const shopHtml = raw ? `<div class="shop-name"><span class="shop-line">${p1}</span>${p2 ? `<span class="shop-line">${p2}</span>` : ''}</div>` : ''
  return `<div class="label"><div class="label-main">
    <div class="name" style="font-size:${fs}">${safeName}</div>
    ${bar}
    <div class="sku">${safeBv}</div>
    ${opts.price ? `<div class="price">LKR ${price}</div>` : ''}
  </div>${shopHtml}</div>`
}

function pageHtml(body, count = 1) {
  const size = currentSize.value
  const lw = size.w, lh = size.h
  const twoUp  = opts.twoUp
  const gap    = twoUp ? (opts.gap ?? 0) : 0
  const rowGap = opts.rowGap ?? 2
  const pageW  = twoUp ? `calc(${lw} * 2 + ${gap}mm)` : lw
  const pageH  = `calc(${lh} + ${rowGap}mm)`
  const gapHtml = gap > 0 ? `<div style="width:${gap}mm;height:${lh};flex-shrink:0;"></div>` : ''
  const bodyHtml = twoUp
    ? Array(count).fill(`<div class="row">${body}${gapHtml}${body}</div>`).join('')
    : Array(count).fill(body).join('')
  return `<!doctype html><html><head><meta charset="utf-8"><style>
    @page{size:${pageW} ${pageH};margin:0;}
    *{box-sizing:border-box;margin:0;padding:0;}
    html,body{width:${pageW};margin:0;padding:0;background:#fff;font-family:Arial,Helvetica,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
    .row{display:flex;gap:0;width:${pageW};height:${lh};page-break-after:always;break-after:page;}
    .label{width:${lw};height:${lh};padding:0;display:flex;flex-direction:row;overflow:visible;box-sizing:border-box;}
    ${twoUp ? '' : '.label{page-break-after:always;break-after:page;}'}
    .label-main{flex:1;min-width:0;padding:0.8mm 0;display:flex;flex-direction:column;align-items:center;justify-content:space-between;overflow:hidden;}
    .shop-name{display:flex;flex-direction:row;align-items:center;justify-content:center;flex-shrink:0;gap:0;width:${SHOP_STRIP}mm;overflow:hidden;padding:0;}
    .shop-line{writing-mode:vertical-rl;text-orientation:mixed;transform:rotate(180deg);font-size:5pt;font-weight:700;letter-spacing:-0.2px;text-align:center;white-space:nowrap;overflow:hidden;color:#222;line-height:1;}
    .name{font-size:${size.nameSize};font-weight:700;width:100%;padding:0 1mm;text-align:center;line-height:1.2;flex-shrink:0;white-space:nowrap;overflow:hidden;}
    svg{height:${size.barcodeH};display:block;flex-shrink:0;margin:0 auto;}
    .sku{font-size:6pt;font-weight:700;letter-spacing:0.3px;text-align:center;margin-top:0.2mm;line-height:1;}
    .price{font-size:8pt;font-weight:700;text-align:center;line-height:1;margin-top:0.3mm;}
  </style></head><body>${bodyHtml}</body></html>`
}

function refresh() {
  saveOpts()
  previewHtml.value = pageHtml(labelHtml(), 1)
}

function doPrint() {
  const html = pageHtml(labelHtml(), qty.value)
  if (window.electronAPI?.printBarcode) {
    const size = currentSize.value
    const mmToMicrons = s => Math.round(parseFloat(s) * 1000)
    const wMm = opts.twoUp ? parseFloat(size.w) * 2 + (opts.gap ?? 0) : parseFloat(size.w)
    window.electronAPI.printBarcode(html, {
      width:  Math.round(wMm * 1000),
      height: mmToMicrons(size.h),
    })
    emit('close')
    return
  }
  const iframe = document.createElement('iframe')
  iframe.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;border:none;'
  document.body.appendChild(iframe)
  iframe.contentDocument.open()
  iframe.contentDocument.write(html)
  iframe.contentDocument.close()
  iframe.contentWindow.addEventListener('load', () => {
    iframe.contentWindow.print()
    setTimeout(() => document.body.removeChild(iframe), 2000)
  })
  emit('close')
}

onMounted(async () => {
  if (!props.product.barcode?.trim()) {
    try {
      const { data } = await axios.post(`/api/products/${props.product.id}/auto-barcode`)
      if (data.barcode) props.product.barcode = data.barcode
    } catch { /* ignore — labelHtml will fall back to SKU */ }
  }
  refresh()
  try {
    const { data } = await axios.get('/api/shop-branding')
    const name = data?.shop_name ?? ''
    if (name && name !== shopName.value) {
      shopName.value = name
      localStorage.setItem(SHOP_CACHE, name)
      refresh()
    }
  } catch { /* keep cached value */ }
})

watch(() => props.product, refresh)
</script>
