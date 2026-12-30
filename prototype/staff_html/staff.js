"use strict";

/* Shared Validation Regex & Payment Constants */
const STAFF_ID_REGEX = /^STF-\d{3,}$/i;
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const BD_PHONE_REGEX = /^01[3-9][0-9]{8}$/;
const CUSTOMER_NAME_REGEX = /^[A-Za-z\s]+$/;
const ORDER_ID_REGEX = /^ORD-\d{3,}$/i;
const TRX_ID_REGEX = /^[A-Za-z0-9-]{6,30}$/;

const EXTERNAL_GATEWAYS = [
    "bKash (External Gateway)",
    "Nagad (External Gateway)",
    "Visa / MasterCard (External Gateway)"
];

const BILL_ORDER_PRESETS = {
    "ORD-501": {
        slipId: "INV-501",
        orderOption: "Delivery",
        paymentOption: "Cash on Delivery (COD)",
        settlementStatus: "Pending (COD / Pay at Outlet)",
        subtotal: "820.00",
        discount: "0",
        trxId: ""
    },
    "ORD-502": {
        slipId: "INV-502",
        orderOption: "Pre-order / Pickup",
        paymentOption: "bKash (External Gateway)",
        settlementStatus: "Pre-paid via External Gateway",
        subtotal: "400.00",
        discount: "0",
        trxId: "BKH-502918"
    },
    "ORD-503": {
        slipId: "INV-503",
        orderOption: "Dine-in Reservation",
        paymentOption: "Pay at Outlet (Dine-in)",
        settlementStatus: "Pending (COD / Pay at Outlet)",
        subtotal: "600.00",
        discount: "0",
        trxId: ""
    }
};

let selectedCustomerRow = null;
let selectedStatusRow = null;

/* Shared DOM & Validation Helpers */
function byId(id) {
    return document.getElementById(id);
}

function isExternalGateway(paymentOption) {
    return EXTERNAL_GATEWAYS.indexOf(paymentOption) !== -1;
}

function showMessage(msgId, text, isError) {
    const el = byId(msgId);
    if (!el) {
        return;
    }
    el.textContent = text;
    if (!text) {
        el.className = "msg";
    } else {
        el.className = isError ? "msg error" : "msg ok";
    }
}

function setFieldError(field, message) {
    if (!field) {
        return;
    }
    field.style.borderColor = "#c43c3c";
    field.style.backgroundColor = "#fff6f6";

    const container = field.parentNode;
    if (!container) {
        return;
    }
    let errEl = container.querySelector(".field-error");
    if (!errEl) {
        errEl = document.createElement("small");
        errEl.className = "field-error";
        container.appendChild(errEl);
    }
    errEl.textContent = message;
}

function clearFieldError(field) {
    if (!field) {
        return;
    }
    field.style.borderColor = "";
    field.style.backgroundColor = "";

    const container = field.parentNode;
    if (!container) {
        return;
    }
    const errEl = container.querySelector(".field-error");
    if (errEl) {
        errEl.remove();
    }
}

function clearFormErrors(form, msgId) {
    if (form) {
        const controls = form.querySelectorAll(".form-control");
        for (let i = 0; i < controls.length; i++) {
            clearFieldError(controls[i]);
        }
    }
    if (msgId) {
        showMessage(msgId, "", false);
    }
}

function bindLiveFieldCleanup(form) {
    if (!form) {
        return;
    }
    const handler = function (event) {
        if (event.target && event.target.classList && event.target.classList.contains("form-control")) {
            clearFieldError(event.target);
        }
    };
    form.addEventListener("input", handler);
    form.addEventListener("change", handler);
}

function markRowSelected(tbody, targetRow) {
    if (!tbody) {
        return;
    }
    const rows = tbody.querySelectorAll("tr");
    for (let i = 0; i < rows.length; i++) {
        rows[i].classList.remove("selected-row");
    }
    if (targetRow) {
        targetRow.classList.add("selected-row");
    }
}

function makeRowsClickable(tbody) {
    if (!tbody) {
        return;
    }
    const rows = tbody.querySelectorAll("tr");
    for (let i = 0; i < rows.length; i++) {
        rows[i].classList.add("clickable-row");
    }
}

function filterTableRows(tbody, query) {
    if (!tbody) {
        return 0;
    }
    const term = query.trim().toLowerCase();
    const rows = tbody.querySelectorAll("tr");
    let visibleCount = 0;

    for (let i = 0; i < rows.length; i++) {
        const text = rows[i].textContent.toLowerCase();
        const match = term === "" || text.indexOf(term) !== -1;
        rows[i].classList.toggle("is-hidden", !match);
        if (match) {
            visibleCount++;
        }
    }
    return visibleCount;
}

function getNextCode(tbody, prefix, defaultStart) {
    let maxNum = defaultStart - 1;
    if (tbody) {
        const rows = tbody.querySelectorAll("tr");
        for (let i = 0; i < rows.length; i++) {
            const firstCell = rows[i].cells[0];
            if (!firstCell) {
                continue;
            }
            const parts = firstCell.textContent.trim().split("-");
            if (parts.length === 2 && parts[0].toUpperCase() === prefix.toUpperCase()) {
                const num = parseInt(parts[1], 10);
                if (!isNaN(num) && num > maxNum) {
                    maxNum = num;
                }
            }
        }
    }
    return prefix + "-" + (maxNum + 1);
}

