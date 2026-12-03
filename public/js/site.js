/**
 * Provides the small interactive behaviors shared by the store pages.
 */
function toggleFAQ(button) {
    const answer = button.nextElementSibling;
    const isOpen = answer.classList.contains("open");

    document.querySelectorAll(".faq-answer").forEach(function (item) {
        item.classList.remove("open");
    });
    document.querySelectorAll(".faq-question span").forEach(function (item) {
        item.textContent = "+";
    });

    if (!isOpen) {
        answer.classList.add("open");
        const span = button.querySelector("span");
        if (span) {
            span.textContent = "−";
        }
    }
}

// The second card group mirrors the first so the carousel can loop without a gap.
const carouselWrapper = document.querySelector(".carousel-wrapper");
const carouselTrack = carouselWrapper && carouselWrapper.querySelector(".carousel-track");

if (carouselWrapper && carouselTrack) {
    const carouselGroups = carouselTrack.querySelectorAll(".carousel-group");
    const firstCarouselGroup = carouselGroups[0];

    if (firstCarouselGroup && firstCarouselGroup.children.length > 0) {
        const firstCard = firstCarouselGroup.firstElementChild;
        const secondCarouselGroup = carouselGroups[1];

        function sizeCarouselLoop() {
            while (firstCarouselGroup.getBoundingClientRect().width < carouselWrapper.clientWidth) {
                firstCarouselGroup.appendChild(firstCard.cloneNode(true));
            }

            if (secondCarouselGroup) {
                secondCarouselGroup.replaceChildren(...Array.from(firstCarouselGroup.children, function (card) {
                    return card.cloneNode(true);
                }));
                secondCarouselGroup.setAttribute("aria-hidden", "true");
                secondCarouselGroup.querySelectorAll("a").forEach(function (link) {
                    link.setAttribute("tabindex", "-1");
                });
            }

            const loopDistance = firstCarouselGroup.getBoundingClientRect().width
                + Number.parseFloat(window.getComputedStyle(firstCarouselGroup).marginRight || "0");
            carouselTrack.style.setProperty("--carousel-duration", Math.max(20, loopDistance / 40) + "s");
            carouselTrack.classList.add("is-looping");
        }

        sizeCarouselLoop();
        window.addEventListener("resize", sizeCarouselLoop);
    }
}

const confirmationDialog = document.getElementById("confirmation-modal");
const confirmationMessage = document.getElementById("confirmation-modal-message");
const confirmationCancel = document.getElementById("confirmation-modal-cancel");
const confirmationAccept = document.getElementById("confirmation-modal-confirm");

// Order dialogs are opened from data attributes, which keeps the same JS usable on both site areas.
document.querySelectorAll("[data-feedback-dialog]").forEach(function (button) {
    button.addEventListener("click", function () {
        const dialog = document.getElementById(button.dataset.feedbackDialog);
        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
            const firstControl = dialog.querySelector("select, textarea, button");
            if (firstControl) {
                firstControl.focus();
            }
        }
    });
});

document.querySelectorAll(".order-feedback-dialog [data-feedback-close]").forEach(function (button) {
    button.addEventListener("click", function () {
        const dialog = button.closest("dialog");
        if (dialog instanceof HTMLDialogElement) {
            dialog.close();
        }
    });
});

document.querySelectorAll("[data-return-dialog]").forEach(function (button) {
    button.addEventListener("click", function () {
        const dialog = document.getElementById(button.dataset.returnDialog);
        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
            const firstControl = dialog.querySelector("input[type='number']");
            if (firstControl) {
                firstControl.focus();
            }
        }
    });
});

document.querySelectorAll(".order-return-dialog [data-return-close]").forEach(function (button) {
    button.addEventListener("click", function () {
        const dialog = button.closest("dialog");
        if (dialog instanceof HTMLDialogElement) {
            dialog.close();
        }
    });
});

document.querySelectorAll(".order-return-dialog[data-reopen='true']").forEach(function (dialog) {
    if (dialog instanceof HTMLDialogElement) {
        dialog.showModal();
    }
});

