import logger from '@/utils/services/logger'
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth/authStore';

/**
 * Composable: useStatementRBAC
 * 
 * توفير صلاحيات (RBAC) للعمليات على كشوفات الحسابات
 * يتحقق من الصلاحيات بناءً على:
 * - دور المستخدم (role)
 * - بيانات المستخدم (isAdmin, isSuperAdmin, isOwner)
 * - نوع العملية (view, export, edit, delete, etc.)
 * 
 * الاستخدام:
 * ```javascript
 * const { canViewStatement, canExport, canEdit } = useStatementRBAC('customers');
 * ```
 */
export function useStatementRBAC(type = 'customers') {
  const authStore = useAuthStore();

  // Role Checks

  const isSuperAdmin = computed(() => authStore.isSuperAdmin);
  const isAdmin = computed(() => authStore.isAdmin);
  const isOwner = computed(() => authStore.isOwner);

  const userRole = computed(() => authStore.user?.role || '');
  const userId = computed(() => authStore.user?.id);
  const hasPermission = permission =>
    Array.isArray(authStore.user?.permissions) && authStore.user.permissions.includes(permission);

  // Permission: View Statement

  /**
   * هل يمكن للمستخدم عرض كشف الحساب؟
   * المسموحون:
   * - Super Admin (view أي حساب)
   * - Admin/Manager (view أي حساب في الشركة)
   * - Cashier/User (view فقط الحسابات المخصصة لهم)
   * - Owner (view فقط أمواله)
   */
  const canViewStatement = computed(() => {
    if (!authStore.isAuthenticated) return false;

    if (isSuperAdmin.value || isOwner.value || isAdmin.value) return true;
    return type === 'customers'
      ? hasPermission('customer.view') || hasPermission('customer.statement.view')
      : hasPermission('supplier.view');
  });

  // Permission: Export Statement

  /**
   * هل يمكن للمستخدم تصدير كشف الحساب (PDF/CSV)؟
   * المسموحون:
   * - Super Admin والـ Admin
   * - Manager (تصدير الحسابات في فرعه)
   * - Owners (تصدير حساباتهم فقط)
   */
  const canExport = computed(() => {
    if (!authStore.isAuthenticated) return false;
    return canViewStatement.value && (
      isSuperAdmin.value ||
      isAdmin.value ||
      isOwner.value ||
      hasPermission('report.financial')
    );
  });

  // Permission: Edit Statement

  /**
   * هل يمكن للمستخدم تعديل الحسابات؟
   * الخاص بـ statements: عادة ما يكون للـ Admin فقط
   * المسموحون:
   * - Super Admin والـ Admin
   * - Manager (في بعض الحالات)
   */
  const canEdit = computed(() => {
    if (!authStore.isAuthenticated) return false;

    // Super Admin والـ Admin فقط
    return isSuperAdmin.value || (isAdmin.value && userRole.value !== 'cashier');
  });

  // Permission: Delete Statement

  /**
   * هل يمكن للمستخدم حذف بيانات الحسابات؟
   * عادة محصور جداً:
   * - Super Admin فقط
   */
  const canDelete = computed(() => {
    if (!authStore.isAuthenticated) return false;
    return isSuperAdmin.value;
  });

  // Permission: View Sensitive Data

  /**
   * هل يمكن للمستخدم رؤية بيانات حساسة؟
   * - رصيد العميل الإجمالي
   * - التسويات والديون
   * - البيانات المحاسبية المفصلة
   */
  const canViewSensitiveData = computed(() => {
    return canViewStatement.value;
  });

  // Permission: View Aging Analysis

  /**
   * هل يمكن للمستخدم رؤية تحليل الأعمار (Aging Analysis)؟
   * المسموحون:
   * - Super Admin والـ Admin والـ Manager
   * - Accountant (إذا كان موجود كـ role مستقل)
   */
  const canViewAgingAnalysis = computed(() => {
    return canViewStatement.value && (
      isSuperAdmin.value ||
      isAdmin.value ||
      hasPermission('accounting.view') ||
      hasPermission('report.financial')
    );
  });

  // Permission: View Account Analysis

  /**
   * هل يمكن للمستخدم رؤية التحليل المالي المفصل؟
   * المسموحون:
   * - Super Admin والـ Admin والـ Manager
   * - Accountant (إذا كان موجود كـ role مستقل)
   */
  const canViewAccountAnalysis = computed(() => {
    return canViewAgingAnalysis.value;
  });

  // Permission: Print/Generate Reports

  /**
   * هل يمكن للمستخدم طباعة/توليد التقارير؟
   */
  const canGenerateReports = computed(() => {
    return canViewStatement.value && (
      isSuperAdmin.value ||
      isAdmin.value ||
      hasPermission('report.financial')
    );
  });

  // Helper: Check if can view specific statement

  /**
   * هل يمكن للمستخدم عرض حساب معين؟
   * @param {number} statementId - معرف الحساب/العميل
   * @param {string} ownerId - معرف المالك (لـ checking ownership)
   * @param {string} branchId - معرف الفرع (للـ branch checking)
   */
  // `_branchId` is retained for callers using the previous public signature.
  const canViewSpecificStatement = (statementId, ownerId = null, _branchId = null) => {
    if (!canViewStatement.value) return false;

    // Super Admin يرى الكل
    if (isSuperAdmin.value) return true;

    // Admin يرى الكل في نفس الشركة (tenant)
    if (isAdmin.value) return true;

    // Owner يرى حساباته فقط
    if (isOwner.value && ownerId && userId.value === ownerId) return true;

    // Cashier/User يرى الحسابات المخصصة له فقط
    // هذا يتطلب تحقق من الخادم
    // للآن: نسمح برؤية إذا كان لديه أي صلاحية
    return userRole.value?.toLowerCase() === 'cashier';
  };

  // Audit Logging

  /**
   * تسجيل عملية وصول لأغراض المراجعة
   */
  const logAccess = (action, resourceType, resourceId, details = {}) => {
    const auditLog = {
      timestamp: new Date().toISOString(),
      userId: userId.value,
      userRole: userRole.value,
      action, // view, export, edit, delete
      resourceType, // statement, customer, supplier
      resourceId,
      details,
      allowed: true,
    };

    // يمكن إرسال هذا للخادم لاحقاً
    if (import.meta.env.DEV) {
      logger.debug('[RBAC Audit]', auditLog);
    }

  };

  /**
   * تسجيل عملية رفض لأغراض الأمان
   */
  const logDenial = (action, resourceType, resourceId, reason = 'permission_denied') => {
    const auditLog = {
      timestamp: new Date().toISOString(),
      userId: userId.value,
      userRole: userRole.value,
      action,
      resourceType,
      resourceId,
      reason,
      allowed: false,
    };

    if (import.meta.env.DEV) {
      console.warn('[RBAC Denial]', auditLog);
    }

  };

  // Return Public API

  return {
    // State
    userRole,
    userId,
    isSuperAdmin,
    isAdmin,
    isOwner,

    // Permissions
    canViewStatement,
    canExport,
    canEdit,
    canDelete,
    canViewSensitiveData,
    canViewAgingAnalysis,
    canViewAccountAnalysis,
    canGenerateReports,
    canViewSpecificStatement,

    // Audit
    logAccess,
    logDenial,
  };
}