function formatNowTimestamp() {
    const now = new Date();
    const pad = function (n) {
        return n < 10 ? "0" + n : String(n);
    };
    return (
        now.getFullYear() +
        "-" +
        pad(now.getMonth() + 1) +
        "-" +
        pad(now.getDate()) +
        " " +
        pad(now.getHours()) +
        ":" +
        pad(now.getMinutes()) +
        ":" +
        pad(now.getSeconds())
    );
}

function focusFirstInvalid(fields) {
    if (fields.length > 0 && fields[0]) {
        fields[0].focus();
    }
}

function appendRowCells(tbody, values, makeClickable) {
    const row = document.createElement("tr");
    if (makeClickable) {
        row.classList.add("clickable-row");
    }
    for (let i = 0; i < values.length; i++) {
        const td = document.createElement("td");
        td.textContent = values[i];
        row.appendChild(td);
    }
    tbody.appendChild(row);
    return row;
}

/* 1. Staff Login Validation (staff_login.html) */
function validateLoginForm() {
    const form = byId("loginForm");
    if (!form) {
        return false;
    }
    clearFormErrors(form, "loginMsg");

    const staffId = byId("staff_id");
    const password = byId("password");
    const outlet = byId("outlet");
    const shift = byId("shift");
    const invalid = [];

    const staffVal = staffId.value.trim();
    if (!staffVal) {
        setFieldError(staffId, "Staff ID or Email is required.");
        invalid.push(staffId);
    } else if (!STAFF_ID_REGEX.test(staffVal) && !EMAIL_REGEX.test(staffVal)) {
        setFieldError(staffId, "Enter a valid Staff ID (e.g. STF-101) or email address.");
        invalid.push(staffId);
    }

    if (!password.value) {
        setFieldError(password, "Password is required.");
        invalid.push(password);
    } else if (password.value.length < 6) {
        setFieldError(password, "Password must be at least 6 characters.");
        invalid.push(password);
    }

    if (!outlet.value) {
        setFieldError(outlet, "Please select an outlet / branch.");
        invalid.push(outlet);
    }

    if (!shift.value) {
        setFieldError(shift, "Please select your shift.");
        invalid.push(shift);
    }

    if (invalid.length > 0) {
        showMessage("loginMsg", "Please fix the highlighted login fields.", true);
        focusFirstInvalid(invalid);
        return false;
    }

    showMessage("loginMsg", "Login validated for " + staffVal + " (" + outlet.value + " - " + shift.value + ").", false);
    window.location.href = "staff_customers.html";
    return false;
}

/* 2. Customer Management Validation & CRUD (staff_customers.html) */
function validateCustomerFields() {
    const form = byId("customerForm");
    clearFormErrors(form, "custMsg");

    const nameEl = byId("customer_name");
    const phoneEl = byId("phone");
    const outletEl = byId("outlet");
    const optionEl = byId("order_option");
    const addrEl = byId("address_or_token");
    const invalid = [];

    const nameVal = nameEl.value.trim();
    if (!nameVal) {
        setFieldError(nameEl, "Customer name is required.");
        invalid.push(nameEl);
    } else if (nameVal.length > 60) {
        setFieldError(nameEl, "Customer name must not exceed 60 characters.");
        invalid.push(nameEl);
    } else if (!CUSTOMER_NAME_REGEX.test(nameVal)) {
        setFieldError(nameEl, "Customer name may contain letters and spaces only.");
        invalid.push(nameEl);
    }

    const phoneVal = phoneEl.value.trim();
    if (!phoneVal) {
        setFieldError(phoneEl, "Phone number is required.");
        invalid.push(phoneEl);
    } else if (!BD_PHONE_REGEX.test(phoneVal)) {
        setFieldError(phoneEl, "Enter a valid 11-digit BD mobile number (e.g. 01711000111).");
        invalid.push(phoneEl);
    }

    if (!outletEl.value) {
        setFieldError(outletEl, "Please select an outlet / location.");
        invalid.push(outletEl);
    }

    if (!optionEl.value) {
        setFieldError(optionEl, "Please select an order option.");
        invalid.push(optionEl);
    }

    const addrVal = addrEl.value.trim();
    if (!addrVal) {
        setFieldError(addrEl, "Delivery address, pickup token, or table is required.");
        invalid.push(addrEl);
    } else if (addrVal.length < 3) {
        setFieldError(addrEl, "Enter at least 3 characters for address, token, or table.");
        invalid.push(addrEl);
    }

    if (invalid.length > 0) {
        showMessage("custMsg", "Please fix the highlighted customer fields.", true);
        focusFirstInvalid(invalid);
        return null;
    }

    return {
        name: nameVal,
        phone: phoneVal,
        outlet: outletEl.value,
        orderOption: optionEl.value,
        address: addrVal
    };
}

