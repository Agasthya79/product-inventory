<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Product Inventory</title>

    {{-- Bootstrap 4 via CDN --}}
    <link rel="stylesheet"
          href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>
        body {
            background-color: #f4f6f9;
        }

        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
        }

        .card-header {
            border-radius: 8px 8px 0 0 !important;
            font-weight: 600;
            font-size: 1rem;
        }

        #productTable thead th {
            background-color: #343a40;
            color: #fff;
            border-color: #454d55;
        }

        #productTable tfoot td {
            background-color: #e9ecef;
            font-weight: 700;
        }

        .btn-edit {
            font-size: .8rem;
        }

        /* toast-style alert tucked at the top */
        #alertBox {
            display: none;
            position: fixed;
            top: 15px;
            right: 15px;
            z-index: 9999;
            min-width: 280px;
        }
    </style>
</head>
<body>

<div id="alertBox" class="alert alert-dismissible fade show" role="alert">
    <span id="alertMsg"></span>
    <button type="button" class="close" onclick="hideAlert()">
        <span>&times;</span>
    </button>
</div>

<div class="container py-4">

    {{-- ── Page heading ── --}}
    <h3 class="mb-4 text-dark font-weight-bold">Product Inventory Manager</h3>

    {{-- ── Add / Edit form card ── --}}
    <div class="card mb-4">
        <div class="card-header bg-primary text-white" id="formCardTitle">
            Add New Product
        </div>
        <div class="card-body">
            <input type="hidden" id="editingId" value="">

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="productName">Product Name</label>
                    <input type="text" id="productName" class="form-control"
                           placeholder="e.g. Wireless Mouse">
                    <div class="invalid-feedback" id="errName"></div>
                </div>
                <div class="form-group col-md-3">
                    <label for="quantityInStock">Quantity in Stock</label>
                    <input type="number" id="quantityInStock" class="form-control"
                           placeholder="0" min="0">
                    <div class="invalid-feedback" id="errQty"></div>
                </div>
                <div class="form-group col-md-3">
                    <label for="pricePerItem">Price per Item ($)</label>
                    <input type="number" id="pricePerItem" class="form-control"
                           placeholder="0.00" step="0.01" min="0">
                    <div class="invalid-feedback" id="errPrice"></div>
                </div>
                <div class="form-group col-md-2 d-flex align-items-end">
                    <button id="submitBtn" class="btn btn-success btn-block"
                            onclick="submitForm()">
                        Save Product
                    </button>
                </div>
            </div>

            {{-- Cancel button – only visible while editing --}}
            <button id="cancelEditBtn" class="btn btn-sm btn-secondary" style="display:none;"
                    onclick="cancelEdit()">
                ✕ Cancel Edit
            </button>
        </div>
    </div>

    {{-- ── Data table card ── --}}
    <div class="card">
        <div class="card-header bg-secondary text-white d-flex justify-content-between">
            <span>Submitted Products</span>
            <small id="lastUpdated" class="text-light"></small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="productTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Quantity in Stock</th>
                            <th>Price per Item</th>
                            <th>Date / Time Submitted</th>
                            <th>Total Value</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr id="emptyRow">
                            <td colspan="7" class="text-center text-muted py-4">
                                No products yet — add one above.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="tableFoot" style="display:none;">
                        <tr>
                            <td colspan="5" class="text-right">Grand Total:</td>
                            <td id="grandTotal" colspan="2">$0.00</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>

<script>
// ── CSRF header for all AJAX requests ──
$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});

// ── Helpers ──
function showAlert(msg, type = 'success') {
    $('#alertBox').removeClass('alert-success alert-danger')
                  .addClass('alert-' + type)
                  .show();
    $('#alertMsg').text(msg);
    setTimeout(hideAlert, 3500);
}

function hideAlert() {
    $('#alertBox').fadeOut();
}

function clearErrors() {
    ['productName','quantityInStock','pricePerItem'].forEach(id => {
        $('#' + id).removeClass('is-invalid');
    });
}

