import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import {
    AlertCircle,
    AlertTriangle,
    ArrowDownRight,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    Bell,
    Building2,
    CalendarCheck,
    CalendarDays,
    Check,
    CheckCircle,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    DollarSign,
    Download,
    Edit,
    ExternalLink,
    Eye,
    EyeOff,
    FileSpreadsheet,
    Filter,
    Grid2x2,
    Home,
    ImagePlus,
    LayoutDashboard,
    List,
    Loader2,
    LogOut,
    Mail,
    MapPin,
    Menu,
    Moon,
    Phone,
    Plus,
    Printer,
    Receipt,
    Search,
    Shield,
    SlidersHorizontal,
    Sparkles,
    Tag,
    Trash2,
    TrendingUp,
    User,
    UserPlus,
    Users,
    Wallet,
    X,
    XCircle,
    createIcons,
} from 'lucide';

const ICON_SET = {
    AlertCircle,
    AlertTriangle,
    ArrowDownRight,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    Bell,
    Building2,
    CalendarCheck,
    CalendarDays,
    Check,
    CheckCircle,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    DollarSign,
    Download,
    Edit,
    ExternalLink,
    Eye,
    EyeOff,
    FileSpreadsheet,
    Filter,
    Grid2x2,
    Home,
    ImagePlus,
    LayoutDashboard,
    List,
    Loader2,
    LogOut,
    Mail,
    MapPin,
    Menu,
    Moon,
    Phone,
    Plus,
    Printer,
    Receipt,
    Search,
    Shield,
    SlidersHorizontal,
    Sparkles,
    Tag,
    Trash2,
    TrendingUp,
    User,
    UserPlus,
    Users,
    Wallet,
    X,
    XCircle,
};

window.refreshLucideIcons = () => {
    createIcons({ icons: ICON_SET });
};

window.ApexCharts = ApexCharts;
window.Alpine = Alpine;

