// Get HTML elements
var form = document.getElementById("registrationForm");

var studentInput = document.getElementById("studentid");
var emailInput = document.getElementById("email");
var resultMessage = document.getElementById("result");

// Automatically generate AIUB email
studentInput.addEventListener("input", function () {

    if (this.value.trim() !== "") {
        emailInput.value =
            this.value.trim() + "@student.aiub.edu";
    } else {
        emailInput.value = "";
    }
});

// Error field mapping
var errorFields = {
    fullname: "fullnameError",
    studentid: "studentidError",
    email: "emailError",
    phone: "phoneError",
    usertype: "usertypeError",
    password: "passwordError",
    confirm_password: "confirmError"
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

// Display errors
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

// AJAX form submission
form.addEventListener("submit", function (event) {

    event.preventDefault();

    clearErrors();

    var submitButton = form.querySelector(
        'button[type="submit"]'
    );

    submitButton.disabled = true;
    submitButton.textContent = "Creating Account...";

    // 1. Create XMLHttpRequest object
    var xhttp = new XMLHttpRequest();

    // 2. Configure POST request
    xhttp.open("POST", form.action, true);

    // 3. Tell PHP that this is an AJAX request
    xhttp.setRequestHeader(
        "X-Requested-With",
        "XMLHttpRequest"
    );

    // 4. Handle server response
    xhttp.onreadystatechange = function () {

        // Request completed
        if (xhttp.readyState === 4) {

            submitButton.disabled = false;
            submitButton.textContent = "Create Account";

            // Check HTTP status
            if (xhttp.status >= 200 && xhttp.status < 300) {

                try {

                    // Convert JSON text into JavaScript object
                    var data = JSON.parse(xhttp.responseText);

                    if (data.success) {

    resultMessage.textContent = data.message;
    resultMessage.style.color = "green";
    resultMessage.hidden = false;

    form.reset();
    emailInput.value = "";

    // Redirect to Login.php after 2 seconds
    setTimeout(function () {
        window.location.href = "Login.php";
    }, 2000);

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

            } else if (xhttp.status === 422) {

                try {
                    var data = JSON.parse(xhttp.responseText);
                    showErrors(data.errors || {});
                } catch (error) {
                    resultMessage.textContent = "Validation failed.";
                    resultMessage.style.color = "red";
                    resultMessage.hidden = false;
                }

            } else {

                resultMessage.textContent =
                    "Server error: " + xhttp.status;

                resultMessage.style.color = "red";
                resultMessage.hidden = false;
            }
        }
    };

    // 5. Handle network error
    xhttp.onerror = function () {

        submitButton.disabled = false;
        submitButton.textContent = "Create Account";

        resultMessage.textContent =
            "Could not connect to the server.";

        resultMessage.style.color = "red";
        resultMessage.hidden = false;
    };

    // 6. Send form data to PHP
    xhttp.send(new FormData(form));

});