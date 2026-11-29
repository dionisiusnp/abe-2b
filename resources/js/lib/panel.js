/**
 * Perilaku shell panel (Section 11.6).
 *
 * Hanya dua hal: keadaan sidebar (ciut di desktop, drawer di mobile) dan
 * penutupan drawer lewat Esc. Tidak ada teks tampilan di berkas ini.
 */

const STORAGE_KEY = 'panel.sidebar.collapsed';

function readCollapsed() {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function writeCollapsed(value) {
    try {
        window.localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
    } catch {
        // Mode privat atau penyimpanan penuh: keadaan cukup di memori.
    }
}

window.panelShell = function panelShell() {
    return {
        collapsed: readCollapsed(),
        drawer: false,

        init() {
            // Drawer tidak boleh terbuka saat layar melebar ke desktop.
            const wide = window.matchMedia('(min-width: 1024px)');
            const sync = () => {
                if (wide.matches) {
                    this.drawer = false;
                }
            };

            sync();
            wide.addEventListener('change', sync);

            window.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    this.drawer = false;
                }
            });
        },

        toggleCollapsed() {
            this.collapsed = !this.collapsed;
            writeCollapsed(this.collapsed);
        },
    };
};
