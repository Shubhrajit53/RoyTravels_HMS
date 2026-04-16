// 1. Switch between Profile Tabs
function switchProfileTab(sectionId, clickedTab) {
    // Remove active class from all tabs
    const tabs = document.querySelectorAll('.profile-tab');
    tabs.forEach(tab => tab.classList.remove('active'));

    // Add active class to clicked tab
    clickedTab.classList.add('active');

    // Hide all content sections
    const sections = document.querySelectorAll('.profile-section');
    sections.forEach(section => section.classList.remove('active-section'));

    // Show the targeted section
    document.getElementById(sectionId + '-section').classList.add('active-section');
}

// 2. Show Success Toast Notification
function showSaveMessage() {
    const toast = document.getElementById('toast-message');
    
    // Add the show class to slide it up
    toast.classList.add('show');
    
    // Remove the class after 3 seconds to hide it
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}