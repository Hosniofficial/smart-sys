const hasReference = (value) => String(value ?? '').trim() !== ''

export const isOpeningBalanceRowReady = (row) => {
  if (!row) return false

  const hasBranch = Number(row.branchId) > 0 || hasReference(row.branchCode)
  const hasProduct =
    Number(row.productId) > 0 ||
    hasReference(row.productCode) ||
    hasReference(row.barcode) ||
    hasReference(row.productCodeOrBarcode)
  const quantity = Number(row.quantity)
  const cost = Number(row.cost)

  return (
    hasBranch &&
    hasProduct &&
    Number.isFinite(quantity) &&
    quantity > 0 &&
    Number.isFinite(cost) &&
    cost >= 0
  )
}

export const canCommitOpeningBalanceRows = (rows) =>
  Array.isArray(rows) && rows.length > 0 && rows.every(isOpeningBalanceRowReady)
