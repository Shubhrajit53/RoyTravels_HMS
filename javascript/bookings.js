function switchTab(tabId) {
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    const contents = document.querySelectorAll('.tab-content');
    contents.forEach(content => content.classList.remove('active-content'));
    event.currentTarget.classList.add('active');
    document.getElementById(tabId + '-section').classList.add('active-content');
}
function switchTab(tabName) {
            // Hide all content
            document.getElementById('upcoming-section').style.display = 'none';
            document.getElementById('past-section').style.display = 'none';
            
            // Remove active class from buttons
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => {
                btn.style.background = 'white';
                btn.style.color = '#4A5568';
                btn.style.border = '1px solid #cbd5e1';
            });

            // Show selected content and highlight button
            if(tabName === 'upcoming') {
                document.getElementById('upcoming-section').style.display = 'block';
                buttons[0].style.background = '#159B9B';
                buttons[0].style.color = 'white';
                buttons[0].style.border = 'none';
            } else {
                document.getElementById('past-section').style.display = 'block';
                buttons[1].style.background = '#159B9B';
                buttons[1].style.color = 'white';
                buttons[1].style.border = 'none';
            }
        }