(() => {
    "use strict";

    const API_URL = "Found.php";
    const form = document.getElementById("foundForm");
    const formMessage = document.getElementById("formMessage");
    const listMessage = document.getElementById("listMessage");
    const itemsContainer = document.getElementById("foundItems");
    const submitButton = document.getElementById("submitButton");
    const cancelEditButton = document.getElementById("cancelEditButton");
    const refreshButton = document.getElementById("refreshButton");

    const fields = {
        id: document.getElementById("reportId"),
        name: document.getElementById("itemName"),
        category: document.getElementById("category"),
        location: document.getElementById("location"),
        keptAt: document.getElementById("keptAt"),
        date: document.getElementById("foundDate"),
        time: document.getElementById("foundTime"),
        description: document.getElementById("description"),
        info: document.getElementById("additionalInfo")
    };

    function localDateValue() {
        const date = new Date();
        const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
        return localDate.toISOString().slice(0, 10);
    }

    function showMessage(target, message, type) {
        target.textContent = message || "";
        target.className = message ? `message ${type || ""}` : "message";
    }

    async function readJson(response) {
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (error) {
            throw new Error("The server returned an unexpected response. Check Found.php and config.php.");
        }
        if (response.status === 401) {
            window.location.href = "Login_backup.html";
            throw new Error(data.message || "Please log in first.");
        }
        if (!response.ok || data.success === false) {
            throw new Error(data.message || "The request could not be completed.");
        }
        return data;
    }

    function createTextElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = text || "";
        return element;
    }

    function renderItems(items) {
        itemsContainer.replaceChildren();

        if (!Array.isArray(items) || items.length === 0) {
            itemsContainer.appendChild(createTextElement("p", "empty-state", "No found items have been reported yet."));
            return;
        }

        items.forEach((item) => {
            const card = createTextElement("article", "item-card", "");
            card.appendChild(createTextElement("h3", "", item.title));
            card.appendChild(createTextElement("span", "category-tag", item.category));
            card.appendChild(createTextElement("p", "item-meta", `Found at: ${item.location}`));
            card.appendChild(createTextElement("p", "item-meta", `Found date: ${item.item_date}`));
            if (item.item_now) {
                card.appendChild(createTextElement("p", "item-meta", `Currently kept at: ${item.item_now}`));
            }
            if (item.description) {
                card.appendChild(createTextElement("p", "item-description", item.description));
            }

            const contact = item.contact_phone
                ? `Reported by ${item.reporter || "Campus user"} · Contact: ${item.contact_phone}`
                : `Reported by ${item.reporter || "Campus user"}`;
            card.appendChild(createTextElement("p", "contact-line", contact));

            if (item.is_owner) {
                const actions = createTextElement("div", "card-actions", "");
                const editButton = createTextElement("button", "secondary-btn", "Edit");
                editButton.type = "button";
                editButton.addEventListener("click", () => beginEdit(item));

                const deleteButton = createTextElement("button", "danger-btn", "Delete");
                deleteButton.type = "button";
                deleteButton.addEventListener("click", () => deleteItem(item.id));

                actions.append(editButton, deleteButton);
                card.appendChild(actions);
            }

            itemsContainer.appendChild(card);
        });
    }

    async function loadItems() {
        showMessage(listMessage, "Loading found items...", "");
        try {
            const response = await fetch(`${API_URL}?action=list`, {
                method: "GET",
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            const data = await readJson(response);
            renderItems(data.items || []);
            showMessage(listMessage, "", "");
        } catch (error) {
            showMessage(listMessage, error.message, "error");
            itemsContainer.replaceChildren();
            itemsContainer.appendChild(createTextElement("p", "empty-state", "Could not load found items."));
        }
    }

    function unpackDescription(rawDescription) {
        let main = rawDescription || "";
        let time = "";
        let info = "";

        const timeRegex = /(?:\n\n)?Approximate time found:\s*(Morning|Afternoon|Evening|Night)\s*/i;
        const timeMatch = main.match(timeRegex);
        if (timeMatch) {
            time = timeMatch[1].charAt(0).toUpperCase() + timeMatch[1].slice(1).toLowerCase();
            main = main.replace(timeRegex, "").trim();
        }

        const infoRegex = /(?:\n\n)?Additional information:\s*([\s\S]*)$/i;
        const infoMatch = main.match(infoRegex);
        if (infoMatch) {
            info = infoMatch[1].trim();
            main = main.replace(infoRegex, "").trim();
        }

        return { main, time, info };
    }

    function beginEdit(item) {
        const parts = unpackDescription(item.description || "");
        fields.id.value = item.id;
        fields.name.value = item.title || "";
        fields.category.value = item.category || "";
        fields.location.value = item.location || "";
        fields.keptAt.value = item.item_now || "";
        fields.date.value = item.item_date || "";
        fields.time.value = parts.time;
        fields.description.value = parts.main;
        fields.info.value = parts.info;

        document.getElementById("formHeading").textContent = "Update Found Item Details";
        submitButton.textContent = "Update Found Report";
        cancelEditButton.hidden = false;
        showMessage(formMessage, "You are editing your found-item report.", "");
        form.scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function resetForm() {
        form.reset();
        fields.id.value = "";
        fields.date.value = localDateValue();
        document.getElementById("formHeading").textContent = "Found Item Details";
        submitButton.textContent = "Submit Found Report";
        cancelEditButton.hidden = true;
        form.querySelectorAll(".field-error").forEach((element) => { element.textContent = ""; });
        showMessage(formMessage, "", "");
    }

    async function submitForm(event) {
        event.preventDefault();
        showMessage(formMessage, "", "");

        if (!form.reportValidity()) return;

        const formData = new FormData(form);
        const isEdit = Boolean(fields.id.value);
        formData.set("action", isEdit ? "update" : "create");

        submitButton.disabled = true;
        submitButton.textContent = isEdit ? "Updating..." : "Submitting...";

        try {
            const response = await fetch(API_URL, {
                method: "POST",
                body: formData,
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            const data = await readJson(response);
            resetForm();
            showMessage(formMessage, data.message || "Found report saved successfully.", "success");
            await loadItems();
        } catch (error) {
            showMessage(formMessage, error.message, "error");
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = fields.id.value ? "Update Found Report" : "Submit Found Report";
        }
    }

    async function deleteItem(id) {
        if (!window.confirm("Delete this found-item report? This cannot be undone.")) return;

        const formData = new FormData();
        formData.set("action", "delete");
        formData.set("id", String(id));

        try {
            const response = await fetch(API_URL, {
                method: "POST",
                body: formData,
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            const data = await readJson(response);
            showMessage(listMessage, data.message || "Report deleted.", "success");
            await loadItems();
        } catch (error) {
            showMessage(listMessage, error.message, "error");
        }
    }

    form.addEventListener("submit", submitForm);
    cancelEditButton.addEventListener("click", resetForm);
    refreshButton.addEventListener("click", loadItems);
    fields.date.value = localDateValue();
    loadItems();
})();
