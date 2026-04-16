document.addEventListener('DOMContentLoaded', () => {
    
    // --- 1. DYNAMIC PRICING LOGIC ---
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    const checkoutForm = document.getElementById('checkout-form');
    
    // Only run if the form actually exists
    if(checkoutForm && checkInInput && checkOutInput) {
        
        // CRITICAL FIX: Read the base prices from the HTML data attributes
        const basePrice = parseInt(checkoutForm.getAttribute('data-base-price'));
        const baseTaxes = parseInt(checkoutForm.getAttribute('data-base-taxes'));
        
        // UI Elements to update
        const displayRoomPrice = document.getElementById('summary-room-price');
        const displayTaxes = document.getElementById('summary-taxes');
        const displayTotal = document.getElementById('summary-total');
        const displayTitle = document.getElementById('summary-title');
        const submitBtn = document.getElementById('submit-btn');
        const hiddenTotal = document.getElementById('hidden_total');

        function calculatePrice() {
            // Only calculate if both dates are selected
            if(!checkInInput.value || !checkOutInput.value) return;

            const checkInDate = new Date(checkInInput.value);
            const checkOutDate = new Date(checkOutInput.value);
            
            // Calculate difference in days
            const timeDiff = checkOutDate.getTime() - checkInDate.getTime();
            let nights = Math.ceil(timeDiff / (1000 * 3600 * 24));

            // Guardrail: Ensure they select at least 1 night
            if(nights <= 0) {
                alert("Check-out date must be after your Check-in date.");
                checkOutInput.value = ""; // Clear invalid date
                return; 
            }

            // The Math
            const totalRoomPrice = basePrice * nights;
            const totalTaxes = baseTaxes * nights;
            const grandTotal = totalRoomPrice + totalTaxes;

            // Format numbers properly
            const formatCurrency = (num) => new Intl.NumberFormat('en-IN').format(num);

            // Update the UI
            displayTitle.textContent = `Price Breakdown (${nights} Night${nights > 1 ? 's' : ''})`;
            displayRoomPrice.textContent = `₹${formatCurrency(totalRoomPrice)}`;
            displayTaxes.textContent = `₹${formatCurrency(totalTaxes)}`;
            displayTotal.textContent = `₹${formatCurrency(grandTotal)}`;
            
            // Update the hidden input AND the button text
            submitBtn.innerHTML = `Confirm & Pay ₹${formatCurrency(grandTotal)}`;
            hiddenTotal.value = grandTotal;
        }

        // Listen for Check-in changes
        checkInInput.addEventListener('change', function() {
            if(this.value) {
                let minCheckOut = new Date(this.value);
                minCheckOut.setDate(minCheckOut.getDate() + 1);
                checkOutInput.min = minCheckOut.toISOString().split('T')[0];
            }
            calculatePrice();
        });
        
        // Listen for Check-out changes
        checkOutInput.addEventListener('change', calculatePrice);
    }

    // --- 2. CREDIT CARD FORMATTER (If you add a credit card input later) ---
    const cardNumberInput = document.getElementById('card-number');
    if(cardNumberInput) {
        cardNumberInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            value = value.replace(/(.{4})/g, '$1 ').trim();
            e.target.value = value;
        });
    }

    // --- 3. PAYMENT METHOD TOGGLE (If you add payment radio buttons later) ---
    const radioBtns = document.querySelectorAll('.radio-btn');
    if(radioBtns.length > 0) {
        radioBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                radioBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });
    }
});

// --- 4. SUCCESS MODAL LOGIC ---
// Note: We don't trigger this here anymore because the form needs to submit to PHP first!
// The process_booking.php file will handle showing the success message.