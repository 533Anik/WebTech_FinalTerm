const form = document.querySelector(".account-form");
const studentId = document.querySelector("#studentid");

if (studentId) {
    studentId.addEventListener("input", () => {
        const id = studentId.value.trim();
        form.elements.email.value = id ? id + "@student.aiub.edu" : "";
    });
}

// PHP handles validation for both AJAX and regular form submissions.
form.addEventListener("submit", async event => {
    event.preventDefault();
    const button = form.querySelector("button");
    const label = button.textContent;
    const general = document.getElementById("general-error");
    form.querySelectorAll(".error").forEach(error => error.textContent = "");
    form.querySelectorAll("[aria-invalid]").forEach(input => input.removeAttribute("aria-invalid"));
    button.disabled = true;
    button.textContent = "Please wait…";
    try {
        const response = await fetch(form.action, {
            method: "POST",
            headers: {"X-Requested-With": "XMLHttpRequest"},
            body: new FormData(form)
        });
        if (response.redirected || response.status === 401) {
            location.assign("index.php");
            return;
        }
        const data = await response.json();
        if (data.success) {
            location.assign(data.redirect);
            return;
        }
        if (data.errors) {
            for (const [name, error] of Object.entries(data.errors)) {
                document.getElementById(name + "-error").textContent = error;
                form.elements[name]?.setAttribute("aria-invalid", "true");
            }
            form.querySelector("[aria-invalid]")?.focus();
        } else {
            general.textContent = data.message;
        }
    } catch {
        general.textContent = "Could not save. Check your connection and try again.";
    } finally {
        button.disabled = false;
        button.textContent = label;
    }
});