document.querySelectorAll("[data-copy-target]").forEach(function (button) {
    button.addEventListener("click", async function () {
        const target = document.getElementById(button.dataset.copyTarget);
        const status = button.closest(".sandbox-bank-details")?.querySelector(".sandbox-copy-status");
        if (!target || !status) {
            return;
        }

        try {
            await navigator.clipboard.writeText(target.textContent.trim());
            status.textContent = "Copied to clipboard.";
        } catch {
            status.textContent = "Could not copy automatically. Please select and copy the value.";
        }
    });
});

let pendingConfirmation = null;
let confirmationApproved = false;

// Store the requested action until the visitor confirms in the shared dialog.
function openConfirmation(message, action) {
    if (!confirmationDialog || !confirmationMessage) {
        return false;
    }

    pendingConfirmation = action;
    confirmationMessage.textContent = message;
    confirmationDialog.showModal();
    confirmationCancel.focus();
    return true;
}

document.querySelectorAll('a[href*="page=logout"]').forEach(function (link) {
    link.addEventListener("click", function (event) {
        event.preventDefault();
        openConfirmation("Are you sure you want to log out?", function () {
            window.location.assign(link.href);
        });
    });
});

document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
        if (confirmationApproved) {
            confirmationApproved = false;
            return;
        }

        event.preventDefault();
        const submitter = event.submitter;
        openConfirmation(form.dataset.confirm, function () {
            confirmationApproved = true;
            if (submitter && submitter.form === form) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        });
    });
});

if (confirmationDialog && confirmationAccept && confirmationCancel) {
    confirmationAccept.addEventListener("click", function () {
        const action = pendingConfirmation;
        pendingConfirmation = null;
        confirmationDialog.close();
        if (action) {
            action();
        }
    });

    confirmationCancel.addEventListener("click", function () {
        pendingConfirmation = null;
        confirmationDialog.close();
    });

    confirmationDialog.addEventListener("close", function () {
        pendingConfirmation = null;
    });
}

const floatingCart = document.getElementById("floating-cart");
const cartActionStatus = document.getElementById("cart-action-status");

// These filters work on the rows already rendered by PHP; they do not issue another request.
document.querySelectorAll("[data-admin-order-filter]").forEach(function (filterBar) {
    const panel = filterBar.closest(".admin-panel");
    const searchInput = filterBar.querySelector("[data-order-search]");
    const paymentFilter = filterBar.querySelector("[data-payment-filter]");
    const deliveryFilter = filterBar.querySelector("[data-delivery-filter]");
    const resetButton = filterBar.querySelector("[data-filter-reset]");
    const resultCount = filterBar.querySelector("[data-order-count]");
    const orderRows = panel ? Array.from(panel.querySelectorAll("tbody tr[data-order-row]")) : [];
    const noResults = panel && panel.querySelector("[data-order-no-results]");

    function filterOrders() {
        const query = searchInput.value.trim().toLocaleLowerCase();
        const paymentStatus = paymentFilter ? paymentFilter.value : "";
        const deliveryStatus = deliveryFilter ? deliveryFilter.value : "";
        let visibleCount = 0;

        orderRows.forEach(function (row) {
            const matchesSearch = !query || row.dataset.orderSearch.toLocaleLowerCase().includes(query);
            const matchesPayment = !paymentStatus || row.dataset.paymentStatus === paymentStatus;
            const matchesDelivery = !deliveryStatus || row.dataset.deliveryStatus === deliveryStatus;
            const visible = matchesSearch && matchesPayment && matchesDelivery;
            row.hidden = !visible;
            if (visible) {
                visibleCount += 1;
            }
        });

        if (noResults) {
            noResults.hidden = visibleCount > 0 || orderRows.length === 0;
        }
        if (resultCount) {
            const label = panel.classList.contains("archived-orders-panel") ? "archived orders" : "orders";
            resultCount.textContent = "Showing " + visibleCount + " of " + orderRows.length + " " + label;
        }
    }

    searchInput.addEventListener("input", filterOrders);
    if (paymentFilter) {
        paymentFilter.addEventListener("change", filterOrders);
    }
    if (deliveryFilter) {
        deliveryFilter.addEventListener("change", filterOrders);
    }
    resetButton.addEventListener("click", function () {
        searchInput.value = "";
        if (paymentFilter) {
            paymentFilter.value = "";
        }
        if (deliveryFilter) {
            deliveryFilter.value = "";
        }
        filterOrders();
        searchInput.focus();
    });

    filterOrders();
});

