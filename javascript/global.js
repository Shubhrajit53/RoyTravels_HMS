document.addEventListener("DOMContentLoaded", function() {
    // 1. Get the exact current URL, ignoring extra parameters
    const currentUrl = window.location.href.split('?')[0].split('#')[0];
    
    // 2. Select all links inside the navbar
    const navLinks = document.querySelectorAll(".nav-links a");

    navLinks.forEach(link => {
        // 3. Get the exact destination URL of the link
        const linkUrl = link.href.split('?')[0].split('#')[0];
        
        // 4. Remove the active class from all links first
        link.classList.remove("active-link");
        
        // 5. Compare the URLs. If they match, apply the highlight!
        if (currentUrl === linkUrl || (currentUrl.endsWith('/') && linkUrl.endsWith('index.html'))) {
            link.classList.add("active-link");
        }
    });
});
document.addEventListener('DOMContentLoaded', function() {
    
    // --- HAMBURGER MENU LOGIC ---
    const mobileMenuBtn = document.getElementById('mobile-menu');
    const navLinks = document.getElementById('nav-links');

    if (mobileMenuBtn && navLinks) {
        mobileMenuBtn.addEventListener('click', function() {
            // Toggles the dropdown menu open and closed
            navLinks.classList.toggle('active');
            
            // Cool Bonus: Changes the 3 lines (bars) into an 'X' when open!
            const icon = mobileMenuBtn.querySelector('i');
            if (navLinks.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-xmark');
            } else {
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        });
    }
});
document.getElementById('check-in').addEventListener('change', function() {
        if(this.value) {
            let minCheckOut = new Date(this.value);
            minCheckOut.setDate(minCheckOut.getDate() + 1);
            document.getElementById('check-out').min = minCheckOut.toISOString().split('T')[0];
        }
    });

// --- CHATBOT LOGIC ---
function toggleChat() {
    const chatWidget = document.getElementById('chat-widget');
    const chatIcon = document.getElementById('chat-icon');
    
    chatWidget.classList.toggle('open');
    
    if(chatWidget.classList.contains('open')) {
        chatIcon.classList.remove('fa-chevron-down');
        chatIcon.classList.add('fa-chevron-up');
    } else {
        chatIcon.classList.remove('fa-chevron-up');
        chatIcon.classList.add('fa-chevron-down');
    }
}

function handleEnter(event) {
    if (event.key === "Enter") sendMessage();
}

function sendMessage() {
    const inputField = document.getElementById('chat-input');
    const message = inputField.value.trim();
    const chatBody = document.getElementById('chat-body');

    if (message === "") return;

    // 1. Show User Message
    const userBubble = document.createElement('div');
    userBubble.className = 'user-msg';
    userBubble.innerText = message;
    chatBody.appendChild(userBubble);
    
    inputField.value = "";
    chatBody.scrollTop = chatBody.scrollHeight; // Auto-scroll

    // 2. Figure out the correct path to the API
    let apiPath = window.location.pathname.includes('html/') ? 'chatbot_api.php' : 'html/chatbot_api.php';

    // 3. Send message to Database
    fetch(apiPath, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: message })
    })
    .then(response => response.json())
    .then(data => {
        // 4. Show Bot Reply
        setTimeout(() => {
            const botBubble = document.createElement('div');
            botBubble.className = 'bot-msg';
            // We use innerHTML here so the bold markdown (**) formats correctly if we want to add a parser later, 
            // but for now we'll just insert the text.
            botBubble.innerText = data.reply.replace(/\*\*/g, ''); 
            chatBody.appendChild(botBubble);
            chatBody.scrollTop = chatBody.scrollHeight;
        }, 600); // 0.6 second delay feels natural
    })
    .catch(error => console.error('Error:', error));
}    