// Theme toggling functionality
document.addEventListener('DOMContentLoaded', function() {
  // Initialize dropdown menu
  const menuToggle = document.getElementById('menu-toggle');
  const dropdownMenu = document.getElementById('dropdown-menu');
  
  if (menuToggle && dropdownMenu) {
    menuToggle.addEventListener('click', function(e) {
      e.stopPropagation();
      dropdownMenu.classList.toggle('show');
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!menuToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
        dropdownMenu.classList.remove('show');
      }
    });
  }
  
  // Theme switching
  const lightThemeBtn = document.getElementById('theme-light');
  const darkThemeBtn = document.getElementById('theme-dark');
  
  if (lightThemeBtn && darkThemeBtn) {
    lightThemeBtn.addEventListener('click', function() {
      setTheme('light');
      if (dropdownMenu) dropdownMenu.classList.remove('show');
    });
    
    darkThemeBtn.addEventListener('click', function() {
      setTheme('dark');
      if (dropdownMenu) dropdownMenu.classList.remove('show');
    });
  }
  
  // Check for saved theme preference on page load
  const savedTheme = localStorage.getItem('calloway_theme');
  if (savedTheme) {
    document.documentElement.setAttribute('data-theme', savedTheme);
  }
});

// Helper function to set the theme
function setTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('calloway_theme', theme);
} 