
// Get HTML elements
var form = document.getElementById("loginForm");

var loginInput = document.getElementById("email");
var passwordInput = document.getElementById("password");
var resultMessage = document.getElementById("result");

// Error field mapping
var errorFields = {
    login_id: "loginIdError",
    password: "passwordError"
};

// Clear previous errors
function clearErrors() {

    for (var field in errorFields) {
        document.getElementById(
            errorFields[field]
        ).textContent = "";
    }

    document.querySelectorAll(".errorBorder").forEach(function (element) {
        element.classList.remove("errorBorder");
    });

    resultMessage.textContent = "";
    resultMessage.hidden = true;
}

// Display server validation errors
function showErrors(errors) {

    for (var field in errors) {

        if (field === "general") {
            resultMessage.textContent = errors[field];
            resultMessage.style.color = "red";
            resultMessage.hidden = false;
            continue;
        }

        var errorID = errorFields[field];

        if (errorID) {

            document.getElementById(errorID).textContent =
                errors[field];

            var input = form.elements[field];

            if (input) {
                input.classList.add("errorBorder");
            }
        }
    }
}

// AJAX Login form submission
form.addEventListener("submit", function (event) {

    event.preventDefault();

    clearErrors();

    var submitButton = form.querySelector(
        'button[type="submit"]'
    );

    submitButton.disabled = true;
    submitButton.textContent = "Logging in...";

    // 1. Create XMLHttpRequest object
    var xhttp = new XMLHttpRequest();

    // 2. Configure POST request
    xhttp.open("POST", form.action, true);

    // 3. Set AJAX request header
    xhttp.setRequestHeader(
        "X-Requested-With",
        "XMLHttpRequest"
    );

    // 4. Handle server response
    xhttp.onreadystatechange = function () {

        if (xhttp.readyState === 4) {

            submitButton.disabled = false;
            submitButton.textContent = "Login";

            try {

                // 5. Convert JSON text into JavaScript object
                var data = JSON.parse(xhttp.responseText);

                // 6. Check HTTP status and login result
                if (xhttp.status >= 200 &&
                    xhttp.status < 300 &&
                    data.success) {

                    resultMessage.textContent = data.message;
                    resultMessage.style.color = "green";
                    resultMessage.hidden = false;

                    form.reset();

                    // 7. Redirect after successful login
                    setTimeout(function () {
                        window.location.href = data.redirect;
                    }, 1000);

                } else {

                    showErrors(data.errors || {});

                }

            } catch (error) {

                resultMessage.textContent =
                    "Invalid response received from server.";

                resultMessage.style.color = "red";
                resultMessage.hidden = false;

                console.error(error);
            }
        }
    };

    // 8. Handle network error
    xhttp.onerror = function () {

        submitButton.disabled = false;
        submitButton.textContent = "Login";

        resultMessage.textContent =
            "Could not connect to the server.";

        resultMessage.style.color = "red";
        resultMessage.hidden = false;
    };

    // 9. Send form data to PHP
    xhttp.send(new FormData(form));

});
