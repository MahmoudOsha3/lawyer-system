<template>
  <Head title="إدارة الاشتراكات" />

  <div dir="rtl" class="min-h-screen bg-slate-50 text-slate-800" @keydown.esc.window="closeModals">
    <header class="bg-gradient-to-l from-slate-950 via-slate-900 to-indigo-950 text-white">
      <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-5 px-4 py-8 sm:px-8">
        <div>
          <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-bold text-indigo-200">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            لوحة إدارة النظام
          </div>
          <h1 class="text-3xl font-black tracking-tight sm:text-4xl">الاشتراكات والمكاتب</h1>
          <p class="mt-2 text-sm text-slate-300">تابع حالة الاشتراكات وافتح تفاصيل كل مكتب من مكان واحد.</p>
        </div>

        <div class="flex items-center gap-3">
          <button type="button" @click="openPasswordModal"
            class="rounded-xl border border-white/15 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/10">
            تغيير كلمة المرور
          </button>
          <button type="button" @click="showCreateModal = true"
            class="rounded-xl bg-indigo-400 px-5 py-3 text-sm font-black text-slate-950 shadow-lg shadow-indigo-950/30 transition hover:bg-indigo-300">
            <span class="ml-2 text-lg">+</span>
            إضافة Workspace
          </button>
          <Link href="/logout" method="post" as="button"
            class="rounded-xl border border-white/15 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/10">
            خروج
          </Link>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-8">
      <div v-if="page.props.flash?.success"
        class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">
        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100">✓</span>
        {{ page.props.flash.success }}
      </div>

      <section class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-bold text-slate-500">إجمالي الاشتراكات</p>
              <p class="mt-3 text-3xl font-black text-slate-900">{{ workspaces.length }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-xl text-indigo-600">▦</span>
          </div>
          <p class="mt-3 text-xs text-slate-400">كل المكاتب المسجلة على النظام</p>
        </article>

        <article class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-bold text-slate-500">اشتراكات مدفوعة</p>
              <p class="mt-3 text-3xl font-black text-emerald-700">{{ paidCount }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600">✓</span>
          </div>
          <p class="mt-3 text-xs text-slate-400">مكاتب حالتها مدفوع</p>
        </article>

        <article class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-bold text-slate-500">بانتظار الدفع</p>
              <p class="mt-3 text-3xl font-black text-amber-700">{{ unpaidCount }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-xl text-amber-600">◷</span>
          </div>
          <p class="mt-3 text-xs text-slate-400">مكاتب حالتها غير مدفوع</p>
        </article>

        <article class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-bold text-slate-500">مكاتب موقوفة</p>
              <p class="mt-3 text-3xl font-black text-rose-700">{{ suspendedCount }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-50 text-xl text-rose-600">Ⅱ</span>
          </div>
          <p class="mt-3 text-xs text-slate-400">ممنوعة من دخول النظام</p>
        </article>
      </section>

      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-5 sm:px-6">
          <div>
            <h2 class="text-lg font-black text-slate-900">كل الـ Workspaces</h2>
            <p class="mt-1 text-sm text-slate-500">{{ filteredWorkspaces.length }} مكتب ظاهر</p>
          </div>
          <label class="relative w-full sm:max-w-xs">
            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400">⌕</span>
            <input v-model="search" type="search" placeholder="ابحث باسم المكتب أو المستخدم"
              class="w-full rounded-xl border-slate-200 bg-slate-50 py-2.5 pr-9 text-sm placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-indigo-100">
          </label>
        </div>

        <div v-if="filteredWorkspaces.length" class="overflow-x-auto">
          <table class="w-full min-w-[760px] text-right">
            <thead class="bg-slate-50 text-xs font-bold text-slate-500">
              <tr>
                <th class="px-6 py-4">المكتب</th>
                <th class="px-6 py-4">المسؤول</th>
                <th class="px-6 py-4">المستخدمون</th>
                <th class="px-6 py-4">القضايا</th>
                <th class="px-6 py-4">حالة الاشتراك</th>
                <th class="px-6 py-4">تاريخ الإنشاء</th>
                <th class="px-6 py-4 text-center">التفاصيل</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="workspace in filteredWorkspaces" :key="workspace.id" class="transition hover:bg-slate-50/80">
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 font-black text-indigo-700">
                      {{ workspace.name.slice(0, 1) }}
                    </span>
                    <div>
                      <p class="font-black text-slate-800">{{ workspace.name }}</p>
                      <p class="mt-0.5 text-xs text-slate-400">Workspace #{{ workspace.id }}</p>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <p class="text-sm font-bold text-slate-700">{{ firstUser(workspace)?.name || '—' }}</p>
                  <p class="mt-1 text-xs text-slate-400">{{ firstUser(workspace)?.email || 'لا يوجد مسؤول' }}</p>
                </td>
                <td class="px-6 py-4 text-sm font-bold text-slate-700">{{ workspace.users.length }}</td>
                <td class="px-6 py-4 text-sm font-bold text-slate-700">{{ workspace.cases_count }}</td>
                <td class="px-6 py-4">
                  <span class="rounded-full px-3 py-1.5 text-xs font-black" :class="statusClass(workspace.status)">
                    {{ statusLabel(workspace.status) }}
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-500">{{ formatDate(workspace.created_at) }}</td>
                <td class="px-6 py-4 text-center">
                  <button type="button" @click="openDetails(workspace)"
                    class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-black text-indigo-700 transition hover:border-indigo-200 hover:bg-indigo-50">
                    فتح التفاصيل
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="px-6 py-16 text-center">
          <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400">⌕</span>
          <p class="mt-4 font-black text-slate-700">{{ workspaces.length ? 'لا توجد نتائج مطابقة' : 'لا توجد Workspaces حتى الآن' }}</p>
          <p class="mt-1 text-sm text-slate-400">{{ workspaces.length ? 'جرّب البحث باسم مختلف.' : 'ابدأ بإضافة أول مكتب للنظام.' }}</p>
          <button v-if="!workspaces.length" type="button" @click="showCreateModal = true"
            class="mt-5 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-700">
            إضافة Workspace
          </button>
        </div>
      </section>
    </main>

    <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
      @click.self="showCreateModal = false">
      <section role="dialog" aria-modal="true" aria-labelledby="create-title"
        class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
          <div>
            <h2 id="create-title" class="text-xl font-black text-slate-900">إضافة Workspace جديد</h2>
            <p class="mt-1 text-sm text-slate-500">أنشئ المكتب وحساب المسؤول الأول.</p>
          </div>
          <button type="button" aria-label="إغلاق" @click="showCreateModal = false"
            class="rounded-lg px-3 py-1 text-2xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-700">×</button>
        </div>

        <form class="grid gap-4 p-6 sm:grid-cols-2" @submit.prevent="createWorkspace">
          <label class="text-sm font-bold text-slate-700">
            اسم المكتب
            <input v-model="createForm.name" required maxlength="255" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
            <span v-if="createForm.errors.name" class="mt-1 block text-xs text-rose-600">{{ createForm.errors.name }}</span>
          </label>
          <label class="text-sm font-bold text-slate-700">
            حالة الاشتراك
            <select v-model="createForm.status" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
              <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
            <span v-if="createForm.errors.status" class="mt-1 block text-xs text-rose-600">{{ createForm.errors.status }}</span>
          </label>
          <div class="border-t border-slate-100 pt-4 sm:col-span-2">
            <h3 class="font-black text-slate-800">بيانات مسؤول المكتب</h3>
          </div>
          <label class="text-sm font-bold text-slate-700">
            الاسم
            <input v-model="createForm.owner_name" required maxlength="255" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
            <span v-if="createForm.errors.owner_name" class="mt-1 block text-xs text-rose-600">{{ createForm.errors.owner_name }}</span>
          </label>
          <label class="text-sm font-bold text-slate-700">
            البريد الإلكتروني
            <input v-model="createForm.owner_email" required type="email" maxlength="255" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
            <span v-if="createForm.errors.owner_email" class="mt-1 block text-xs text-rose-600">{{ createForm.errors.owner_email }}</span>
          </label>
          <label class="text-sm font-bold text-slate-700 sm:col-span-2">
            كلمة مرور أولية (8 أحرف على الأقل)
            <input v-model="createForm.owner_password" required type="password" minlength="8" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
            <span v-if="createForm.errors.owner_password" class="mt-1 block text-xs text-rose-600">{{ createForm.errors.owner_password }}</span>
          </label>
          <div class="flex justify-end gap-3 border-t border-slate-100 pt-5 sm:col-span-2">
            <button type="button" @click="showCreateModal = false"
              class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">إلغاء</button>
            <button type="submit" :disabled="createForm.processing"
              class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-black text-white hover:bg-indigo-700 disabled:opacity-50">
              {{ createForm.processing ? 'جارٍ الإنشاء...' : 'إنشاء المكتب' }}
            </button>
          </div>
        </form>
      </section>
    </div>

    <div v-if="showPasswordModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
      @click.self="closePasswordModal">
      <section role="dialog" aria-modal="true" aria-labelledby="password-title"
        class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
          <div>
            <h2 id="password-title" class="text-xl font-black text-slate-900">تغيير كلمة مرور حساب الإدارة</h2>
            <p class="mt-1 text-sm text-slate-500">أدخل كلمة المرور الحالية ثم اختر كلمة مرور جديدة.</p>
          </div>
          <button type="button" aria-label="إغلاق" @click="closePasswordModal"
            class="rounded-lg px-3 py-1 text-2xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-700">×</button>
        </div>

        <form class="space-y-4 p-6" @submit.prevent="changePassword">
          <label class="block text-sm font-bold text-slate-700">
            كلمة المرور الحالية
            <input v-model="passwordForm.current_password" required type="password" autocomplete="current-password"
              class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
            <span v-if="passwordForm.errors.current_password" class="mt-1 block text-xs text-rose-600">
              {{ passwordForm.errors.current_password }}
            </span>
          </label>
          <label class="block text-sm font-bold text-slate-700">
            كلمة المرور الجديدة
            <input v-model="passwordForm.password" required type="password" minlength="8" autocomplete="new-password"
              class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
            <span v-if="passwordForm.errors.password" class="mt-1 block text-xs text-rose-600">
              {{ passwordForm.errors.password }}
            </span>
          </label>
          <label class="block text-sm font-bold text-slate-700">
            تأكيد كلمة المرور الجديدة
            <input v-model="passwordForm.password_confirmation" required type="password" minlength="8" autocomplete="new-password"
              class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
          </label>
          <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <button type="button" @click="closePasswordModal"
              class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">
              إلغاء
            </button>
            <button type="submit" :disabled="passwordForm.processing"
              class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-black text-white hover:bg-indigo-700 disabled:opacity-50">
              {{ passwordForm.processing ? 'جارٍ التحديث...' : 'حفظ كلمة المرور' }}
            </button>
          </div>
        </form>
      </section>
    </div>

    <div v-if="selectedWorkspace" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
      @click.self="selectedWorkspaceId = null">
      <section role="dialog" aria-modal="true" aria-labelledby="details-title"
        class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-slate-50 shadow-2xl">
        <div class="sticky top-0 z-10 flex items-start justify-between border-b border-slate-100 bg-white px-6 py-5">
          <div class="flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-lg font-black text-indigo-700">
              {{ selectedWorkspace.name.slice(0, 1) }}
            </span>
            <div>
              <h2 id="details-title" class="text-xl font-black text-slate-900">{{ selectedWorkspace.name }}</h2>
              <p class="mt-1 text-xs text-slate-500">Workspace #{{ selectedWorkspace.id }} · أُنشئ في {{ formatDate(selectedWorkspace.created_at) }}</p>
            </div>
          </div>
          <button type="button" aria-label="إغلاق" @click="selectedWorkspaceId = null"
            class="rounded-lg px-3 py-1 text-2xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-700">×</button>
        </div>

        <div class="space-y-5 p-5 sm:p-6">
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div v-for="metric in workspaceMetrics" :key="metric.label" class="rounded-xl border border-slate-100 bg-white p-3">
              <p class="text-xs font-bold text-slate-400">{{ metric.label }}</p>
              <p class="mt-1 text-xl font-black text-slate-800">{{ metric.value(selectedWorkspace) }}</p>
            </div>
          </div>

          <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
              <h3 class="mb-4 font-black text-slate-900">بيانات المكتب والاشتراك</h3>
              <form class="space-y-4" @submit.prevent="saveWorkspace">
                <label class="block text-sm font-bold text-slate-700">
                  اسم المكتب
                  <input v-model="detailsForm.name" required maxlength="255" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
                  <span v-if="detailsForm.errors.name" class="mt-1 block text-xs text-rose-600">{{ detailsForm.errors.name }}</span>
                </label>
                <label class="block text-sm font-bold text-slate-700">
                  حالة الاشتراك
                  <select v-model="detailsForm.status" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50">
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                  </select>
                  <span v-if="detailsForm.errors.status" class="mt-1 block text-xs text-rose-600">{{ detailsForm.errors.status }}</span>
                </label>
                <div v-if="selectedWorkspace.office_details" class="space-y-1 rounded-xl bg-slate-50 p-3 text-xs text-slate-500">
                  <p v-if="selectedWorkspace.office_details.office_email">البريد: {{ selectedWorkspace.office_details.office_email }}</p>
                  <p v-if="selectedWorkspace.office_details.office_phone">الهاتف: {{ selectedWorkspace.office_details.office_phone }}</p>
                  <p v-if="selectedWorkspace.office_details.address">العنوان: {{ selectedWorkspace.office_details.address }}</p>
                </div>
                <button type="submit" :disabled="detailsForm.processing"
                  class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-black text-white hover:bg-indigo-700 disabled:opacity-50">
                  حفظ بيانات الاشتراك
                </button>
              </form>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
              <h3 class="mb-4 font-black text-slate-900">مستخدمو المكتب ({{ selectedWorkspace.users.length }})</h3>
              <ul v-if="selectedWorkspace.users.length" class="max-h-48 space-y-2 overflow-y-auto">
                <li v-for="user in selectedWorkspace.users" :key="user.id" class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2">
                  <span class="text-sm font-bold text-slate-700">{{ user.name }}</span>
                  <span class="break-all text-xs text-slate-500">{{ user.email }}</span>
                </li>
              </ul>
              <p v-else class="rounded-lg bg-slate-50 p-3 text-sm text-slate-500">لا يوجد مستخدمون.</p>

              <form class="mt-5 space-y-3 border-t border-slate-100 pt-4" @submit.prevent="addUser">
                <h4 class="text-sm font-black text-slate-800">إضافة مستخدم</h4>
                <input v-model="memberForm.name" required maxlength="255" placeholder="الاسم"
                  class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm">
                <input v-model="memberForm.email" required type="email" maxlength="255" placeholder="البريد الإلكتروني"
                  class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm">
                <input v-model="memberForm.password" required type="password" minlength="8" placeholder="كلمة المرور الأولية"
                  class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm">
                <p v-if="memberError" class="text-xs text-rose-600">{{ memberError }}</p>
                <button type="submit" :disabled="memberForm.processing"
                  class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-black text-slate-700 hover:bg-slate-50 disabled:opacity-50">
                  {{ memberForm.processing ? 'جارٍ الإضافة...' : 'إضافة المستخدم للمكتب' }}
                </button>
              </form>
            </section>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
  workspaces: { type: Array, required: true },
  statuses: { type: Array, required: true },
})

const page = usePage()
const search = ref('')
const showCreateModal = ref(false)
const showPasswordModal = ref(false)
const selectedWorkspaceId = ref(null)
const selectedWorkspace = computed(() => props.workspaces.find((workspace) => workspace.id === selectedWorkspaceId.value) || null)

const createForm = useForm({
  name: '',
  owner_name: '',
  owner_email: '',
  owner_password: '',
  status: 'unpaid',
})
const detailsForm = useForm({ name: '', status: 'unpaid' })
const memberForm = useForm({ name: '', email: '', password: '' })
const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const filteredWorkspaces = computed(() => {
  const term = search.value.trim().toLocaleLowerCase()
  if (!term) return props.workspaces

  return props.workspaces.filter((workspace) =>
    workspace.name.toLocaleLowerCase().includes(term)
    || workspace.users.some((user) =>
      user.name.toLocaleLowerCase().includes(term)
      || user.email.toLocaleLowerCase().includes(term)
    )
  )
})

const paidCount = computed(() => props.workspaces.filter((workspace) => workspace.status === 'paid').length)
const unpaidCount = computed(() => props.workspaces.filter((workspace) => workspace.status === 'unpaid').length)
const suspendedCount = computed(() => props.workspaces.filter((workspace) => workspace.status === 'suspended').length)

const workspaceMetrics = [
  { label: 'المستخدمون', value: (workspace) => workspace.users.length },
  { label: 'الموكلون', value: (workspace) => workspace.clients_count },
  { label: 'القضايا', value: (workspace) => workspace.cases_count },
  { label: 'الجلسات', value: (workspace) => workspace.sessions_count },
  { label: 'المدفوعات', value: (workspace) => workspace.payments_count },
  { label: 'الملفات', value: (workspace) => workspace.files_count },
]

const statusNames = {
  paid: 'مدفوع',
  unpaid: 'غير مدفوع',
  suspended: 'موقوف',
}

const statusLabel = (status) => statusNames[status] || status

const statusClass = (status) => ({
  paid: 'bg-emerald-50 text-emerald-700',
  unpaid: 'bg-amber-50 text-amber-700',
  suspended: 'bg-rose-50 text-rose-700',
}[status] || 'bg-slate-100 text-slate-600')

const firstUser = (workspace) => workspace.users[0] || null

const formatDate = (date) => new Date(date).toLocaleDateString('ar-EG', {
  year: 'numeric',
  month: 'short',
  day: 'numeric',
})

const closeModals = () => {
  showCreateModal.value = false
  selectedWorkspaceId.value = null
  closePasswordModal()
}

const openPasswordModal = () => {
  passwordForm.reset()
  passwordForm.clearErrors()
  showPasswordModal.value = true
}

const closePasswordModal = () => {
  showPasswordModal.value = false
  passwordForm.reset()
  passwordForm.clearErrors()
}

const openDetails = (workspace) => {
  selectedWorkspaceId.value = workspace.id
  detailsForm.name = workspace.name
  detailsForm.status = workspace.status
  detailsForm.clearErrors()
  memberForm.reset()
}

const createWorkspace = () => {
  createForm.post('/admin/workspaces', {
    onSuccess: () => {
      showCreateModal.value = false
      createForm.reset()
      createForm.status = 'unpaid'
    },
  })
}

const saveWorkspace = () => {
  if (!selectedWorkspace.value) return

  detailsForm.put(`/admin/workspaces/${selectedWorkspace.value.id}`, {
    preserveScroll: true,
  })
}

const addUser = () => {
  if (!selectedWorkspace.value) return

  memberForm.post(`/admin/workspaces/${selectedWorkspace.value.id}/users`, {
    preserveScroll: true,
    onSuccess: () => memberForm.reset(),
  })
}

const changePassword = () => {
  passwordForm.put('/admin/password', {
    preserveScroll: true,
    onSuccess: closePasswordModal,
  })
}

const memberError = computed(() =>
  memberForm.errors.name || memberForm.errors.email || memberForm.errors.password
)
</script>
