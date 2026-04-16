// Simple JS to switch between tabs
        function openTab(tabName) {
            // Hide all content
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.classList.remove('active'));
            
            // Remove active class from buttons
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            
            // Show selected tab and highlight button
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');

            // Update URL cleanly so refresh stays on the same tab
            window.history.replaceState(null, null, "?tab=" + tabName);
        }