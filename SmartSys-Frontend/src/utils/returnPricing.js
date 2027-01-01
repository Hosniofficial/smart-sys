export function getReturnInvoiceTotal(invoice) {
  if (invoice.grandTotal !== null && invoice.grandTotal !== undefined) {
    return Number(invoice.grandTotal)
  }

  const netTotal = invoice.netTotalAmount ?? invoice.totalAmount ?? 0
  return Number(netTotal) + Number(invoice.taxAmount ?? 0)
}

export function getReturnUnitPrice(type, item) {
  const quantity = Number(item.quantity || 0)
  const sourceAmount =
    type === 'sales'
      ? Number(item.netTotal ?? item.subtotal ?? 0)
      : Math.max(0, Number(item.subtotal || 0) - Number(item.taxAmount || 0))

  return quantity > 0 ? sourceAmount / quantity : 0
}
