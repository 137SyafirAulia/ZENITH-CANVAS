// Main JavaScript for Zenith Canvas

class ZenithCanvas {
    constructor() {
        this.init();
    }

    init() {
        this.setupSidebar();
        this.setupColorPickers();
        this.setupFormValidation();
        this.setupNotifications();
        this.setupFloatingButton();
    }

    setupSidebar() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.querySelector('.sidebar');
        
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 1024 && 
                sidebar && 
                sidebar.classList.contains('active') && 
                !sidebar.contains(e.target) && 
                e.target !== sidebarToggle) {
                sidebar.classList.remove('active');
            }
        });
    }

    setupColorPickers() {
        document.querySelectorAll('.color-picker').forEach(picker => {
            const hiddenInput = picker.nextElementSibling;
            if (!hiddenInput || hiddenInput.type !== 'hidden') return;
            
            const colorOptions = picker.querySelectorAll('.color-option');
            
            colorOptions.forEach(option => {
                option.addEventListener('click', () => {
                    // Remove active class from all options
                    colorOptions.forEach(opt => opt.classList.remove('active'));
                    
                    // Add active class to clicked option
                    option.classList.add('active');
                    
                    // Update hidden input value
                    hiddenInput.value = option.getAttribute('data-color');
                    
                    // Trigger change event
                    hiddenInput.dispatchEvent(new Event('change'));
                });
            });
            
            // Set initial active color
            const initialColor = hiddenInput.value;
            if (initialColor) {
                const initialOption = picker.querySelector(`[data-color="${initialColor}"]`);
                if (initialOption) {
                    initialOption.classList.add('active');
                }
            }
        });
    }

    setupFormValidation() {
        const forms = document.querySelectorAll('form');
        
        forms.forEach(form => {
            // Check for required fields on submit
            form.addEventListener('submit', (e) => {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        this.showFieldError(field, 'This field is required');
                    } else {
                        this.clearFieldError(field);
                    }
                });
                
                // Password confirmation check
                const password = form.querySelector('input[name="password"]');
                const confirmPassword = form.querySelector('input[name="confirm_password"]');
                
                if (password && confirmPassword && password.value !== confirmPassword.value) {
                    isValid = false;
                    this.showFieldError(confirmPassword, 'Passwords do not match');
                }
                
                if (!isValid) {
                    e.preventDefault();
                    return false;
                }
                
                // Show loading state for submit buttons
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    submitBtn.disabled = true;
                    
                    // Reset button after 5 seconds (in case of error)
                    setTimeout(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }, 5000);
                }
            });
        });
    }

    showFieldError(field, message) {
        this.clearFieldError(field);
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        errorDiv.style.color = '#ef4444';
        errorDiv.style.fontSize = '0.9rem';
        errorDiv.style.marginTop = '0.25rem';
        errorDiv.style.display = 'flex';
        errorDiv.style.alignItems = 'center';
        errorDiv.style.gap = '0.5rem';
        
        field.parentNode.appendChild(errorDiv);
        field.style.borderColor = '#ef4444';
    }

    clearFieldError(field) {
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
        field.style.borderColor = '';
    }

    setupNotifications() {
        // Auto-hide notifications
        setTimeout(() => {
            document.querySelectorAll('.notification').forEach(notification => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            });
        }, 5000);
        
        // Close button functionality
        document.querySelectorAll('.close-notification').forEach(button => {
            button.addEventListener('click', function() {
                this.parentElement.style.opacity = '0';
                setTimeout(() => {
                    this.parentElement.remove();
                }, 300);
            });
        });
    }

    setupFloatingButton() {
        // Create floating action button for new entry
        if (document.querySelector('.app-container')) {
            const fab = document.createElement('button');
            fab.className = 'fab';
            fab.innerHTML = '<i class="fas fa-plus"></i>';
            fab.title = 'New Entry';
            fab.style.position = 'fixed';
            fab.style.bottom = '2rem';
            fab.style.right = '2rem';
            fab.style.width = '60px';
            fab.style.height = '60px';
            fab.style.borderRadius = '50%';
            fab.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            fab.style.color = 'white';
            fab.style.border = 'none';
            fab.style.cursor = 'pointer';
            fab.style.fontSize = '1.5rem';
            fab.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1), 0 1px 3px rgba(0, 0, 0, 0.08)';
            fab.style.zIndex = '999';
            fab.style.transition = 'all 0.3s ease';
            
            fab.addEventListener('mouseenter', () => {
                fab.style.transform = 'scale(1.1)';
                fab.style.boxShadow = '0 10px 25px rgba(0, 0, 0, 0.2)';
            });
            
            fab.addEventListener('mouseleave', () => {
                fab.style.transform = 'scale(1)';
                fab.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1), 0 1px 3px rgba(0, 0, 0, 0.08)';
            });
            
            fab.addEventListener('click', () => {
                window.location.href = 'add_entry.php';
            });
            
            document.body.appendChild(fab);
        }
    }

    // Utility function to call Python API
    async callPythonAPI(command, data = null) {
        try {
            let url = `api.py?command=${command}`;
            if (data) {
                url += `&data=${encodeURIComponent(JSON.stringify(data))}`;
            }
            
            const response = await fetch(url);
            return await response.json();
        } catch (error) {
            console.error(`Python API Error (${command}):`, error);
            return null;
        }
    }

    // Show toast notification
    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;
        
        toast.style.position = 'fixed';
        toast.style.bottom = '1rem';
        toast.style.left = '50%';
        toast.style.transform = 'translateX(-50%)';
        toast.style.padding = '1rem 1.5rem';
        toast.style.borderRadius = '8px';
        toast.style.background = type === 'success' ? '#10b981' : 
                               type === 'error' ? '#ef4444' : '#3b82f6';
        toast.style.color = 'white';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.gap = '0.75rem';
        toast.style.zIndex = '10000';
        toast.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        toast.style.animation = 'slideUp 0.3s ease';
        
        document.body.appendChild(toast);
        
        // Auto-remove after 3 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 3000);
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.zenithCanvas = new ZenithCanvas();
    
    // Add CSS for animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideUp {
            from {
                transform: translate(-50%, 100%);
                opacity: 0;
            }
            to {
                transform: translate(-50%, 0);
                opacity: 1;
            }
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card {
            animation: fadeIn 0.3s ease;
        }
    `;
    document.head.appendChild(style);
});

// Utility functions
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = Math.floor((now - date) / (1000 * 60 * 60 * 24));
    
    if (diff === 0) return 'Today';
    if (diff === 1) return 'Yesterday';
    if (diff < 7) return `${diff} days ago`;
    if (diff < 30) return `${Math.floor(diff / 7)} weeks ago`;
    
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function truncateText(text, maxLength = 150) {
    if (text.length <= maxLength) return text;
    return text.substring(0, maxLength) + '...';
}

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

// Export for use in other scripts
window.ZenithCanvasUtils = {
    formatDate,
    truncateText,
    debounce
};