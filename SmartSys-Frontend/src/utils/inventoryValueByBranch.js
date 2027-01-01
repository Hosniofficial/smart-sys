const toNumber = (value) => {
  const number = Number(value ?? 0)
  return Number.isFinite(number) ? number : 0
}

export const normalizeInventoryValueBranchRow = (row) => {
  const rawId = row.branchId ?? row.branch_id ?? row.id
  const rawActive = row.active ?? row.isActive ?? row.is_active

  return {
    ...row,
    branchId: rawId === null || rawId === undefined || rawId === '' ? null : toNumber(rawId),
    branchName: row.branchName ?? row.branch_name ?? '—',
    branchLocation: row.branchLocation ?? row.branch_location ?? row.location ?? '',
    isActive:
      rawActive === null ||
      rawActive === undefined ||
      rawActive === true ||
      Number(rawActive) === 1,
    itemsCount: toNumber(row.itemsCount ?? row.items_count),
    lowStockCount: toNumber(row.lowStockCount ?? row.low_stock_count),
    outOfStockCount: toNumber(row.outOfStockCount ?? row.out_of_stock_count),
    totalQty: toNumber(row.totalQty ?? row.total_qty),
    totalValue: toNumber(row.totalValue ?? row.total_value),
  }
}
