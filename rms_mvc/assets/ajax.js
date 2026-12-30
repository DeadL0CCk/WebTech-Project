"use strict";

/* AJAX (XMLHttpRequest + JSON) helpers - updates parts of the page without reload */
const RMS_AJAX_ENDPOINTS = {
    foods: "../controllers/AjaxFoodSearchController.php",
    customers: "../controllers/AjaxCustomerSearchController.php",
    orders: "../controllers/AjaxOrderQueueController.php",
    myorders: "../controllers/AjaxCustomerOrdersController.php"
};

function ajaxStatus(text) {
    const el = document.getElementById("ajaxStatus");
    if (el) el.textContent = text || "";
}

function ajaxGet(url, onSuccess) {
    const xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function () {
        if (xhttp.readyState !== 4) return;
        if (xhttp.status !== 200) {
            ajaxStatus("AJAX error: HTTP " + xhttp.status);
            return;
        }
        let data;
        try {
            data = JSON.parse(xhttp.responseText);
        } catch (e) {
            ajaxStatus("AJAX error: invalid JSON response.");
            return;
        }
        if (!data || data.ok !== true) {
            ajaxStatus((data && data.message) || "AJAX request failed.");
            return;
        }
        onSuccess(data);
    };
    xhttp.open("GET", url, true);
    xhttp.send();
}

function makeCell(tr, text) {
    const td = document.createElement("td");
    td.textContent = text;
    tr.appendChild(td);
    return td;
}

function makeEmptyRow(tbody, colspan, text) {
    const tr = document.createElement("tr");
    const td = document.createElement("td");
    td.colSpan = colspan;
    td.className = "empty-cell";
    td.textContent = text;
    tr.appendChild(td);
    tbody.appendChild(tr);
}

function addHidden(form, name, value) {
    const input = document.createElement("input");
    input.type = "hidden";
    input.name = name;
    input.value = value;
    form.appendChild(input);
}

function nowTime() {
    const d = new Date();
    return d.toLocaleTimeString();
}

/* 1. Customer menu - live food search table rows */
function renderFoodRows(foods) {
    const tbody = document.getElementById("menuPriceTableBody");
    if (!tbody) return;
    tbody.textContent = "";
    if (!foods.length) {
        makeEmptyRow(tbody, 5, "No available menu items match your search.");
        return;
    }
    foods.forEach(function (f) {
        const tr = document.createElement("tr");
        makeCell(tr, f.food_code);
        makeCell(tr, f.name);
        makeCell(tr, f.category);
        makeCell(tr, Number(f.price).toFixed(2));

        const td = document.createElement("td");
        const form = document.createElement("form");
        form.action = "../controllers/CustomerCartController.php";
        form.method = "post";
        form.className = "inline-form";
        addHidden(form, "action", "add_item");
        addHidden(form, "food_item", f.food_code);
        addHidden(form, "quantity", "1");
        const btn = document.createElement("button");
        btn.type = "submit";
        btn.className = "btn btn-sm";
        btn.textContent = "+1 Add";
        form.appendChild(btn);
        td.appendChild(form);
        tr.appendChild(td);
        tbody.appendChild(tr);
    });
}

/* 2. Staff customers - live customer search table rows */
function renderCustomerRows(customers) {
    const tbody = document.getElementById("customerTableBody");
    if (!tbody) return;
    tbody.textContent = "";
    if (!customers.length) {
        makeEmptyRow(tbody, 7, "No matching customer records found.");
        return;
    }
    customers.forEach(function (c) {
        const tr = document.createElement("tr");
        makeCell(tr, c.customer_code);
        makeCell(tr, c.full_name);
        makeCell(tr, c.phone);
        makeCell(tr, c.outlet);
        makeCell(tr, c.order_option);
        makeCell(tr, c.address_or_token);

        const td = document.createElement("td");
        const editLink = document.createElement("a");
        editLink.href = "../controllers/StaffCustomersIndexController.php?editId=" + encodeURIComponent(c.id);
        editLink.className = "btn btn-sm";
        editLink.textContent = "Edit";
        td.appendChild(editLink);

        const delForm = document.createElement("form");
        delForm.action = "../controllers/StaffCustomerController.php";
        delForm.method = "post";
        delForm.className = "inline-form";
        addHidden(delForm, "action", "delete");
        addHidden(delForm, "id", String(c.id));
        const delBtn = document.createElement("button");
        delBtn.type = "submit";
        delBtn.className = "btn btn-sm btn-danger";
        delBtn.textContent = "Delete";
        delForm.appendChild(delBtn);
        delForm.addEventListener("submit", function (e) {
            if (!window.confirm("Delete " + c.customer_code + "?")) e.preventDefault();
        });
        td.appendChild(delForm);
        tr.appendChild(td);
        tbody.appendChild(tr);
    });
}

