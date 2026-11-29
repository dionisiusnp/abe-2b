/**
 * Modal panduan pengguna (Section 13.3 dan 13.7).
 *
 * Tombolnya tetap tautan biasa ke halaman panduan penuh; berkas ini hanya
 * menaikkan pengalaman itu menjadi modal. Isi panduan diambil sekali per
 * pembukaan modal, dan server tetap menyaring topik sesuai hak pengguna.
 */

const FOCUSABLE = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

window.helpWidget = function helpWidget(endpoints, current, text) {
    return {
        open: false,
        loading: false,
        loaded: false,
        error: false,
        search: '',
        view: 'list',
        topics: [],
        groups: [],
        activeKey: null,
        html: '',
        fallback: false,
        topicLoading: false,
        topicError: null,
        text,

        get filteredTopics() {
            const needle = this.search.trim().toLowerCase();

            if (needle === '') {
                return this.topics;
            }

            return this.topics.filter((topic) => {
                const haystack = [topic.title, ...(topic.keywords ?? [])].join(' ').toLowerCase();

                return haystack.includes(needle);
            });
        },

        get filteredGroups() {
            const visible = new Set(this.filteredTopics.map((topic) => topic.key));

            return this.groups
                .map((group) => ({
                    key: group.key,
                    label: group.label,
                    topics: this.filteredTopics.filter((topic) => topic.group_key === group.key && visible.has(topic.key)),
                }))
                .filter((group) => group.topics.length > 0);
        },

        get announcement() {
            if (! this.loaded) {
                return '';
            }

            const count = this.filteredTopics.length;

            return count === 0 ? this.text.searchEmpty : this.text.count.replace(':count', String(count));
        },

        openModal(event) {
            event?.preventDefault();

            this.open = true;
            document.documentElement.classList.add('help-open');

            this.$nextTick(() => this.$refs.title?.focus());

            if (! this.loaded) {
                this.loadTopics();
            }
        },

        closeModal() {
            if (! this.open) {
                return;
            }

            this.open = false;
            document.documentElement.classList.remove('help-open');
            this.$refs.trigger?.focus();
        },

        async loadTopics() {
            this.loading = true;
            this.error = false;

            try {
                const response = await fetch(endpoints.list, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (! response.ok) {
                    throw new Error(String(response.status));
                }

                const data = await response.json();

                this.topics = Array.isArray(data.topics) ? data.topics : [];
                this.groups = Array.isArray(data.groups) ? data.groups : [];
                this.loaded = true;

                if (current && this.topics.some((topic) => topic.key === current)) {
                    this.openTopic(this.topics.find((topic) => topic.key === current));
                }
            } catch {
                this.error = true;
            } finally {
                this.loading = false;
            }
        },

        async openTopic(topic) {
            if (! topic) {
                return;
            }

            this.activeKey = topic.key;
            this.view = 'topic';
            this.topicError = null;
            this.topicLoading = true;
            this.html = '';

            try {
                const response = await fetch(`${endpoints.topicBase}/${encodeURIComponent(topic.key)}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (response.status === 404) {
                    throw new Error(this.text.notAvailable);
                }

                if (! response.ok) {
                    throw new Error(this.text.loadFailed);
                }

                const data = await response.json();

                this.html = data.html ?? '';
                this.fallback = data.fallback === true;
                this.$nextTick(() => this.$refs.panel?.querySelector('.help-modal__content')?.scrollTo(0, 0));
            } catch (error) {
                this.topicError = error instanceof Error && error.message !== ''
                    ? error.message
                    : this.text.loadFailed;
            } finally {
                this.topicLoading = false;
            }
        },

        retryTopic() {
            const topic = this.topics.find((item) => item.key === this.activeKey);

            this.openTopic(topic);
        },

        trapFocus(event) {
            if (! this.open) {
                return;
            }

            const panel = this.$refs.panel;

            if (! panel) {
                return;
            }

            const focusable = Array.from(panel.querySelectorAll(FOCUSABLE)).filter(
                (node) => node.offsetParent !== null
            );

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.target === panel) {
                event.preventDefault();
                first.focus();

                return;
            }

            if (! panel.contains(event.target)) {
                event.preventDefault();
                this.$refs.title?.focus();

                return;
            }

            if (event.shiftKey && event.target === first) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && event.target === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
};
