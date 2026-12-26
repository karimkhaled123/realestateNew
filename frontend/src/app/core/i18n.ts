import { Service, computed, effect, inject, signal, DOCUMENT } from '@angular/core';
import { Currency, Lang } from './models';

const en = {
  tagline: 'Who sells it nearby, and for how much?',
  searchLabel: 'What are you looking for?',
  searchPlaceholder: 'Shawarma, pizza, fattoush…',
  search: 'Search',
  nearMe: 'Near me',
  usingLocation: 'Using your location',
  locationFailed: 'We could not get your location. Distances are from Hamra.',
  fromHamra: 'Distances are from Hamra',
  openNow: 'Open now',
  open: 'Open',
  closed: 'Closed',
  hoursUnknown: 'Hours not listed',
  distance: 'Distance',
  anyDistance: 'Any distance',
  maxPrice: 'Price up to',
  anyPrice: 'Any price',
  category: 'Kind of shop',
  allCategories: 'All shops',
  sortBy: 'Sort by',
  sortDistance: 'Distance',
  sortPrice: 'Lowest price',
  noResults: 'No shop here lists that yet',
  noResultsHint: 'Try a shorter word, another spelling, or fewer filters.',
  clearFilters: 'Clear filters',
  loadMore: 'Show more shops',
  loading: 'Loading…',
  loadFailed: 'This did not load. Check your connection and try again.',
  retry: 'Try again',
  checked: 'Checked',
  source: 'Source',
  sample: 'Sample',
  sampleNote: 'This is an invented example, not a real shop.',
  sampleBanner: 'Shops marked "Sample" are invented examples.',
  moreItems: 'more matching items',
  confirmPrice: 'Prices were seen on the date shown. Please confirm with the shop.',
  directions: 'Directions',
  website: 'Website',
  hours: 'Opening hours',
  noItems: 'No recently checked prices for this shop.',
  backToSearch: 'Back to search',
  reportPrice: 'Report price',
  reportTitle: 'What is wrong?',
  reportWrong: 'The price is different',
  reportGone: 'The shop no longer sells it',
  reportNewPrice: 'Price you saw (optional)',
  currency: 'Currency',
  send: 'Send',
  cancel: 'Cancel',
  thanksReport: 'Thank you. We will check it before changing the price.',
  tooMany: 'You have sent several of these already. Please try again tomorrow.',
  sendFailed: 'This was not sent. Please try again.',
  advertisement: 'Advertisement',
  terms: 'About the prices',
  privacy: 'Privacy',
  contact: 'Contact and shop owners',
  notFound: 'Page not found',
  results: 'Results',
  map: 'Map of results',
  requestKind: 'What do you need?',
  requestCorrection: 'Correct my shop',
  requestRemoval: 'Remove my shop',
  shopName: 'Shop name',
  yourContact: 'Your email or phone number',
  message: 'Details',
  thanksRequest: 'Thank you. We received your request.',
  requiredField: 'Please fill this in.',
};

export type Key = keyof typeof en;