function validateCustomerForm() {
    const data = validateCustomerFields();
    if (!data) {
        return false;
    }

    const tbody = byId("customerTableBody");
    const form = byId("customerForm");
    const newId = getNextCode(tbody, "CUST", 101);

    appendRowCells(
        tbody,
        [newId, data.name, data.phone, data.outlet, data.orderOption, data.address],
        true
    );

    form.reset();
    byId("customer_id").value = "Auto Generate";
    selectedCustomerRow = null;
    markRowSelected(tbody, null);
    clearFormErrors(form, null);
    showMessage("custMsg", "Customer " + newId + " (" + data.name + ") added to the list.", false);
    return false;
}

function initCustomerPage() {
    const form = byId("customerForm");
    const tbody = byId("customerTableBody");
    if (!form || !tbody) {
        return;
    }

    bindLiveFieldCleanup(form);
    makeRowsClickable(tbody);

    tbody.addEventListener("click", function (event) {
        const row = event.target.closest("tr");
        if (!row || row.parentNode !== tbody) {
            return;
        }
        selectedCustomerRow = row;
        markRowSelected(tbody, row);
        clearFormErrors(form, null);

        byId("customer_id").value = row.cells[0].textContent.trim();
        byId("customer_name").value = row.cells[1].textContent.trim();
        byId("phone").value = row.cells[2].textContent.trim();
        byId("outlet").value = row.cells[3].textContent.trim();
        byId("order_option").value = row.cells[4].textContent.trim();
        byId("address_or_token").value = row.cells[5].textContent.trim();

        showMessage("custMsg", "Selected " + byId("customer_id").value + " for update or deletion.", false);
    });

    const updateBtn = byId("updateCustomerBtn");
    if (updateBtn) {
        updateBtn.addEventListener("click", function () {
            if (!selectedCustomerRow) {
                showMessage("custMsg", "Select a customer row from the table before updating.", true);
                return;
            }
            const data = validateCustomerFields();
            if (!data) {
                return;
            }
            selectedCustomerRow.cells[1].textContent = data.name;
            selectedCustomerRow.cells[2].textContent = data.phone;
            selectedCustomerRow.cells[3].textContent = data.outlet;
            selectedCustomerRow.cells[4].textContent = data.orderOption;
            selectedCustomerRow.cells[5].textContent = data.address;

            const custId = selectedCustomerRow.cells[0].textContent.trim();
            showMessage("custMsg", "Customer " + custId + " updated successfully.", false);
        });
    }

    const deleteBtn = byId("deleteCustomerBtn");
    if (deleteBtn) {
        deleteBtn.addEventListener("click", function () {
            if (!selectedCustomerRow) {
                showMessage("custMsg", "Select a customer row from the table before deleting.", true);
                return;
            }
            const custId = selectedCustomerRow.cells[0].textContent.trim();
            selectedCustomerRow.remove();
            selectedCustomerRow = null;
            form.reset();
            byId("customer_id").value = "Auto Generate";
            clearFormErrors(form, null);
            showMessage("custMsg", "Customer " + custId + " removed from the list.", false);
        });
    }

    form.addEventListener("reset", function () {
        selectedCustomerRow = null;
        markRowSelected(tbody, null);
        clearFormErrors(form, "custMsg");
        setTimeout(function () {
            byId("customer_id").value = "Auto Generate";
        }, 0);
    });

    const searchInput = byId("search_customer");
    const searchBtn = byId("searchCustomerBtn");
    const runSearch = function () {
        const count = filterTableRows(tbody, searchInput ? searchInput.value : "");
        if (searchInput && searchInput.value.trim() !== "") {
            showMessage(
                "custMsg",
                count > 0
                    ? "Found " + count + " matching customer record(s)."
                    : "No matching customer records found.",
                count === 0
            );
        } else {
            showMessage("custMsg", "", false);
        }
    };

    if (searchInput) {
        searchInput.addEventListener("input", runSearch);
    }
    if (searchBtn) {
        searchBtn.addEventListener("click", runSearch);
    }
}

/* 3. Order Creation & Cart Management (staff_orders.html) */
function syncUnitPrice() {
    const foodEl = byId("food_item");
    const priceEl = byId("unit_price");
    if (!foodEl || !priceEl) {
        return;
    }
    const selectedOpt = foodEl.options[foodEl.selectedIndex];
    const price = selectedOpt ? parseFloat(selectedOpt.getAttribute("data-price")) || 0 : 0;
    priceEl.value = price.toFixed(2);
    updateLineSubtotal();
}

function updateLineSubtotal() {
    const priceEl = byId("unit_price");
    const qtyEl = byId("quantity");
    const subEl = byId("subtotal");
    if (!priceEl || !qtyEl || !subEl) {
        return;
    }
    const price = parseFloat(priceEl.value) || 0;
    const qty = Number(qtyEl.value);
    if (price > 0 && Number.isInteger(qty) && qty >= 1 && qty <= 100) {
        subEl.value = (price * qty).toFixed(2);
    } else {
        subEl.value = "0.00";
    }
}