// Global Toast Store
document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        items: [],
        show(type, message) {
            const id = Math.random().toString(36).slice(2, 9);
            this.items.push({ id, type, message });
            queueMicrotask(() => window.refreshLucideIcons());
            setTimeout(() => {
                this.remove(id);
            }, 4000);
        },
        remove(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    // Global Confirm Dialog Store
    Alpine.store('confirm', {
        open: false,
        title: '',
        description: '',
        confirmText: 'Delete',
        cancelText: 'Cancel',
        formId: null,
        ask({ title, description, confirmText = 'Delete', cancelText = 'Cancel', formId }) {
            this.title = title;
            this.description = description;
            this.confirmText = confirmText;
            this.cancelText = cancelText;
            this.formId = formId;
            this.open = true;
            queueMicrotask(() => window.refreshLucideIcons());
        },
        proceed() {
            const targetId = this.formId;
            this.open = false;
            if (targetId) {
                const form = document.getElementById(targetId);
                if (form) form.submit();
            }
        },
        cancel() {
            this.open = false;
            this.formId = null;
        },
    });

    // Admin Executive Dashboard Component (Revenue Overview ApexChart + Recent Bookings Tabs)
    Alpine.data('adminDashboard', (config) => ({
        chartData: config.chartData || { currentYearLabel: '', currentYear: [], last12Months: [] },
        recentBookings: config.recentBookings || [],
        chartRange: 'year', // 'year' | 'rolling'
        recentTab: 'all', // 'all' | 'PENDING' | 'COMPLETED'
        chartInstance: null,

        init() {
            this.$nextTick(() => {
                this.renderChart();
                window.refreshLucideIcons();
            });

            this.$watch('chartRange', () => this.renderChart());
            this.$watch('recentTab', () => {
                this.$nextTick(() => window.refreshLucideIcons());
            });
        },

        get activeSeries() {
            return this.chartRange === 'rolling'
                ? (this.chartData.last12Months || [])
                : (this.chartData.currentYear || []);
        },

        get chartTotal() {
            return this.activeSeries.reduce((sum, item) => sum + Number(item.revenue || 0), 0);
        },

        get chartBookingsTotal() {
            return this.activeSeries.reduce((sum, item) => sum + Number(item.bookings || 0), 0);
        },

        get chartPeak() {
            if (!this.activeSeries.length) return { label: '-', revenue: 0 };
            return this.activeSeries.reduce(
                (best, item) => (Number(item.revenue || 0) > Number(best.revenue || 0) ? item : best),
                this.activeSeries[0]
            );
        },

        get visibleRecentBookings() {
            const list = this.recentTab === 'all'
                ? this.recentBookings
                : this.recentBookings.filter((b) => b.status === this.recentTab);
            return list.slice(0, 8);
        },

        formatIdr(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(Number(amount || 0));
        },

        formatIdrCompact(amount) {
            const val = Number(amount || 0);
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                notation: val >= 1000000 ? 'compact' : 'standard',
            }).format(val);
        },

        statusBadgeClass(status) {
            if (status === 'COMPLETED') return 'bg-emerald-100 text-emerald-700';
            if (status === 'CANCELLED') return 'bg-red-100 text-red-700';
            return 'bg-[#8B4513]/10 text-[#8B4513]';
        },

        renderChart() {
            const container = this.$refs.adminRevenueChart;
            if (!container) return;

            const seriesData = this.activeSeries;
            const BRAND_PRIMARY = '#8B4513';

            const options = {
                chart: {
                    type: 'area',
                    height: 290,
                    fontFamily: 'inherit',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    animations: {
                        enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                        easing: 'easeinout',
                        speed: 300,
                    },
                    background: 'transparent',
                },
                colors: [BRAND_PRIMARY],
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.42,
                        opacityTo: 0.04,
                        stops: [0, 100],
                        colorStops: [
                            { offset: 0, color: BRAND_PRIMARY, opacity: 0.42 },
                            { offset: 100, color: BRAND_PRIMARY, opacity: 0.04 },
                        ],
                    },
                },
                stroke: { curve: 'smooth', width: 3, lineCap: 'round' },
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#e7e5e4',
                    strokeDashArray: 4,
                    xaxis: { lines: { show: false } },
                    yaxis: { lines: { show: true } },
                    padding: { left: 4, right: 4 },
                },
                xaxis: {
                    categories: seriesData.map((d) => d.label),
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: {
                        style: { colors: '#78716c', fontSize: '11px' },
                    },
                },
                yaxis: {
                    labels: {
                        formatter: (value) => {
                            if (value >= 1000000) return `${(value / 1000000).toFixed(1)}M`;
                            if (value >= 1000) return `${(value / 1000).toFixed(0)}K`;
                            return String(value);
                        },
                        style: { colors: '#78716c', fontSize: '11px' },
                    },
                },
                tooltip: {
                    theme: 'light',
                    style: { fontSize: '12px', fontFamily: 'inherit' },
                    y: {
                        formatter: (value, { dataPointIndex }) => {
                            const count = seriesData[dataPointIndex]?.bookings ?? 0;
                            return `${this.formatIdr(value)} (${count} bookings)`;
                        },
                    },
                    marker: { show: false },
                },
                markers: {
                    size: 0,
                    hover: { size: 5 },
                },
                series: [{ name: 'Completed Revenue', data: seriesData.map((d) => d.revenue) }],
            };

            if (this.chartInstance) {
                this.chartInstance.updateOptions({
                    xaxis: options.xaxis,
                    tooltip: options.tooltip,
                    series: options.series,
                });
            } else {
                this.chartInstance = new ApexCharts(container, options);
                this.chartInstance.render();
            }
        },
    }));

    // Property Form (multi-owner picker + client-side auto-compression for large photos + live client card preview)
    Alpine.data('propertyForm', (config) => ({
        preview: config.existingUrl || null,
        name: config.name || '',
        address: config.address || '',
        ownerIds: Array.isArray(config.ownerIds)
            ? [...config.ownerIds]
            : (config.ownerId ? [config.ownerId] : []),
        ownersList: Array.isArray(config.ownersList) ? config.ownersList : [],
        ownersMap: config.ownersMap || {},
        ownerSearch: '',
        removeThumbnail: false,
        isOptimizing: false,
        isSubmitting: false,
        uploadNote: '',
        clientError: '',

        get filteredOwners() {
            const q = this.ownerSearch.trim().toLowerCase();
            if (!q) return this.ownersList;
            return this.ownersList.filter((u) =>
                (u.name || '').toLowerCase().includes(q) ||
                (u.email || '').toLowerCase().includes(q)
            );
        },

        get selectedOwners() {
            return this.ownerIds
                .map((id) => this.ownersList.find((u) => u.id === id) || (this.ownersMap[id] ? { id, name: this.ownersMap[id], email: '' } : null))
                .filter(Boolean);
        },

        isOwnerSelected(id) {
            return this.ownerIds.includes(id);
        },

        toggleOwner(id) {
            if (this.isOwnerSelected(id)) {
                this.ownerIds = this.ownerIds.filter((item) => item !== id);
            } else {
                this.ownerIds = [...this.ownerIds, id];
            }
            this.$nextTick(() => window.refreshLucideIcons());
        },

        removeOwner(id) {
            this.ownerIds = this.ownerIds.filter((item) => item !== id);
            this.$nextTick(() => window.refreshLucideIcons());
        },

        get selectedOwnerName() {
            const list = this.selectedOwners;
            if (!list.length) return 'Unassigned Owner';
            if (list.length === 1) return list[0].name;
            if (list.length === 2) return `${list[0].name}, ${list[1].name}`;
            return `${list[0].name}, ${list[1].name} +${list.length - 2}`;
        },

        formatBytes(bytes) {
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
            return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        },

        async handleFile(event) {
            const input = event.target;
            const file = input.files?.[0];
            if (!file) return;

            this.clientError = '';
            this.uploadNote = '';
            this.removeThumbnail = false;

            if (!file.type.startsWith('image/')) {
                this.clientError = 'Please select a valid image file (JPG, PNG, WebP, GIF, AVIF).';
                input.value = '';
                return;
            }

            // Show immediate preview
            this.preview = URL.createObjectURL(file);

            // Auto-optimize images > 1.2 MB (except GIFs to keep animation) so PHP's default 2M upload_max_filesize never blocks camera photos
            const TARGET_MAX_BYTES = 1.2 * 1024 * 1024;
            if (file.size <= TARGET_MAX_BYTES || file.type === 'image/gif') {
                this.uploadNote = `Ready: ${this.formatBytes(file.size)}`;
                return;
            }

            this.isOptimizing = true;
            this.uploadNote = `Optimizing photo (${this.formatBytes(file.size)})...`;

            try {
                const optimized = await this.compressImage(file, 1920, TARGET_MAX_BYTES);
                if (optimized && optimized.size < file.size) {
                    const dt = new DataTransfer();
                    dt.items.add(optimized);
                    input.files = dt.files;
                    this.preview = URL.createObjectURL(optimized);
                    this.uploadNote = `Ready: ${this.formatBytes(optimized.size)} (optimized from ${this.formatBytes(file.size)})`;
                } else {
                    this.uploadNote = `Ready: ${this.formatBytes(file.size)}`;
                }
            } catch (err) {
                console.error('Image optimization fallback:', err);
                this.uploadNote = `Ready: ${this.formatBytes(file.size)}`;
            } finally {
                this.isOptimizing = false;
            }
        },

        compressImage(file, maxDimension, maxBytes) {
            return new Promise((resolve, reject) => {
                const img = new Image();
                const objectUrl = URL.createObjectURL(file);

                img.onload = async () => {
                    URL.revokeObjectURL(objectUrl);

                    let { width, height } = img;
                    if (width > maxDimension || height > maxDimension) {
                        const scale = Math.min(maxDimension / width, maxDimension / height);
                        width = Math.round(width * scale);
                        height = Math.round(height * scale);
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) return resolve(null);

                    ctx.drawImage(img, 0, 0, width, height);

                    const toBlob = (mime, quality) =>
                        new Promise((res) => canvas.toBlob(res, mime, quality));

                    let mime = 'image/webp';
                    let ext = 'webp';
                    let blob = await toBlob(mime, 0.85);

                    if (!blob || blob.type !== 'image/webp') {
                        mime = 'image/jpeg';
                        ext = 'jpg';
                        blob = await toBlob(mime, 0.85);
                    }

                    let quality = 0.85;
                    while (blob && blob.size > maxBytes && quality > 0.45) {
                        quality -= 0.1;
                        blob = await toBlob(mime, quality);
                    }

                    if (!blob) return resolve(null);

                    const baseName = file.name.replace(/\.[^.]+$/, '') || 'property-photo';
                    resolve(new File([blob], `${baseName}.${ext}`, { type: mime, lastModified: Date.now() }));
                };

                img.onerror = (e) => {
                    URL.revokeObjectURL(objectUrl);
                    reject(e);
                };

                img.src = objectUrl;
            });
        },

        clearPhoto() {
            this.preview = null;
            this.removeThumbnail = true;
            this.uploadNote = '';
            this.clientError = '';
            const input = document.getElementById('thumbnail');
            if (input) input.value = '';
        },
    }));

    // Booking Form (live nights calculation, date warning, IDR/USD summary card)
    Alpine.data('bookingForm', (config) => ({
        propertyId: config.propertyId || '',
        guestName: config.guestName || '',
        bookingCode: config.bookingCode || '',
        checkIn: config.checkIn || '',
        checkOut: config.checkOut || '',
        price: config.price || '',
        status: config.status || 'PENDING',
        usdRate: Number(config.usdRate || 17500),
        propertiesMap: config.propertiesMap || {},
        isSubmitting: false,

        get selectedPropertyName() {
            return this.propertiesMap[this.propertyId] || 'Select a property';
        },

        get nights() {
            if (!this.checkIn || !this.checkOut) return 0;
            const start = new Date(`${this.checkIn}T00:00:00Z`);
            const end = new Date(`${this.checkOut}T00:00:00Z`);
            if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return 0;
            return Math.round((end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24));
        },

        get hasDateError() {
            return Boolean(this.checkIn && this.checkOut && this.nights <= 0);
        },

        get numericPrice() {
            const num = Number(this.price || 0);
            return Number.isFinite(num) && num >= 0 ? num : 0;
        },

        get formattedIdr() {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(this.numericPrice);
        },

        get formattedUsd() {
            const usd = Math.round((this.numericPrice / this.usdRate) * 100) / 100;
            return `$${usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        },

        get pricePerNightFormatted() {
            if (this.nights <= 0 || this.numericPrice <= 0) return '-';
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(Math.round(this.numericPrice / this.nights));
        },
    }));

    // Sales Report Interactive Chart (Bar / Area toggle)
    Alpine.data('salesReportChart', (config) => ({
        byMonth: config.byMonth || [],
        year: config.year || '',
        chartType: 'bar',
        chartInstance: null,

        init() {
            this.$nextTick(() => {
                this.renderChart();
                window.refreshLucideIcons();
            });

            this.$watch('chartType', () => {
                if (this.chartInstance) {
                    this.chartInstance.destroy();
                    this.chartInstance = null;
                }
                this.$nextTick(() => this.renderChart());
            });
        },

        get peakMonth() {
            if (!this.byMonth.length) return { monthName: '-', revenue: 0 };
            return this.byMonth.reduce(
                (best, item) => (Number(item.revenue || 0) > Number(best.revenue || 0) ? item : best),
                this.byMonth[0]
            );
        },

        formatIdr(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(Number(amount || 0));
        },

        renderChart() {
            const container = this.$refs.salesChartEl;
            if (!container) return;

            const BRAND_PRIMARY = '#8B4513';
            const isArea = this.chartType === 'area';

            const options = {
                chart: {
                    type: this.chartType,
                    height: 300,
                    fontFamily: 'inherit',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    animations: {
                        enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                        speed: 300,
                    },
                    background: 'transparent',
                },
                colors: [BRAND_PRIMARY],
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        columnWidth: '52%',
                    },
                },
                fill: isArea
                    ? {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.42,
                            opacityTo: 0.05,
                            stops: [0, 100],
                        },
                    }
                    : { type: 'solid', opacity: 0.92 },
                stroke: isArea
                    ? { curve: 'smooth', width: 3, lineCap: 'round' }
                    : { show: false },
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#e7e5e4',
                    strokeDashArray: 4,
                    xaxis: { lines: { show: false } },
                    yaxis: { lines: { show: true } },
                },
                xaxis: {
                    categories: this.byMonth.map((m) => m.monthName),
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: { style: { colors: '#78716c', fontSize: '11px' } },
                },
                yaxis: {
                    labels: {
                        formatter: (value) => {
                            if (value >= 1000000) return `${(value / 1000000).toFixed(1)}M`;
                            if (value >= 1000) return `${(value / 1000).toFixed(0)}K`;
                            return String(value);
                        },
                        style: { colors: '#78716c', fontSize: '11px' },
                    },
                },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: (value, { dataPointIndex }) => {
                            const count = this.byMonth[dataPointIndex]?.bookings ?? 0;
                            return `${this.formatIdr(value)} (${count} bookings)`;
                        },
                    },
                    marker: { show: false },
                },
                series: [{
                    name: 'Revenue',
                    data: this.byMonth.map((m) => Number(m.revenue || 0)),
                }],
            };

            this.chartInstance = new ApexCharts(container, options);
            this.chartInstance.render();
        },
    }));

    // Shared Notifications Store (single fetch across mobile/desktop + read/unread tracking)
    Alpine.store('notifications', {
        initialized: false,
        endpointUrl: '',
        storageKey: '',
        isLoading: true,
        totalCount: 0,
        bookings: [],
        readIds: [],
        fetchPromise: null,

        ensureLoaded(endpointUrl, userId) {
            this.endpointUrl = endpointUrl;
            this.storageKey = `elite_read_payouts_${userId || 'guest'}`;

            try {
                const raw = window.localStorage.getItem(this.storageKey);
                const parsed = raw ? JSON.parse(raw) : [];
                this.readIds = Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                this.readIds = [];
            }

            if (!this.initialized && !this.fetchPromise) {
                this.fetchPayouts();
            }
        },

        fetchPayouts() {
            if (this.fetchPromise) {
                return this.fetchPromise;
            }
            if (!this.endpointUrl) {
                return Promise.resolve();
            }

            this.isLoading = true;
            this.fetchPromise = (async () => {
                try {
                    const res = await fetch(this.endpointUrl, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) return;
                    const payload = await res.json();
                    this.totalCount = payload.totalCount || 0;
                    this.bookings = payload.data || [];
                    this.initialized = true;
                    queueMicrotask(() => window.refreshLucideIcons());
                } catch (e) {
                    console.error('Failed to fetch notifications:', e);
                } finally {
                    this.isLoading = false;
                    this.fetchPromise = null;
                }
            })();

            return this.fetchPromise;
        },

        isRead(id) {
            return this.readIds.includes(id);
        },

        get unreadCount() {
            return this.bookings.filter((b) => !this.readIds.includes(b.id)).length;
        },

        saveReadIds() {
            if (!this.storageKey) return;
            try {
                window.localStorage.setItem(this.storageKey, JSON.stringify(this.readIds));
            } catch (e) {
                // Ignore storage quota errors cleanly
            }
        },

        markAsRead(id) {
            if (!this.readIds.includes(id)) {
                this.readIds = [...this.readIds, id];
                this.saveReadIds();
            }
        },

        markAllRead() {
            const merged = new Set(this.readIds);
            this.bookings.forEach((b) => merged.add(b.id));
            this.readIds = Array.from(merged);
            this.saveReadIds();
        },
    });

    // Notification Dropdown Component (shares Alpine.store('notifications'))
    Alpine.data('notificationDropdown', (endpointUrl, userId) => ({
        isOpen: false,
        init() {
            Alpine.store('notifications').ensureLoaded(endpointUrl, userId);
        },
        toggle() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                Alpine.store('notifications').fetchPayouts();
                this.$nextTick(() => window.refreshLucideIcons());
            }
        },
        close() {
            this.isOpen = false;
        },
    }));

    // Client Dashboard Component (Mobile-First Revenue Overview + ApexCharts + Booking Calendar + Bookings + Villas)
    Alpine.data('clientDashboard', (config) => ({
        properties: config.properties || [],
        allBookings: config.bookings || [],
        usdRate: Number(config.usdRate || 17500),
        selectedPropertyId: 'all',
        mobileTab: 'overview',
        revenueView: 'year',
        chartType: 'area',
        selectedMonth: new Date().getMonth(),
        selectedYear: new Date().getFullYear(),
        calendarDate: new Date(new Date().getFullYear(), new Date().getMonth(), 1),
        selectedDateKey: '',
        bookingSearch: '',
        bookingStatusFilter: 'ALL',
        bookingLimit: 10,
        chartInstance: null,
        monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        monthsFull: [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December',
        ],

        init() {
            this.selectedDateKey = this.todayKey();

            const hash = window.location.hash;
            if (hash === '#calendar') this.mobileTab = 'calendar';
            else if (hash === '#bookings') this.mobileTab = 'bookings';
            else if (hash === '#properties') this.mobileTab = 'villas';

            window.dispatchEvent(new CustomEvent('client-tab-changed', { detail: this.mobileTab }));

            window.addEventListener('client-tab', (e) => {
                if (e.detail) {
                    this.setMobileTab(e.detail);
                }
            });

            this.$nextTick(() => {
                this.renderChart();
                window.refreshLucideIcons();
            });

            this.$watch('selectedPropertyId', () => {
                this.bookingLimit = 10;
                this.renderChart();
                this.$nextTick(() => window.refreshLucideIcons());
            });
            this.$watch('revenueView', () => this.renderChart());
            this.$watch('selectedMonth', () => this.renderChart());
            this.$watch('selectedYear', () => this.renderChart());
            this.$watch('chartType', () => {
                if (this.chartInstance) {
                    this.chartInstance.destroy();
                    this.chartInstance = null;
                }
                this.$nextTick(() => this.renderChart());
            });
            this.$watch('bookingSearch', () => {
                this.bookingLimit = 10;
                this.$nextTick(() => window.refreshLucideIcons());
            });
            this.$watch('bookingStatusFilter', () => {
                this.bookingLimit = 10;
                this.$nextTick(() => window.refreshLucideIcons());
            });
            this.$watch('calendarDate', () => {
                const year = this.calendarDate.getFullYear();
                const month = this.calendarDate.getMonth();
                const monthPrefix = `${year}-${String(month + 1).padStart(2, '0')}`;
                const today = this.todayKey();

                if (today.startsWith(monthPrefix)) {
                    this.selectedDateKey = today;
                } else {
                    const firstBooked = this.calendarDays.find((d) => d.isBooked);
                    this.selectedDateKey = firstBooked ? firstBooked.dateKey : `${monthPrefix}-01`;
                }
                this.$nextTick(() => window.refreshLucideIcons());
            });
        },

        todayKey() {
            const now = new Date();
            return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        },

        setMobileTab(tab) {
            this.mobileTab = tab;
            window.dispatchEvent(new CustomEvent('client-tab-changed', { detail: tab }));

            if (window.innerWidth < 1024) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                if (tab === 'overview') {
                    this.$nextTick(() => {
                        if (this.chartInstance) {
                            this.chartInstance.destroy();
                            this.chartInstance = null;
                        }
                        this.renderChart();
                    });
                }
            } else {
                const idMap = {
                    overview: 'overview',
                    calendar: 'calendar',
                    bookings: 'bookings',
                    villas: 'properties',
                };
                const targetEl = document.getElementById(idMap[tab] || tab);
                if (targetEl) {
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            this.$nextTick(() => window.refreshLucideIcons());
        },

        toggleProperty(propertyId) {
            this.selectedPropertyId = this.selectedPropertyId === propertyId ? 'all' : propertyId;
        },

        propertyStats(propertyId) {
            const propBookings = this.allBookings.filter((b) => b.propertyId === propertyId);
            const revenue = propBookings
                .filter((b) => b.status === 'COMPLETED')
                .reduce((sum, b) => sum + Number(b.price || 0), 0);
            const pendingCount = propBookings.filter((b) => b.status === 'PENDING').length;
            return {
                revenue,
                totalBookings: propBookings.length,
                pendingCount,
            };
        },

        get visibleProperties() {
            if (this.selectedPropertyId === 'all') return this.properties;
            return this.properties.filter((p) => p.id === this.selectedPropertyId);
        },

        get filteredBookings() {
            if (this.selectedPropertyId === 'all') return this.allBookings;
            return this.allBookings.filter((b) => b.propertyId === this.selectedPropertyId);
        },

        get completedBookings() {
            return this.filteredBookings.filter((b) => b.status === 'COMPLETED');
        },

        get pendingBookings() {
            return this.filteredBookings.filter((b) => b.status === 'PENDING');
        },

        get pendingRevenue() {
            return this.pendingBookings.reduce((sum, b) => sum + Number(b.price || 0), 0);
        },

        get periodBookings() {
            if (this.revenueView === 'month') {
                const prefix = `${this.selectedYear}-${String(this.selectedMonth + 1).padStart(2, '0')}`;
                return this.completedBookings.filter((b) => (b.checkIn || '').startsWith(prefix));
            }
            if (this.revenueView === 'year') {
                const prefix = `${this.selectedYear}-`;
                return this.completedBookings.filter((b) => (b.checkIn || '').startsWith(prefix));
            }
            return this.completedBookings;
        },

        get periodBookedNights() {
            return this.periodBookings.reduce((sum, b) => sum + Number(b.nights || 0), 0);
        },

        get calendarBookings() {
            // Exclude CANCELLED and inverted-date anomalies on calendar
            return this.filteredBookings.filter(
                (b) => (b.status === 'PENDING' || b.status === 'COMPLETED') && !b.hasInvertedDates
            );
        },

        get monthTotalDays() {
            return new Date(this.calendarDate.getFullYear(), this.calendarDate.getMonth() + 1, 0).getDate();
        },

        get monthBookedDays() {
            return this.calendarDays.filter((d) => d.isBooked).length;
        },

        get monthOccupancyRate() {
            return Math.round((this.monthBookedDays / Math.max(1, this.monthTotalDays)) * 100);
        },

        get nextUpcomingBooking() {
            const today = this.todayKey();
            const upcoming = this.filteredBookings
                .filter((b) => (b.status === 'PENDING' || b.status === 'COMPLETED') && !b.hasInvertedDates && (b.checkIn || '') >= today)
                .sort((a, b) => (a.checkIn > b.checkIn ? 1 : a.checkIn < b.checkIn ? -1 : 0));
            return upcoming[0] || null;
        },

        get availableYears() {
            const years = new Set([new Date().getFullYear()]);
            this.completedBookings.forEach((b) => {
                const yr = Number((b.checkIn || '').slice(0, 4));
                if (yr > 2000) years.add(yr);
            });
            return Array.from(years).sort((a, b) => b - a);
        },

        get yearlySeries() {
            return this.monthsShort.map((label, idx) => {
                const monthPrefix = `${this.selectedYear}-${String(idx + 1).padStart(2, '0')}`;
                const total = this.completedBookings
                    .filter((b) => (b.checkIn || '').startsWith(monthPrefix))
                    .reduce((sum, b) => sum + Number(b.price || 0), 0);
                return { label, value: total };
            });
        },

        get monthlySeries() {
            const daysInMonth = new Date(this.selectedYear, this.selectedMonth + 1, 0).getDate();
            const monthPrefix = `${this.selectedYear}-${String(this.selectedMonth + 1).padStart(2, '0')}`;
            const rows = [];
            for (let day = 1; day <= daysInMonth; day++) {
                const dateKey = `${monthPrefix}-${String(day).padStart(2, '0')}`;
                const total = this.completedBookings
                    .filter((b) => b.checkIn === dateKey)
                    .reduce((sum, b) => sum + Number(b.price || 0), 0);
                rows.push({ label: String(day), value: total });
            }
            return rows;
        },

        get totalAllTimeRevenue() {
            return this.completedBookings.reduce((sum, b) => sum + Number(b.price || 0), 0);
        },

        get selectedYearTotalRevenue() {
            return this.yearlySeries.reduce((sum, d) => sum + d.value, 0);
        },

        get currentRevenue() {
            if (this.revenueView === 'month') {
                return this.monthlySeries.reduce((sum, d) => sum + d.value, 0);
            }
            if (this.revenueView === 'year') {
                return this.selectedYearTotalRevenue;
            }
            return this.totalAllTimeRevenue;
        },

        get activeChartData() {
            return this.revenueView === 'month' ? this.monthlySeries : this.yearlySeries;
        },

        get chartTotal() {
            return this.activeChartData.reduce((sum, d) => sum + d.value, 0);
        },

        get chartHighest() {
            return Math.max(...this.activeChartData.map((d) => d.value), 0);
        },

        get metricsTitle() {
            if (this.revenueView === 'month') {
                return `${this.monthsFull[this.selectedMonth]} ${this.selectedYear}`;
            }
            if (this.revenueView === 'year') {
                return `Year ${this.selectedYear}`;
            }
            return 'Total Revenue';
        },

        get metricsDescription() {
            if (this.revenueView === 'year') {
                return `Total All Time: ${this.formatIdr(this.totalAllTimeRevenue)}`;
            }
            if (this.revenueView === 'month') {
                return `Year ${this.selectedYear} Total: ${this.formatIdr(this.selectedYearTotalRevenue)}`;
            }
            return '';
        },

        get estimatedUsdFormatted() {
            const usd = Math.round((this.currentRevenue / this.usdRate) * 100) / 100;
            return `$${usd.toLocaleString('en-US')}`;
        },

        formatIdr(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(Number(amount || 0));
        },

        formatIdrCompact(amount) {
            const val = Number(amount || 0);
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                notation: val >= 1000000 ? 'compact' : 'standard',
            }).format(val);
        },

        formatShortDate(ymd) {
            if (!ymd || ymd.length < 10) return ymd || '-';
            const [y, m, d] = ymd.split('-').map(Number);
            if (!y || !m || !d) return ymd;
            return `${d} ${this.monthsShort[m - 1] || ''} ${y}`;
        },

        // Calendar helpers (date-only string comparison avoids UTC+8 WITA check-in day shift!)
        get calendarMonthLabel() {
            return `${this.monthsFull[this.calendarDate.getMonth()]} ${this.calendarDate.getFullYear()}`;
        },

        get calendarPaddingDays() {
            const first = new Date(this.calendarDate.getFullYear(), this.calendarDate.getMonth(), 1);
            return Array.from({ length: first.getDay() });
        },

        get calendarDays() {
            const year = this.calendarDate.getFullYear();
            const month = this.calendarDate.getMonth();
            const lastDay = new Date(year, month + 1, 0).getDate();
            const todayKey = this.todayKey();

            const days = [];
            for (let d = 1; d <= lastDay; d++) {
                const dateKey = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const dayBookings = this.calendarBookings.filter(
                    (b) => dateKey >= b.checkIn && dateKey <= b.checkOut
                );
                const guestName = dayBookings[0]?.guestName || '';
                const tooltipText = dayBookings
                    .map((b) => `${b.guestName} (${b.checkIn} → ${b.checkOut})`)
                    .join(', ');

                days.push({
                    day: d,
                    dateKey,
                    bookings: dayBookings,
                    isBooked: dayBookings.length > 0,
                    hasCompleted: dayBookings.some((b) => b.status === 'COMPLETED'),
                    hasPending: dayBookings.some((b) => b.status === 'PENDING'),
                    isToday: dateKey === todayKey,
                    isSelected: dateKey === this.selectedDateKey,
                    guestFirstName: guestName.split(' ')[0],
                    guestFullName: guestName,
                    tooltip: tooltipText,
                });
            }
            return days;
        },

        get selectedDayBookings() {
            if (!this.selectedDateKey) return [];
            return this.calendarBookings.filter(
                (b) => this.selectedDateKey >= b.checkIn && this.selectedDateKey <= b.checkOut
            );
        },

        get selectedDateFormatted() {
            if (!this.selectedDateKey || this.selectedDateKey.length < 10) return '-';
            const date = new Date(`${this.selectedDateKey}T00:00:00`);
            if (Number.isNaN(date.getTime())) return this.selectedDateKey;
            return date.toLocaleDateString('en-US', {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            });
        },

        selectCalendarDay(dateKey) {
            this.selectedDateKey = dateKey;
            this.$nextTick(() => window.refreshLucideIcons());
        },

        goToToday() {
            const now = new Date();
            this.calendarDate = new Date(now.getFullYear(), now.getMonth(), 1);
            this.selectedDateKey = this.todayKey();
            this.$nextTick(() => window.refreshLucideIcons());
        },

        prevMonth() {
            this.calendarDate = new Date(
                this.calendarDate.getFullYear(),
                this.calendarDate.getMonth() - 1,
                1
            );
        },

        nextMonth() {
            this.calendarDate = new Date(
                this.calendarDate.getFullYear(),
                this.calendarDate.getMonth() + 1,
                1
            );
        },

        // Bookings list helpers
        get bookingStatusCounts() {
            const counts = {
                ALL: this.filteredBookings.length,
                COMPLETED: 0,
                PENDING: 0,
                CANCELLED: 0,
            };
            this.filteredBookings.forEach((b) => {
                if (counts[b.status] !== undefined) {
                    counts[b.status]++;
                }
            });
            return counts;
        },

        get filteredBookingList() {
            const q = this.bookingSearch.trim().toLowerCase();
            return this.filteredBookings
                .filter((b) => {
                    if (this.bookingStatusFilter !== 'ALL' && b.status !== this.bookingStatusFilter) {
                        return false;
                    }
                    if (!q) return true;
                    return (
                        (b.guestName || '').toLowerCase().includes(q) ||
                        (b.bookingCode || '').toLowerCase().includes(q) ||
                        (b.propertyName || '').toLowerCase().includes(q) ||
                        (b.checkIn || '').toLowerCase().includes(q)
                    );
                })
                .slice()
                .sort((a, b) => (b.checkIn > a.checkIn ? 1 : b.checkIn < a.checkIn ? -1 : 0));
        },

        get visibleBookingList() {
            return this.filteredBookingList.slice(0, this.bookingLimit);
        },

        get hasMoreBookings() {
            return this.filteredBookingList.length > this.bookingLimit;
        },

        loadMoreBookings() {
            this.bookingLimit += 10;
            this.$nextTick(() => window.refreshLucideIcons());
        },

        renderChart() {
            const container = this.$refs.revenueChartEl;
            if (!container) return;

            const data = this.activeChartData;
            const BRAND_PRIMARY = '#8B4513';
            const isArea = this.chartType === 'area';
            const chartHeight = window.innerWidth < 640 ? 220 : (window.innerWidth >= 1024 ? 320 : 280);

            const options = {
                chart: {
                    type: this.chartType,
                    height: chartHeight,
                    fontFamily: 'inherit',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    animations: {
                        enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                        easing: 'easeinout',
                        speed: 300,
                        animateGradually: { enabled: true, delay: 40 },
                    },
                    background: 'transparent',
                },
                colors: [BRAND_PRIMARY],
                plotOptions: {
                    bar: {
                        borderRadius: 5,
                        columnWidth: '42%',
                    },
                },
                fill: isArea
                    ? {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.30,
                            opacityTo: 0.03,
                            stops: [0, 100],
                            colorStops: [
                                { offset: 0, color: BRAND_PRIMARY, opacity: 0.30 },
                                { offset: 100, color: BRAND_PRIMARY, opacity: 0.03 },
                            ],
                        },
                    }
                    : { type: 'solid', opacity: 0.88 },
                stroke: isArea
                    ? { curve: 'smooth', width: 2.5, lineCap: 'round' }
                    : { show: false },
                dataLabels: { enabled: false },
                grid: {
                    borderColor: '#edeae6',
                    strokeDashArray: 4,
                    xaxis: { lines: { show: false } },
                    yaxis: { lines: { show: true } },
                    padding: { left: 2, right: 2 },
                },
                xaxis: {
                    categories: data.map((d) => d.label),
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: {
                        show: data.length <= 15,
                        rotate: data.length > 15 ? -45 : 0,
                        rotateAlways: data.length > 15,
                        style: { colors: '#78716c', fontSize: '10px' },
                    },
                },
                yaxis: {
                    labels: {
                        formatter: (value) => {
                            if (value >= 1000000) return `${(value / 1000000).toFixed(1)}M`;
                            if (value >= 1000) return `${(value / 1000).toFixed(0)}K`;
                            return String(value);
                        },
                        style: { colors: '#78716c', fontSize: '11px' },
                    },
                },
                tooltip: {
                    theme: 'light',
                    style: { fontSize: '12px', fontFamily: 'inherit' },
                    x: { show: true },
                    y: {
                        formatter: (value) => this.formatIdr(value),
                    },
                    marker: { show: false },
                },
                markers: {
                    size: 0,
                    hover: { size: isArea ? 5 : 0 },
                },
                series: [{ name: 'Revenue', data: data.map((d) => d.value) }],
                responsive: [{
                    breakpoint: 640,
                    options: {
                        chart: { height: 220 },
                    },
                }],
            };

            if (this.chartInstance) {
                this.chartInstance.updateOptions({
                    xaxis: options.xaxis,
                    series: options.series,
                });
            } else {
                this.chartInstance = new ApexCharts(container, options);
                this.chartInstance.render();
            }
        },
    }));
});

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
});

Alpine.start();
