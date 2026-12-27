
"use strict";

document.addEventListener("DOMContentLoaded", function () {

    const API = "Dashboard_api.php";

    const searchForm = document.getElementById("searchForm");
    const searchInput = document.getElementById("searchInput");
    const categorySelect = document.getElementById("categorySelect");
    const locationSelect = document.getElementById("locationSelect");
    const dateInput = document.getElementById("dateInput");

    const cardsGrid = document.getElementById("cardsGrid");
    const loadingMessage = document.getElementById("loadingMessage");
    const emptyMessage = document.getElementById("emptyMessage");
    const searchError = document.getElementById("searchError");
    const dashboardMessage = document.getElementById("dashboardMessage");

    const modal = document.getElementById("detailsModal");
    const modalTitle = document.getElementById("modalTitle");
    const modalBody = document.getElementById("modalBody");
    const closeModal = document.getElementById("closeModal");

    if (!searchForm || !cardsGrid || !loadingMessage) {
        console.error("Dashboard HTML elements are missing.");
        return;
    }

    let filtersLoaded = false;


    // LOAD ITEMS THROUGH AJAX

    async function loadItems(action = "recent") {

        loadingMessage.hidden = false;
        loadingMessage.textContent = "Loading items...";

        cardsGrid.replaceChildren();

        emptyMessage.hidden = true;
        searchError.textContent = "";

        if (dashboardMessage) {
            dashboardMessage.textContent = "";
        }

        const params = new URLSearchParams({
            action: action,
            keyword: searchInput.value.trim(),
            category: categorySelect.value,
            location: locationSelect.value,
            date: dateInput.value
        });

        try {

            const response = await fetch(
                API + "?" + params.toString(),
                {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest"
                    }
                }
            );

            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "Login.php";
                return;
            }

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || "Unable to retrieve items."
                );
            }

            // IMPORTANT: HIDE LOADING MESSAGE
            loadingMessage.hidden = true;


            // Load categories and locations

            if (!filtersLoaded) {

                populateDropdown(
                    categorySelect,
                    data.categories || [],
                    "All Categories"
                );

                populateDropdown(
                    locationSelect,
                    data.locations || [],
                    "All Locations"
                );

                filtersLoaded = true;
            }


            // Display database records

            displayItems(data.items || []);

            if (dashboardMessage) {
                dashboardMessage.textContent =
                    data.count + " item(s) found.";
            }

        } catch (error) {

            // Hide loading message even when an error occurs
            loadingMessage.hidden = true;

            cardsGrid.replaceChildren();

            emptyMessage.hidden = true;

            if (dashboardMessage) {
                dashboardMessage.textContent = error.message;
                dashboardMessage.classList.add("error-message");
            }

            console.error("Dashboard AJAX Error:", error);
        }
    }


    // POPULATE DROPDOWNS

    function populateDropdown(select, values, defaultText) {

        const previousValue = select.value;

        select.replaceChildren();

        const firstOption = document.createElement("option");

        firstOption.value = "";
        firstOption.textContent = defaultText;

        select.appendChild(firstOption);

        values.forEach(function (value) {

            const option = document.createElement("option");

            option.value = value;
            option.textContent = value;

            select.appendChild(option);

        });

        if (values.includes(previousValue)) {
            select.value = previousValue;
        }
    }


    // DISPLAY DATABASE ITEMS

    function displayItems(items) {

        cardsGrid.replaceChildren();

        if (!items.length) {

            emptyMessage.textContent =
                "No lost or found items available.";

            emptyMessage.hidden = false;

            return;
        }

        emptyMessage.hidden = true;

        items.forEach(function (item) {

            const card = document.createElement("div");

            card.className = "card";


            const imageBox = document.createElement("div");

            imageBox.className = "card-img-placeholder";


            const icons = {
                "Electronics": "fa-mobile-screen-button",
                "Bags": "fa-bag-shopping",
                "Bottles": "fa-bottle-water",
                "Keys": "fa-key",
                "Books": "fa-book",
                "Clothing": "fa-shirt",
                "ID & Cards": "fa-id-card",
                "Other": "fa-box"
            };

            const icon = document.createElement("i");

            icon.className =
                "fa-solid " +
                (icons[item.category] || "fa-box") +
                " item-icon";

            imageBox.appendChild(icon);


            const content = document.createElement("div");

            content.className = "card-content";


            const type = document.createElement("span");

            type.className =
                "card-type " + item.type;

            type.textContent =
                item.type === "lost" ? "Lost Item" : "Found Item";


            const title = document.createElement("h3");

            title.textContent = item.title;


            const category = document.createElement("p");

            category.textContent =
                "Category: " + item.category;


            const location = document.createElement("p");

            location.textContent =
                "Location: " + item.location;


            const date = document.createElement("p");

            date.textContent =
                "Date: " + formatDate(item.item_date);


            const button = document.createElement("button");

            button.type = "button";

            button.className = "btn-card";

            button.textContent = "View Details";

            button.addEventListener("click", function () {
                viewDetails(item.id);
            });


            content.append(
                type,
                title,
                category,
                location,
                date,
                button
            );

            card.append(imageBox, content);

            cardsGrid.appendChild(card);

        });
    }


    // FORMAT DATE

    function formatDate(value) {

        if (!value) return "Not available";

        const parts = value.split("-");

        if (parts.length !== 3) return value;

        const date = new Date(
            Number(parts[0]),
            Number(parts[1]) - 1,
            Number(parts[2])
        );

        return date.toLocaleDateString("en-GB", {
            day: "2-digit",
            month: "short",
            year: "numeric"
        });
    }


    // SEARCH

    searchForm.addEventListener("submit", function (event) {

        event.preventDefault();

        const keyword = searchInput.value.trim();

        if (keyword.length === 1) {

            searchError.textContent =
                "Enter at least 2 characters or clear the search.";

            return;
        }

        if (keyword.length > 100) {

            searchError.textContent =
                "Search keyword is too long.";

            return;
        }

        loadItems("search");
    });


    // RESET

    searchForm.addEventListener("reset", function () {

        setTimeout(function () {

            searchError.textContent = "";

            loadItems("recent");

        }, 0);

    });


    // ITEM DETAILS

    async function viewDetails(id) {

        if (!modal || !modalBody || !modalTitle) return;

        modalTitle.textContent = "Loading details...";

        modalBody.replaceChildren();

        modal.hidden = false;

        try {

            const response = await fetch(
                API + "?action=detail&id=" + encodeURIComponent(id),
                {
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: {
                        "Accept": "application/json"
                    }
                }
            );

            const data = await response.json();

            if (response.status === 401) {
                window.location.href = "Login.php";
                return;
            }

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Unable to load details.");
            }

            const item = data.item;

            modalTitle.textContent = item.title;

            addDetail("Type", item.type);
            addDetail("Category", item.category);
            addDetail("Location", item.location);
            addDetail("Date", formatDate(item.item_date));
            addDetail("Description", item.description);
            addDetail("Status", item.status);
            addDetail("Reported By", item.reporter);

        } catch (error) {

            modalTitle.textContent = "Error";

            addDetail("Message", error.message);
        }
    }


    function addDetail(label, value) {

        const p = document.createElement("p");

        const strong = document.createElement("strong");

        strong.textContent = label + ": ";

        p.append(
            strong,
            document.createTextNode(value || "Not available")
        );

        modalBody.appendChild(p);
    }


    // CLOSE MODAL

    if (closeModal && modal) {

        closeModal.addEventListener("click", function () {
            modal.hidden = true;
        });

        modal.addEventListener("click", function (event) {

            if (event.target === modal) {
                modal.hidden = true;
            }

        });

    }


    // INITIAL DATABASE LOAD

    loadItems("recent");

});
