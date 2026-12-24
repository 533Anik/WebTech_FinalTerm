const results = document.getElementById("results");

// Replace just the results when searching. The same form works without JS.
results.addEventListener("submit", async event => {
    const form = event.target;
    if (!form.matches(".search")) {
        if (event.submitter?.value === "delete" && !confirm("Delete this report permanently?")) {
            event.preventDefault();
        }
        return;
    }

    event.preventDefault();
    const url = form.action + "?" + new URLSearchParams(new FormData(form));
    const button = form.querySelector("button");
    button.disabled = true;
    button.textContent = "Searching…";
    try {
        const response = await fetch(url, {headers: {Accept: "text/html"}});
        if (!response.ok || response.redirected) {
            location.assign(response.url);
            return;
        }
        const page = new DOMParser().parseFromString(await response.text(), "text/html");
        results.replaceChildren(...page.getElementById("results").childNodes);
        history.replaceState(null, "", url);
        const title = document.getElementById("list-title");
        title.tabIndex = -1;
        title.focus({preventScroll: true});
    } catch {
        location.assign(url);
    }
});