/* 3. Staff order queue - live order search table rows */
function renderOrderRows(orders) {
    const tbody = document.getElementById("orderStatusTableBody");
    if (!tbody) return;
    tbody.textContent = "";
    if (!orders.length) {
        makeEmptyRow(tbody, 7, "No orders matched your search.");
        return;
    }
    orders.forEach(function (o) {
        const tr = document.createElement("tr");
        makeCell(tr, o.order_code);
        makeCell(tr, o.customer_name);
        makeCell(tr, o.outlet);
        makeCell(tr, o.order_option);
        makeCell(tr, o.order_status);
        makeCell(tr, o.staff_note);

        const td = document.createElement("td");
        const link = document.createElement("a");
        link.href = "../controllers/StaffOrderStatusIndexController.php?orderCode=" + encodeURIComponent(o.order_code);
        link.className = "btn btn-sm";
        link.textContent = "Select";
        td.appendChild(link);
        tr.appendChild(td);
        tbody.appendChild(tr);
    });
}

/* 4. Customer orders - live order history rows */
function renderMyOrderRows(orders, selectedCode) {
    const tbody = document.getElementById("customerOrdersBody");
    if (!tbody) return;
    tbody.textContent = "";
    if (!orders.length) {
        makeEmptyRow(tbody, 7, "No orders found for your account.");
        return;
    }
    orders.forEach(function (o) {
        const tr = document.createElement("tr");
        if (selectedCode && o.order_code === selectedCode) tr.className = "selected-row";
        makeCell(tr, o.order_code);
        makeCell(tr, o.outlet);
        makeCell(tr, o.order_option);
        makeCell(tr, o.payment_option);
        makeCell(tr, Number(o.total_amount).toFixed(2));
        makeCell(tr, o.order_status);

        const td = document.createElement("td");
        const link = document.createElement("a");
        link.href = "../controllers/CustomerOrdersIndexController.php?orderCode=" + encodeURIComponent(o.order_code);
        link.className = "btn btn-sm";
        link.textContent = "Inspect";
        td.appendChild(link);
        tr.appendChild(td);
        tbody.appendChild(tr);
    });
}

function runAjaxSearch(type, q, silent) {
    const endpoint = RMS_AJAX_ENDPOINTS[type];
    if (!endpoint) return;
    const url = endpoint + "?q=" + encodeURIComponent(q || "");
    if (!silent) ajaxStatus("Loading (AJAX)...");

    ajaxGet(url, function (data) {
        if (type === "foods") {
            const foods = data.foods || [];
            renderFoodRows(foods);
            ajaxStatus("AJAX live search: " + foods.length + " available item(s) - " + nowTime());
        } else if (type === "customers") {
            const customers = data.customers || [];
            renderCustomerRows(customers);
            ajaxStatus("AJAX live search: " + customers.length + " customer(s) - " + nowTime());
        } else if (type === "orders") {
            const orders = data.orders || [];
            renderOrderRows(orders);
            ajaxStatus("AJAX live queue: " + orders.length + " order(s) - " + nowTime());
        } else if (type === "myorders") {
            const orders = data.orders || [];
            const selected = document.getElementById("track_order_id");
            renderMyOrderRows(orders, selected ? selected.value.trim() : "");
            ajaxStatus("AJAX live search: " + orders.length + " order(s) - " + nowTime());
        }
    });
}

/* 5. Customer orders - refresh selected order status via AJAX */
function refreshTrackedOrder() {
    const trackInput = document.getElementById("track_order_id");
    const code = trackInput ? trackInput.value.trim() : "";
    if (!code) {
        ajaxStatus("Select an order first (click Inspect), then refresh.");
        return;
    }
    ajaxStatus("Refreshing status via AJAX...");
    const qInput = document.getElementById("q");
    const q = qInput ? qInput.value : "";

    const url = RMS_AJAX_ENDPOINTS.myorders + "?orderCode=" + encodeURIComponent(code) + "&q=" + encodeURIComponent(q);
    ajaxGet(url, function (data) {
        const o = data.selected;
        if (!o) {
            ajaxStatus("Order not found under your account.");
            return;
        }
        const fields = {
            track_outlet: o.outlet,
            track_option: o.order_option,
            track_payment: o.payment_option,
            track_total: Number(o.total_amount).toFixed(2),
            track_status: o.order_status,
            track_detail: o.fulfillment_detail
        };
        Object.keys(fields).forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = fields[id];
        });
        renderMyOrderRows(data.orders || [], code);
        ajaxStatus("Status refreshed via AJAX at " + nowTime() + ": " + o.order_status);
    });
}

/* Bootstrap AJAX listeners */
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("q");
    const type = searchInput ? searchInput.getAttribute("data-ajax") : null;

    if (searchInput && type && RMS_AJAX_ENDPOINTS[type]) {
        let timer = null;
        searchInput.addEventListener("input", function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                runAjaxSearch(type, searchInput.value);
            }, 250);
        });

        if (type === "orders") {
            setInterval(function () {
                runAjaxSearch("orders", searchInput.value, true);
            }, 10000);
        }
    }

    const refreshBtn = document.getElementById("ajaxRefreshTrack");
    if (refreshBtn) {
        refreshBtn.addEventListener("click", refreshTrackedOrder);
    }
});
