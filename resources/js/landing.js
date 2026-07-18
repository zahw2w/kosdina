// ====================== CONFIG & STATIC DATA ======================
const STATIC_DATA = {
  phoneListings: [
    { id: 1, title: 'وام مسکن - بانک ملت', score: 850, price: 120000000, color: 'bg-red-400' },
    { id: 2, title: 'وام خودرو - بانک صادرات', score: 720, price: 85000000, color: 'bg-blue-400' },
    { id: 3, title: 'وام شخصی - بانک ملی', score: 810, price: 65000000, color: 'bg-amber-400' },
  ],

  steps: [
    { n: 1, title: 'ثبت نام', desc: 'ثبت نام به عنوان سرمایه گذار یا متقاضی را انتخاب کنید', icon: '...' },
    { n: 2, title: 'انتخاب امتیاز', desc: 'امتیاز وام مورد نظر خود را انتخاب کنید', icon: '...' },
    { n: 3, title: 'تماس و توافق', desc: 'با فروشنده تماس بگیرید و شرایط را توافق کنید', icon: '...' },
    { n: 4, title: 'انتقال رسمی', desc: 'انتقال امتیاز از طریق مراجع رسمی بانک', icon: '...' },
    { n: 5, title: 'دریافت وام', desc: 'با امتیاز بالاتر، سریع‌تر وام خود را دریافت کنید', icon: '...' },
  ],

  whyUs: [
    { title: 'شفافیت کامل', desc: 'تمامی معاملات شفاف و قابل پیگیری', icon: '...' },
    { title: 'انتقال امن', desc: 'انتقال امتیاز از طریق مراجع رسمی بانک', icon: '...' },
    { title: 'تنوع بالا', desc: 'دسترسی به امتیازهای وام مختلف از بانک‌های مختلف', icon: '...' },
    { title: 'صرفه جویی زمان', desc: 'دریافت وام سریع‌تر با امتیاز بالاتر', icon: '...' },
    { title: 'پشتیبانی ۲۴/۷', desc: 'پشتیبانی کامل در تمام مراحل معامله', icon: '...' },
  ],

  banks: [
    { name: 'بانک ملت', initial: 'م', color: 'bg-red-50 text-red-600' },
    { name: 'بانک صادرات ایران', initial: 'ص', color: 'bg-blue-50 text-blue-600' },
    { name: 'بانک ملی ایران', initial: 'ملی', color: 'bg-emerald-50 text-emerald-600' },
    { name: 'بانک پارسیان', initial: 'پ', color: 'bg-purple-50 text-purple-600' },
    { name: 'بانک سامان', initial: 'س', color: 'bg-amber-50 text-amber-600' },
    { name: 'بانک آینده', initial: 'آ', color: 'bg-sky-50 text-sky-600' },
  ],

  counterTargets: {
    ads: 12450,
    deals: 8250,
    banks: 45,
    volume: 1250,
  },
};

