document.addEventListener('DOMContentLoaded', function() {
    
    // Find our elements on the page
    const roomSelector = document.getElementById('room-selector');
    const displayPrice = document.getElementById('display-price');
    const displayTaxes = document.getElementById('display-taxes');
    const displayCapacity = document.getElementById('room-capacity');
    const bookBtn = document.getElementById('book-btn'); // ADDED: The Book Button

    // Only run this if the room selector exists on the page
    if (roomSelector) {
        
        // Wrapped your logic in a function so we can call it anytime
        function updateRoomDetails() {
            
            // 1. Get the option the user just selected
            const selectedOption = roomSelector.options[roomSelector.selectedIndex];
            if(!selectedOption || !selectedOption.value) return; 
            
            // 2. Extract the hidden data attributes and the Room ID
            const price = selectedOption.getAttribute('data-price');
            const taxes = selectedOption.getAttribute('data-taxes');
            const capacity = selectedOption.getAttribute('data-capacity');
            const roomId = selectedOption.value; // The database ID of the room

            // 3. Format the prices with commas
            const formattedPrice = parseInt(price).toLocaleString('en-IN');
            const formattedTaxes = parseInt(taxes).toLocaleString('en-IN');

            // 4. Update the text on the screen
            displayPrice.textContent = `₹ ${formattedPrice}`;
            displayTaxes.textContent = `+ ₹ ${formattedTaxes} taxes & fees`;
            displayCapacity.textContent = capacity;
            
            // 5. CRITICAL: Update the Checkout Link!
            // Changes "checkout.php?hotel_id=1" to "checkout.php?hotel_id=1&room_id=3"
            if (bookBtn && bookBtn.getAttribute('href').includes('checkout.php')) {
                let currentUrl = bookBtn.getAttribute('href');
                let baseUrl = currentUrl.split('&room_id=')[0]; // Strip off old room ID if it exists
                bookBtn.setAttribute('href', baseUrl + '&room_id=' + roomId);
            }
        }

        // Run the function when the user changes the dropdown
        roomSelector.addEventListener('change', updateRoomDetails);
        
        // Run the function IMMEDIATELY on page load to set the first price!
        updateRoomDetails();
    }
});