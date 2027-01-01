export const isCancelledCashVoucher = (voucher) =>
  String(voucher?.status ?? '')
    .trim()
    .toLowerCase() === 'cancelled'

export const summarizeCashVouchers = (vouchers) => {
  let totalIn = 0
  let totalOut = 0

  for (const voucher of vouchers ?? []) {
    if (isCancelledCashVoucher(voucher)) continue

    const amount = Number(voucher.amount) || 0
    if (voucher.type === 'receipt' || voucher.type === 'قبض') totalIn += amount
    else if (voucher.type === 'payment' || voucher.type === 'صرف') totalOut += amount
  }

  return { totalIn, totalOut, balance: totalIn - totalOut }
}