// ====================== MAIN APP ======================
function siteApp() {
  return {
    // State
    mobileMenu: false,
    loadingListings: true,
    listings: [],
    isAuthenticated: false,
    user: null,
    isAdModalOpen: false,
    adForm: {
      title: '',
      description: '',
      province_id: '',
      city_id: '',
      loan_offer: {
        bank_id: null,
        loan_plan_id: null,
        loan_amount: null,
        sale_price: null,
        interest_rate: null,
        installment_count: null,
      },
    },

    counters: {
      ads: 0,
      deals: 0,
      banks: 0,
      volume: 0,
    },

    // Static Data
    phoneListings: STATIC_DATA.phoneListings,
    steps: STATIC_DATA.steps,
    whyUs: STATIC_DATA.whyUs,
    banks: STATIC_DATA.banks,

    // ==================== Lifecycle ====================
    init() {
      this._applyLocalTokenIfAny();
      this.checkAuthentication();
      this.animateCounters();
      this.fetchLatestListings();
    },

    // ==================== Auth ====================
    _applyLocalTokenIfAny() {
      // common token keys we might store locally
      const keys = ['sanctum_token', 'auth_token', 'token', 'access_token', 'user_authenticated'];
      for (const k of keys) {
        const v = localStorage.getItem(k);
        if (v) {
          if (k === 'user_authenticated' && (v === '1' || v === 'true')) {
            this.isAuthenticated = true;
            continue;
          }
          // delegate to central setter so UI and storage stay in sync
          this.setAuthToken(v);
          break;
        }
      }
    },

    async checkAuthentication() {
      try {
        const { data } = await axios.get('/api/v1/auth/me', {
          headers: { Accept: 'application/json' },
        });

        this.isAuthenticated = !!(data?.user?.id) || this.isAuthenticated;
        this.user = data?.user ?? this.user;
        // store a lightweight marker for other scripts
        if (this.isAuthenticated) localStorage.setItem('user_authenticated', '1');
      } catch (err) {
        // if the server rejects (401/403) clear local token and state
        const status = err?.response?.status;
        if (status === 401 || status === 403) {
          this.clearAuthToken();
        } else if (!this.isAuthenticated) {
          this.isAuthenticated = false;
          this.user = null;
          localStorage.removeItem('user_authenticated');
        }
      }
    },

    // Set or clear auth token centrally
    setAuthToken(token) {
      if (token) {
        localStorage.setItem('auth_token', token);
        localStorage.setItem('user_authenticated', '1');
        axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        this.isAuthenticated = true;
        return;
      }
      this.clearAuthToken();
    },

    clearAuthToken() {
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user_authenticated');
      delete axios.defaults.headers.common['Authorization'];
      this.isAuthenticated = false;
      this.user = null;
    },

    // ==================== Navigation ====================
    navigation: {
      dashboard: () => (window.location.href = '/dashboard'),
      login: () => (window.location.href = '/users/login'),
      register: () => (window.location.href = '/users/register'),
      logout: () => this.logout(),
      loans: () => (window.location.href = '/ads/loadLoans'),
      blog: () => (window.location.href = '/'),
    },

    async logout() {
      try {
        await axios.post('/api/v1/auth/logout');
      } catch (err) {
        // ignore server errors and still clear local state
      }
      this.clearAuthToken();
      window.location.href = '/';
    },

    goToGuide() {
      document.getElementById('how-it-works')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    goToAbout() {
      document.getElementById('why-us')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    goToContact() {
      document.getElementById('cta')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    goToLoans() {
      this.navigation.loans();
    },

    openAdModal() {
      if (!this.isAuthenticated) return this.navigation.login();
      this.isAdModalOpen = true;
    },

    async submitAd() {
      // basic client-side validation
      if (!this.adForm.title || !this.adForm.description) {
        alert('عنوان و توضیحات الزامی هستند');
        return;
      }

      try {
        const payload = {
          title: this.adForm.title,
          description: this.adForm.description,
          province_id: this.adForm.province_id || undefined,
          city_id: this.adForm.city_id || undefined,
          visibility: 'Public',
          priority: 0,
          loan_offer: this.adForm.loan_offer,
        };

        const { data } = await axios.post('/api/advertisements', payload);
        const adId = data?.data?.advertisement?.id ?? data?.data?.advertisement_id ?? data?.data?.advertisement?.advertisement_id ?? null;
        // fallback: if response returns advertisement object
        const createdAd = data?.data?.advertisement ?? data?.data ?? null;

        // attempt to submit for review
        const newAdId = createdAd?.id ?? createdAd?.advertisement_id ?? adId;
        if (newAdId) {
          await axios.post(`/api/advertisements/${newAdId}/submit`);
        }

        this.isAdModalOpen = false;
        alert('آگهی شما ثبت شد و پس از بررسی منتشر خواهد شد.');
        // optionally refresh listings or redirect to dashboard
        this.fetchLatestListings();
      } catch (err) {
        console.error('Failed to submit ad', err);
        const msg = err?.response?.data?.message || err?.message || 'خطا در ثبت آگهی';
        alert(msg);
      }
    },

    goToRegister() {
      if (this.isAuthenticated) return this.navigation.dashboard();
      return this.navigation.register();
    },

    goToLogin() {
      if (this.isAuthenticated) return this.navigation.dashboard();
      return this.navigation.login();
    },

    goToDashboard() { return this.navigation.dashboard(); },

    // ==================== Utils ====================
    formatToman(n) {
      return Number(n).toLocaleString('en-US');
    },

    // ==================== Animations ====================
    animateCounters() {
      const { counterTargets } = STATIC_DATA;
      const duration = 1400;
      const startTime = performance.now();

      const animate = (now) => {
        const progress = Math.min((now - startTime) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3); // easeOutCubic

        this.counters.ads = Math.floor(counterTargets.ads * eased);
        this.counters.deals = Math.floor(counterTargets.deals * eased);
        this.counters.banks = Math.floor(counterTargets.banks * eased);
        this.counters.volume = Math.floor(counterTargets.volume * eased);

        if (progress < 1) requestAnimationFrame(animate);
      };

      requestAnimationFrame(animate);
    },

    // ==================== API ====================
    async fetchLatestListings() {
      this.loadingListings = true;

      try {
        const { data } = await axios.get('/api/advertisements', {
          params: { page: 1, per_page: 3, sort: 'newest', ad_status: ['vip'] },
          headers: { Accept: 'application/json' },
        });

        const items = data?.data ?? data ?? [];
        this.listings = Array.isArray(items) ? items.map(this.mapListing) : [];
      } catch (err) {
        console.error('خطا در دریافت آگهی‌های صفحه اصلی:', err);
        this.listings = [];
      } finally {
        this.loadingListings = false;
      }
    },

    mapListing(item) {
      // Prefer explicit bank name fields returned by the API. Support multiple shapes.
      const bankName = (item.bank_name)
        || (item.loan_offer && item.loan_offer.bank_name)
        || (item.loan_offer && item.loan_offer.bank && (item.loan_offer.bank.name || item.loan_offer.bank.title))
        || (item.bank && (item.bank.name || item.bank.title))
        || '';

      const computeInitials = (name) => {
        if (!name) return '?';
        const parts = name.trim().split(/\s+/).filter(Boolean);
        if (parts.length === 1) return parts[0].slice(0, 1);
        return (parts[0].slice(0, 1) + parts[parts.length - 1].slice(0, 1)).toUpperCase();
      };

      return {
        id: item.id,
        title: item.title || 'آگهی',
        plan: item.plan || item.loan_plan || 'طرح ویژه',
        bankName: bankName || (item.title || ''),
        bankInitial: computeInitials(bankName || item.title || '?'),
        score: item.seller?.rating ? Number(item.seller.rating).toFixed(1) : (item.priority_label || '0'),
        price: item.price ?? item.score_price ?? 0,
        city: item.city || item.city_id || 'نامشخص',
        color: ['bg-red-400', 'bg-blue-400', 'bg-amber-400', 'bg-emerald-500', 'bg-purple-400'][item.id % 5],
      };
    },
  };
}

window.siteApp = siteApp;