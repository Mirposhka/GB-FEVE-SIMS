import React, { Component } from "react";
import axios from "axios";
import Swal from "sweetalert2";

function getErrorMessage(err, fallback) {
    if (err && err.response && err.response.data) {
        if (err.response.data.message) {
            return err.response.data.message;
        }
        if (err.response.data.errors) {
            const firstKey = Object.keys(err.response.data.errors)[0];
            if (firstKey && err.response.data.errors[firstKey].length) {
                return err.response.data.errors[firstKey][0];
            }
        }
    }
    return fallback;
}

class Cart extends Component {
    constructor(props) {
        super(props);
        this.state = {
            cart: [],
            stocks: [],
            customers: [],
            search: "",
            customer_id: "",
            loadingCart: true,
            loadingStocks: true,
            submitting: false,
            error: null,
        };

        this.searchTimer = null;

        this.loadCart = this.loadCart.bind(this);
        this.loadStocks = this.loadStocks.bind(this);
        this.loadCustomers = this.loadCustomers.bind(this);
        this.handleChangeQty = this.handleChangeQty.bind(this);
        this.handleClickDelete = this.handleClickDelete.bind(this);
        this.handleEmptyCart = this.handleEmptyCart.bind(this);
        this.handleChangeSearch = this.handleChangeSearch.bind(this);
        this.handleSearchKeyDown = this.handleSearchKeyDown.bind(this);
        this.setCustomerId = this.setCustomerId.bind(this);
        this.handleAddStock = this.handleAddStock.bind(this);
        this.handleClickSubmit = this.handleClickSubmit.bind(this);
    }

    componentDidMount() {
        this.loadCart();
        this.loadStocks();
        this.loadCustomers();
    }

    componentWillUnmount() {
        if (this.searchTimer) {
            clearTimeout(this.searchTimer);
        }
    }

    loadCustomers() {
        axios
            .get("/admin/customers")
            .then((res) => {
                this.setState({ customers: Array.isArray(res.data) ? res.data : [] });
            })
            .catch(() => {
                this.setState({ error: "Failed to load customers." });
            });
    }

    loadStocks(search = "") {
        this.setState({ loadingStocks: true });
        axios
            .get("/admin/stocks", { params: search ? { search } : {} })
            .then((res) => {
                const stocks = (res.data && res.data.data) || [];
                this.setState({ stocks, loadingStocks: false, error: null });
            })
            .catch((err) => {
                this.setState({
                    loadingStocks: false,
                    error: getErrorMessage(err, "Failed to load inventory."),
                });
            });
    }

    loadCart() {
        this.setState({ loadingCart: true });
        axios
            .get("/admin/cart")
            .then((res) => {
                const items = Array.isArray(res.data) ? res.data : [];
                this.setState({ cart: items, loadingCart: false });
            })
            .catch((err) => {
                this.setState({
                    loadingCart: false,
                    error: getErrorMessage(err, "Failed to load cart."),
                });
            });
    }

    handleAddStock(stock) {
        if (!stock || stock.quantity < 1) {
            return;
        }

        axios
            .post("/admin/cart", { stock_id: stock.id })
            .then(() => {
                this.loadCart();
            })
            .catch((err) => {
                Swal.fire("Cannot Add Item", getErrorMessage(err, "Unable to add item to cart."), "error");
            });
    }

    handleChangeQty(stockId, rawValue) {
        const qty = parseInt(rawValue, 10);
        if (Number.isNaN(qty) || qty < 1) {
            return;
        }

        const prevCart = this.state.cart;
        const nextCart = prevCart.map((item) =>
            item.id === stockId
                ? { ...item, pivot: { ...item.pivot, quantity: qty } }
                : item
        );
        this.setState({ cart: nextCart });

        axios
            .post("/admin/cart/change-qty", { stock_id: stockId, quantity: qty })
            .catch((err) => {
                this.setState({ cart: prevCart });
                Swal.fire("Invalid Quantity", getErrorMessage(err, "Unable to update quantity."), "error");
            });
    }

    handleClickDelete(stockId) {
        axios
            .delete("/admin/cart/delete", { data: { stock_id: stockId } })
            .then(() => {
                this.setState((prev) => ({
                    cart: prev.cart.filter((item) => item.id !== stockId),
                }));
            })
            .catch((err) => {
                Swal.fire("Error", getErrorMessage(err, "Unable to remove item."), "error");
            });
    }

    handleEmptyCart() {
        if (!this.state.cart.length) {
            return;
        }

        axios
            .delete("/admin/cart/empty")
            .then(() => {
                this.setState({ cart: [] });
            })
            .catch((err) => {
                Swal.fire("Error", getErrorMessage(err, "Unable to clear cart."), "error");
            });
    }