function toggleTrxField(paymentEl, rowId, inputId) {
    const row = byId(rowId);
    const input = byId(inputId);
    if (!paymentEl || !row || !input) {
        return;
    }
    const needsTrx = isExternalGateway(paymentEl.value);
    row.classList.toggle("is-hidden", !needsTrx);
    input.required = needsTrx;
    if (!needsTrx) {
        input.value = "";
        clearFieldError(input);
    }
}

function refreshCartSummary() {
    const tbody = byId("cartTableBody");
    const totalHeading = byId("cartTotalText");
    if (!tbody || !totalHeading) {
        return { count: 0, total: 0 };
    }
    let total = 0;
    const count = tbody.rows.length;
    for (let i = 0; i < count; i++) {
        total += parseFloat(tbody.rows[i].cells[4].textContent) || 0;
    }
    totalHeading.textContent =
        "Current Order Items (" +
        count +
        " " +
        (count === 1 ? "item" : "items") +
        " | Indicative Total: " +
        total.toFixed(2) +
        " BDT)";
    return { count: count, total: total };
}

function validateOrderForm() {
    const form = byId("orderForm");
    if (!form) {
        return false;
    }
    clearFormErrors(form, "orderMsg");

    const outletEl = byId("outlet");
    const customerEl = byId("customer_id");
    const paymentEl = byId("payment_option");
    const trxEl = byId("mock_trx_id");
    const tbody = byId("cartTableBody");
    const invalid = [];

    if (!outletEl.value) {
        setFieldError(outletEl, "Please select an outlet / location.");
        invalid.push(outletEl);
    }

    if (!customerEl.value) {
        setFieldError(customerEl, "Please select a customer.");
        invalid.push(customerEl);
    }

    if (!paymentEl.value) {
        setFieldError(paymentEl, "Please select a payment option.");
        invalid.push(paymentEl);
    }

    if (isExternalGateway(paymentEl.value) && trxEl) {
        const trxVal = trxEl.value.trim();
        if (!trxVal) {
            setFieldError(trxEl, "Mock Transaction ID is required for external gateway payments.");
            invalid.push(trxEl);
        } else if (!TRX_ID_REGEX.test(trxVal)) {
            setFieldError(trxEl, "Enter 6-30 alphanumeric or hyphen characters (e.g. TRX-BKH-9012).");
            invalid.push(trxEl);
        }
    }

    if (!tbody || tbody.rows.length === 0) {
        const foodEl = byId("food_item");
        setFieldError(foodEl, "Add at least one food item to the cart before placing the order.");
        invalid.push(foodEl);
    }

    if (invalid.length > 0) {
        showMessage("orderMsg", "Please complete all required order fields and ensure the cart is not empty.", true);
        focusFirstInvalid(invalid);
        return false;
    }

    const summary = refreshCartSummary();
    showMessage(
        "orderMsg",
        "Order validated for " +
            customerEl.value +
            " at " +
            outletEl.value +
            " (" +
            summary.count +
            " item(s), " +
            summary.total.toFixed(2) +
            " BDT).",
        false
    );
    return false;
}

function initOrderPage() {
    const form = byId("orderForm");
    const tbody = byId("cartTableBody");
    if (!form || !tbody) {
        return;
    }

    bindLiveFieldCleanup(form);

    const qtyEl = byId("quantity");
    if (qtyEl) {
        qtyEl.addEventListener("input", updateLineSubtotal);
    }

    const paymentEl = byId("payment_option");
    if (paymentEl) {
        paymentEl.addEventListener("change", function () {
            toggleTrxField(paymentEl, "mockTrxRow", "mock_trx_id");
        });
        toggleTrxField(paymentEl, "mockTrxRow", "mock_trx_id");
    }

    const addItemBtn = byId("addItemBtn");
    if (addItemBtn) {
        addItemBtn.addEventListener("click", function () {
            const foodEl = byId("food_item");
            const qtyEl = byId("quantity");
            const noteEl = byId("special_note");
            clearFieldError(foodEl);
            clearFieldError(qtyEl);

            const invalid = [];
            const selectedOpt = foodEl.options[foodEl.selectedIndex];
            const unitPrice = selectedOpt ? parseFloat(selectedOpt.getAttribute("data-price")) || 0 : 0;
            const qty = Number(qtyEl.value);

            if (!foodEl.value || unitPrice <= 0) {
                setFieldError(foodEl, "Please select a food item.");
                invalid.push(foodEl);
            }
            if (!qtyEl.value || !Number.isInteger(qty) || qty < 1 || qty > 100) {
                setFieldError(qtyEl, "Enter a whole quantity between 1 and 100.");
                invalid.push(qtyEl);
            }

            if (invalid.length > 0) {
                showMessage("orderMsg", "Select a valid food item and quantity before adding.", true);
                focusFirstInvalid(invalid);
                return;
            }

            const lineTotal = unitPrice * qty;
            const noteVal = noteEl && noteEl.value.trim() ? noteEl.value.trim() : "-";
            appendRowCells(
                tbody,
                [foodEl.value, unitPrice.toFixed(2), String(qty), noteVal, lineTotal.toFixed(2)],
                false
            );

            refreshCartSummary();
            foodEl.value = "";
            byId("unit_price").value = "0.00";
            qtyEl.value = "1";
            byId("subtotal").value = "0.00";
            if (noteEl) {
                noteEl.value = "";
            }
            showMessage("orderMsg", "Added " + qty + " x " + selectedOpt.value + " to the cart.", false);
        });
    }

    const removeLastBtn = byId("removeLastBtn");
    if (removeLastBtn) {
        removeLastBtn.addEventListener("click", function () {
            if (tbody.rows.length === 0) {
                showMessage("orderMsg", "The order cart is already empty.", true);
                return;
            }
            const removedName = tbody.lastElementChild.cells[0].textContent.trim();
            tbody.lastElementChild.remove();
            refreshCartSummary();
            showMessage("orderMsg", "Removed last item (" + removedName + ") from the cart.", false);
        });
    }

    form.addEventListener("reset", function () {
        const mockRow = byId("mockTrxRow");
        const trxInput = byId("mock_trx_id");
        if (mockRow) {
            mockRow.classList.add("is-hidden");
        }
        if (trxInput) {
            trxInput.required = false;
        }
        clearFormErrors(form, "orderMsg");
        setTimeout(function () {
            byId("unit_price").value = "0.00";
            byId("subtotal").value = "0.00";
            toggleTrxField(paymentEl, "mockTrxRow", "mock_trx_id");
        }, 0);
    });
}