const feedbackSearchInput = document.querySelector("[data-feedback-search]");
if (feedbackSearchInput) {
    const feedbackCards = Array.from(document.querySelectorAll("[data-feedback-card]"));
    const feedbackCount = document.querySelector("[data-feedback-count]");
    const feedbackNoResults = document.querySelector("[data-feedback-no-results]");

    function filterFeedback() {
        const query = feedbackSearchInput.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        feedbackCards.forEach(function (card) {
            const visible = !query || card.dataset.feedbackSearch.toLocaleLowerCase().includes(query);
            card.hidden = !visible;
            if (visible) {
                visibleCount += 1;
            }
        });
        if (feedbackNoResults) {
            feedbackNoResults.hidden = visibleCount > 0;
        }
        if (feedbackCount) {
            feedbackCount.textContent = "Showing " + visibleCount + " of " + feedbackCards.length + " reviews";
        }
    }

    feedbackSearchInput.addEventListener("input", filterFeedback);
    filterFeedback();
}

document.querySelectorAll("form[data-add-to-cart]").forEach(function (form) {
    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const submitter = event.submitter;
        const buyNow = submitter instanceof HTMLButtonElement && submitter.hasAttribute("data-buy-now");
        const submitButtons = form.querySelectorAll('button[type="submit"]');
        submitButtons.forEach(function (button) {
            button.disabled = true;
        });

        try {
            // Ask for JSON so the request handler can return a cart update instead of redirecting.
            const response = await fetch(form.action, {
                method: "POST",
                body: new FormData(form),
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                credentials: "same-origin"
            });
            const contentType = response.headers.get("content-type") || "";
            if (!contentType.includes("application/json")) {
                throw new Error("Your session may have expired. Please sign in and try again.");
            }

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || "The item could not be added to your basket.");
            }

            const count = Number(result.count);
            if (!Number.isInteger(count) || count < 0) {
                throw new Error("The basket was updated, but its item count could not be refreshed.");
            }

            document.querySelectorAll("[data-cart-count]").forEach(function (counter) {
                counter.textContent = String(count);
            });
            if (floatingCart) {
                floatingCart.hidden = count === 0;
                floatingCart.setAttribute("aria-label", "View basket, " + count + " items");
            }
            if (cartActionStatus) {
                cartActionStatus.textContent = result.message;
            }
            if (buyNow) {
                window.location.assign("?page=checkout");
            }
        } catch (error) {
            if (cartActionStatus) {
                cartActionStatus.textContent = error instanceof Error
                    ? error.message
                    : "The item could not be added. Please try again.";
            }
        } finally {
            submitButtons.forEach(function (button) {
                button.disabled = false;
            });
        }
    });
});

/* Dismiss temporary notices and return from confirmation pages after the countdown. */
const redirectUrl = document.body.dataset.confirmationRedirect;
const countdown = document.getElementById("confirmation-countdown");

document.querySelectorAll(".alert-success").forEach(function (notice) {
    window.setTimeout(function () {
        notice.classList.add("is-dismissing");
        window.setTimeout(function () {
            notice.remove();
        }, 350);
    }, 4500);
});

if (redirectUrl) {
    let secondsRemaining = 3;
    const redirectTimer = window.setInterval(function () {
        secondsRemaining -= 1;
        if (countdown) {
            countdown.textContent = secondsRemaining;
        }
        if (secondsRemaining <= 0) {
            window.clearInterval(redirectTimer);
            window.location.assign(redirectUrl);
        }
    }, 1000);

    window.setTimeout(function () {
        document.querySelectorAll(".confirmation-card").forEach(function (card) {
            card.classList.add("is-dismissing");
        });
    }, 2500);
}

/**
 * Filters the currently loaded product cards immediately as the search text changes.
 */
const productSearchForm = document.getElementById("product-search-form");
const productSearchInput = productSearchForm
    ? productSearchForm.querySelector(".search-input")
    : null;

