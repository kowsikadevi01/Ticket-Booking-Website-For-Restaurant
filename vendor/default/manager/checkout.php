<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Marathon Registration</title>
    <style>
        /* Include all the CSS from previous checkout page */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .header h1 {
            margin-bottom: 10px;
        }
        
        .request-code {
            background: #34495e;
            padding: 10px;
            text-align: center;
            color: #ecf0f1;
        }
        
        .request-code a {
            color: #3498db;
            text-decoration: none;
        }
        
        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 30px;
        }
        
        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            padding-bottom: 5px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .billing-details, .additional-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
        }
        
        .info-item {
            margin-bottom: 15px;
        }
        
        .info-item strong {
            display: block;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .info-item p {
            color: #7f8c8d;
        }
        
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            min-height: 80px;
        }
        
        hr {
            border: none;
            border-top: 2px solid #ecf0f1;
            margin: 25px 0;
        }
        
        .order-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
        }
        
        .order-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-item strong {
            display: block;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .price-section {
            background: white;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
        }
        
        .price-row.total {
            font-weight: bold;
            font-size: 1.2em;
            border-top: 2px solid #ecf0f1;
            padding-top: 15px;
            color: #2c3e50;
        }
        
        .payment-method {
            margin: 20px 0;
        }
        
        .payment-option {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 15px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-option:hover {
            border-color: #3498db;
        }
        
        .payment-option.selected {
            border-color: #3498db;
            background: #ebf5fb;
        }
        
        .payment-option input {
            margin-right: 10px;
        }
        
        .payment-logo {
            width: 60px;
            height: 30px;
            background: #5f259f;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            border-radius: 4px;
            margin-right: 15px;
        }
        
        .phonepe-logo {
            background: #5f259f;
        }
        
        .privacy-notice {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            font-size: 0.9em;
            color: #7f8c8d;
        }
        
        .place-order-btn {
            width: 100%;
            padding: 15px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .place-order-btn:hover {
            background: #219a52;
        }
        
        .place-order-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
        }
        
        .hidden {
            display: none;
        }
        
        .upi-id-input {
            margin-top: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 100%;
        }
        
        .error-message {
            color: #e74c3c;
            background: #fdf2f2;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            text-align: center;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Checkout</h1>
            <div class="request-code">
                Need help? <a href="index.html">Return to registration</a>
            </div>
        </div>
        
        <div class="error-message" id="errorMessage">
            No registration data found. Please complete the registration first.
        </div>
        
        <div class="content" id="checkoutContent" style="display: none;">
            <!-- Left Column - Billing Details -->
            <div class="left-column">
<div class="section billing-details">
    <h2>Billing details</h2>
    
    <!-- Display registration info (read-only) -->
    <div class="info-item">
        <strong>Name</strong>
        <p id="billingName">-</p>
    </div>
    <div class="info-item">
        <strong>Registration Date</strong>
        <p id="billingDate">-</p>
    </div>
    
    <!-- NEW: Input fields for phone and email -->
    <div class="form-group">
        <label for="phone" class="required">Phone *</label>
        <input type="tel" id="phone" name="phone" placeholder="Enter your 10-digit phone number" required pattern="[0-9]{10}" maxlength="10">
    </div>
    <div class="form-group">
        <label for="email" class="required">Email address *</label>
        <input type="email" id="email" name="email" placeholder="Enter your email address" required>
    </div>
</div>
                
                <div class="section additional-info">
                    <h2>Additional information</h2>
                    <textarea placeholder="Special notes or instructions (optional)" id="orderNotes"></textarea>
                </div>
            </div>
            
            <!-- Right Column - Order Summary -->
            <div class="right-column">
                <div class="section order-summary">
                    <h2>Your Registration</h2>
                    
                    <div class="order-item">
                        <strong>Event Category</strong>
                        <p id="orderCategory">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>Participant Name</strong>
                        <p id="orderName">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>Gender</strong>
                        <p id="orderGender">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>Age</strong>
                        <p id="orderAge">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>T-Shirt Size</strong>
                        <p id="orderTshirt">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>Address</strong>
                        <p id="orderAddress">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>District</strong>
                        <p id="orderDistrict">-</p>
                    </div>
                    
                    <div class="order-item">
                        <strong>Pin Code</strong>
                        <p id="orderPincode">-</p>
                    </div>
                    
                    <hr>
                    
                    <div class="price-section">
                        <div class="price-row">
                            <span>Registration Fee</span>
                            <span id="subtotal">₹0</span>
                        </div>
                        <div class="price-row">
                            <span>Processing Fee</span>
                            <span>₹50</span>
                        </div>
                        <div class="price-row total">
                            <span>Total Amount</span>
                            <span id="totalAmount">₹0</span>
                        </div>
                    </div>
                    
                    <div class="payment-method">
                        <h3>Payment Method</h3>
                        
                        <div class="payment-option" onclick="selectPayment('phonepe')">
                            <input type="radio" name="payment" id="phonepe" value="phonepe">
                            <div class="payment-logo phonepe-logo">PhonePe</div>
                            <label for="phonepe">PhonePe UPI</label>
                        </div>
                        
                        <div class="payment-option" onclick="selectPayment('card')">
                            <input type="radio" name="payment" id="card" value="card">
                            <div class="payment-logo">💳</div>
                            <label for="card">Credit/Debit Card</label>
                        </div>
                        
                        <div class="payment-option" onclick="selectPayment('netbanking')">
                            <input type="radio" name="payment" id="netbanking" value="netbanking">
                            <div class="payment-logo">🏦</div>
                            <label for="netbanking">Net Banking</label>
                        </div>
                        
                        <div id="upiSection" class="hidden">
                            <input type="text" class="upi-id-input" placeholder="Enter your UPI ID (e.g.: 1234567890@ybl)" id="upiId">
                        </div>
                    </div>
                    
                    <div class="privacy-notice">
                        <p><strong>Payment Terms and Conditions:</strong></p>
                        <p>All payments are processed securely through our payment partners.</p>
                        <p>Your personal data will be used to process your order and manage your marathon registration.</p>
                        <p>By completing this payment, you agree to our terms and conditions.</p>
                    </div>
                    
                    <button class="place-order-btn" id="placeOrderBtn" onclick="processPayment()" disabled>
                        Complete Payment
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedPaymentMethod = '';
        let registrationData = null;
        
        // Load registration data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadRegistrationData();
        });
        
        function loadRegistrationData() {
            const storedData = localStorage.getItem('registrationData');
            
            if (storedData) {
                registrationData = JSON.parse(storedData);
                displayRegistrationData();
                document.getElementById('checkoutContent').style.display = 'grid';
                document.getElementById('errorMessage').style.display = 'none';
            } else {
                document.getElementById('checkoutContent').style.display = 'none';
                document.getElementById('errorMessage').style.display = 'block';
            }
        }
        
        function displayRegistrationData() {
            if (!registrationData) return;
            
            // Billing details
            document.getElementById('billingName').textContent = registrationData.name;
            document.getElementById('billingEmail').textContent = 'user@example.com'; // You can add email field to registration
            document.getElementById('billingDate').textContent = registrationData.timestamp;
            
            // Order summary
            document.getElementById('orderCategory').textContent = registrationData.category;
            document.getElementById('orderName').textContent = registrationData.name;
            document.getElementById('orderGender').textContent = registrationData.gender;
            document.getElementById('orderAge').textContent = registrationData.age + ' years';
            document.getElementById('orderTshirt').textContent = registrationData.tshirt;
            document.getElementById('orderAddress').textContent = `${registrationData.address}, ${registrationData.hometown}`;
            document.getElementById('orderDistrict').textContent = registrationData.district;
            document.getElementById('orderPincode').textContent = registrationData.pincode;
            
            // Pricing
            const processingFee = 50;
            const totalAmount = registrationData.price + processingFee;
            
            document.getElementById('subtotal').textContent = `₹${registrationData.price.toLocaleString()}`;
            document.getElementById('totalAmount').textContent = `₹${totalAmount.toLocaleString()}`;
        }
        
        function selectPayment(method) {
            selectedPaymentMethod = method;
            
            // Update UI
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Show/hide UPI ID input
            const upiSection = document.getElementById('upiSection');
            if (method === 'phonepe') {
                upiSection.classList.remove('hidden');
            } else {
                upiSection.classList.add('hidden');
            }
            
            // Enable place order button
            document.getElementById('placeOrderBtn').disabled = false;
        }
        
        function processPayment() {
            if (!registrationData) {
                alert('No registration data found. Please complete registration first.');
                window.location.href = 'index.html';
                return;
            }
            
            if (!selectedPaymentMethod) {
                alert('Please select a payment method');
                return;
            }
            
            if (selectedPaymentMethod === 'phonepe') {
                const upiId = document.getElementById('upiId').value;
                if (!upiId) {
                    alert('Please enter your UPI ID');
                    return;
                }
                
                // Validate UPI ID format
                if (!isValidUPI(upiId)) {
                    alert('Please enter a valid UPI ID (e.g.: 1234567890@ybl)');
                    return;
                }
                
                processPhonePePayment(upiId);
            } else {
                alert(`Redirecting to ${selectedPaymentMethod} payment gateway...`);
                // In real implementation, redirect to actual payment gateway
            }
        }
        
        function isValidUPI(upiId) {
            const upiRegex = /^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/;
            return upiRegex.test(upiId);
        }
        
        function processPhonePePayment(upiId) {
            const btn = document.getElementById('placeOrderBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = 'Processing Payment...';
            btn.disabled = true;
            
            // Get order notes
            const orderNotes = document.getElementById('orderNotes').value;
            
            // Prepare complete order data
            const orderData = {
                ...registrationData,
                upiId: upiId,
                orderNotes: orderNotes,
                paymentMethod: selectedPaymentMethod,
                orderId: 'MAR' + Date.now(),
                processingFee: 50,
                totalAmount: registrationData.price + 50
            };
            
            // Simulate API call to PhonePe
            setTimeout(() => {
                // This would be replaced with actual PhonePe API integration
                const isSuccess = Math.random() > 0.2; // 80% success rate for demo
                
                if (isSuccess) {
                    // Save successful order
                    saveSuccessfulOrder(orderData);
                    alert('Payment Successful! Your marathon registration is confirmed.');
                    // Redirect to success page
                    window.location.href = 'success.html';
                } else {
                    alert('Payment Failed. Please try again.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            }, 3000);
        }
        
        function saveSuccessfulOrder(orderData) {
            // Save to localStorage or send to server
            const successfulOrders = JSON.parse(localStorage.getItem('successfulOrders') || '[]');
            successfulOrders.push({
                ...orderData,
                paymentStatus: 'success',
                paymentDate: new Date().toLocaleString()
            });
            localStorage.setItem('successfulOrders', JSON.stringify(successfulOrders));
            
            // Clear registration data
            localStorage.removeItem('registrationData');
        }
    </script>
</body>
</html>