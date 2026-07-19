/**
 * Global Frontend JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Dynamically inject theme toggle button into navbar-top if present
    const navbar = document.querySelector('.navbar-top');
    if (navbar) {
        let rightSide = navbar.querySelector('.navbar-actions-right');
        if (!rightSide) {
            rightSide = document.createElement('div');
            rightSide.className = 'd-flex align-items-center gap-3 navbar-actions-right';
            
            // Move right-side elements into the wrapper
            const children = Array.from(navbar.children);
            if (children.length > 1) {
                for (let i = 1; i < children.length; i++) {
                    rightSide.appendChild(children[i]);
                }
            }
            navbar.appendChild(rightSide);
        }
        
        // Create circular theme toggle button
        const toggleBtn = document.createElement('button');
        toggleBtn.id = 'theme-toggle-btn';
        toggleBtn.className = 'btn btn-outline-secondary border-color rounded-circle p-0 d-flex align-items-center justify-content-center hover-scale';
        toggleBtn.style.width = '38px';
        toggleBtn.style.height = '38px';
        toggleBtn.title = 'Toggle Dark/Light Mode';
        toggleBtn.type = 'button';
        toggleBtn.onclick = toggleTheme;
        
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-moon fs-5 text-muted';
        toggleBtn.appendChild(icon);
        
        rightSide.insertBefore(toggleBtn, rightSide.firstChild);
    }

    // Sync theme icon on load
    updateThemeIcon();

    // Hook up password eye toggle buttons
    document.querySelectorAll('.password-toggle').forEach(button => {
        button.addEventListener('click', function() {
            const group = this.closest('.input-group');
            const input = group ? group.querySelector('input') : null;
            const icon = this.querySelector('i');
            
            if (input && icon) {
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }
        });
    });
});

// Sidebar Toggle for Mobile Devices
function toggleSidebar() {
    const sidebar = document.getElementById('main-sidebar');
    if (sidebar) {
        sidebar.classList.toggle('open');
    }
}

// Dark/Light Theme Switching
function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-bs-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    html.setAttribute('data-bs-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    updateThemeIcon(newTheme);
    
    // Dispatch custom event to notify charts to refresh colors
    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: newTheme } }));
}

function updateThemeIcon(theme = null) {
    if (!theme) {
        theme = document.documentElement.getAttribute('data-bs-theme') || 'light';
    }
    
    const icon = document.querySelector('#theme-toggle-btn i');
    if (icon) {
        if (theme === 'dark') {
            icon.className = 'fa-solid fa-sun fs-5 text-warning';
        } else {
            icon.className = 'fa-solid fa-moon fs-5';
        }
    }
}

// AJAX API Request Helper
const Api = {
    csrfToken: function() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    },
    
    appUrl: function() {
        const meta = document.querySelector('meta[name="app-url"]');
        return meta ? meta.getAttribute('content') : '';
    },

    // Sends an AJAX POST request with CSRF token automatic inclusion
    post: async function(url, data = {}, isJson = true) {
        const appUrl = this.appUrl();
        const fullUrl = url.startsWith('http') ? url : (appUrl + url);
        
        let headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': this.csrfToken()
        };

        let body;
        if (isJson) {
            headers['Content-Type'] = 'application/json';
            data['csrf_token'] = this.csrfToken();
            body = JSON.stringify(data);
        } else {
            // Assume FormData
            if (data instanceof FormData) {
                data.append('csrf_token', this.csrfToken());
                body = data;
            } else {
                headers['Content-Type'] = 'application/x-www-form-urlencoded';
                let params = new URLSearchParams();
                for (let k in data) params.append(k, data[k]);
                params.append('csrf_token', this.csrfToken());
                body = params.toString();
            }
        }

        try {
            const response = await fetch(fullUrl, {
                method: 'POST',
                headers: headers,
                body: body
            });
            
            if (response.status === 401) {
                Swal.fire('Session Expired', 'Please log in again.', 'warning').then(() => {
                    window.location.reload();
                });
                return null;
            }
            
            return await response.json();
        } catch (error) {
            console.error('AJAX Post Request Error:', error);
            return { success: false, error: 'Network communication failure.' };
        }
    },

    // Sends an AJAX GET request
    get: async function(url) {
        const appUrl = this.appUrl();
        const fullUrl = url.startsWith('http') ? url : (appUrl + url);

        try {
            const response = await fetch(fullUrl, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            return await response.json();
        } catch (error) {
            console.error('AJAX Get Request Error:', error);
            return { success: false, error: 'Network communication failure.' };
        }
    }
};