/* 4. Final Invoice & Slip Management (staff_bill_summary.html) */
function calculateInvoice() {
    const subEl = byId("subtotal");
    const discEl = byId("discount");
    const vatEl = byId("vat");
    const totalEl = byId("total_amount");
    if (!subEl || !discEl || !vatEl || !totalEl) {
        return false;
    }

    const subtotal = parseFloat(subEl.value);
    const discount = parseFloat(discEl.value);

    if (isNaN(subtotal) || subtotal < 0 || isNaN(discount) || discount < 0 || discount > 100) {
        vatEl.value = "0.00";
        totalEl.value = "0.00";
        updateInvoicePreview();
        return false;
    }

    const discounted = subtotal * (1 - discount / 100);
    const vat = discounted * 0.05;
    const total = discounted + vat;

    vatEl.value = vat.toFixed(2);
    totalEl.value = total.toFixed(2);
    updateInvoicePreview();
    return true;
}

function updateInvoicePreview() {
    const slipEl = byId("slip_id");
    const orderEl = byId("order_id");
    const optEl = byId("order_option");
    const payEl = byId("payment_option");
    const statusEl = byId("settlement_status");
    const subEl = byId("subtotal");
    const discEl = byId("discount");
    const vatEl = byId("vat");
    const totalEl = byId("total_amount");

    if (!slipEl || !orderEl) {
        return;
    }

    toggleTrxField(payEl, "billTrxRow", "mock_trx_id");

    const subVal = parseFloat(subEl.value);
    const discVal = parseFloat(discEl.value);

    byId("p_slip").textContent = slipEl.value.trim() || "-";
    byId("p_order").textContent = orderEl.value || "-";
    byId("p_opt").textContent = optEl.value || "-";
    byId("p_pay").textContent = payEl.value || "-";
    byId("p_status").textContent = statusEl.value || "-";
    byId("p_sub").textContent = !isNaN(subVal) && subVal >= 0 ? subVal.toFixed(2) : "0.00";
    byId("p_disc").textContent = (!isNaN(discVal) && discVal >= 0 && discVal <= 100 ? discVal : 0) + "%";
    byId("p_vat").textContent = vatEl.value || "0.00";
    byId("p_total").textContent = totalEl.value || "0.00";
}

function validateBillNumericFields(invalidList) {
    const discEl = byId("discount");
    const subEl = byId("subtotal");

    const discVal = Number(discEl.value);
    if (discEl.value.trim() === "" || isNaN(discVal) || discVal < 0 || discVal > 100) {
        setFieldError(discEl, "Discount must be between 0% and 100%.");
        invalidList.push(discEl);
    }

    const subVal = Number(subEl.value);
    if (subEl.value.trim() === "" || isNaN(subVal) || subVal < 0) {
        setFieldError(subEl, "Subtotal must be 0.00 or greater.");
        invalidList.push(subEl);
    }
}

