export async function fetchAllPaginatedItems(fetchPage, params = {}) {
  const requestedPerPage = Number(params.perPage) || 100
  const fetchResult = async (page, perPage = requestedPerPage) => {
    const result = await fetchPage({ ...params, page, perPage })
    if (result?.status !== 'success') {
      throw new Error(result?.message || 'تعذر تحميل جميع النتائج')
    }
    if (!Array.isArray(result.data?.items)) {
      throw new Error('استجابة النتائج غير صالحة')
    }
    return result
  }

  const firstPage = await fetchResult(1)
  const total = Number(firstPage.meta?.total)
  if (!Number.isSafeInteger(total) || total < 0) {
    throw new Error('تعذر تحديد عدد النتائج')
  }

  const serverPerPage = Number(firstPage.meta?.perPage)
  const perPage =
    Number.isSafeInteger(serverPerPage) && serverPerPage > 0 ? serverPerPage : requestedPerPage
  const pageCount = Math.ceil(total / perPage)
  const items = [...firstPage.data.items]

  for (let firstPageInBatch = 2; firstPageInBatch <= pageCount; firstPageInBatch += 5) {
    const lastPageInBatch = Math.min(firstPageInBatch + 4, pageCount)
    const results = await Promise.all(
      Array.from({ length: lastPageInBatch - firstPageInBatch + 1 }, (_, index) =>
        fetchResult(firstPageInBatch + index, perPage),
      ),
    )
    for (const result of results) {
      items.push(...result.data.items)
    }
  }

  return items
}
