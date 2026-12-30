(function () {
    "use strict";

    var STORAGE_KEYS = {
        profile: "sd_customer_profile",
        cart: "sd_customer_cart",
        orders: "sd_customer_orders"
    };

    var VALID_OUTLETS = ["Gulshan", "Dhanmondi", "Bailey Road"];
    var VALID_ORDER_OPTIONS = ["Delivery", "Pre-order / Pickup", "Dine-in Reservation"];
    var VALID_PAYMENTS = [
        "Cash on Delivery (COD)",
        "bKash (External Gateway)",
        "Nagad (External Gateway)",
        "Visa / MasterCard (External Gateway)",
        "Pay at Outlet (Dine-in)"
    ];
    var EXTERNAL_GATEWAYS = [
        "bKash (External Gateway)",
        "Nagad (External Gateway)",
        "Visa / MasterCard (External Gateway)"
    ];

    var BD_PHONE_REGEX = /^01[3-9][0-9]{8}$/;
    var EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var NAME_REGEX = /^[A-Za-z][A-Za-z .'-]{1,59}$/;
    var TRX_REGEX = /^[A-Za-z0-9-]{6,30}$/;

    var DEFAULT_PROFILE = {
        customerId: "CUST-101",
        fullName: "Rahim Uddin",
        phone: "01711000111",
        email: "rahim@example.com",
        outlet: "Gulshan",
        orderOption: "Delivery",
        address: "House 12, Road 55, Gulshan 2"
    };

    var DEFAULT_ORDERS = [
        {
            orderId: "ORD-501",
            slipId: "INV-501",
            customerName: "Rahim Uddin",
            phone: "01711000111",
            outlet: "Gulshan",
            orderOption: "Delivery",
            paymentOption: "Cash on Delivery (COD)",
            mockTrxId: "",
            subtotal: "820.00",
            discount: "0",
            vat: "41.00",
            totalAmount: "861.00",
            orderStatus: "Confirmed (Locked)",
            settlementStatus: "Pending (COD / Pay at Outlet)",
            fulfillmentDetail: "House 12, Road 55, Gulshan 2"
        },
        {
            orderId: "ORD-502",
            slipId: "INV-502",
            customerName: "Nusrat Jahan",
            phone: "01812000222",
            outlet: "Dhanmondi",
            orderOption: "Pre-order / Pickup",
            paymentOption: "bKash (External Gateway)",
            mockTrxId: "TRX882910",
            subtotal: "400.00",
            discount: "0",
            vat: "20.00",
            totalAmount: "420.00",
            orderStatus: "Ready for Pickup / Dispatch",
            settlementStatus: "Pre-paid via External Gateway",
            fulfillmentDetail: "Pickup Token-14 (7:30 PM)"
        },
        {
            orderId: "ORD-503",
            slipId: "INV-503",
            customerName: "Tanvir Ahmed",
            phone: "01915000333",
            outlet: "Bailey Road",
            orderOption: "Dine-in Reservation",
            paymentOption: "Pay at Outlet (Dine-in)",
            mockTrxId: "",
            subtotal: "560.00",
            discount: "0",
            vat: "28.00",
            totalAmount: "588.00",
            orderStatus: "Confirmed (Locked)",
            settlementStatus: "Pending (COD / Pay at Outlet)",
            fulfillmentDetail: "Table 05 (4 Guests, 8:00 PM)"
        }
    ];

    function getProfile() {
        try {
            var raw = sessionStorage.getItem(STORAGE_KEYS.profile);
            if (raw) {
                return JSON.parse(raw);
            }
        } catch (e) {}
        return Object.assign({}, DEFAULT_PROFILE);
    }

    function saveProfile(profile) {
        try {
            sessionStorage.setItem(STORAGE_KEYS.profile, JSON.stringify(profile));
        } catch (e) {}
    }

    function getCart() {
        try {
            var raw = sessionStorage.getItem(STORAGE_KEYS.cart);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    return parsed;
                }
            }
        } catch (e) {}
        return [];
    }

    function saveCart(cart) {
        try {
            sessionStorage.setItem(STORAGE_KEYS.cart, JSON.stringify(cart));
        } catch (e) {}
    }

    function getOrders() {
        try {
            var raw = sessionStorage.getItem(STORAGE_KEYS.orders);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    return parsed;
                }
            }
        } catch (e) {}
        var seeded = DEFAULT_ORDERS.map(function (item) {
            return Object.assign({}, item);
        });
        saveOrders(seeded);
        return seeded;
    }

    function saveOrders(orders) {
        try {
            sessionStorage.setItem(STORAGE_KEYS.orders, JSON.stringify(orders));
        } catch (e) {}
    }

    function getNextOrderNumber(orders) {
        var maxNum = 503;
        orders.forEach(function (ord) {
            var match = String(ord.orderId || "").match(/(\d+)$/);
            if (match) {
                var num = parseInt(match[1], 10);
                if (num > maxNum) {
                    maxNum = num;
                }
            }
        });
        return maxNum + 1;
    }

    function setMessage(msgEl, text, isError) {
        if (!msgEl) {
            return;
        }
        msgEl.textContent = text;
        msgEl.classList.remove("error", "ok");
        if (text) {
            msgEl.classList.add(isError ? "error" : "ok");
        }
    }

    function setFieldError(el, message) {
        if (!el) {
            return;
        }
        el.style.borderColor = "#c43c3c";
        el.style.backgroundColor = "#fff6f6";
        var parent = el.parentElement;
        if (!parent) {
            return;
        }
        var existing = parent.querySelector(".field-error");
        if (!existing) {
            existing = document.createElement("small");
            existing.className = "field-error";
            parent.appendChild(existing);
        }
        existing.textContent = message;
    }

    function clearFieldError(el) {
        if (!el) {
            return;
        }
        el.style.borderColor = "";
        el.style.backgroundColor = "";
        var parent = el.parentElement;
        if (parent) {
            var existing = parent.querySelector(".field-error");
            if (existing) {
                existing.remove();
            }
        }
    }

    function clearFormErrors(formEl) {
        if (!formEl) {
            return;
        }
        var errors = formEl.querySelectorAll(".field-error");
        errors.forEach(function (err) {
            err.remove();
        });
        var controls = formEl.querySelectorAll(".form-control");
        controls.forEach(function (ctrl) {
            ctrl.style.borderColor = "";
            ctrl.style.backgroundColor = "";
        });
    }

    function renderSidebarUser() {
        var badge = document.getElementById("sidebarCustomerInfo");
        if (!badge) {
            return;
        }
        var profile = getProfile();
        badge.textContent = profile.fullName + " (" + profile.outlet + ")";
    }

    function wireLogout() {
        var logoutLink = document.getElementById("logoutLink");
        if (!logoutLink) {
            return;
        }
        logoutLink.addEventListener("click", function () {
            try {
                sessionStorage.removeItem(STORAGE_KEYS.profile);
                sessionStorage.removeItem(STORAGE_KEYS.cart);
                sessionStorage.removeItem(STORAGE_KEYS.orders);
            } catch (e) {}
        });
    }

    // 1. Customer Login
    window.validateCustomerLoginForm = function () {
        var form = document.getElementById("customerLoginForm");
        var msgEl = document.getElementById("customerLoginMsg");
        clearFormErrors(form);
        setMessage(msgEl, "", false);

        var loginInput = document.getElementById("customer_login_id");
        var passInput = document.getElementById("password");
        var outletInput = document.getElementById("outlet");

        var loginVal = (loginInput.value || "").trim();
        var passVal = passInput.value || "";
        var outletVal = outletInput.value || "";
        var isValid = true;

        if (!loginVal) {
            setFieldError(loginInput, "Phone number or email is required.");
            isValid = false;
        } else if (!BD_PHONE_REGEX.test(loginVal) && !EMAIL_REGEX.test(loginVal)) {
            setFieldError(loginInput, "Enter a valid 11-digit BD mobile (01XXXXXXXXX) or email.");
            isValid = false;
        }

        if (!passVal) {
            setFieldError(passInput, "Password is required.");
            isValid = false;
        } else if (passVal.length < 6) {
            setFieldError(passInput, "Password must be at least 6 characters.");
            isValid = false;
        }

        if (VALID_OUTLETS.indexOf(outletVal) === -1) {
            setFieldError(outletInput, "Please select a valid outlet branch.");
            isValid = false;
        }

        if (!isValid) {
            setMessage(msgEl, "Please fix the highlighted login errors.", true);
            return false;
        }

        var profile = getProfile();
        if (BD_PHONE_REGEX.test(loginVal)) {
            profile.phone = loginVal;
        } else {
            profile.email = loginVal;
        }
        profile.outlet = outletVal;
        saveProfile(profile);

        window.location.href = "customer_menu.html";
        return false;
    };

    // 2. Customer Registration
    window.validateCustomerRegisterForm = function () {
        var form = document.getElementById("customerRegisterForm");
        var msgEl = document.getElementById("customerRegisterMsg");
        clearFormErrors(form);
        setMessage(msgEl, "", false);

        var nameInput = document.getElementById("full_name");
        var phoneInput = document.getElementById("phone");
        var emailInput = document.getElementById("email");
        var outletInput = document.getElementById("default_outlet");
        var optionInput = document.getElementById("default_order_option");
        var addressInput = document.getElementById("delivery_address");
        var passInput = document.getElementById("password");
        var confirmInput = document.getElementById("confirm_password");

        var fullName = (nameInput.value || "").trim();
        var phone = (phoneInput.value || "").trim();
        var email = (emailInput.value || "").trim();
        var outlet = outletInput.value || "";
        var orderOption = optionInput.value || "";
        var address = (addressInput.value || "").trim();
        var pass = passInput.value || "";
        var confirmPass = confirmInput.value || "";
        var isValid = true;

        if (!fullName) {
            setFieldError(nameInput, "Full name is required.");
            isValid = false;
        } else if (!NAME_REGEX.test(fullName)) {
            setFieldError(nameInput, "Use letters and spaces only (2-60 characters).");
            isValid = false;
        }

        if (!phone) {
            setFieldError(phoneInput, "Bangladeshi mobile number is required.");
            isValid = false;
        } else if (!BD_PHONE_REGEX.test(phone)) {
            setFieldError(phoneInput, "Enter a valid 11-digit BD mobile (e.g. 01711000111).");
            isValid = false;
        }

        if (!email) {
            setFieldError(emailInput, "Email address is required.");
            isValid = false;
        } else if (!EMAIL_REGEX.test(email)) {
            setFieldError(emailInput, "Enter a valid email address.");
            isValid = false;
        }

        if (VALID_OUTLETS.indexOf(outlet) === -1) {
            setFieldError(outletInput, "Select a default outlet branch.");
            isValid = false;
        }

        if (VALID_ORDER_OPTIONS.indexOf(orderOption) === -1) {
            setFieldError(optionInput, "Select a default order option.");
            isValid = false;
        }

        if (!address || address.length < 5) {
            setFieldError(addressInput, "Enter a valid delivery address or area (min 5 chars).");
            isValid = false;
        }

        if (!pass || pass.length < 6) {
            setFieldError(passInput, "Password must be at least 6 characters.");
            isValid = false;
        }

        if (!confirmPass) {
            setFieldError(confirmInput, "Please confirm your password.");
            isValid = false;
        } else if (pass !== confirmPass) {
            setFieldError(confirmInput, "Passwords do not match.");
            isValid = false;
        }

        if (!isValid) {
            setMessage(msgEl, "Please correct the highlighted registration fields.", true);
            return false;
        }

        var nextCustNum = Math.floor(104 + Math.random() * 90);
        saveProfile({
            customerId: "CUST-" + nextCustNum,
            fullName: fullName,
            phone: phone,
            email: email,
            outlet: outlet,
            orderOption: orderOption,
            address: address
        });

        window.location.href = "customer_menu.html";
        return false;
    };

    // 3. Menu & Cart
    window.syncCustomerUnitPrice = function () {
        var foodSelect = document.getElementById("food_item");
        var unitPriceInput = document.getElementById("unit_price");
        if (!foodSelect || !unitPriceInput) {
            return;
        }
        var selectedOption = foodSelect.options[foodSelect.selectedIndex];
        var price = selectedOption ? parseFloat(selectedOption.getAttribute("data-price") || "0") : 0;
        unitPriceInput.value = price.toFixed(2);
        window.updateCustomerLineSubtotal();
    };

    window.updateCustomerLineSubtotal = function () {
        var unitPriceInput = document.getElementById("unit_price");
        var qtyInput = document.getElementById("quantity");
        var lineSubInput = document.getElementById("line_subtotal");
        if (!unitPriceInput || !qtyInput || !lineSubInput) {
            return;
        }
        var price = parseFloat(unitPriceInput.value || "0") || 0;
        var qty = parseInt(qtyInput.value || "0", 10);
        if (isNaN(qty) || qty < 0) {
            qty = 0;
        }
        lineSubInput.value = (price * qty).toFixed(2);
    };

    function renderCustomerCart() {
        var tbody = document.getElementById("customerCartBody");
        var totalHeading = document.getElementById("cartTotalText");
        if (!tbody || !totalHeading) {
            return;
        }
        var cart = getCart();
        tbody.innerHTML = "";
        var totalAmount = 0;

        if (cart.length === 0) {
            var emptyRow = document.createElement("tr");
            var emptyCell = document.createElement("td");
            emptyCell.colSpan = 5;
            emptyCell.textContent = "Your cart is currently empty. Select a dish above and click Add to Cart.";
            emptyRow.appendChild(emptyCell);
            tbody.appendChild(emptyRow);
        } else {
            cart.forEach(function (item) {
                totalAmount += item.lineTotal;
                var tr = document.createElement("tr");
                [
                    item.foodItem,
                    item.unitPrice.toFixed(2),
                    String(item.quantity),
                    item.specialNote || "-",
                    item.lineTotal.toFixed(2)
                ].forEach(function (val) {
                    var td = document.createElement("td");
                    td.textContent = val;
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });
        }

        totalHeading.textContent =
            "Current Cart (" + cart.length + " item" + (cart.length === 1 ? "" : "s") +
            " | Indicative Total: " + totalAmount.toFixed(2) + " BDT)";
    }

    function handleAddToCart() {
        var form = document.getElementById("menuCartForm");
        var msgEl = document.getElementById("menuMsg");
        clearFormErrors(form);
        setMessage(msgEl, "", false);

        var outletSelect = document.getElementById("outlet");
        var foodSelect = document.getElementById("food_item");
        var unitPriceInput = document.getElementById("unit_price");
        var qtyInput = document.getElementById("quantity");
        var noteInput = document.getElementById("special_note");

        var outlet = outletSelect.value || "";
        var foodItem = foodSelect.value || "";
        var unitPrice = parseFloat(unitPriceInput.value || "0") || 0;
        var qty = parseInt(qtyInput.value || "0", 10);
        var specialNote = (noteInput.value || "").trim();
        var isValid = true;

        if (VALID_OUTLETS.indexOf(outlet) === -1) {
            setFieldError(outletSelect, "Select an outlet branch first.");
            isValid = false;
        }
        if (!foodItem || unitPrice <= 0) {
            setFieldError(foodSelect, "Select a food item from the menu.");
            isValid = false;
        }
        if (isNaN(qty) || qty < 1 || qty > 100) {
            setFieldError(qtyInput, "Quantity must be between 1 and 100.");
            isValid = false;
        }

        if (!isValid) {
            setMessage(msgEl, "Please fix the highlighted item fields before adding to cart.", true);
            return;
        }

        var profile = getProfile();
        profile.outlet = outlet;
        saveProfile(profile);
        renderSidebarUser();

        var cart = getCart();
        cart.push({
            foodItem: foodItem,
            unitPrice: unitPrice,
            quantity: qty,
            specialNote: specialNote,
            lineTotal: unitPrice * qty
        });
        saveCart(cart);
        renderCustomerCart();

        foodSelect.value = "";
        unitPriceInput.value = "0.00";
        qtyInput.value = "1";
        document.getElementById("line_subtotal").value = "0.00";
        noteInput.value = "";
        setMessage(msgEl, "Added " + qty + " x " + foodItem + " to cart.", false);
    }

    window.validateMenuCartForm = function () {
        var form = document.getElementById("menuCartForm");
        var msgEl = document.getElementById("menuMsg");
        clearFormErrors(form);

        var outletSelect = document.getElementById("outlet");
        if (VALID_OUTLETS.indexOf(outletSelect.value) === -1) {
            setFieldError(outletSelect, "Select an outlet branch.");
            setMessage(msgEl, "Please select an outlet branch before checkout.", true);
            return false;
        }

        var cart = getCart();
        if (cart.length === 0) {
            setMessage(msgEl, "Your cart is empty. Add at least one item before proceeding to checkout.", true);
            return false;
        }

        var profile = getProfile();
        profile.outlet = outletSelect.value;
        saveProfile(profile);

        window.location.href = "customer_checkout.html";
        return false;
    };

    function initMenuPage() {
        var form = document.getElementById("menuCartForm");
        if (!form) {
            return;
        }
        var profile = getProfile();
        var outletSelect = document.getElementById("outlet");
        if (outletSelect && VALID_OUTLETS.indexOf(profile.outlet) !== -1) {
            outletSelect.value = profile.outlet;
        }

        var qtyInput = document.getElementById("quantity");
        if (qtyInput) {
            qtyInput.addEventListener("input", window.updateCustomerLineSubtotal);
            qtyInput.addEventListener("change", window.updateCustomerLineSubtotal);
        }

        var addBtn = document.getElementById("addToCartBtn");
        if (addBtn) {
            addBtn.addEventListener("click", handleAddToCart);
        }

        var removeBtn = document.getElementById("removeLastCartBtn");
        if (removeBtn) {
            removeBtn.addEventListener("click", function () {
                var cart = getCart();
                var msgEl = document.getElementById("menuMsg");
                if (cart.length === 0) {
                    setMessage(msgEl, "Cart is already empty.", true);
                    return;
                }
                var removed = cart.pop();
                saveCart(cart);
                renderCustomerCart();
                setMessage(msgEl, "Removed " + removed.foodItem + " from cart.", false);
            });
        }

        var clearBtn = document.getElementById("clearCartBtn");
        if (clearBtn) {
            clearBtn.addEventListener("click", function () {
                saveCart([]);
                renderCustomerCart();
                clearFormErrors(form);
                setMessage(document.getElementById("menuMsg"), "Cart cleared.", false);
            });
        }

        var menuBody = document.getElementById("menuPriceTableBody");
        if (menuBody) {
            menuBody.querySelectorAll("tr").forEach(function (row) {
                row.classList.add("clickable-row");
                row.addEventListener("click", function () {
                    menuBody.querySelectorAll("tr").forEach(function (r) {
                        r.classList.remove("selected-row");
                    });
                    row.classList.add("selected-row");
                    var itemName = row.getAttribute("data-item") || "";
                    var foodSelect = document.getElementById("food_item");
                    if (foodSelect && itemName) {
                        foodSelect.value = itemName;
                        window.syncCustomerUnitPrice();
                        clearFieldError(foodSelect);
                    }
                });
            });
        }

        var searchInput = document.getElementById("search_menu");
        var searchBtn = document.getElementById("searchMenuBtn");
        function filterMenu() {
            if (!menuBody || !searchInput) {
                return;
            }
            var query = searchInput.value.trim().toLowerCase();
            menuBody.querySelectorAll("tr").forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.classList.toggle("is-hidden", query !== "" && text.indexOf(query) === -1);
            });
        }
        if (searchInput) {
            searchInput.addEventListener("input", filterMenu);
        }
        if (searchBtn) {
            searchBtn.addEventListener("click", filterMenu);
        }

        renderCustomerCart();
    }

    // 4. Checkout & Receipt
    function updateFulfillmentRequirement() {
        var optionSelect = document.getElementById("order_option");
        var labelEl = document.getElementById("fulfillmentLabel");
        var detailInput = document.getElementById("fulfillment_detail");
        var paymentSelect = document.getElementById("payment_option");
        if (!optionSelect || !labelEl || !detailInput || !paymentSelect) {
            return;
        }
        var opt = optionSelect.value;
        var profile = getProfile();

        if (opt === "Pre-order / Pickup") {
            labelEl.innerHTML = 'Pickup Time &amp; Auto-Token <span class="required">*</span>';
            detailInput.placeholder = "e.g. Today 7:30 PM (Pickup Token-18)";
            if (paymentSelect.value === "Cash on Delivery (COD)") {
                paymentSelect.value = "bKash (External Gateway)";
            }
        } else if (opt === "Dine-in Reservation") {
            labelEl.innerHTML = 'Table Guests &amp; Arrival Time <span class="required">*</span>';
            detailInput.placeholder = "e.g. 4 Guests at 8:30 PM (No Upfront Payment)";
            paymentSelect.value = "Pay at Outlet (Dine-in)";
        } else {
            labelEl.innerHTML = 'Delivery Address <span class="required">*</span>';
            detailInput.placeholder = "e.g. House 12, Road 55, Gulshan 2";
            if (!detailInput.value.trim() && profile.address) {
                detailInput.value = profile.address;
            }
            if (paymentSelect.value === "Pay at Outlet (Dine-in)") {
                paymentSelect.value = "Cash on Delivery (COD)";
            }
        }
        window.updateCheckoutPreview();
    }

    window.updateCheckoutPreview = function () {
        var orderIdEl = document.getElementById("order_id");
        var slipIdEl = document.getElementById("slip_id");
        var optionEl = document.getElementById("order_option");
        var paymentEl = document.getElementById("payment_option");
        var trxRow = document.getElementById("mockTrxRow");
        var subEl = document.getElementById("subtotal");
        var discEl = document.getElementById("discount");
        var vatEl = document.getElementById("vat");
        var totalEl = document.getElementById("total_amount");
        if (!orderIdEl || !subEl || !discEl || !vatEl || !totalEl) {
            return;
        }

        var paymentVal = paymentEl ? paymentEl.value : "";
        var isGateway = EXTERNAL_GATEWAYS.indexOf(paymentVal) !== -1;
        if (trxRow) {
            trxRow.classList.toggle("is-hidden", !isGateway);
            if (!isGateway) {
                var trxInput = document.getElementById("mock_trx_id");
                if (trxInput) {
                    trxInput.value = "";
                    clearFieldError(trxInput);
                }
            }
        }

        var subtotal = parseFloat(subEl.value || "0") || 0;
        var discount = parseFloat(discEl.value || "0");
        if (isNaN(discount) || discount < 0) {
            discount = 0;
        }
        if (discount > 100) {
            discount = 100;
        }

        var discounted = subtotal - (subtotal * (discount / 100));
        var vat = discounted * 0.05;
        var finalTotal = discounted + vat;

        vatEl.value = vat.toFixed(2);
        totalEl.value = finalTotal.toFixed(2);

        var statusText = isGateway
            ? "Pre-paid via External Gateway"
            : "Pending (COD / Pay at Outlet)";

        var map = {
            p_slip: slipIdEl ? slipIdEl.value : "INV-504",
            p_order: orderIdEl.value || "ORD-504",
            p_opt: optionEl && optionEl.value ? optionEl.value : "Delivery",
            p_pay: paymentVal || "Cash on Delivery (COD)",
            p_status: statusText,
            p_sub: subtotal.toFixed(2),
            p_disc: discount + "%",
            p_vat: vat.toFixed(2),
            p_total: finalTotal.toFixed(2)
        };
        Object.keys(map).forEach(function (id) {
            var span = document.getElementById(id);
            if (span) {
                span.textContent = map[id];
            }
        });
    };

    window.validateCheckoutForm = function () {
        var form = document.getElementById("checkoutForm");
        var msgEl = document.getElementById("checkoutMsg");
        clearFormErrors(form);
        setMessage(msgEl, "", false);

        var nameInput = document.getElementById("customer_name");
        var phoneInput = document.getElementById("phone");
        var outletSelect = document.getElementById("outlet");
        var optionSelect = document.getElementById("order_option");
        var detailInput = document.getElementById("fulfillment_detail");
        var paymentSelect = document.getElementById("payment_option");
        var trxInput = document.getElementById("mock_trx_id");
        var discInput = document.getElementById("discount");

        var customerName = (nameInput.value || "").trim();
        var phone = (phoneInput.value || "").trim();
        var outlet = outletSelect.value || "";
        var orderOption = optionSelect.value || "";
        var detail = (detailInput.value || "").trim();
        var paymentOption = paymentSelect.value || "";
        var trxId = (trxInput.value || "").trim();
        var discount = parseFloat(discInput.value || "0");
        var isValid = true;

        if (!customerName || !NAME_REGEX.test(customerName)) {
            setFieldError(nameInput, "Enter a valid customer name (letters & spaces, 2-60 chars).");
            isValid = false;
        }
        if (!BD_PHONE_REGEX.test(phone)) {
            setFieldError(phoneInput, "Enter a valid 11-digit BD mobile (01XXXXXXXXX).");
            isValid = false;
        }
        if (VALID_OUTLETS.indexOf(outlet) === -1) {
            setFieldError(outletSelect, "Select an outlet branch.");
            isValid = false;
        }
        if (VALID_ORDER_OPTIONS.indexOf(orderOption) === -1) {
            setFieldError(optionSelect, "Select an order option.");
            isValid = false;
        }
        if (!detail || detail.length < 4) {
            setFieldError(detailInput, "Provide required address, pickup time, or table details.");
            isValid = false;
        }

        if (VALID_PAYMENTS.indexOf(paymentOption) === -1) {
            setFieldError(paymentSelect, "Select a valid payment option.");
            isValid = false;
        } else if (orderOption === "Dine-in Reservation" && paymentOption !== "Pay at Outlet (Dine-in)") {
            setFieldError(paymentSelect, "Dine-in Reservation must use Pay at Outlet (Dine-in).");
            isValid = false;
        } else if (orderOption === "Delivery" && paymentOption === "Pay at Outlet (Dine-in)") {
            setFieldError(paymentSelect, "Pay at Outlet is not valid for Delivery orders.");
            isValid = false;
        } else if (orderOption === "Pre-order / Pickup" && paymentOption === "Cash on Delivery (COD)") {
            setFieldError(paymentSelect, "Cash on Delivery is unavailable for Pre-order / Pickup.");
            isValid = false;
        }

        var isGateway = EXTERNAL_GATEWAYS.indexOf(paymentOption) !== -1;
        if (isGateway && !TRX_REGEX.test(trxId)) {
            setFieldError(trxInput, "Enter a valid Mock Transaction ID (6-30 letters/numbers).");
            isValid = false;
        }

        if (isNaN(discount) || discount < 0 || discount > 100) {
            setFieldError(discInput, "Discount must be between 0 and 100%.");
            isValid = false;
        }

        if (!isValid) {
            setMessage(msgEl, "Please resolve the highlighted checkout errors before placing your order.", true);
            return false;
        }

        window.updateCheckoutPreview();

        var orders = getOrders();
        var orderId = document.getElementById("order_id").value;
        var slipId = document.getElementById("slip_id").value;
        var subtotal = document.getElementById("subtotal").value;
        var vat = document.getElementById("vat").value;
        var totalAmount = document.getElementById("total_amount").value;
        var settlementStatus = isGateway
            ? "Pre-paid via External Gateway"
            : "Pending (COD / Pay at Outlet)";

        var existingIdx = orders.findIndex(function (o) {
            return o.orderId === orderId;
        });
        var record = {
            orderId: orderId,
            slipId: slipId,
            customerName: customerName,
            phone: phone,
            outlet: outlet,
            orderOption: orderOption,
            paymentOption: paymentOption,
            mockTrxId: isGateway ? trxId : "",
            subtotal: subtotal,
            discount: String(discount),
            vat: vat,
            totalAmount: totalAmount,
            orderStatus: "Pending Confirmation",
            settlementStatus: settlementStatus,
            fulfillmentDetail: detail
        };

        if (existingIdx >= 0) {
            orders[existingIdx] = record;
        } else {
            orders.push(record);
        }
        saveOrders(orders);
        saveCart([]);

        var printBtn = document.getElementById("printReceiptBtn");
        if (printBtn) {
            printBtn.disabled = false;
        }

        setMessage(
            msgEl,
            "Order " + orderId + " placed (Pending Confirmation). Click Print Receipt or view it in My Orders & Tracking.",
            false
        );
        return false;
    };

    function initCheckoutPage() {
        var form = document.getElementById("checkoutForm");
        if (!form) {
            return;
        }
        var profile = getProfile();
        var cart = getCart();
        var orders = getOrders();
        var nextNum = getNextOrderNumber(orders);

        document.getElementById("order_id").value = "ORD-" + nextNum;
        document.getElementById("slip_id").value = "INV-" + nextNum;
        document.getElementById("customer_name").value = profile.fullName || "";
        document.getElementById("phone").value = profile.phone || "";
        if (VALID_OUTLETS.indexOf(profile.outlet) !== -1) {
            document.getElementById("outlet").value = profile.outlet;
        }
        if (VALID_ORDER_OPTIONS.indexOf(profile.orderOption) !== -1) {
            document.getElementById("order_option").value = profile.orderOption;
        }

        var cartSubtotal = 820.00;
        if (cart.length > 0) {
            cartSubtotal = cart.reduce(function (sum, item) {
                return sum + item.lineTotal;
            }, 0);
        }
        document.getElementById("subtotal").value = cartSubtotal.toFixed(2);

        var optionSelect = document.getElementById("order_option");
        var paymentSelect = document.getElementById("payment_option");
        var discInput = document.getElementById("discount");
        var printBtn = document.getElementById("printReceiptBtn");

        optionSelect.addEventListener("change", updateFulfillmentRequirement);
        paymentSelect.addEventListener("change", window.updateCheckoutPreview);
        discInput.addEventListener("input", window.updateCheckoutPreview);
        discInput.addEventListener("change", window.updateCheckoutPreview);

        if (printBtn) {
            printBtn.addEventListener("click", function () {
                if (!printBtn.disabled) {
                    window.print();
                }
            });
        }

        form.addEventListener("reset", function () {
            setTimeout(function () {
                clearFormErrors(form);
                setMessage(document.getElementById("checkoutMsg"), "", false);
                document.getElementById("order_id").value = "ORD-" + nextNum;
                document.getElementById("slip_id").value = "INV-" + nextNum;
                document.getElementById("customer_name").value = profile.fullName || "";
                document.getElementById("phone").value = profile.phone || "";
                document.getElementById("outlet").value = profile.outlet || "Gulshan";
                document.getElementById("order_option").value = profile.orderOption || "Delivery";
                document.getElementById("subtotal").value = cartSubtotal.toFixed(2);
                document.getElementById("discount").value = "0";
                if (printBtn) {
                    printBtn.disabled = true;
                }
                updateFulfillmentRequirement();
            }, 0);
        });

        updateFulfillmentRequirement();
    }

    // 5. Customer Orders & Cancellation Rules
    function populateOrderInspector(order) {
        if (!order) {
            return;
        }
        document.getElementById("track_order_id").value = order.orderId;
        document.getElementById("track_outlet").value = order.outlet;
        document.getElementById("track_option").value = order.orderOption;
        document.getElementById("track_payment").value = order.paymentOption;
        document.getElementById("track_total").value = order.totalAmount + " BDT";
        document.getElementById("track_status").value = order.orderStatus;
        document.getElementById("track_detail").value = order.fulfillmentDetail;
    }

    function renderCustomerOrdersTable(selectedOrderId) {
        var tbody = document.getElementById("customerOrdersBody");
        if (!tbody) {
            return;
        }
        var orders = getOrders();
        tbody.innerHTML = "";

        orders.forEach(function (ord) {
            var tr = document.createElement("tr");
            tr.classList.add("clickable-row");
            if (selectedOrderId && ord.orderId === selectedOrderId) {
                tr.classList.add("selected-row");
            }
            [
                ord.orderId,
                ord.outlet,
                ord.orderOption,
                ord.paymentOption,
                ord.totalAmount,
                ord.orderStatus
            ].forEach(function (val) {
                var td = document.createElement("td");
                td.textContent = val;
                tr.appendChild(td);
            });
            tr.addEventListener("click", function () {
                tbody.querySelectorAll("tr").forEach(function (r) {
                    r.classList.remove("selected-row");
                });
                tr.classList.add("selected-row");
                clearFormErrors(document.getElementById("orderTrackForm"));
                setMessage(document.getElementById("ordersMsg"), "", false);
                populateOrderInspector(ord);
            });
            tbody.appendChild(tr);
        });
    }

    window.validateOrderCancelForm = function () {
        var form = document.getElementById("orderTrackForm");
        var msgEl = document.getElementById("ordersMsg");
        clearFormErrors(form);
        setMessage(msgEl, "", false);

        var orderIdInput = document.getElementById("track_order_id");
        var orderId = (orderIdInput.value || "").trim();
        if (!orderId) {
            setFieldError(orderIdInput, "Select an order row from the table below first.");
            setMessage(msgEl, "Click an order in My Order History to inspect or cancel it.", true);
            return false;
        }

        var orders = getOrders();
        var target = orders.find(function (o) {
            return o.orderId === orderId;
        });
        if (!target) {
            setMessage(msgEl, "Selected order could not be found.", true);
            return false;
        }

        if (target.orderStatus !== "Pending Confirmation") {
            setFieldError(
                document.getElementById("track_status"),
                "Order is locked (" + target.orderStatus + ") and cannot be cancelled."
            );
            setMessage(
                msgEl,
                "Cannot cancel " + target.orderId + ": orders in '" + target.orderStatus + "' status are locked.",
                true
            );
            return false;
        }

        var isGateway = EXTERNAL_GATEWAYS.indexOf(target.paymentOption) !== -1;
        target.orderStatus = isGateway
            ? "Cancelled (Refund 7-10 Days)"
            : "Cancelled (No Charge - COD / Pay at Outlet)";
        saveOrders(orders);

        populateOrderInspector(target);
        renderCustomerOrdersTable(target.orderId);
        setMessage(
            msgEl,
            "Order " + target.orderId + " cancelled. Status updated to: " + target.orderStatus + ".",
            false
        );
        return false;
    };

    function initOrdersPage() {
        var form = document.getElementById("orderTrackForm");
        if (!form) {
            return;
        }
        var orders = getOrders();
        var latest = orders[orders.length - 1];
        renderCustomerOrdersTable(latest ? latest.orderId : "");
        if (latest) {
            populateOrderInspector(latest);
        }

        var searchInput = document.getElementById("search_order");
        var searchBtn = document.getElementById("searchOrderBtn");
        function filterOrders() {
            var tbody = document.getElementById("customerOrdersBody");
            if (!tbody || !searchInput) {
                return;
            }
            var query = searchInput.value.trim().toLowerCase();
            tbody.querySelectorAll("tr").forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.classList.toggle("is-hidden", query !== "" && text.indexOf(query) === -1);
            });
        }
        if (searchInput) {
            searchInput.addEventListener("input", filterOrders);
        }
        if (searchBtn) {
            searchBtn.addEventListener("click", filterOrders);
        }

        form.addEventListener("reset", function () {
            setTimeout(function () {
                clearFormErrors(form);
                setMessage(document.getElementById("ordersMsg"), "", false);
                var tbody = document.getElementById("customerOrdersBody");
                if (tbody) {
                    tbody.querySelectorAll("tr").forEach(function (r) {
                        r.classList.remove("selected-row");
                    });
                }
            }, 0);
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        renderSidebarUser();
        wireLogout();

        var loginForm = document.getElementById("customerLoginForm");
        if (loginForm) {
            loginForm.addEventListener("reset", function () {
                setTimeout(function () {
                    clearFormErrors(loginForm);
                    setMessage(document.getElementById("customerLoginMsg"), "", false);
                }, 0);
            });
        }

        var registerForm = document.getElementById("customerRegisterForm");
        if (registerForm) {
            registerForm.addEventListener("reset", function () {
                setTimeout(function () {
                    clearFormErrors(registerForm);
                    setMessage(document.getElementById("customerRegisterMsg"), "", false);
                }, 0);
            });
        }

        initMenuPage();
        initCheckoutPage();
        initOrdersPage();
    });
})();
