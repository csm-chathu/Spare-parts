import { ref } from 'vue'

/**
 * Reusable print composable.
 * Usage:
 *   const { printing, printElement } = usePrint()
 *   printElement('receipt-wrapper')           // 80mm POS (default)
 *   printElement('customer-bill-wrapper')     // 80mm POS
 *   printElement('some-id', 'A4')             // A4 when needed
 */
export function usePrint() {
  const printing = ref(false)

  async function printElement(elementId, pageSize = '80mm auto') {
    printing.value = true

    document.querySelector('#dyn-page-style')?.remove()
    const s = document.createElement('style')
    s.id = 'dyn-page-style'
    s.textContent = `@media print { @page { size: ${pageSize}; margin: 0; } }`
    document.head.appendChild(s)

    document.body.dataset.printTarget = elementId
    window.addEventListener('afterprint', () => {
      delete document.body.dataset.printTarget
      printing.value = false
    }, { once: true })

    if (window.electronAPI?.printReceipt) {
      await window.electronAPI.printReceipt('pos')
      return
    }
    window.print()
  }

  return { printing, printElement }
}
