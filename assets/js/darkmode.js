// Gestion du Dark Mode
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier la préférence stockée
    const darkMode = localStorage.getItem('darkMode');
    
    if (darkMode === 'enabled') {
        document.body.classList.add('dark-mode');
    }
    
    // Écouteur pour le toggle
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        darkModeToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'disabled');
            }
        });
        
        // Mettre à jour l'état du toggle
        if (darkMode === 'enabled') {
            darkModeToggle.checked = true;
        }
    }
});