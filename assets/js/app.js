/* =========================================
   BiblioUniv - JavaScript principal
   ========================================= */

const $ = (selector, root = document) => root.querySelector(selector);

/* =========================================
   BOOKS - DATABASE
   ========================================= */

const catalogueBooks = Array.isArray(window.catalogueBooks)
    ? window.catalogueBooks
    : [];

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

function getCover(cover) {
    if (!cover) {
        return "assets/img/default-book.jpg";
    }

    if (
        cover.startsWith("http://") ||
        cover.startsWith("https://") ||
        cover.startsWith("/")
    ) {
        return cover;
    }

    return cover;
}

function bookCard(book) {
    const title = escapeHTML(book.title);
    const author = escapeHTML(book.author);
    const category = escapeHTML(book.category);
    const isbn = escapeHTML(book.isbn);
    const cover = escapeHTML(getCover(book.cover));

    const available = Boolean(book.available);

    return `
        <article class="book-card">

            <a class="book-cover" href="livre.php?id=${Number(book.id)}">

                <img
                    src="${cover}"
                    alt="Cover image for ${title}"
                    loading="lazy"
                    onerror="this.onerror=null;this.src='assets/img/default-book.jpg';"
                >

                <span class="cover-shade"></span>

            </a>

            <div class="book-meta">

                <span class="book-category">
                    ${category}
                </span>

                <span class="book-status ${available ? "is-available" : "is-unavailable"}">
                    ${available ? "Available" : "Unavailable"}
                </span>

            </div>

            <h3>
                <a href="livre.php?id=${Number(book.id)}">
                    ${title}
                </a>
            </h3>

            <p>${author}</p>

        </article>
    `;
}

function renderBooks(target, books) {
    if (!target) return;

    if (books.length === 0) {
        target.innerHTML = `
            <p class="empty-state">
                No books match your search.
            </p>
        `;
        return;
    }

    target.innerHTML = books.map(bookCard).join("");
}

/* =========================================
   HOMEPAGE - LATEST BOOKS
   ========================================= */

const latestBooks = $("#latestBooks");

if (latestBooks) {
    renderBooks(latestBooks, catalogueBooks.slice(0, 6));
}

/* =========================================
   CATALOGUE - SEARCH AND FILTERS
   ========================================= */

let currentPage = 1;
const booksPerPage = 9;
let catalogueRequestNumber = 0;
let catalogueSearchTimer = null;

