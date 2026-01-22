/**
 * Smart Quiz Generator - JavaScript Functions
 */

// Form validation helpers
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.style.borderColor = '#dc3545';
        } else {
            field.style.borderColor = '#ddd';
        }
    });
    
    return isValid;
}

// Confirm delete action
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
});

// Quiz timer (if needed in future)
function startTimer(duration, displayElement) {
    let timer = duration;
    const interval = setInterval(function() {
        const hours = Math.floor(timer / 3600);
        const minutes = Math.floor((timer % 3600) / 60);
        const seconds = timer % 60;
        
        displayElement.textContent = 
            (hours < 10 ? '0' + hours : hours) + ':' +
            (minutes < 10 ? '0' + minutes : minutes) + ':' +
            (seconds < 10 ? '0' + seconds : seconds);
        
        if (--timer < 0) {
            clearInterval(interval);
            // Auto-submit quiz when time runs out
            const quizForm = document.getElementById('quizForm');
            if (quizForm) {
                alert('Time is up! Submitting quiz...');
                quizForm.submit();
            }
        }
    }, 1000);
}

// Option selection highlight
document.addEventListener('DOMContentLoaded', function() {
    const optionItems = document.querySelectorAll('.option-item-quiz');
    optionItems.forEach(item => {
        item.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                // Remove selected class from siblings
                const siblings = this.parentElement.querySelectorAll('.option-item-quiz');
                siblings.forEach(sibling => sibling.classList.remove('selected'));
                // Add selected class to this item
                this.classList.add('selected');
            }
        });
    });
});

// Search form auto-submit on filter change
document.addEventListener('DOMContentLoaded', function() {
    const filterSelects = document.querySelectorAll('.filters-container select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            if (this.form) {
                this.form.submit();
            }
        });
    });
});

// Prevent form resubmission on refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