function validateBillForm() {
    const form = byId("billForm");
    if (!form) {
        return false;
    }
    clearFormErrors(form, "billMsg");

    const orderEl = byId("order_id");
    const optEl = byId("order_option");
    const payEl = byId("payment_option");
    const trxEl = byId("mock_trx_id");
    const statusEl = byId("settlement_status");
    const invalid = [];

    if (!orderEl.value) {
        setFieldError(orderEl, "Please select an Order ID.");
        invalid.push(orderEl);
    }
    if (!optEl.value) {
        setFieldError(optEl, "Please select an Order Option.");
        invalid.push(optEl);
    }
    if (!payEl.value) {
        setFieldError(payEl, "Please select a Payment Option.");
        invalid.push(payEl);
    }
    if (isExternalGateway(payEl.value) && trxEl) {
        const trxVal = trxEl.value.trim();
        if (!trxVal) {
            setFieldError(trxEl, "Mock Transaction ID is required for external gateway payments.");
            invalid.push(trxEl);
        } else if (!TRX_ID_REGEX.test(trxVal)) {
            setFieldError(trxEl, "Enter 6-30 alphanumeric or hyphen characters (e.g. BKH-502918).");
            invalid.push(trxEl);
        }
    }
    if (!statusEl.value) {
        setFieldError(statusEl, "Please select a Gateway / Settlement Status.");
        invalid.push(statusEl);
    }

    validateBillNumericFields(invalid);

    if (invalid.length > 0) {
        showMessage("billMsg", "Please fix the highlighted invoice fields before proceeding.", true);
        focusFirstInvalid(invalid);
        return false;
    }

    calculateInvoice();
    showMessage("billMsg", "Invoice validated for " + orderEl.value + ".", false);
    return false;
}

function findRowByCellText(tbody, cellIndex, targetValue) {
    if (!tbody) {
        return null;
    }
    const needle = targetValue.trim().toUpperCase();
    for (let i = 0; i < tbody.rows.length; i++) {
        const cellText = tbody.rows[i].cells[cellIndex].textContent.trim().toUpperCase();
        if (cellText === needle) {
            return tbody.rows[i];
        }
    }
    return null;
}