    handleChangeSearch(event) {
        const search = event.target.value;
        this.setState({ search });

        if (this.searchTimer) {
            clearTimeout(this.searchTimer);
        }
        this.searchTimer = setTimeout(() => {
            this.loadStocks(search);
        }, 250);
    }

    handleSearchKeyDown(event) {
        if (event.key === "Enter") {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
            }
            this.loadStocks(this.state.search);
        }
    }

    setCustomerId(event) {
        this.setState({ customer_id: event.target.value });
    }

    getTotal(cart) {
        return cart.reduce(
            (sum, item) => sum + Number(item.selling_price || 0) * Number(item.pivot.quantity || 0),
            0
        );
    }

    handleClickSubmit() {
        if (this.state.submitting || !this.state.cart.length) {
            return;
        }

        const total = this.getTotal(this.state.cart);
        const currency = (window.APP && window.APP.currency_symbol) || "₱";

        Swal.fire({
            title: "Complete Sale",
            html: `<p class="mb-2 text-muted">Order total: <strong>${currency} ${total.toFixed(2)}</strong></p>`,
            input: "number",
            inputLabel: "Amount Received",
            inputValue: total.toFixed(2),
            inputAttributes: {
                min: "0",
                step: "0.01",
            },
            showCancelButton: true,
            confirmButtonText: "Confirm Payment",
            cancelButtonText: "Cancel",
            customClass: {
                confirmButton: "btn btn-primary ml-2",
                cancelButton: "btn btn-outline-secondary",
            },
            buttonsStyling: false,
            reverseButtons: true,
            preConfirm: (amount) => {
                const parsed = parseFloat(amount);
                if (Number.isNaN(parsed) || parsed < 0) {
                    Swal.showValidationMessage("Enter a valid non-negative payment amount.");
                    return false;
                }

                this.setState({ submitting: true });

                return axios
                    .post("/admin/orders", {
                        customer_id: this.state.customer_id || null,
                        amount: parsed,
                    })
                    .then((res) => ({ orderId: res.data.order_id, paid: parsed }))
                    .catch((err) => {
                        this.setState({ submitting: false });
                        Swal.showValidationMessage(getErrorMessage(err, "Checkout failed."));
                        return false;
                    });
            },
        }).then((result) => {
            this.setState({ submitting: false });
            if (result.value) {
                const change = result.value.paid - total;
                const summary =
                    change > 0
                        ? `Change due: ${currency} ${change.toFixed(2)}`
                        : change < 0
                        ? `Remaining balance: ${currency} ${Math.abs(change).toFixed(2)}`
                        : "Paid in full.";

                this.setState({ cart: [], customer_id: "" });
                this.loadStocks(this.state.search);

                Swal.fire({
                    title: `Order #${result.value.orderId} Recorded`,
                    text: summary,
                    icon: "success",
                    confirmButtonText: "Done",
                    customClass: { confirmButton: "btn btn-primary" },
                    buttonsStyling: false,
                });
            }
        });
    }

    render() {
        const {
            cart,
            stocks,
            customers,
            search,
            customer_id,
            loadingCart,
            loadingStocks,
            submitting,
            error,
        } = this.state;

        const currency = (window.APP && window.APP.currency_symbol) || "₱";
        const warningQty = Number((window.APP && window.APP.warning_quantity) || 0);
        const total = this.getTotal(cart);

        return (
            <div>
                {error && (
                    <div className="alert alert-danger d-flex justify-content-between align-items-center" role="alert">
                        <span>{error}</span>
                        <button
                            type="button"
                            className="btn btn-sm btn-outline-light"
                            onClick={() => {
                                this.loadCart();
                                this.loadStocks(search);
                            }}
                        >
                            Retry
                        </button>
                    </div>
                )}

                <div className="row">
                    <div className="col-lg-5 col-xl-4 mb-3">
                        <div className="card pos-cart-card mb-0">
                            <div className="card-header bg-white py-2">
                                <label htmlFor="pos-customer" className="sr-only">Customer</label>
                                <select
                                    id="pos-customer"
                                    className="form-control form-control-sm"
                                    value={customer_id}
                                    onChange={this.setCustomerId}
                                >
                                    <option value="">Walk-in Customer</option>
                                    {customers.map((cus) => (
                                        <option key={cus.id} value={cus.id}>
                                            {cus.first_name} {cus.last_name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="pos-cart-scroll">
                                {loadingCart ? (
                                    <div className="pos-empty">Loading cart...</div>
                                ) : !cart.length ? (
                                    <div className="pos-empty">
                                        <i className="fas fa-shopping-basket fa-2x mb-2 d-block text-muted"></i>
                                        Select items from inventory to start a sale.
                                    </div>
                                ) : (
                                    <table className="table table-sm table-clean">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th style={{ width: "120px" }}>Qty</th>
                                                <th className="text-right">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {cart.map((item) => {
                                                const name = item.product ? item.product.name : `Stock #${item.id}`;
                                                const lineTotal = Number(item.selling_price) * Number(item.pivot.quantity);

                                                return (
                                                    <tr key={item.id}>
                                                        <td>
                                                            <div className="font-weight-medium">{name}</div>
                                                            <small className="text-muted num">
                                                                {currency} {Number(item.selling_price).toFixed(2)} ea
                                                            </small>
                                                        </td>
                                                        <td>
                                                            <div className="d-flex align-items-center">
                                                                <input
                                                                    type="number"
                                                                    min="1"
                                                                    max={item.quantity}
                                                                    aria-label={`Quantity for ${name}`}
                                                                    className="form-control form-control-sm pos-qty-input mr-1"
                                                                    value={item.pivot.quantity}
                                                                    onChange={(e) =>
                                                                        this.handleChangeQty(item.id, e.target.value)
                                                                    }
                                                                />
                                                                <button
                                                                    type="button"
                                                                    className="btn btn-outline-danger btn-sm"
                                                                    aria-label={`Remove ${name}`}
                                                                    title="Remove item"
                                                                    onClick={() => this.handleClickDelete(item.id)}
                                                                >
                                                                    <i className="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                        <td className="text-right num font-weight-semibold">
                                                            {currency} {lineTotal.toFixed(2)}
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                )}
                            </div>

                            <div className="card-footer bg-white border-top">
                                <div className="d-flex justify-content-between align-items-baseline mb-3">
                                    <span className="text-muted font-weight-medium">Total</span>
                                    <span className="h5 mb-0 font-weight-bold num">
                                        {currency} {total.toFixed(2)}
                                    </span>
                                </div>
                                <div className="row no-gutters">
                                    <div className="col-5 pr-1">
                                        <button
                                            type="button"
                                            className="btn btn-outline-secondary btn-block"
                                            onClick={this.handleEmptyCart}
                                            disabled={!cart.length || submitting}
                                        >
                                            Clear
                                        </button>
                                    </div>
                                    <div className="col-7 pl-1">
                                        <button
                                            type="button"
                                            className="btn btn-primary btn-block"
                                            disabled={!cart.length || submitting}
                                            onClick={this.handleClickSubmit}
                                        >
                                            {submitting ? "Processing..." : "Checkout"}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="col-lg-7 col-xl-8">
                        <div className="mb-3">
                            <label htmlFor="pos-search" className="sr-only">Search inventory</label>
                            <div className="input-group">
                                <div className="input-group-prepend">
                                    <span className="input-group-text bg-white">
                                        <i className="fas fa-search text-muted"></i>
                                    </span>
                                </div>
                                <input
                                    id="pos-search"
                                    type="text"
                                    className="form-control"
                                    placeholder="Search by product name or barcode..."
                                    value={search}
                                    onChange={this.handleChangeSearch}
                                    onKeyDown={this.handleSearchKeyDown}
                                />
                            </div>
                        </div>

                        {loadingStocks ? (
                            <div className="card">
                                <div className="pos-empty">Loading inventory...</div>
                            </div>
                        ) : !stocks.length ? (
                            <div className="card">
                                <div className="pos-empty">
                                    {search
                                        ? `No active stock matching "${search}".`
                                        : "No active stock available. Add stock in Inventory first."}
                                </div>
                            </div>
                        ) : (
                            <div className="pos-stock-grid">
                                {stocks.map((stock) => {
                                    const product = stock.product || {};
                                    const name = product.name || `Product #${stock.product_id}`;
                                    const isOut = stock.quantity <= 0;
                                    const isLow = !isOut && warningQty > 0 && stock.quantity <= warningQty;

                                    return (
                                        <button
                                            type="button"
                                            key={stock.id}
                                            className="pos-stock-tile"
                                            disabled={isOut}
                                            onClick={() => this.handleAddStock(stock)}
                                        >
                                            {product.image_url ? (
                                                <img
                                                    src={product.image_url}
                                                    alt={name}
                                                    className="pos-stock-img"
                                                />
                                            ) : (
                                                <div className="pos-stock-placeholder" aria-hidden="true">
                                                    <i className="fas fa-box"></i>
                                                </div>
                                            )}
                                            <div className="font-weight-semibold text-truncate w-100" title={name}>
                                                {name}
                                            </div>
                                            <div className="d-flex justify-content-between align-items-center w-100 mt-1">
                                                <span className="text-primary font-weight-bold num small">
                                                    {currency} {Number(stock.selling_price).toFixed(2)}
                                                </span>
                                                <span
                                                    className={`badge num ${
                                                        isOut
                                                            ? "badge-danger"
                                                            : isLow
                                                            ? "badge-warning"
                                                            : "badge-light"
                                                    }`}
                                                >
                                                    {isOut ? "Out" : `${stock.quantity} left`}
                                                </span>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        );
    }
}

export default Cart;