const ar: Record<Key, string> = {
  tagline: 'من يبيع ما تبحث عنه، وبكم؟',
  searchLabel: 'عمّ تبحث؟',
  searchPlaceholder: 'شاورما، بيتزا، فتوش…',
  search: 'بحث',
  nearMe: 'بالقرب مني',
  usingLocation: 'نستخدم موقعك',
  locationFailed: 'تعذّر تحديد موقعك. المسافات محسوبة من الحمرا.',
  fromHamra: 'المسافات محسوبة من الحمرا',
  openNow: 'مفتوح الآن',
  open: 'مفتوح',
  closed: 'مغلق',
  hoursUnknown: 'ساعات العمل غير مذكورة',
  distance: 'المسافة',
  anyDistance: 'أي مسافة',
  maxPrice: 'السعر حتى',
  anyPrice: 'أي سعر',
  category: 'نوع المتجر',
  allCategories: 'كل المتاجر',
  sortBy: 'الترتيب',
  sortDistance: 'المسافة',
  sortPrice: 'السعر الأدنى',
  noResults: 'لا يوجد متجر يعرض هذا الصنف بعد',
  noResultsHint: 'جرّب كلمة أقصر أو تهجئة أخرى أو عدداً أقل من عوامل التصفية.',
  clearFilters: 'إزالة التصفية',
  loadMore: 'عرض المزيد من المتاجر',
  loading: 'جارٍ التحميل…',
  loadFailed: 'تعذّر التحميل. تحقّق من اتصالك وحاول مجدداً.',
  retry: 'حاول مجدداً',
  checked: 'تاريخ التحقّق',
  source: 'المصدر',
  sample: 'مثال',
  sampleNote: 'هذا مثال وهمي وليس متجراً حقيقياً.',
  sampleBanner: 'المتاجر التي تحمل كلمة «مثال» هي أمثلة وهمية.',
  moreItems: 'أصناف مطابقة أخرى',
  confirmPrice: 'الأسعار كما ظهرت في التاريخ المذكور. يُرجى التأكد من المتجر.',
  directions: 'الاتجاهات',
  website: 'الموقع الإلكتروني',
  hours: 'ساعات العمل',
  noItems: 'لا توجد أسعار تم التحقّق منها حديثاً لهذا المتجر.',
  backToSearch: 'العودة إلى البحث',
  reportPrice: 'أبلغ عن السعر',
  reportTitle: 'ما المشكلة؟',
  reportWrong: 'السعر مختلف',
  reportGone: 'لم يعد المتجر يبيعه',
  reportNewPrice: 'السعر الذي رأيته (اختياري)',
  currency: 'العملة',
  send: 'إرسال',
  cancel: 'إلغاء',
  thanksReport: 'شكراً لك. سنتحقّق قبل تغيير السعر.',
  tooMany: 'أرسلت عدة طلبات. يُرجى المحاولة غداً.',
  sendFailed: 'لم يتم الإرسال. يُرجى المحاولة مجدداً.',
  advertisement: 'إعلان',
  terms: 'عن الأسعار',
  privacy: 'الخصوصية',
  contact: 'التواصل وأصحاب المتاجر',
  notFound: 'الصفحة غير موجودة',
  results: 'النتائج',
  map: 'خريطة النتائج',
  requestKind: 'ماذا تحتاج؟',
  requestCorrection: 'تصحيح بيانات متجري',
  requestRemoval: 'إزالة متجري',
  shopName: 'اسم المتجر',
  yourContact: 'بريدك الإلكتروني أو رقم هاتفك',
  message: 'التفاصيل',
  thanksRequest: 'شكراً لك. استلمنا طلبك.',
  requiredField: 'يُرجى ملء هذا الحقل.',
};

const dictionaries: Record<Lang, Record<Key, string>> = { en, ar };

@Service()
export class I18n {
  readonly lang = signal<Lang>('en');
  readonly t = computed(() => dictionaries[this.lang()]);

  // Latin digits in both languages, as on most menus in Lebanon
  private readonly locale = computed(() => (this.lang() === 'ar' ? 'ar-LB-u-nu-latn' : 'en-GB'));

  constructor() {
    const root = inject(DOCUMENT).documentElement;
    effect(() => {
      root.lang = this.lang();
      root.dir = this.lang() === 'ar' ? 'rtl' : 'ltr';
    });
  }

  /** Picks the English or Arabic version of a field, such as name_en or name_ar. */
  pick<K extends string>(record: Record<`${K}_${Lang}`, string>, field: K): string {
    return record[`${field}_${this.lang()}`];
  }

  price(amount: number, currency: Currency): string {
    if (currency === 'USD') {
      return `$${amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }
    const number = amount.toLocaleString('en-US', { maximumFractionDigits: 0 });
    return this.lang() === 'ar' ? `${number} ل.ل.` : `${number} LBP`;
  }

  distance(km: number): string {
    const ar = this.lang() === 'ar';
    return km < 1
      ? `${Math.round(km * 100) * 10} ${ar ? 'م' : 'm'}`
      : `${km.toFixed(1)} ${ar ? 'كم' : 'km'}`;
  }

  date(isoDate: string): string {
    return new Date(`${isoDate}T12:00:00`).toLocaleDateString(this.locale(), {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    });
  }

  weekday(day: number): string {
    // 4 January 2026 was a Sunday
    return new Date(2026, 0, 4 + day).toLocaleDateString(this.locale(), { weekday: 'long' });
  }
}