function initBillPage() {
    const form = byId("billForm");
    const tbody = byId("invoiceTableBody");
    if (!form || !tbody) {
        return;
    }

    bindLiveFieldCleanup(form);
    makeRowsClickable(tbody);

    const orderEl = byId("order_id");
    const discEl = byId("discount");
    const subEl = byId("subtotal");
    const printBtn = byId("printInvoiceBtn");

    if (orderEl) {
        orderEl.addEventListener("change", function () {
            const preset = BILL_ORDER_PRESETS[orderEl.value];
            if (preset) {
                byId("slip_id").value = preset.slipId;
                byId("order_option").value = preset.orderOption;
                byId("payment_option").value = preset.paymentOption;
                byId("settlement_status").value = preset.settlementStatus;
                subEl.value = preset.subtotal;
                discEl.value = preset.discount;
                const trxEl = byId("mock_trx_id");
                if (trxEl) {
                    trxEl.value = preset.trxId;
                }
            }
            calculateInvoice();
        });
    }

    if (discEl) {
        discEl.addEventListener("input", calculateInvoice);
    }
    if (subEl) {
        subEl.addEventListener("input", calculateInvoice);
    }

    const calcBtn = byId("calcInvoiceBtn");
    if (calcBtn) {
        calcBtn.addEventListener("click", function () {
            clearFormErrors(form, "billMsg");
            const invalid = [];
            validateBillNumericFields(invalid);
            if (invalid.length > 0) {
                showMessage("billMsg", "Enter a valid subtotal and discount (0-100%) to calculate.", true);
                focusFirstInvalid(invalid);
                return;
            }
            calculateInvoice();
            showMessage("billMsg", "Invoice recalculated: Total " + byId("total_amount").value + " BDT.", false);
        });
    }

    const markSettledBtn = byId("markSettledBtn");
    if (markSettledBtn) {
        markSettledBtn.addEventListener("click", function () {
            clearFormErrors(form, "billMsg");
            const payEl = byId("payment_option");
            const trxEl = byId("mock_trx_id");
            const invalid = [];

            if (!orderEl.value) {
                setFieldError(orderEl, "Please select an Order ID.");
                invalid.push(orderEl);
            }
            if (!payEl.value) {
                setFieldError(payEl, "Please select a Payment Option.");
                invalid.push(payEl);
            }
            if (isExternalGateway(payEl.value) && trxEl && !TRX_ID_REGEX.test(trxEl.value.trim())) {
                setFieldError(trxEl, "Valid Mock Transaction ID (6-30 chars) is required to settle.");
                invalid.push(trxEl);
            }
            if (invalid.length > 0) {
                showMessage("billMsg", "Complete the required payment details before marking settled.", true);
                focusFirstInvalid(invalid);
                return;
            }

            const newStatus = isExternalGateway(payEl.value)
                ? "Pre-paid via External Gateway"
                : "Settled on Delivery / Pickup";
            byId("settlement_status").value = newStatus;
            updateInvoicePreview();

            const existingRow = findRowByCellText(tbody, 1, orderEl.value);
            if (existingRow) {
                existingRow.cells[3].textContent = payEl.value;
                existingRow.cells[5].textContent = newStatus;
            }
            showMessage("billMsg", "Order " + orderEl.value + " marked as: " + newStatus + ".", false);
        });
    }

    const genBtn = byId("generateInvoiceBtn");
    if (genBtn) {
        genBtn.addEventListener("click", function () {
            clearFormErrors(form, "billMsg");
            const optEl = byId("order_option");
            const payEl = byId("payment_option");
            const trxEl = byId("mock_trx_id");
            const statusEl = byId("settlement_status");
            const invalid = [];

            if (!orderEl.value) {
                setFieldError(orderEl, "Please select an Order ID.");
                invalid.push(orderEl);
            }
            if (!optEl.value) {
                setFieldError(optEl, "Please select an Order Option.");
                invalid.push(optEl);
            }
            if (!payEl.value) {
                setFieldError(payEl, "Please select a Payment Option.");
                invalid.push(payEl);
            }
            if (isExternalGateway(payEl.value) && trxEl) {
                const trxVal = trxEl.value.trim();
                if (!trxVal) {
                    setFieldError(trxEl, "Mock Transaction ID is required for external gateway payments.");
                    invalid.push(trxEl);
                } else if (!TRX_ID_REGEX.test(trxVal)) {
                    setFieldError(trxEl, "Enter 6-30 alphanumeric or hyphen characters.");
                    invalid.push(trxEl);
                }
            }
            if (!statusEl.value) {
                setFieldError(statusEl, "Please select a Gateway / Settlement Status.");
                invalid.push(statusEl);
            }
            validateBillNumericFields(invalid);

            if (invalid.length > 0) {
                showMessage("billMsg", "Please fix the highlighted invoice fields before generating.", true);
                focusFirstInvalid(invalid);
                return;
            }

            calculateInvoice();
            const existingRow = findRowByCellText(tbody, 1, orderEl.value);
            let slipId = existingRow ? existingRow.cells[0].textContent.trim() : "";
            if (!slipId) {
                const preset = BILL_ORDER_PRESETS[orderEl.value];
                slipId = preset && !findRowByCellText(tbody, 0, preset.slipId)
                    ? preset.slipId
                    : getNextCode(tbody, "INV", 501);
            }

            byId("slip_id").value = slipId;
            const totalText = byId("total_amount").value;

            if (existingRow) {
                existingRow.cells[2].textContent = optEl.value;
                existingRow.cells[3].textContent = payEl.value;
                existingRow.cells[4].textContent = totalText;
                existingRow.cells[5].textContent = statusEl.value;
                markRowSelected(tbody, existingRow);
            } else {
                const newRow = appendRowCells(
                    tbody,
                    [slipId, orderEl.value, optEl.value, payEl.value, totalText, statusEl.value],
                    true
                );
                markRowSelected(tbody, newRow);
            }

            updateInvoicePreview();
            if (printBtn) {
                printBtn.disabled = false;
            }
            showMessage("billMsg", "Invoice " + slipId + " generated (" + totalText + " BDT). Ready to print.", false);
        });
    }

    if (printBtn) {
        printBtn.addEventListener("click", function () {
            window.print();
        });
    }

    tbody.addEventListener("click", function (event) {
        const row = event.target.closest("tr");
        if (!row || row.parentNode !== tbody) {
            return;
        }
        markRowSelected(tbody, row);
        clearFormErrors(form, null);

        const ordId = row.cells[1].textContent.trim();
        const preset = BILL_ORDER_PRESETS[ordId];
        byId("slip_id").value = row.cells[0].textContent.trim();
        orderEl.value = ordId;
        byId("order_option").value = row.cells[2].textContent.trim();
        byId("payment_option").value = row.cells[3].textContent.trim();
        byId("settlement_status").value = row.cells[5].textContent.trim();

        const rowTotal = parseFloat(row.cells[4].textContent) || 0;
        if (preset) {
            subEl.value = preset.subtotal;
            discEl.value = preset.discount;
            const trxEl = byId("mock_trx_id");
            if (trxEl) {
                trxEl.value = preset.trxId;
            }
        } else {
            discEl.value = "0";
            subEl.value = (rowTotal / 1.05).toFixed(2);
        }

        calculateInvoice();
        if (printBtn) {
            printBtn.disabled = false;
        }
        showMessage("billMsg", "Loaded invoice " + byId("slip_id").value + ".", false);
    });

    form.addEventListener("reset", function () {
        const billTrxRow = byId("billTrxRow");
        const trxInput = byId("mock_trx_id");
        if (billTrxRow) {
            billTrxRow.classList.add("is-hidden");
        }
        if (trxInput) {
            trxInput.required = false;
        }
        markRowSelected(tbody, null);
        clearFormErrors(form, "billMsg");
        setTimeout(function () {
            updateInvoicePreview();
        }, 0);
    });

    updateInvoicePreview();
}

/* 5. Order Confirmation & Status Updates (staff_order_status.html) */
function populateStatusFromRow(row) {
    const tbody = byId("orderStatusTableBody");
    if (!row || !tbody) {
        return;
    }
    selectedStatusRow = row;
    markRowSelected(tbody, row);

    byId("order_id").value = row.cells[0].textContent.trim();
    byId("outlet").value = row.cells[2].textContent.trim();
    byId("order_option").value = row.cells[3].textContent.trim();
    byId("current_status").value = row.cells[4].textContent.trim();
    byId("staff_note").value = row.cells[5].textContent.trim();
}