function formatCurrency(val) {
    return '$' + parseFloat(val).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function formatDatetime(dt) {
    // dt is already "YYYY-MM-DD HH:MM:SS" from Carbon
    const d = new Date(dt.replace(' ', 'T'));
    return d.toLocaleString('en-US', {
        year: 'numeric', month: 'short', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
}

// ── Load / render table ──
function loadProducts() {
    $.getJSON('/products/data', function(res) {
        renderTable(res.products);
        $('#lastUpdated').text('Updated: ' + new Date().toLocaleTimeString());
    });
}

function renderTable(products) {
    const tbody = $('#tableBody');
    tbody.empty();

    if (!products || products.length === 0) {
        tbody.html('<tr id="emptyRow"><td colspan="7" class="text-center text-muted py-4">No products yet — add one above.</td></tr>');
        $('#tableFoot').hide();
        return;
    }

    let grandTotal = 0;

    products.forEach(function(p, i) {
        grandTotal += parseFloat(p.total_value);

        const row = `
            <tr data-id="${p.id}">
                <td>${i + 1}</td>
                <td>${escHtml(p.product_name)}</td>
                <td>${p.quantity}</td>
                <td>${formatCurrency(p.price)}</td>
                <td>${formatDatetime(p.datetime)}</td>
                <td>${formatCurrency(p.total_value)}</td>
                <td>
                    <button class="btn btn-warning btn-sm btn-edit"
                            onclick="startEdit('${p.id}')">
                        Edit
                    </button>
                </td>
            </tr>`;
        tbody.append(row);
    });

    $('#grandTotal').text(formatCurrency(grandTotal));
    $('#tableFoot').show();
}

function escHtml(str) {
    return $('<div>').text(str).html();
}

// ── Submit (add or update) ──
function submitForm() {
    clearErrors();

    const name  = $.trim($('#productName').val());
    const qty   = $.trim($('#quantityInStock').val());
    const price = $.trim($('#pricePerItem').val());
    const editId = $('#editingId').val();

    // basic client-side validation
    let hasError = false;
    if (!name) {
        $('#productName').addClass('is-invalid');
        $('#errName').text('Product name is required.');
        hasError = true;
    }
    if (qty === '' || isNaN(qty) || parseInt(qty) < 0) {
        $('#quantityInStock').addClass('is-invalid');
        $('#errQty').text('Enter a valid quantity (0 or more).');
        hasError = true;
    }
    if (price === '' || isNaN(price) || parseFloat(price) < 0) {
        $('#pricePerItem').addClass('is-invalid');
        $('#errPrice').text('Enter a valid price (0 or more).');
        hasError = true;
    }
    if (hasError) return;

    const payload = { product_name: name, quantity: qty, price: price };

    if (editId) {
        // update existing
        $.ajax({
            url: '/products/' + editId,
            method: 'PUT',
            data: payload,
            success: function(res) {
                showAlert(res.message, 'success');
                cancelEdit();
                loadProducts();
            },
            error: function(xhr) {
                handleValidationErrors(xhr);
            }
        });
    } else {
        // create new
        $.post('/products', payload, function(res) {
            showAlert(res.message, 'success');
            clearForm();
            loadProducts();
        }).fail(function(xhr) {
            handleValidationErrors(xhr);
        });
    }
}

function handleValidationErrors(xhr) {
    if (xhr.status === 422) {
        const errors = xhr.responseJSON.errors || {};
        if (errors.product_name)  { $('#productName').addClass('is-invalid');     $('#errName').text(errors.product_name[0]); }
        if (errors.quantity)       { $('#quantityInStock').addClass('is-invalid'); $('#errQty').text(errors.quantity[0]); }
        if (errors.price)          { $('#pricePerItem').addClass('is-invalid');    $('#errPrice').text(errors.price[0]); }
    } else {
        showAlert('Something went wrong. Please try again.', 'danger');
    }
}

// ── Edit ──
function startEdit(id) {
    $.getJSON('/products/' + id + '/edit', function(res) {
        const p = res.product;
        $('#editingId').val(p.id);
        $('#productName').val(p.product_name);
        $('#quantityInStock').val(p.quantity);
        $('#pricePerItem').val(p.price);

        $('#formCardTitle').text('Edit Product');
        $('#submitBtn').text('Update Product').removeClass('btn-success').addClass('btn-primary');
        $('#cancelEditBtn').show();

        // scroll to form
        $('html, body').animate({ scrollTop: 0 }, 300);
    });
}

function cancelEdit() {
    $('#editingId').val('');
    clearForm();
    $('#formCardTitle').text('Add New Product');
    $('#submitBtn').text('Save Product').removeClass('btn-primary').addClass('btn-success');
    $('#cancelEditBtn').hide();
    clearErrors();
}

function clearForm() {
    $('#productName').val('');
    $('#quantityInStock').val('');
    $('#pricePerItem').val('');
}

// ── Initial load ──
$(document).ready(function() {
    loadProducts();
});
</script>

</body>
</html>