async function updateCatalogue() {
    const target = $("#catalogueBooks");
    if (!target) return;

    const searchInput = $("#bookSearch");
    const categoryInput = $("#categoryFilter");
    const availabilityInput = $("#availabilityFilter");

    const params = new URLSearchParams({
        q: (searchInput?.value || "").trim(),
        category: categoryInput?.value || "",
        availability: availabilityInput?.value || "",
        page: String(currentPage)
    });

    const requestNumber = ++catalogueRequestNumber;
    target.setAttribute("aria-busy", "true");

    try {
        const response = await fetch(`ajax/search_books.php?${params.toString()}`, {
            method: "GET",
            headers: {
                "Accept": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();

        // Ignore an older response if the user has already changed the search.
        if (requestNumber !== catalogueRequestNumber) return;

        if (!result.success || !Array.isArray(result.books)) {
            throw new Error("Invalid catalogue response");
        }

        currentPage = Number(result.page) || 1;
        renderBooks(target, result.books);

        const resultsCount = $("#resultsCount");
        if (resultsCount) {
            const total = Number(result.total) || 0;
            resultsCount.textContent =
                `Showing ${total} book${total === 1 ? "" : "s"}`;
        }

        renderPagination(Number(result.totalPages) || 1);

    } catch (error) {
        if (requestNumber !== catalogueRequestNumber) return;

        console.error("Catalogue AJAX search failed:", error);
        target.innerHTML = `
            <p class="empty-state">
                Unable to load books. Please refresh the page and try again.
            </p>
        `;

        const resultsCount = $("#resultsCount");
        if (resultsCount) resultsCount.textContent = "Books could not be loaded.";

        const nav = $("#pagination");
        if (nav) nav.innerHTML = "";

    } finally {
        if (requestNumber === catalogueRequestNumber) {
            target.removeAttribute("aria-busy");
        }
    }
}

/* =========================================
   PAGINATION
   ========================================= */

function renderPagination(totalPages) {
    const nav = $("#pagination");
    if (!nav) return;

    if (totalPages <= 1) {
        nav.innerHTML = "";
        return;
    }

    let html = "";

    for (let page = 1; page <= totalPages; page++) {
        html += `
            <button
                type="button"
                class="${page === currentPage ? "selected" : ""}"
                data-page="${page}"
                aria-label="Page ${page}"
                ${page === currentPage ? 'aria-current="page"' : ""}
            >
                ${page}
            </button>
        `;
    }

    nav.innerHTML = html;

    nav.querySelectorAll("button").forEach(button => {
        button.addEventListener("click", () => {
            currentPage = Number(button.dataset.page);
            updateCatalogue();

            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        });
    });
}

/* Search while typing, with a short debounce to avoid sending a request per keystroke. */
$("#bookSearch")?.addEventListener("input", () => {
    currentPage = 1;
    clearTimeout(catalogueSearchTimer);
    catalogueSearchTimer = setTimeout(updateCatalogue, 250);
});

$("#categoryFilter")?.addEventListener("change", () => {
    currentPage = 1;
    updateCatalogue();
});

$("#availabilityFilter")?.addEventListener("change", () => {
    currentPage = 1;
    updateCatalogue();
});

/* First catalogue display */
updateCatalogue();

/* =========================================
   DARK / LIGHT MODE
   ========================================= */

const themeButton = $(".theme-toggle");

const savedTheme = localStorage.getItem("bibliouniv-theme");

if (savedTheme === "dark") {
    document.documentElement.dataset.theme = "dark";
} else {
    document.documentElement.dataset.theme = "light";
}

function syncThemeIcon() {

    if (!themeButton) return;

    themeButton.textContent =
        document.documentElement.dataset.theme === "dark"
            ? "☀"
            : "☾";
}

syncThemeIcon();

themeButton?.addEventListener("click", () => {

    const dark =
        document.documentElement.dataset.theme !== "dark";

    document.documentElement.dataset.theme =
        dark ? "dark" : "light";

    localStorage.setItem(
        "bibliouniv-theme",
        dark ? "dark" : "light"
    );

    syncThemeIcon();

});

/* =========================================
   MOBILE MENU
   ========================================= */

const menuButton = $(".menu-toggle");

menuButton?.addEventListener("click", () => {

    const nav = $(".main-nav");

    if (!nav) return;

    const isOpen = nav.classList.toggle("open");

    menuButton.setAttribute(
        "aria-expanded",
        String(isOpen)
    );

});

/* =========================================
   DEMO ACTIONS
   ========================================= */

document.querySelectorAll("[data-demo-action]").forEach(button => {

    button.addEventListener("click", () => {
        alert(button.dataset.demoAction);
    });

});

/* =========================================
   FORM FEEDBACK
   ========================================= */

function feedback(form, message, success = false) {

    const element = form.querySelector(".form-feedback");

    if (!element) return;

    element.textContent = message;

    element.className =
        "form-feedback " + (success ? "success" : "error");
}

/* =========================================
   CONTACT FORM
   ========================================= */

$("#contactForm")?.addEventListener("submit", event => {

    event.preventDefault();

    feedback(
        event.currentTarget,
        "Your message form is valid. Sending and saving messages will be implemented with AJAX in the backend phase.",
        true
    );

});

/* =========================================
   PROFILE FORM
   ========================================= */

$("#profileForm")?.addEventListener("submit", event => {

    event.preventDefault();

    feedback(
        event.currentTarget,
        "Profile form validation passed. Saving changes will be connected in the backend phase.",
        true
    );

});

/* =========================================
   REGISTRATION - AJAX EMAIL / MATRICULE CHECK
   ========================================= */

(() => {
    const registerForm = $("#registerForm");
    if (!registerForm) return;

    const emailInput = $("#registerEmail");
    const matriculeInput = $("#registerMatricule");
    const emailFeedback = $("#emailFeedback");
    const matriculeFeedback = $("#matriculeFeedback");

    let checkTimer = null;
    let checkRequest = 0;
    let emailAvailable = null;
    let matriculeAvailable = null;

    function showFieldFeedback(element, message, state) {
        if (!element) return;
        element.textContent = message;
        element.dataset.state = state || "";
        element.classList.toggle("error", state === "error");
        element.classList.toggle("success", state === "success");
    }

    async function checkRegistrationDetails() {
        const email = (emailInput?.value || "").trim();
        const matricule = (matriculeInput?.value || "").trim();

        emailAvailable = null;
        matriculeAvailable = null;

        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showFieldFeedback(emailFeedback, "Enter a valid email address.", "error");
        } else if (email) {
            showFieldFeedback(emailFeedback, "Checking email…", "");
        } else {
            showFieldFeedback(emailFeedback, "", "");
        }

        if (matricule) {
            showFieldFeedback(matriculeFeedback, "Checking student ID…", "");
        } else {
            showFieldFeedback(matriculeFeedback, "", "");
        }

        if (!email && !matricule) return;

        const requestId = ++checkRequest;
        const data = new URLSearchParams();
        data.set("email", email);
        data.set("matricule", matricule);

        try {
            const response = await fetch("/BiblioUniv/ajax/check_registration.php", {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: data.toString()
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const result = await response.json();
            if (requestId !== checkRequest) return;
            if (!result.success) throw new Error(result.message || "Verification failed");

            if (email) {
                if (result.emailAvailable === null) {
                    emailAvailable = null;
                    showFieldFeedback(emailFeedback, "Enter a valid email address.", "error");
                } else {
                    emailAvailable = result.emailAvailable === true;
                    showFieldFeedback(
                        emailFeedback,
                        emailAvailable ? "Email is available." : "This email is already registered.",
                        emailAvailable ? "success" : "error"
                    );
                }
            }

            if (matricule) {
                matriculeAvailable = result.matriculeAvailable === true;
                showFieldFeedback(
                    matriculeFeedback,
                    matriculeAvailable ? "Student ID is available." : "This student ID is already registered.",
                    matriculeAvailable ? "success" : "error"
                );
            }
        } catch (error) {
            if (requestId !== checkRequest) return;
            emailAvailable = null;
            matriculeAvailable = null;
            showFieldFeedback(emailFeedback, email ? "Could not verify email. Try again." : "", email ? "error" : "");
            showFieldFeedback(matriculeFeedback, matricule ? "Could not verify student ID. Try again." : "", matricule ? "error" : "");
            console.error("Registration AJAX verification failed:", error);
        }
    }

    function scheduleCheck() {
        clearTimeout(checkTimer);
        checkTimer = setTimeout(checkRegistrationDetails, 350);
    }

    emailInput?.addEventListener("input", scheduleCheck);
    matriculeInput?.addEventListener("input", scheduleCheck);
    emailInput?.addEventListener("blur", checkRegistrationDetails);
    matriculeInput?.addEventListener("blur", checkRegistrationDetails);

    registerForm.addEventListener("submit", async event => {
        const email = (emailInput?.value || "").trim();
        const matricule = (matriculeInput?.value || "").trim();

        if (!email || !matricule) return;

        if (emailAvailable === null || matriculeAvailable === null) {
            event.preventDefault();
            await checkRegistrationDetails();
            if (emailAvailable === true && matriculeAvailable === true) {
                registerForm.requestSubmit();
            } else {
                (emailAvailable === false ? emailInput : matriculeInput)?.focus();
            }
            return;
        }

        if (emailAvailable !== true || matriculeAvailable !== true) {
            event.preventDefault();
            (emailAvailable !== true ? emailInput : matriculeInput)?.focus();
        }
    });
})();

/* =========================================
   BOOK RESERVATION - AJAX
   ========================================= */

(() => {
    const reservationForm = document.querySelector("#reserveBookForm");
    if (!reservationForm) return;

    const submitButton = reservationForm.querySelector('button[type="submit"]');
    const feedbackBox = document.querySelector("#reservationFeedback");

    reservationForm.addEventListener("submit", async event => {
        event.preventDefault();

        if (!window.confirm("Do you want to submit this reservation request?")) {
            return;
        }

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = "Sending…";
        }

        if (feedbackBox) {
            feedbackBox.textContent = "Sending your reservation request…";
            feedbackBox.classList.remove("error", "success");
        }

        try {
            const response = await fetch(reservationForm.action, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: new FormData(reservationForm)
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || "Reservation failed.");
            }

            if (feedbackBox) {
                feedbackBox.textContent = result.message;
                feedbackBox.classList.add("success");
            }

            if (submitButton) {
                submitButton.textContent = "Reservation submitted";
                submitButton.disabled = true;
            }
        } catch (error) {
            if (feedbackBox) {
                feedbackBox.textContent = error.message || "Could not submit your reservation. Please try again.";
                feedbackBox.classList.add("error");
            }

            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = "Reserve this book";
            }
        }
    });
})();

// Delete books from the admin page using AJAX.
document.addEventListener("submit", async event => {
    const form = event.target.closest(".ajax-delete-book-form");
    if (!form) return;

    event.preventDefault();

    const title = form.dataset.bookTitle || "this book";
    if (!window.confirm(`Are you sure you want to delete "${title}"?`)) return;

    const button = form.querySelector('button[type="submit"]');
    const row = form.closest("tr");
    const originalText = button ? button.textContent : "Delete";

    if (button) {
        button.disabled = true;
        button.textContent = "Deleting…";
    }

    try {
        const response = await fetch(form.action, {
            method: "POST",
            headers: {
                "Accept": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            },
            body: new FormData(form)
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not delete this book.");
        }

        if (row) row.remove();

        const tableBody = document.querySelector("#booksTable tbody");
        if (tableBody && !tableBody.querySelector("tr")) {
            tableBody.innerHTML = '<tr><td colspan="7">No books found.</td></tr>';
        }

        const countLabels = document.querySelectorAll(".table-toolbar .muted");
        countLabels.forEach(label => {
            const match = label.textContent.match(/(\d+)\s+books?/i);
            if (match) label.textContent = `${Math.max(0, Number(match[1]) - 1)} books`;
        });

        const titleCount = document.querySelector(".stats-grid .stat-card strong");
        if (titleCount) {
            titleCount.textContent = String(Math.max(0, Number(titleCount.textContent) - 1));
        }
        window.alert(result.message);
    } catch (error) {
        window.alert(error.message || "An error occurred while deleting the book.");
        if (button) {
            button.disabled = false;
            button.textContent = originalText;
        }
    }
});

