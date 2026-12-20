const storage = "cabinet:orderJob";
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
export default (json, copy) => ({
    copy,
    rows: [],
    number: null,
    draft: { items: [] },
    saving: false,
    error: "",
    toast: "",
    timer: null,
    retry: null,
    get selected() {
        return this.rows.find((row) => row.number === this.number);
    },
    init() {
        [this.rows, this.number] = JSON.parse(
            document.getElementById("initial").textContent,
        );
        const id = sessionStorage.getItem(storage);
        if (id) this.track(id);
    },
    notify(text, sticky = false) {
        clearTimeout(this.timer);
        this.toast = text;
        if (!sticky) this.timer = setTimeout(() => (this.toast = ""), 5000);
    },
    edit(row) {
        this.error = "";
        this.draft = row
            ? {
                  ...JSON.parse(JSON.stringify(row.details)),
                  number: row.number,
                  version: row.version,
              }
            : { title: "", items: [] };
        if (!row) this.add();
        this.$refs.editor.showModal();
    },
    add() {
        this.draft.items.push({ clientName: "", quantity: 1, unit: "шт." });
    },
    remove(row) {
        if (confirm("Удалить заявку № " + row.number + "?")) {
            this.draft = {
                number: row.number,
                version: row.version,
                items: [],
            };
            this.submit("DELETE");
        }
    },
    async refresh() {
        this.rows = await json("/orders");
        if (this.number && !this.selected) {
            this.number = null;
            history.replaceState(null, "", "/orders");
        }
    },
    async submit(method) {
        if (this.saving) return;
        this.saving = true;
        this.error = "";
        const { number, ...data } = this.draft;
        const path = number ? "/orders/" + number : "/orders";
        const signature = method + path + JSON.stringify(data);
        const key =
            this.retry?.signature === signature
                ? this.retry.key
                : crypto.randomUUID();
        this.retry = { signature, key };
        try {
            const op = await json(path, {
                method,
                body: JSON.stringify({ ...data, key }),
            });
            this.retry = null;
            this.$refs.editor.close();
            sessionStorage.setItem(storage, op.id);
            await this.track(op.id);
        } catch (e) {
            this.saving = false;
            if (this.$refs.editor.open) this.error = e.message;
            else this.notify(e.message);
        }
    },
    async track(id) {
        this.saving = true;
        this.notify("Обрабатываем заявку…", true);
        for (let i = 0; i < 45; i++) {
            await wait(i < 6 ? 1000 : 3000);
            try {
                const op = await json("/operations/" + id);
                if (["pending", "processing"].includes(op.status)) continue;
                await this.refresh();
                const messages = {
                    "order.create": "Заявка создана",
                    "order.update": "Заявка изменена",
                    "order.delete": "Заявка удалена",
                };
                this.notify(
                    op.status === "completed"
                        ? messages[op.action]
                        : op.status === "conflict"
                          ? "Заявка изменилась. Проверьте актуальные данные."
                          : "Не удалось сохранить заявку. Повторите попытку.",
                );
            } catch (e) {
                if (![403, 404].includes(e.status)) continue;
                this.notify("Операция недоступна в этой сессии.");
            }
            sessionStorage.removeItem(storage);
            this.saving = false;
            return;
        }
        this.notify(
            "Нет подтверждения. Обновите страницу для повторной проверки.",
            true,
        );
    },
});
