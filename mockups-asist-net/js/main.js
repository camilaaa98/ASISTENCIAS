const authSystem = {
    isAuthenticated: () => {
        const user = localStorage.getItem('user');
        return !!user;
    },
    getCurrentUser: () => {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    },
    logout: async () => {
        try {
            // Intentar limpiar sesión en servidor
            await fetch('api/logout.php');
        } catch (e) {
            console.error('Error logout backend:', e);
        } finally {
            // Limpiar localmente y redirigir
            localStorage.removeItem('user');
            window.location.href = 'login.html';
        }
    }
};

// Helper for debouncing
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}