if (productSearchForm && productSearchInput) {
    const productCards = Array.from(document.querySelectorAll(".phone-card[data-search]"));
    const emptySearchMessage = document.querySelector(".client-empty");

    productSearchInput.addEventListener("input", function () {
        const query = productSearchInput.value.trim().toLowerCase();
        let visibleCards = 0;

        productCards.forEach(function (card) {
            const matches = query === "" || card.dataset.search.includes(query);
            card.hidden = !matches;
            if (matches) {
                visibleCards += 1;
            }
        });

        if (emptySearchMessage) {
            emptySearchMessage.hidden = visibleCards !== 0;
        }

        // Keep the address bar in sync so a refreshed page retains the current search.
        const url = new URL(window.location.href);
        if (query === "") {
            url.searchParams.delete("search");
        } else {
            url.searchParams.set("search", productSearchInput.value.trim());
        }
        window.history.replaceState({}, "", url);
    });
}

function formatNumericInput(input, maxDigits, formatter) {
    // Reformatting should not move the caret away from the digit the user was editing.
    const digitCountBeforeCaret = input.value
        .slice(0, input.selectionStart)
        .replace(/\D/g, "")
        .length;
    const digits = input.value.replace(/\D/g, "").slice(0, maxDigits);
    input.value = formatter(digits);

    let caretPosition = 0;
    let digitsBeforeCaret = 0;
    while (caretPosition < input.value.length && digitsBeforeCaret < digitCountBeforeCaret) {
        if (/\d/.test(input.value[caretPosition])) {
            digitsBeforeCaret += 1;
        }
        caretPosition += 1;
    }
    input.setSelectionRange(caretPosition, caretPosition);
}

const sandboxCardNumber = document.getElementById("sandbox-card-number");
if (sandboxCardNumber) {
    sandboxCardNumber.addEventListener("input", function () {
        formatNumericInput(sandboxCardNumber, 19, function (digits) {
            return digits.replace(/(\d{4})(?=\d)/g, "$1 ");
        });
    });
}

const sandboxCardCvv = document.getElementById("sandbox-card-cvv");
if (sandboxCardCvv) {
    sandboxCardCvv.addEventListener("input", function () {
        formatNumericInput(sandboxCardCvv, 4, function (digits) {
            return digits;
        });
    });
}

const sandboxCardExpiry = document.getElementById("sandbox-card-expiry");
if (sandboxCardExpiry) {
    sandboxCardExpiry.addEventListener("input", function () {
        formatNumericInput(sandboxCardExpiry, 4, function (digits) {
            return digits.length >= 2
                ? digits.slice(0, 2) + "/" + digits.slice(2)
                : digits;
        });
    });
}

const checkoutSummary = document.querySelector(".checkout-summary");
const discountCodeInput = document.getElementById("discount-code");