function validateOrderStatusForm() {
    const form = byId("orderStatusForm");
    const tbody = byId("orderStatusTableBody");
    if (!form || !tbody) {
        return false;
    }
    clearFormErrors(form, "statusMsg");

    const orderEl = byId("order_id");
    const newStatusEl = byId("new_status");
    const noteEl = byId("staff_note");
    const invalid = [];

    const orderVal = orderEl.value.trim().toUpperCase();
    const matchedRow = findRowByCellText(tbody, 0, orderVal);

    if (!orderVal) {
        setFieldError(orderEl, "Order ID is required.");
        invalid.push(orderEl);
    } else if (!ORDER_ID_REGEX.test(orderVal)) {
        setFieldError(orderEl, "Enter a valid Order ID (e.g. ORD-501).");
        invalid.push(orderEl);
    } else if (!matchedRow) {
        setFieldError(orderEl, "Order ID not found in Branch Order Queue.");
        invalid.push(orderEl);
    }

    if (!newStatusEl.value) {
        setFieldError(newStatusEl, "Please select a new order status.");
        invalid.push(newStatusEl);
    }

    if (newStatusEl.value === "Cancelled (Refund 7-10 Days)" && !noteEl.value.trim()) {
        setFieldError(noteEl, "Please enter a cancellation / refund note.");
        invalid.push(noteEl);
    }

    if (invalid.length > 0) {
        showMessage("statusMsg", "Please resolve the highlighted status update errors.", true);
        focusFirstInvalid(invalid);
        return false;
    }

    orderEl.value = matchedRow.cells[0].textContent.trim();
    byId("outlet").value = matchedRow.cells[2].textContent.trim();
    byId("order_option").value = matchedRow.cells[3].textContent.trim();
    byId("current_status").value = newStatusEl.value;
    byId("updated_at").value = formatNowTimestamp();

    matchedRow.cells[4].textContent = newStatusEl.value;
    if (noteEl.value.trim()) {
        matchedRow.cells[5].textContent = noteEl.value.trim();
    }
    selectedStatusRow = matchedRow;
    markRowSelected(tbody, matchedRow);

    showMessage("statusMsg", "Order " + orderEl.value + " updated to '" + newStatusEl.value + "'.", false);
    return false;
}

function initOrderStatusPage() {
    const form = byId("orderStatusForm");
    const tbody = byId("orderStatusTableBody");
    if (!form || !tbody) {
        return;
    }

    bindLiveFieldCleanup(form);
    makeRowsClickable(tbody);

    const orderEl = byId("order_id");
    if (orderEl) {
        const syncMatchingOrder = function () {
            const matchedRow = findRowByCellText(tbody, 0, orderEl.value);
            if (matchedRow) {
                selectedStatusRow = matchedRow;
                markRowSelected(tbody, matchedRow);
                byId("outlet").value = matchedRow.cells[2].textContent.trim();
                byId("order_option").value = matchedRow.cells[3].textContent.trim();
                byId("current_status").value = matchedRow.cells[4].textContent.trim();
                byId("staff_note").value = matchedRow.cells[5].textContent.trim();
                clearFieldError(orderEl);
            }
        };
        orderEl.addEventListener("input", syncMatchingOrder);
        orderEl.addEventListener("change", syncMatchingOrder);
    }

    tbody.addEventListener("click", function (event) {
        const row = event.target.closest("tr");
        if (!row || row.parentNode !== tbody) {
            return;
        }
        clearFormErrors(form, null);
        populateStatusFromRow(row);
        showMessage("statusMsg", "Loaded " + byId("order_id").value + " from Branch Order Queue.", false);
    });

    form.addEventListener("reset", function () {
        selectedStatusRow = null;
        markRowSelected(tbody, null);
        clearFormErrors(form, "statusMsg");
        setTimeout(function () {
            byId("updated_at").value = "Auto Timestamp";
        }, 0);
    });

    const searchInput = byId("search_order");
    const searchBtn = byId("searchOrderBtn");
    const runOrderSearch = function () {
        const count = filterTableRows(tbody, searchInput ? searchInput.value : "");
        if (searchInput && searchInput.value.trim() !== "") {
            showMessage(
                "statusMsg",
                count > 0
                    ? "Found " + count + " matching order(s) in the queue."
                    : "No matching orders found in the queue.",
                count === 0
            );
        } else {
            showMessage("statusMsg", "", false);
        }
    };

    if (searchInput) {
        searchInput.addEventListener("input", runOrderSearch);
    }
    if (searchBtn) {
        searchBtn.addEventListener("click", runOrderSearch);
    }
}

/* Bootstrap on DOM Ready */
document.addEventListener("DOMContentLoaded", function () {
    const loginForm = byId("loginForm");
    if (loginForm) {
        bindLiveFieldCleanup(loginForm);
        loginForm.addEventListener("reset", function () {
            clearFormErrors(loginForm, "loginMsg");
        });
    }

    initCustomerPage();
    initOrderPage();
    initBillPage();
    initOrderStatusPage();
});
