// Customer Model
// Handles customer data operations

class CustomerModel {
    constructor() {
        this.customer = null;
    }

    // Get customer data from localStorage
    getCustomerData() {
        const userData = localStorage.getItem('user');
        if (userData) {
            this.customer = JSON.parse(userData);
            return this.customer;
        }
        return null;
    }

    // Save customer data to localStorage
    saveCustomerData(data) {
        localStorage.setItem('user', JSON.stringify(data));
        this.customer = data;
    }

    // Clear customer data
    clearCustomerData() {
        localStorage.removeItem('user');
        localStorage.removeItem('token');
        localStorage.removeItem('role');
        this.customer = null;
    }

    // Check if customer is logged in
    isLoggedIn() {
        return localStorage.getItem('user') !== null;
    }
}

// Export for use in controller
const customerModel = new CustomerModel();
