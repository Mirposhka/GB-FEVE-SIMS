import React, { Component } from "react";
import ReactDOM from "react-dom";
import axios from "axios";
import Swal from "sweetalert2";
import { sum } from "lodash";

class Cart extends Component {
    constructor(props) {
        super(props);
        this.state = {
            cart: [],
            stocks: [],
            customers: [],
            search: "",
            customer_id: ""
        };

        this.loadCart = this.loadCart.bind(this);
        this.handleChangeQty = this.handleChangeQty.bind(this);
        this.handleEmptyCart = this.handleEmptyCart.bind(this);
        this.loadStocks = this.loadStocks.bind(this);
        this.handleChangeSearch = this.handleChangeSearch.bind(this);
        this.handleSearch = this.handleSearch.bind(this);
        this.setCustomerId = this.setCustomerId.bind(this);
        this.handleClickSubmit = this.handleClickSubmit.bind(this);
        this.addStocksToCart = this.addStocksToCart.bind(this);
        this.changeQty = this.changeQty.bind(this);
        this.handleProductClick = this.handleProductClick.bind(this); // Bind the handleProductClick method
    }

    componentDidMount() {
        this.loadCart();
        this.loadStocks();
        this.loadCustomers();
    }

    loadCustomers() {
        axios.get(`/admin/customers`).then(res => {
            const customers = res.data;
            this.setState({ customers });
        });
    }

    loadStocks(search = "") {
        const query = search ? `?search=${search}` : "";
        axios.get(`/admin/stocks${query}`).then(res => {
            const stocks = res.data.data;
            this.setState({ stocks });
        });
    }

    loadCart() {
        axios.get("/admin/cart").then(res => {
            const cart = res.data.map(item => ({
                ...item,
                price: item.stock.selling_price, // Use stock's selling_price
                quantity: item.pivot.quantity,
                name: item.stock.name
            }));
            this.setState({ cart });
        });
    }

    changeQty(stock_id, qty) {
        console.log("Stock ID:", stock_id); // Log stock_id
        console.log("Quantity:", qty); // Log quantity

        const cart = this.state.cart.map(item => {
            if (item.stock_id === stock_id) {
                item.pivot.quantity = qty;
            }
            return item;
        });
        this.setState({ cart });

        axios
            .post("/admin/cart/change-qty", { stock_id, quantity: qty })
            .then(() => {
                this.loadCart();
                this.loadStocks(); // Reload stocks to update the quantity
            })
            .catch(err => {
                Swal.fire("Error!", err.response.data.message, "error");
            });
    }

    handleProductClick(stock_id) {
        console.log("Clicked Stock ID:", stock_id); // Log stock_id when product is clicked
        const stock = this.state.stocks.find(s => s.stock_id === stock_id);
        if (stock && stock.quantity > 0) {
            const qty = stock.quantity - 1; // Deduct 1 from the stock quantity
            this.changeQty(stock_id, qty);
        } else {
            Swal.fire("Error!", "Stock is not available", "error");
        }
    }

    getTotal(cart) {
        const total = cart.map(c => c.pivot.quantity * c.price);
        return sum(total).toFixed(2);
    }

    handleClickDelete(stock_id) {
        axios
            .post("/admin/cart/delete", { stock_id, _method: "DELETE" })
            .then(() => {
                const cart = this.state.cart.filter(c => c.stock_id !== stock_id);
                this.setState({ cart });
            });
    }

    handleEmptyCart() {
        axios.post("/admin/cart/empty", { _method: "DELETE" }).then(() => {
            this.setState({ cart: [] });
        });
    }

    render() {
        const { cart, stocks, customers } = this.state;
        console.log("Rendering Cart Component"); // Log rendering
        console.log("Cart State:", cart); // Log cart state
        console.log("Stocks State:", stocks); // Log stocks state

        return (
            <div className="row">
                <div className="col-md-6 col-lg-4">
                    <div className="row mb-2">
                        <div className="col">
                            <select
                                className="form-control"
                                onChange={this.setCustomerId}
                            >
                                <option value="">Walked-in Customer</option>
                                {customers.map(cus => (
                                    <option
                                        key={cus.id}
                                        value={cus.id}
                                    >{`${cus.first_name} ${cus.last_name}`}</option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div className="user-cart">
                        <div className="card">
                            <table className="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Quantity</th>
                                        <th className="text-right">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {cart.map(c => (
                                        <tr key={c.stock_id}>
                                            <td>{c.name}</td>
                                            <td>
                                                <input
                                                    type="number"
                                                    className="form-control form-control-sm qty"
                                                    value={c.pivot.quantity}
                                                    onChange={event =>
                                                        this.handleChangeQty(
                                                            c.stock_id,
                                                            event.target.value
                                                        )
                                                    }
                                                />
                                                <button
                                                    className="btn btn-danger btn-sm"
                                                    onClick={() =>
                                                        this.handleClickDelete(c.stock_id)
                                                    }
                                                >
                                                    <i className="fas fa-trash"></i>
                                                </button>
                                            </td>
                                            <td className="text-right">
                                                {window.APP.currency_symbol} {(
                                                    c.price * c.pivot.quantity
                                                ).toFixed(2)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div className="row">
                        <div className="col">Total:</div>
                        <div className="col text-right">
                            {window.APP.currency_symbol} {this.getTotal(cart)}
                        </div>
                    </div>
                    <div className="row">
                        <div className="col">
                            <button
                                type="button"
                                className="btn btn-danger btn-block"
                                onClick={this.handleEmptyCart}
                                disabled={!cart.length}
                            >
                                Cancel
                            </button>
                        </div>
                        <div className="col">
                            <button
                                type="button"
                                className="btn btn-primary btn-block"
                                disabled={!cart.length}
                                onClick={this.handleClickSubmit}
                            >
                                Submit
                            </button>
                        </div>
                    </div>
                </div>
                <div className="col-md-6 col-lg-8">
                    <div className="mb-2">
                        <input
                            type="text"
                            className="form-control"
                            placeholder="Search Stock..."
                            onChange={this.handleChangeSearch}
                            onKeyDown={this.handleSearch}
                        />
                    </div>
                    <div className="order-stock">
                        {stocks.map(stock => (
                            <div
                                onClick={() => this.handleProductClick(stock.stock_id)}
                                key={stock.stock_id}
                                className="item"
                            >
                                <img src="" className="rounded mx-auto d-block" alt="" />
                                <h5
                                    style={
                                        window.APP.warning_quantity > stock.quantity
                                            ? { color: "red" }
                                            : {}
                                    }
                                >
                                    {stock.product_id} ({stock.quantity})
                                </h5>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        );
    }
}

export default Cart;

if (document.getElementById("cart")) {
    ReactDOM.render(<Cart />, document.getElementById("cart"));
}