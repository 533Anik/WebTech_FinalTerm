
const form = document.getElementById("loginForm");

let wrongAttempts = 0;
let isLocked = false;

form.addEventListener("submit", function (event) {
    event.preventDefault();
    clearErrors();

    let email = document.getElementById("email");
    let password = document.getElementById("password");

    let valid = true;

    let idValue = email.value.trim();

    if (idValue === "") {
        showError(email, "emailError", "Email or Student ID is required.");
        valid = false;
    } else if (
        !/^[0-9]{2}-[0-9]{5}-[0-9]$/.test(idValue) &&
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(idValue)
    ) {
        showError(email, "emailError", "Enter a valid email or Student ID.");
        valid = false;
    } else {
        showSuccess(email);
    }

    if (password.value === "") {
        showError(password, "passwordError", "Password is required.");
        valid = false;
    } else {
        showSuccess(password);
    }

    if (!valid) {
        return;
    }

    if (isLocked) {
        showError(password, "passwordError", "Locked. Try again after 1 minute.");
        return;
    }

    let savedAccount = localStorage.getItem("campusAccount");

    if (savedAccount === null) {
        showError(email, "emailError", "No registered account found. Please register first.");
        return;
    }

    let account = JSON.parse(savedAccount);

    if (
        idValue !== account.email &&
        idValue !== account.studentid
    ) {
        showError(email, "emailError", "Email or Student ID is not registered.");
        return;
    }

    if (password.value !== account.password) {
        wrongAttempts++;

        showError(password, "passwordError",
            "Wrong password! Attempt " + wrongAttempts + " of 3.");

        if (wrongAttempts >= 3) {
            isLocked = true;
            password.disabled = true;

            document.getElementById("passwordError").textContent =
                "Too many wrong attempts. Locked for 1 minute.";

            setTimeout(function () {
                isLocked = false;
                wrongAttempts = 0;
                password.disabled = false;
                password.classList.remove("errorBorder");

                document.getElementById("passwordError").textContent =
                    "You can try again now.";
            }, 60000);
        }

        return;
    }

    wrongAttempts = 0;

    sessionStorage.setItem("loggedInUser", JSON.stringify({
        fullname: account.fullname,
        studentid: account.studentid,
        email: account.email,
        usertype: account.usertype
    }));

    document.getElementById("result").textContent =
        "Login successful. Redirecting...";

    form.reset();

    setTimeout(function () {
        window.location.href = "Dashboard.html";
    }, 1000);
});

function showError(input, errorId, message) {
    input.classList.add("errorBorder");
    input.classList.remove("successBorder");
    document.getElementById(errorId).textContent = message;
}

function showSuccess(input) {
    input.classList.remove("errorBorder");
    input.classList.add("successBorder");
}

function clearErrors() {
    let errors = document.querySelectorAll(".error");

    errors.forEach(function (item) {
        item.textContent = "";
    });

    let fields = document.querySelectorAll("input, select");

    fields.forEach(function (field) {
        field.classList.remove("errorBorder");
        field.classList.remove("successBorder");
    });

    document.getElementById("result").textContent = "";
}
