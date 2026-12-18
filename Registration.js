
const form = document.getElementById("registrationForm");

const studentid = document.getElementById("studentid");
const email = document.getElementById("email");

studentid.addEventListener("input", function () {
    let id = studentid.value.trim();

    if (/^[0-9]{2}-[0-9]{5}-[0-9]$/.test(id)) {
        email.value = id + "@student.aiub.edu";
    } else {
        email.value = "";
    }
});

form.addEventListener("submit", function (event) {
    event.preventDefault();
    clearErrors();

    let fullname = document.getElementById("fullname");
    let phone = document.getElementById("phone");
    let usertype = document.getElementById("usertype");
    let password = document.getElementById("password");
    let confirm = document.getElementById("confirm-password");

    let valid = true;

    if (fullname.value.trim() === "") {
        showError(fullname, "fullnameError", "Full name is required.");
        valid = false;
    } else if (!/^[A-Za-z ]+$/.test(fullname.value.trim())) {
        showError(fullname, "fullnameError", "Only letters and spaces are allowed.");
        valid = false;
    } else if (fullname.value.trim().length < 3) {
        showError(fullname, "fullnameError", "Name must be at least 3 characters.");
        valid = false;
    } else {
        showSuccess(fullname);
    }

    if (studentid.value.trim() === "") {
        showError(studentid, "studentidError", "Student ID is required.");
        valid = false;
    } else if (!/^[0-9]{2}-[0-9]{5}-[0-9]$/.test(studentid.value.trim())) {
        showError(studentid, "studentidError", "Use the format 23-53637-3.");
        valid = false;
    } else {
        showSuccess(studentid);
    }

    if (email.value === "") {
        showError(email, "emailError", "Enter a valid Student ID first.");
        valid = false;
    } else {
        showSuccess(email);
    }

    if (phone.value.trim() === "") {
        showError(phone, "phoneError", "Phone number is required.");
        valid = false;
    } else if (!/^01[3-9][0-9]{8}$/.test(phone.value.trim())) {
        showError(phone, "phoneError", "Must be 11 digits starting with 013-019.");
        valid = false;
    } else {
        showSuccess(phone);
    }

    if (usertype.value === "") {
        showError(usertype, "usertypeError", "Please select a user type.");
        valid = false;
    } else {
        showSuccess(usertype);
    }

    let pw = password.value;

    if (pw === "") {
        showError(password, "passwordError", "Password is required.");
        valid = false;
    } else if (pw.length < 8) {
        showError(password, "passwordError", "Password must be at least 8 characters.");
        valid = false;
    } else if (!/[A-Z]/.test(pw)) {
        showError(password, "passwordError", "Add at least one uppercase letter.");
        valid = false;
    } else if (!/[a-z]/.test(pw)) {
        showError(password, "passwordError", "Add at least one lowercase letter.");
        valid = false;
    } else if (!/[0-9]/.test(pw)) {
        showError(password, "passwordError", "Add at least one digit.");
        valid = false;
    } else if (!/[^A-Za-z0-9]/.test(pw)) {
        showError(password, "passwordError", "Add at least one special character.");
        valid = false;
    } else {
        showSuccess(password);
    }

    if (confirm.value === "") {
        showError(confirm, "confirmError", "Please confirm your password.");
        valid = false;
    } else if (confirm.value !== pw) {
        showError(confirm, "confirmError", "Passwords do not match.");
        valid = false;
    } else {
        showSuccess(confirm);
    }

    if (valid) {
        const account = {
            fullname: fullname.value.trim(),
            studentid: studentid.value.trim(),
            email: email.value,
            phone: phone.value.trim(),
            usertype: usertype.value,
            password: pw
        };

        localStorage.setItem("campusAccount", JSON.stringify(account));

        const result = document.getElementById("result");
        result.textContent = "Account created for " + account.fullname + ". Redirecting to login...";
        result.hidden = false;

        form.reset();
        email.value = "";

        setTimeout(function () {
            window.location.href = "Login.html";
        }, 1500);
    }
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

    const result = document.getElementById("result");
    result.textContent = "";
    result.hidden = true;
}
