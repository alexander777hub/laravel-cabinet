import Alpine from "alpinejs";
import {
    createIcons,
    SlidersHorizontal,
    ChevronDown,
    ChevronRight,
    Copy,
    Building2,
    NotebookPen,
    Check,
    Inbox,
    PackageSearch,
    FileText,
    Package,
    Truck,
    History,
    Download,
    Eye,
    Search,
} from "lucide";

const icons = () =>
    createIcons({
        icons: {
            SlidersHorizontal,
            ChevronDown,
            ChevronRight,
            Copy,
            Building2,
            NotebookPen,
            Check,
            Inbox,
            PackageSearch,
            FileText,
            Package,
            Truck,
            History,
            Download,
            Eye,
            Search,
        },
    });
const delay = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const storageKey = "cabinet:operation";
const json = async (url, options = {}) => {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector("meta[name=csrf-token]")
                .content,
        },
    });
    if (!response.ok) {
        const error = new Error(
            response.status === 422
                ? (await response.json()).message
                : "Не удалось выполнить запрос. Обновите страницу.",
        );
        error.status = response.status;
        throw error;
    }
    return response.json();
};

Alpine.data("products", () => ({
    q: "",
    filter: "all",
    page: 1,
    size: 10,
    items: [],
    visible: [],
    init() {
        this.items = Array.from(this.$el.querySelectorAll("tbody tr"), (row, index) => ({
            index, status: row.dataset.status, text: row.dataset.text.toLowerCase(),
        }));
        this.$watch("q", () => this.showPage(1));
        this.$watch("filter", () => this.showPage(1));
        this.showPage(1);
    },
    get matches() {
        const query = this.q.trim().toLowerCase();
        return this.items.filter(item =>
            (this.filter === "all" || this.filter === item.status) && item.text.includes(query)
        );
    },
    get pages() {
        return Math.ceil(this.matches.length / this.size);
    },
    showPage(page) {
        this.page = page;
        const start = (this.page - 1) * this.size;
        this.visible = this.matches.slice(start, start + this.size).map(item => item.index);
    },
}));

Alpine.data("cabinet", () => ({
    scenario: document.querySelector("#offer").dataset.scenario,
    busy: false,
    menu: false,
    toast: "",
    timer: null,
    body: "",
    editing: null,
    notes: [],
    error: "",
    saving: false,
    retry: null,
    init() {
        const id = sessionStorage.getItem(storageKey);
        if (id) this.track(id);
    },
    notify(text, sticky = false) {
        clearTimeout(this.timer);
        this.toast = text;
        if (!sticky) this.timer = setTimeout(() => (this.toast = ""), 4000);
    },
    async copy(value) {
        try {
            await navigator.clipboard.writeText(value);
            this.notify("Скопировано");
        } catch {
            this.notify("Копирование недоступно");
        }
    },
    async switchTo(key) {
        this.menu = false;
        if (this.busy) return;
        this.busy = true;
        const url = "/?scenario=" + key;
        try {
            const res = await fetch(url);
            if (!res.ok) throw Error();
            const doc = new DOMParser().parseFromString(
                await res.text(),
                "text/html",
            );
            document
                .querySelector("#offer")
                .replaceWith(doc.querySelector("#offer"));
            this.scenario = key;
            history.replaceState(null, "", url);
            icons();
        } catch {
            this.notify("Не удалось загрузить сценарий");
        } finally {
            this.busy = false;
        }
    },
    resetForm() {
        this.editing = null;
        this.body = "";
        this.error = "";
    },
    async openNotes() {
        this.$refs.notes.showModal();
        try {
            this.notes = await json("/notes");
        } catch (e) {
            this.error = e.message;
        }
    },
    async save(action, note = this.editing) {
        if (this.saving) return;
        this.saving = true;
        this.error = "";
        const payload = JSON.stringify({
            action,
            id: note?.id,
            version: note?.version,
            body: this.body,
        });
        const key =
            this.retry?.payload === payload
                ? this.retry.key
                : crypto.randomUUID();
        this.retry = { key, payload };
        try {
            const result = await json("/notes", {
                method: "POST",
                body: JSON.stringify({ ...JSON.parse(payload), key }),
            });
            this.retry = null;
            this.$refs.notes.close();
            sessionStorage.setItem(storageKey, result.id);
            await this.track(result.id);
        } catch (e) {
            this.error = e.message;
            this.saving = false;
        }
    },
    async track(id) {
        this.saving = true;
        this.notify("Сохраняем изменения…", true);
        for (let i = 0; i < 45; i++) {
            await delay(i < 6 ? 1000 : 3000);
            try {
                const op = await json("/operations/" + id);
                if (["pending", "processing"].includes(op.status)) {
                    if (i === 44) {
                        this.notify(
                            "Операция продолжается. Обновите страницу.",
                        );
                        return;
                    }
                    continue;
                }
                if (op.status === "completed") {
                    this.notes = await json("/notes");
                    this.resetForm();
                    this.notify(
                        op.action === "delete"
                            ? "Заметка удалена"
                            : "Заметка сохранена",
                    );
                } else {
                    this.notify(
                        op.status === "conflict"
                            ? "Заметка изменилась. Откройте её заново."
                            : "Ошибка сохранения. Повторите попытку.",
                    );
                }
                break;
            } catch (e) {
                if ([403, 404].includes(e.status)) {
                    this.notify("Операция недоступна");
                    break;
                }
                if (i === 44) {
                    this.notify("Статус неизвестен. Обновите страницу.");
                    return;
                }
            }
            if (i === 44) {
                this.notify("Операция продолжается. Обновите страницу.");
                return;
            }
        }
        sessionStorage.removeItem(storageKey);
        this.saving = false;
    },
}));
icons();
Alpine.start();