if (checkoutSummary && discountCodeInput) {
    const discountHelp = document.getElementById("discount-help");
    const discountRow = document.querySelector(".checkout-discount-row");
    const checkoutForm = discountCodeInput.closest("form");
    const discountProofDialog = document.getElementById("discount-proof-modal");
    const discountProofInput = document.getElementById("discount-proof-image");
    const discountProofIdNumber = document.getElementById("discount-proof-id-number");
    const discountProofPreview = document.getElementById("discount-proof-preview");
    const discountProofPreviewWrap = document.getElementById("discount-proof-preview-wrap");
    const discountProofError = document.getElementById("discount-proof-error");
    const discountProofTitle = document.getElementById("discount-proof-title");
    const discountProofDescription = document.getElementById("discount-proof-description");
    const discountProofConfirm = document.getElementById("discount-proof-confirm");
    const discountProofCancel = document.getElementById("discount-proof-cancel");
    const regularSubtotalCents = Number(checkoutSummary.dataset.regularSubtotalCents);
    const saleSubtotalCents = Number(checkoutSummary.dataset.saleSubtotalCents);
    const taxRate = Number(checkoutSummary.dataset.taxRate);
    const seniorCitizenCode = checkoutSummary.dataset.seniorCode;
    const pwdCode = checkoutSummary.dataset.pwdCode;
    let approvedDiscountCode = "";
    let pendingDiscountCode = "";
    let proofPreviewUrl = "";
    const currency = new Intl.NumberFormat("en-PH", {
        style: "currency",
        currency: "PHP",
        minimumFractionDigits: 2
    });

    // Mirror the server-side totals for a preview; the server recalculates before saving the order.
    function updateCheckoutSummary() {
        const enteredCode = discountCodeInput.value.trim().toUpperCase();
        const isValid = enteredCode === "" || enteredCode === seniorCitizenCode || enteredCode === pwdCode;
        const trainingSelected = enteredCode === seniorCitizenCode || enteredCode === pwdCode;
        const proofApproved = !trainingSelected || enteredCode === approvedDiscountCode;
        const trainingSalesBasisCents = Math.round(regularSubtotalCents / (1 + taxRate / 100));
        const trainingTotalCents = Math.round(trainingSalesBasisCents * 0.8);
        const trainingWins = trainingSelected && proofApproved && trainingTotalCents < saleSubtotalCents;
        const totalCents = trainingWins ? trainingTotalCents : saleSubtotalCents;
        const discountCents = trainingWins
            ? trainingSalesBasisCents - totalCents
            : regularSubtotalCents - saleSubtotalCents;
        const vatableCents = trainingWins ? 0 : Math.round(totalCents / (1 + taxRate / 100));
        const salesBasisCents = trainingWins ? trainingSalesBasisCents : vatableCents;
        const vatCents = trainingWins ? 0 : totalCents - vatableCents;
        const exemptVatCents = trainingWins ? regularSubtotalCents - trainingSalesBasisCents : vatCents;
        const discountLabel = trainingWins
            ? `${enteredCode === seniorCitizenCode ? "Senior Citizen" : "PWD"} calculation`
            : discountCents > 0
                ? "Store sale savings"
                : "No discount";

        discountCodeInput.setAttribute("aria-invalid", String(!isValid));
        discountHelp.textContent = !isValid
            ? "Choose a valid option or select No discount."
            : trainingSelected && enteredCode !== approvedDiscountCode
                ? "Attach an ID image in the demo proof dialog to apply this calculation."
            : trainingSelected && !trainingWins
                ? "The store sale gives the larger single saving; discounts are not combined."
                : trainingWins
                    ? "calculation: 20% off the VAT-exclusive regular price, with VAT exempt. Store discounts are not combined."
                    : discountCents > 0
                        ? "Current store sale prices are applied automatically."
                        : "No store sale is available for these items.";
        discountRow.classList.toggle("is-applied", discountCents > 0);

        document.getElementById("checkout-subtotal").textContent = currency.format(regularSubtotalCents / 100);
        document.getElementById("checkout-discount-label").textContent = discountLabel;
        document.getElementById("checkout-discount").textContent = "−" + currency.format(discountCents / 100);
        document.getElementById("checkout-vatable-label").textContent = trainingWins ? "VAT-exempt sales basis" : "VATable sales before VAT";
        document.getElementById("checkout-vatable").textContent = currency.format(salesBasisCents / 100);
        document.getElementById("checkout-vat-label").textContent = trainingWins ? "VAT exempt (calculation)" : "VAT included (12%)";
        document.getElementById("checkout-vat").textContent = currency.format(exemptVatCents / 100);
        document.getElementById("checkout-total").textContent = currency.format(totalCents / 100);
        document.getElementById("checkout-button-total").textContent = currency.format(totalCents / 100);

        return isValid;
    }

    function clearDiscountProofPreview() {
        if (proofPreviewUrl) {
            URL.revokeObjectURL(proofPreviewUrl);
            proofPreviewUrl = "";
        }
        discountProofPreview.removeAttribute("src");
        discountProofPreviewWrap.hidden = true;
        discountProofConfirm.disabled = true;
        discountProofError.hidden = true;
        discountProofError.textContent = "";
    }

    function updateDiscountProofEligibility() {
        const hasImagePreview = !discountProofPreviewWrap.hidden;
        const hasIdNumber = discountProofIdNumber.value.trim().length > 0;
        discountProofConfirm.disabled = !hasImagePreview || !hasIdNumber;
    }

    function openDiscountProof(code) {
        pendingDiscountCode = code;
        clearDiscountProofPreview();
        const discountName = code === seniorCitizenCode ? "Senior Citizen" : "PWD";
        discountProofTitle.textContent = discountName + " ID proof";
        discountProofDescription.textContent = "Enter the ID number and choose a clear image of your " + discountName + ".";
        const existingFile = discountProofInput.files && discountProofInput.files[0];
        if (existingFile) {
            showDiscountProofPreview(existingFile);
        }
        discountProofDialog.showModal();
        discountProofInput.focus();
    }

    function showDiscountProofPreview(file) {
        if (!file.type.startsWith("image/")) {
            discountProofError.textContent = "Choose an image file to continue.";
            discountProofError.hidden = false;
            discountProofInput.value = "";
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            discountProofError.textContent = "Choose an image smaller than 5 MB.";
            discountProofError.hidden = false;
            discountProofInput.value = "";
            return;
        }

        // This preview is local to the browser and is released when the dialog closes.
        proofPreviewUrl = URL.createObjectURL(file);
        discountProofPreview.src = proofPreviewUrl;
        discountProofPreviewWrap.hidden = false;
        updateDiscountProofEligibility();
    }

    if (discountProofDialog && discountProofInput && discountProofIdNumber
        && discountProofConfirm && discountProofCancel) {
        discountProofIdNumber.addEventListener("input", updateDiscountProofEligibility);

        discountProofInput.addEventListener("change", function () {
            const file = discountProofInput.files && discountProofInput.files[0];
            clearDiscountProofPreview();
            if (!file) {
                return;
            }
            showDiscountProofPreview(file);
        });

        discountProofConfirm.addEventListener("click", function () {
            if (!pendingDiscountCode
                || !discountProofIdNumber.value.trim()
                || !discountProofInput.files
                || discountProofInput.files.length === 0
                || discountProofPreviewWrap.hidden) {
                return;
            }
            approvedDiscountCode = pendingDiscountCode;
            discountCodeInput.value = pendingDiscountCode;
            pendingDiscountCode = "";
            discountProofDialog.close();
            discountProofIdNumber.value = "";
            discountProofInput.value = "";
            clearDiscountProofPreview();
            updateCheckoutSummary();
            discountCodeInput.focus();
        });

        function cancelDiscountProof() {
            pendingDiscountCode = "";
            discountCodeInput.value = approvedDiscountCode;
            discountProofIdNumber.value = "";
            discountProofInput.value = "";
            clearDiscountProofPreview();
            updateCheckoutSummary();
        }

        discountProofCancel.addEventListener("click", function () {
            discountProofDialog.close();
            cancelDiscountProof();
            discountCodeInput.focus();
        });
        discountProofDialog.addEventListener("cancel", cancelDiscountProof);
        discountProofDialog.addEventListener("close", function () {
            if (pendingDiscountCode) {
                cancelDiscountProof();
            }
        });
    }

    discountCodeInput.addEventListener("change", function () {
        const selectedCode = discountCodeInput.value;
        if ((selectedCode === seniorCitizenCode || selectedCode === pwdCode)
            && selectedCode !== approvedDiscountCode
            && discountProofDialog) {
            discountCodeInput.value = approvedDiscountCode;
            updateCheckoutSummary();
            openDiscountProof(selectedCode);
            return;
        }
        approvedDiscountCode = selectedCode;
        updateCheckoutSummary();
    });
    checkoutForm.addEventListener("submit", function (event) {
        const selectedCode = discountCodeInput.value;
        if ((selectedCode === seniorCitizenCode || selectedCode === pwdCode)
            && selectedCode !== approvedDiscountCode) {
            event.preventDefault();
            openDiscountProof(selectedCode);
            return;
        }
        if (!updateCheckoutSummary()) {
            event.preventDefault();
            discountCodeInput.focus();
        }
    });
    if (discountCodeInput.value === seniorCitizenCode || discountCodeInput.value === pwdCode) {
        const initialCode = discountCodeInput.value;
        discountCodeInput.value = "";
        updateCheckoutSummary();
        openDiscountProof(initialCode);
    } else {
        approvedDiscountCode = discountCodeInput.value;
        updateCheckoutSummary();
    }
}
