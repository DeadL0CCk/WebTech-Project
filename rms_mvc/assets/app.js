"use strict";

/* Vanilla ES6+ Client-Side Validation & UI Helpers (AJAX live search is in assets/ajax.js) */
const EXTERNAL_GATEWAYS = [
    "bKash (External Gateway)",
    "Nagad (External Gateway)",
    "Visa / MasterCard (External Gateway)"
];

const BD_PHONE_REGEX = /^01[3-9][0-9]{8}$/;
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const NAME_REGEX = /^[A-Za-z][A-Za-z .'\-]{1,59}$/;
const TRX_REGEX = /^[A-Za-z0-9\-]{6,30}$/;

function byId(id) {
    return document.getElementById(id);
}

function isExternalGateway(val) {
    return EXTERNAL_GATEWAYS.indexOf(val) !== -1;
}

function setMsg(id, text, isError) {
    const el = byId(id);
    if (!el) return;
    el.textContent = text;
    el.className = text ? (isError ? "msg error" : "msg ok") : "msg";
}

function setErr(field, msg) {
    if (!field) return;
    field.style.borderColor = "#b52424";
    field.style.backgroundColor = "#fff6f6";
    const box = field.parentNode;
    if (!box) return;
    let small = box.querySelector(".field-error");
    if (!small) {
        small = document.createElement("small");
        small.className = "field-error";
        box.appendChild(small);
    }
    small.textContent = msg;
}

function clearErr(field) {
    if (!field) return;
    field.style.borderColor = "";
    field.style.backgroundColor = "";
    const box = field.parentNode;
    if (!box) return;
    const small = box.querySelector(".field-error");
    if (small) small.remove();
}

function clearForm(form, msgId) {
    if (form) {
        const els = form.querySelectorAll(".form-control");
        for (let i = 0; i < els.length; i++) clearErr(els[i]);
    }
    if (msgId) setMsg(msgId, "", false);
}

function toggleTrxVisibility(paymentEl, rowId, inputId) {
    const row = byId(rowId);
    const input = byId(inputId);
    if (!paymentEl || !row || !input) return;
    const needed = isExternalGateway(paymentEl.value);
    row.classList.toggle("is-hidden", !needed);
    input.required = needed;
    if (!needed) {
        input.value = "";
        clearErr(input);
    }
}

/* 1. Login Form Validation */
function validateLoginForm() {
    const form = byId("loginForm");
    if (!form) return true;
    clearForm(form, "loginMsg");

    const loginId = byId("login_id");
    const password = byId("password");
    let ok = true;

    if (!loginId.value.trim()) {
        setErr(loginId, "Username, Staff ID, Phone, or Email is required.");
        ok = false;
    }
    if (!password.value || password.value.length < 4) {
        setErr(password, "Password is required (min 4 characters).");
        ok = false;
    }
    if (!ok) setMsg("loginMsg", "Please fix the highlighted login fields.", true);
    return ok;
}

/* 2. Customer Registration Validation */
function validateRegisterForm() {
    const form = byId("registerForm");
    if (!form) return true;
    clearForm(form, "registerMsg");

    const fullName = byId("full_name");
    const phone = byId("phone");
    const email = byId("email");
    const outlet = byId("default_outlet");
    const opt = byId("default_order_option");
    const addr = byId("delivery_address");
    const pass = byId("password");
    const confirm = byId("confirm_password");
    let ok = true;

    if (!NAME_REGEX.test(fullName.value.trim())) {
        setErr(fullName, "Enter a valid full name (letters/spaces, 2-60 chars).");
        ok = false;
    }
    if (!BD_PHONE_REGEX.test(phone.value.trim())) {
        setErr(phone, "Enter a valid 11-digit BD mobile number (01[3-9]XXXXXXXX).");
        ok = false;
    }
    if (!EMAIL_REGEX.test(email.value.trim())) {
        setErr(email, "Enter a valid email address.");
        ok = false;
    }
    if (!outlet.value) {
        setErr(outlet, "Select a default outlet.");
        ok = false;
    }
    if (!opt.value) {
        setErr(opt, "Select a default order option.");
        ok = false;
    }
    if (addr.value.trim().length < 3) {
        setErr(addr, "Enter a delivery address / note (min 3 characters).");
        ok = false;
    }
    if (pass.value.length < 6) {
        setErr(pass, "Password must be at least 6 characters.");
        ok = false;
    }
    if (confirm.value !== pass.value) {
        setErr(confirm, "Passwords do not match.");
        ok = false;
    }

    if (!ok) setMsg("registerMsg", "Please fix the highlighted registration fields.", true);
    return ok;
}

/* 3. Dynamic Menu Item Unit Price & Line Subtotal (Customer & Staff) */
function syncMenuPrice() {
    const sel = byId("food_item");
    const unit = byId("unit_price");
    if (!sel || !unit) return;
    const opt = sel.options[sel.selectedIndex];
    const price = opt ? parseFloat(opt.getAttribute("data-price")) || 0 : 0;
    unit.value = price.toFixed(2);
    updateLineSubtotal();
}

function updateLineSubtotal() {
    const unit = byId("unit_price");
    const qtyEl = byId("quantity");
    const sub = byId("line_subtotal") || byId("subtotal");
    if (!unit || !qtyEl || !sub) return;
    const price = parseFloat(unit.value) || 0;
    const qty = Number(qtyEl.value);
    if (price > 0 && Number.isInteger(qty) && qty >= 1 && qty <= 100) {
        sub.value = (price * qty).toFixed(2);
    } else {
        sub.value = "0.00";
    }
}

/* 4. Checkout Option / Payment Coupling & Live Receipt Preview */
function updateFulfillmentLabel() {
    const optEl = byId("order_option");
    const label = byId("fulfillmentLabel");
    const input = byId("fulfillment_detail");
    if (!optEl || !label || !input) return;

    if (optEl.value === "Pre-order / Pickup") {
        label.innerHTML = 'Pickup Time &amp; Note <span class="required">*</span>';
        input.placeholder = "e.g. 7:30 PM | Pickup Counter";
    } else if (optEl.value === "Dine-in Reservation") {
        label.innerHTML = 'Dine-in Guests &amp; Time <span class="required">*</span>';
        input.placeholder = "e.g. 4 Guests, 8:00 PM";
    } else {
        label.innerHTML = 'Delivery Address <span class="required">*</span>';
        input.placeholder = "e.g. House 12, Road 55, Gulshan 2";
    }
}

function recalcReceiptTotals() {
    const subEl = byId("subtotal");
    const discEl = byId("discount");
    const vatEl = byId("vat");
    const totalEl = byId("total_amount");
    if (!subEl || !discEl || !vatEl || !totalEl) return;

    const sub = parseFloat(subEl.value);
    const disc = parseFloat(discEl.value);
    if (isNaN(sub) || sub < 0 || isNaN(disc) || disc < 0 || disc > 100) {
        vatEl.value = "0.00";
        totalEl.value = "0.00";
    } else {
        const afterDisc = sub * (1 - disc / 100);
        const vat = afterDisc * 0.05;
        vatEl.value = vat.toFixed(2);
        totalEl.value = (afterDisc + vat).toFixed(2);
    }

    const pSub = byId("p_sub");
    const pDisc = byId("p_disc");
    const pVat = byId("p_vat");
    const pTotal = byId("p_total");
    const pOpt = byId("p_opt");
    const pPay = byId("p_pay");
    const pStatus = byId("p_status");
    const optEl = byId("order_option");
    const payEl = byId("payment_option");
    const statusEl = byId("settlement_status");

    if (pSub) pSub.textContent = (!isNaN(sub) && sub >= 0 ? sub : 0).toFixed(2);
    if (pDisc) pDisc.textContent = (!isNaN(disc) && disc >= 0 && disc <= 100 ? disc : 0) + "%";
    if (pVat) pVat.textContent = vatEl.value;
    if (pTotal) pTotal.textContent = totalEl.value;
    if (pOpt && optEl) pOpt.textContent = optEl.value || "-";
    if (pPay && payEl) pPay.textContent = payEl.value || "-";
    if (pStatus) {
        if (statusEl && statusEl.value) {
            pStatus.textContent = statusEl.value;
        } else if (payEl) {
            pStatus.textContent = isExternalGateway(payEl.value)
                ? "Pre-paid via External Gateway"
                : "Pending (COD / Pay at Outlet)";
        }
    }
}

function validateCheckoutForm() {
    const form = byId("checkoutForm");
    if (!form) return true;
    clearForm(form, "checkoutMsg");

    const nameEl = byId("customer_name");
    const phoneEl = byId("phone");
    const outletEl = byId("outlet");
    const optEl = byId("order_option");
    const detailEl = byId("fulfillment_detail");
    const payEl = byId("payment_option");
    const trxEl = byId("mock_trx_id");
    const discEl = byId("discount");
    let ok = true;

    if (nameEl && !NAME_REGEX.test(nameEl.value.trim())) {
        setErr(nameEl, "Enter a valid customer name.");
        ok = false;
    }
    if (phoneEl && !BD_PHONE_REGEX.test(phoneEl.value.trim())) {
        setErr(phoneEl, "Enter a valid 11-digit BD mobile number.");
        ok = false;
    }
    if (outletEl && !outletEl.value) {
        setErr(outletEl, "Select an outlet.");
        ok = false;
    }
    if (optEl && !optEl.value) {
        setErr(optEl, "Select an order option.");
        ok = false;
    }
    if (detailEl && detailEl.value.trim().length < 3) {
        setErr(detailEl, "Provide delivery address, pickup time, or guests & time.");
        ok = false;
    }
    if (payEl && !payEl.value) {
        setErr(payEl, "Select a payment option.");
        ok = false;
    } else if (optEl && payEl) {
        if (optEl.value === "Dine-in Reservation" && payEl.value !== "Pay at Outlet (Dine-in)") {
            setErr(payEl, "Dine-in Reservation must use Pay at Outlet (Dine-in).");
            ok = false;
        } else if (optEl.value === "Delivery" && payEl.value === "Pay at Outlet (Dine-in)") {
            setErr(payEl, "Delivery orders cannot use Pay at Outlet (Dine-in).");
            ok = false;
        } else if (optEl.value === "Pre-order / Pickup" && payEl.value === "Cash on Delivery (COD)") {
            setErr(payEl, "Pre-order / Pickup orders cannot use Cash on Delivery (COD).");
            ok = false;
        }
    }
    if (payEl && isExternalGateway(payEl.value) && trxEl && !TRX_REGEX.test(trxEl.value.trim())) {
        setErr(trxEl, "Enter 6-30 alphanumeric/hyphen mock transaction ID.");
        ok = false;
    }
    if (discEl) {
        const d = Number(discEl.value);
        if (discEl.value.trim() === "" || isNaN(d) || d < 0 || d > 100) {
            setErr(discEl, "Discount must be between 0 and 100.");
            ok = false;
        }
    }

    if (!ok) setMsg("checkoutMsg", "Please fix the highlighted checkout fields.", true);
    return ok;
}

/* Bootstrap */
document.addEventListener("DOMContentLoaded", function () {
    const forms = document.querySelectorAll("form");
    for (let i = 0; i < forms.length; i++) {
        forms[i].addEventListener("input", function (e) {
            if (e.target && e.target.classList && e.target.classList.contains("form-control")) {
                clearErr(e.target);
            }
        });
        forms[i].addEventListener("change", function (e) {
            if (e.target && e.target.classList && e.target.classList.contains("form-control")) {
                clearErr(e.target);
            }
        });
    }

    const qtyEl = byId("quantity");
    if (qtyEl) {
        qtyEl.addEventListener("input", updateLineSubtotal);
        qtyEl.addEventListener("change", updateLineSubtotal);
    }

    const foodEl = byId("food_item");
    if (foodEl) {
        foodEl.addEventListener("change", syncMenuPrice);
        syncMenuPrice();
    }

    const payEl = byId("payment_option");
    if (payEl) {
        payEl.addEventListener("change", function () {
            toggleTrxVisibility(payEl, "mockTrxRow", "mock_trx_id");
            toggleTrxVisibility(payEl, "billTrxRow", "mock_trx_id");
            recalcReceiptTotals();
        });
        toggleTrxVisibility(payEl, "mockTrxRow", "mock_trx_id");
        toggleTrxVisibility(payEl, "billTrxRow", "mock_trx_id");
    }

    const optEl = byId("order_option");
    if (optEl) {
        optEl.addEventListener("change", function () {
            updateFulfillmentLabel();
            recalcReceiptTotals();
        });
        updateFulfillmentLabel();
    }

    const discEl = byId("discount");
    const subEl = byId("subtotal");
    if (discEl) discEl.addEventListener("input", recalcReceiptTotals);
    if (subEl) subEl.addEventListener("input", recalcReceiptTotals);

    const statusSel = byId("settlement_status");
    if (statusSel) statusSel.addEventListener("change", recalcReceiptTotals);

    const printBtn = byId("printBtn");
    if (printBtn) {
        printBtn.addEventListener("click", function () {
            window.print();
        });
    }
});
