export function isValidAccountingPeriodRange(startDate, endDate) {
  return Boolean(startDate && endDate && endDate >= startDate)
}

export function formatAccountingPeriodDate(value) {
  return value ? String(value).slice(0, 10) : '—'
}
