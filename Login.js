
"use strict";


// ==========================================
// 1. WAIT UNTIL HTML IS LOADED
// ==========================================

document.addEventListener("DOMContentLoaded", function () {


    // ======================================
    // 2. GET HTML ELEMENTS
    // ======================================

    const form = document.getElementById("loginForm");

    if (!form) return;


    const loginInput =
        document.getElementById("email");

    const passwordInput =
        document.getElementById("password");

    const loginIdError =
        document.getElementById("loginIdError");

    const passwordError =
        document.getElementById("passwordError");

    const result =
        document.getElementById("result");

    const submitButton =
        form.querySelector('button[type="submit"]');


    // ======================================
    // 3. CLEAR OLD ERRORS
    // ======================================

    function clearMessages() {

        loginIdError.textContent = "";

        passwordError.textContent = "";

        result.textContent = "";

        result.hidden = true;

        loginInput.classList.remove("errorBorder");

        passwordInput.classList.remove("errorBorder");

    }


    // ======================================
    // 4. DISPLAY GENERAL MESSAGE
    // ======================================

    function showMessage(message, color) {

        result.textContent = message;

        result.style.color = color;

        result.hidden = false;

    }


    // ======================================
    // 5. LOGIN FORM SUBMISSION
    // ======================================

    form.addEventListener("submit", async function (event) {

        event.preventDefault();

        clearMessages();


        // Get input values

        const loginId = loginInput.value.trim();

        const password = passwordInput.value;


        // ==================================
        // 6. JAVASCRIPT VALIDATION
        // ==================================

        const validStudentId =
            /^[0-9]{2}-[0-9]{5}-[0-9]$/.test(loginId);

        const validEmail =
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(loginId);

        let valid = true;


        // Validate Login ID

        if (loginId === "") {

            loginIdError.textContent =
                "Email or Student ID is required.";

            loginInput.classList.add("errorBorder");

            valid = false;

        } else if (!validStudentId && !validEmail) {

            loginIdError.textContent =
                "Enter a valid Email or Student ID.";

            loginInput.classList.add("errorBorder");

            valid = false;

        }


        // Validate Password

        if (password === "") {

            passwordError.textContent =
                "Password is required.";

            passwordInput.classList.add("errorBorder");

            valid = false;

        } else if (password.length > 72) {

            passwordError.textContent =
                "Password is too long.";

            passwordInput.classList.add("errorBorder");

            valid = false;

        }


        // Stop if validation fails

        if (!valid) {

            return;

        }


        // ==================================
        // 7. DISABLE LOGIN BUTTON
        // ==================================

        submitButton.disabled = true;

        submitButton.textContent = "Logging in...";


        // ==================================
        // 8. SEND AJAX REQUEST TO PHP
        // ==================================

        try {

            const response = await fetch(form.action, {

                method: "POST",

                body: new FormData(form),

                headers: {

                    "X-Requested-With": "XMLHttpRequest",

                    "Accept": "application/json"

                },

                credentials: "same-origin",

                cache: "no-store"

            });


            // ==================================
            // 9. RECEIVE PHP JSON RESPONSE
            // ==================================

            let data;

            try {

                data = await response.json();

            } catch (error) {

                throw new Error(
                    "Invalid response received from the server."
                );

            }


            // ==================================
            // 10. SUCCESSFUL LOGIN
            // ==================================

            if (response.ok && data.success === true) {

                showMessage(
                    data.message || "Login successful!",
                    "green"
                );


                // Redirect to Dashboard.php

                window.location.href =
                    data.redirect || "Dashboard.php";

                return;

            }


            // ==================================
            // 11. HANDLE PHP VALIDATION ERRORS
            // ==================================

            if (data.errors) {


                if (data.errors.login_id) {

                    loginIdError.textContent =
                        data.errors.login_id;

                    loginInput.classList.add("errorBorder");

                }


                if (data.errors.password) {

                    passwordError.textContent =
                        data.errors.password;

                    passwordInput.classList.add("errorBorder");

                }

            }


            // Display general PHP error

            showMessage(
                data.message || "Login failed. Please try again.",
                "#c0392b"
            );


        } catch (error) {


            // ==================================
            // 12. HANDLE NETWORK ERRORS
            // ==================================

            showMessage(
                error.message ||
                "Could not connect to the server. Check XAMPP.",
                "#c0392b"
            );

            console.error("Login AJAX Error:", error);


        } finally {


            // ==================================
            // 13. ENABLE BUTTON AGAIN
            // ==================================

            submitButton.disabled = false;

            submitButton.textContent = "Login";

        }

    });

});
