const actionCategories = {
  create: ['create', 'add'],
  update: ['update'],
  delete: ['delete'],
  login: ['login'],
  logout: ['logout'],
}

export const getAuditActionCategory = (action) => {
  const value = String(action || '')
    .trim()
    .toLowerCase()

  for (const [category, roots] of Object.entries(actionCategories)) {
    if (
      roots.some(
        (root) => value === root || value.endsWith(`${root}d`) || value.endsWith(`${root}ed`),
      )
    ) {
      return category
    }
  }

  return 'other'
}
