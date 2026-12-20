import Alpine from "alpinejs";
import {
    createIcons,
    ArrowDown,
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
            ArrowDown,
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

async function waitForOperation(id) {
    for (let attempt = 0; attempt < 45; attempt++) {
        await delay(attempt < 5 ? 700 : 2500);
        try {
            const op = await json("/operations/" + id);
            if (!["pending", "processing"].includes(op.status)) return op;
        } catch (error) {
            if ([403, 404].includes(error.status)) throw error;
        }
    }
    throw new Error("Статус пока неизвестен. Обновите страницу для проверки.");
}

Alpine.data("itemEditor", () => ({
    item: {},
    fields: {},
    price: "",
    busy: false,
    message: "",
    failed: false,
    init() {
        this.item = JSON.parse(
            document.getElementById("item-data").textContent,
        );
        this.fill(this.item.editable);
        const key = sessionStorage.getItem(this.storage);
        if (key) this.track(key);
    },
    get storage() {
        return "cabinet:item:" + this.item.id;
    },
    fill(source) {
        this.fields = { ...source };
        this.price =
            source.unitPriceKopecks === null
                ? ""
                : String(source.unitPriceKopecks / 100);
    },
    openPrice() {
        this.fields.status = "matched";
        this.$nextTick(() => {
            const input = this.$refs.priceInput;
            input.focus({ preventScroll: true });
            input.scrollIntoView({
                block: "center",
                behavior: matchMedia("(prefers-reduced-motion: reduce)").matches
                    ? "instant"
                    : "smooth",
            });
        });
    },
    get cents() {
        if (this.fields.status === "pending") return null;
        const input = String(this.price).trim().replace(",", ".");
        if (!/^\d{1,7}(\.\d{1,2})?$/.test(input)) return null;
        const [rub, kop = ""] = input.split(".");
        return Number(rub) * 100 + Number(kop.padEnd(2, "0"));
    },
    get total() {
        if (
            !this.cents ||
            !Number.isInteger(this.fields.quantity) ||
            this.fields.quantity < 1
        )
            return "—";
        return (
            ((this.cents * this.fields.quantity) / 100).toLocaleString(
                "ru-RU",
                { maximumFractionDigits: 2 },
            ) + " ₽"
        );
    },
    async save() {
        if (this.busy) return;
        if (
            this.fields.status === "matched" &&
            (!this.cents || this.cents > 900000000)
        ) {
            this.failed = true;
            this.message = "Введите цену от 0,01 до 9 000 000 ₽.";
            return;
        }
        this.failed = false;
        this.busy = true;
        try {
            const op = await json("/products/" + this.item.id, {
                method: "PATCH",
                body: JSON.stringify({
                    ...this.fields,
                    unitPriceKopecks: this.cents,
                    version: this.item.version,
                    key: crypto.randomUUID(),
                }),
            });
            sessionStorage.setItem(this.storage, op.id);
            await this.track(op.id);
        } catch (e) {
            this.failed = true;
            this.message = e.message;
            this.busy = false;
        }
    },
    async track(id) {
        this.busy = true;
        this.message = "Сохраняем изменения…";
        try {
            const op = await waitForOperation(id);
            sessionStorage.removeItem(this.storage);
            if (op.status === "completed") {
                this.item = await json(location.pathname + location.search);
                this.fill(this.item.editable);
                this.message = "Изменения сохранены";
                this.busy = false;
                return;
            }
            this.failed = true;
            this.message =
                op.status === "conflict"
                    ? "Позицию изменили в другой вкладке. Обновите страницу."
                    : "Ошибка сохранения. Повторите попытку.";
            if (op.status === "blocked") {
                this.message = "Сначала верните заявку на этап «Подбор товаров».";
            }
            this.busy = op.status === "conflict";
        } catch (e) {
            if ([403, 404].includes(e.status)) {
                sessionStorage.removeItem(this.storage);
                this.busy = false;
            }
            this.failed = true;
            this.message = e.message;
        }
    },
}));
Alpine.data("products", () => ({
    q: "",
    filter: "all",
    page: 1,
    size: 10,
    items: [],
    visible: [],
    init() {
        this.items = Array.from(
            this.$el.querySelectorAll("tbody tr"),
            (row, index) => ({
                index,
                status: row.dataset.status,
                text: row.dataset.text.toLowerCase(),
            }),
        );
        const previous = JSON.parse(sessionStorage.getItem("cabinet:goods"));
        sessionStorage.removeItem("cabinet:goods");
        const size = Number(localStorage.getItem("cabinet:size"));
        if ([2, 5, 10, 20, 50].includes(size)) this.size = size;
        if (previous && location.hash === "#goods") {
            this.q = previous.q;
            this.filter = previous.filter;
        }
        this.$watch("size", () => {
            localStorage.setItem("cabinet:size", this.size);
            this.showPage(1);
        });
        this.$watch("q", () => this.showPage(1));
        this.$watch("filter", () => this.showPage(1));
        this.showPage(Math.max(1, Math.min(previous?.page || 1, this.pages)));
    },
    remember() {
        sessionStorage.setItem(
            "cabinet:goods",
            JSON.stringify({ page: this.page, filter: this.filter, q: this.q }),
        );
    },
    get matches() {
        const query = this.q.trim().toLowerCase();
        return this.items.filter(
            (item) =>
                (this.filter === "all" || this.filter === item.status) &&
                item.text.includes(query),
        );
    },
    get pages() {
        return Math.ceil(this.matches.length / this.size);
    },
    showPage(page) {
        this.page = page;
        const start = (this.page - 1) * this.size;
        this.visible = this.matches
            .slice(start, start + this.size)
            .map((item) => item.index);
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
        if (document.querySelector(".reset-message")) {
            Object.keys(sessionStorage).filter(key => key.startsWith("cabinet:"))
                .forEach(key => sessionStorage.removeItem(key));
        }
        if (document.body.dataset.mode !== "employee") return;
        const id = sessionStorage.getItem(storageKey);
        if (id) this.track(id);
        const pending = sessionStorage.getItem("cabinet:status");
        if (pending) this.trackStatus(pending);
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
        try {
            const op = await json(document.body.dataset.statusUrl, {
                method: "PATCH",
                body: JSON.stringify({ key: crypto.randomUUID(), stage: key }),
            });
            sessionStorage.setItem("cabinet:status", op.id);
            await this.trackStatus(op.id);
        } catch (error) {
            this.busy = false;
            this.notify(error.message);
        }
    },
    async trackStatus(id) {
        this.busy = true;
        this.notify("Меняем статус заявки…", true);
        try {
            const op = await waitForOperation(id);
            sessionStorage.removeItem("cabinet:status");
            if (op.status === "blocked") {
                throw Error("Подберите все товары, чтобы перейти к этому этапу.");
            }
            if (op.status === "failed")
                throw Error("Не удалось изменить статус");
            const res = await fetch("/", { cache: "no-store" });
            if (!res.ok) throw Error("Обновите страницу для проверки статуса");
            const doc = new DOMParser().parseFromString(
                await res.text(),
                "text/html",
            );
            const offer = doc.querySelector("#offer");
            document.querySelector("#offer").replaceWith(offer);
            this.scenario = offer.dataset.scenario;
            history.replaceState(null, "", "/?scenario=" + this.scenario);
            icons();
            this.notify(
                op.status === "conflict"
                    ? "Статус обновлён в другой вкладке"
                    : "Статус заявки изменён",
            );
        } catch (error) {
            if ([403, 404].includes(error.status))
                sessionStorage.removeItem("cabinet:status");
            this.notify(error.message);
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
