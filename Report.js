"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("reportForm");
    const loading = document.getElementById("initialLoading");
    const pageMessage = document.getElementById("pageMessage");
    const typeInputs = document.querySelectorAll('input[name="type"]');
    const itemNowGroup = document.getElementById("itemNowGroup");
    const categorySelect = document.getElementById("categoryId");
    const dateInput = document.getElementById("itemDate");
    const submitButton = document.getElementById("submitButton");
    let csrfToken = "";

    function showPageMessage(message, kind = "error") {
        pageMessage.textContent = message;
        pageMessage.className = `page-message ${kind}`;
        pageMessage.hidden = false;
    }

    function clearErrors() {
        document.querySelectorAll(".field-error").forEach(el => {
            el.textContent = "";
        });
        document.querySelectorAll(".invalid").forEach(el => {
            el.classList.remove("invalid");
        });
        pageMessage.hidden = true;
    }

    function setFieldError(fieldName, message) {
        const errorElement = document.getElementById(`${fieldName}Error`);
        if (errorElement) errorElement.textContent = message;

        const controls = document.querySelectorAll(`[name="${fieldName}"]`);
        controls.forEach(control => control.classList.add("invalid"));
    }

    function selectedType() {
        return document.querySelector('input[name="type"]:checked')?.value || "";
    }

    function updateTypeFields() {
        const isFound = selectedType() === "found";
        itemNowGroup.hidden = !isFound;
        if (!isFound) {
            document.querySelectorAll('input[name="item_now"]').forEach(input => {
                input.checked = false;
                input.classList.remove("invalid");
            });
            document.getElementById("item_nowError").textContent = "";
        }
    }

    typeInputs.forEach(input => input.addEventListener("change", updateTypeFields));

    function populateCategories(categories) {
        categorySelect.replaceChildren();
        const placeholder = document.createElement("option");
        placeholder.value = "";
        placeholder.textContent = "Select a category";
        categorySelect.appendChild(placeholder);

        categories.forEach(category => {
            const option = document.createElement("option");
            option.value = String(category.id);
            option.textContent = category.name;
            categorySelect.appendChild(option);
        });
    }

    async function initializeForm() {
        try {
            const response = await fetch("Report.php?action=init", {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store",
                headers: { "Accept": "application/json" }
            });
            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "Login.php";
                return;
            }
            if (!response.ok || !data.success) {
                throw new Error(data.message || "Unable to initialize report form.");
            }

            csrfToken = data.csrf_token;
            document.getElementById("csrfToken").value = csrfToken;
            dateInput.max = data.today;
            populateCategories(data.categories || []);

            document.getElementById("reporterName").textContent = data.reporter.fullname || "—";
            document.getElementById("reporterStudentId").textContent = data.reporter.studentid || "—";
            document.getElementById("reporterEmail").textContent = data.reporter.email || "—";
            document.getElementById("reporterPhone").textContent = data.reporter.phone || "—";
            document.getElementById("reporterRole").textContent = data.reporter.usertype || "—";

            // Preselect the type when coming from the Dashboard action button.
            const requestedType = new URLSearchParams(window.location.search).get("type");
            if (requestedType === "lost" || requestedType === "found") {
                const radio = document.querySelector(`input[name="type"][value="${requestedType}"]`);
                if (radio) radio.checked = true;
            }
            updateTypeFields();

            loading.hidden = true;
            form.hidden = false;
        } catch (error) {
            loading.hidden = true;
            showPageMessage(error.message);
            console.error("Report initialization error:", error);
        }
    }

    function validateForm() {
        clearErrors();
        let valid = true;

        const type = selectedType();
        const title = document.getElementById("title").value.trim();
        const description = document.getElementById("description").value.trim();
        const location = document.getElementById("location").value.trim();
        const date = dateInput.value;
        const category = categorySelect.value;
        const itemNow = document.querySelector('input[name="item_now"]:checked');
        const confirmed = document.getElementById("confirmation").checked;

        if (!type) {
            setFieldError("type", "Choose whether you lost or found the item.");
            valid = false;
        }
        if (title.length < 3 || title.length > 100) {
            setFieldError("title", "Item name must contain 3 to 100 characters.");
            valid = false;
        }
        if (!category) {
            setFieldError("category_id", "Please select a category.");
            valid = false;
        }
        if (location.length < 3 || location.length > 100) {
            setFieldError("location", "Location must contain 3 to 100 characters.");
            valid = false;
        }
        if (!date) {
            setFieldError("item_date", "Please select the date.");
            valid = false;
        } else if (date > dateInput.max) {
            setFieldError("item_date", "Date cannot be in the future.");
            valid = false;
        }
        if (description.length < 10 || description.length > 1000) {
            setFieldError("description", "Description must contain 10 to 1000 characters.");
            valid = false;
        }
        if (type === "found" && !itemNow) {
            setFieldError("item_now", "Select where the found item is currently kept.");
            valid = false;
        }
        if (!confirmed) {
            setFieldError("confirmation", "Please confirm the information is accurate.");
            valid = false;
        }
        return valid;
    }

    form.addEventListener("submit", async event => {
        event.preventDefault();
        if (!validateForm()) return;

        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';

        try {
            const formData = new FormData(form);
            const response = await fetch("Report.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                }
            });
            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "Login.php";
                return;
            }

            if (!response.ok || !data.success) {
                if (data.errors) {
                    Object.entries(data.errors).forEach(([field, message]) => {
                        setFieldError(field, message);
                    });
                }
                throw new Error(data.message || "Report could not be submitted.");
            }

            csrfToken = data.csrf_token || csrfToken;
            showPageMessage(data.message, "success");
            form.reset();
            // form.reset() clears the hidden token, so restore the newly rotated token.
            document.getElementById("csrfToken").value = csrfToken;
            updateTypeFields();
            window.scrollTo({ top: 0, behavior: "smooth" });

            // Keep the reporter data and categories in place; return to Dashboard on request.
            const dashboardLink = document.createElement("a");
            dashboardLink.href = data.redirect || "Dashboard.php";
            dashboardLink.className = "success-dashboard-link";
            dashboardLink.textContent = "View Dashboard";
            pageMessage.appendChild(document.createTextNode(" "));
            pageMessage.appendChild(dashboardLink);

        } catch (error) {
            showPageMessage(error.message);
            console.error("Report submission error:", error);
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Submit Report';
        }
    });

    initializeForm();
});
