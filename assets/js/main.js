// Main JavaScript for Membership Engine

$(document).ready(function() {
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert:not(.alert-permanent)').fadeOut('slow');
    }, 5000);
    
    // Smooth scroll for anchor links
    $('a[href*="#"]').on('click', function(e) {
        if (this.hash !== '') {
            e.preventDefault();
            const hash = this.hash;
            $('html, body').animate({
                scrollTop: $(hash).offset().top - 70
            }, 800);
        }
    });
    
    // Confirm actions
    $('.confirm-action').on('click', function(e) {
        e.preventDefault();
        const message = $(this).data('confirm') || 'Are you sure?';
        const href = $(this).attr('href');
        
        if (confirm(message)) {
            window.location.href = href;
        }
    });
    
    // Form validation
    (function() {
        'use strict';
        window.addEventListener('load', function() {
            var forms = document.getElementsByClassName('needs-validation');
            var validation = Array.prototype.filter.call(forms, function(form) {
                form.addEventListener('submit', function(event) {
                    if (form.checkValidity() === false) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        }, false);
    })();
    
    // Password strength meter
    $('#password, #new_password').on('keyup', function() {
        const password = $(this).val();
        const strength = checkPasswordStrength(password);
        updatePasswordStrengthMeter(strength);
    });
    
    function checkPasswordStrength(password) {
        let strength = 0;
        
        if (password.length >= 6) strength++;
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]+/)) strength++;
        if (password.match(/[A-Z]+/)) strength++;
        if (password.match(/[0-9]+/)) strength++;
        if (password.match(/[$@#&!]+/)) strength++;
        
        return strength;
    }
    
    function updatePasswordStrengthMeter(strength) {
        let meter = $('#password-strength-meter');
        if (meter.length === 0) {
            $('#password, #new_password').after('<div id="password-strength-meter" class="progress mt-2" style="height: 5px;"><div class="progress-bar" role="progressbar" style="width: 0%;"></div></div>');
            meter = $('#password-strength-meter');
        }
        
        const percentage = (strength / 6) * 100;
        const bar = meter.find('.progress-bar');
        
        bar.css('width', percentage + '%');
        
        if (strength <= 2) {
            bar.removeClass('bg-warning bg-success').addClass('bg-danger');
        } else if (strength <= 4) {
            bar.removeClass('bg-danger bg-success').addClass('bg-warning');
        } else {
            bar.removeClass('bg-danger bg-warning').addClass('bg-success');
        }
    }
    
    // AJAX form submission
    $('.ajax-form').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const url = form.attr('action');
        const method = form.attr('method') || 'POST';
        const data = form.serialize();
        
        $.ajax({
            url: url,
            type: method,
            data: data,
            beforeSend: function() {
                form.find('button[type="submit"]').prop('disabled', true);
                form.find('.spinner').removeClass('d-none');
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.message, 'success');
                    if (response.redirect) {
                        setTimeout(function() {
                            window.location.href = response.redirect;
                        }, 2000);
                    }
                } else {
                    showNotification(response.message, 'danger');
                }
            },
            error: function(xhr, status, error) {
                showNotification('An error occurred. Please try again.', 'danger');
            },
            complete: function() {
                form.find('button[type="submit"]').prop('disabled', false);
                form.find('.spinner').addClass('d-none');
            }
        });
    });
    
    // Notification system
    function showNotification(message, type) {
        const notification = $(`
            <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" 
                 role="alert" style="z-index: 9999; min-width: 300px;">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        
        $('body').append(notification);
        
        setTimeout(function() {
            notification.alert('close');
        }, 5000);
    }
    
    // Countdown timer
    function startCountdown(elementId, expiryDate) {
        const countdownElement = document.getElementById(elementId);
        if (!countdownElement) return;
        
        const expiry = new Date(expiryDate).getTime();
        
        const timer = setInterval(function() {
            const now = new Date().getTime();
            const distance = expiry - now;
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            countdownElement.innerHTML = `${days}d ${hours}h ${minutes}m ${seconds}s`;
            
            if (distance < 0) {
                clearInterval(timer);
                countdownElement.innerHTML = "EXPIRED";
                countdownElement.classList.add('text-danger');
            }
        }, 1000);
    }
    
    // Expose functions globally
    window.showNotification = showNotification;
    window.startCountdown = startCountdown;
    
    // Back to top button
    const backToTop = $('<button>', {
        id: 'back-to-top',
        class: 'btn btn-primary position-fixed bottom-0 end-0 m-4 rounded-circle',
        html: '<i class="fas fa-arrow-up"></i>',
        style: 'display: none; width: 50px; height: 50px; z-index: 1000;'
    });
    
    $('body').append(backToTop);
    
    $(window).scroll(function() {
        if ($(this).scrollTop() > 100) {
            $('#back-to-top').fadeIn();
        } else {
            $('#back-to-top').fadeOut();
        }
    });
    
    $('#back-to-top').click(function() {
        $('html, body').animate({scrollTop: 0}, 600);
        return false;
    });
    
    // Table sorting
    $('.table-sortable th').click(function() {
        const table = $(this).parents('table');
        const rows = table.find('tr:gt(0)').toArray().sort(compare($(this).index()));
        this.asc = !this.asc;
        if (!this.asc) {
            rows = rows.reverse();
        }
        for (let i = 0; i < rows.length; i++) {
            table.append(rows[i]);
        }
    });
    
    function compare(index) {
        return function(a, b) {
            const valA = $(a).children('td').eq(index).text();
            const valB = $(b).children('td').eq(index).text();
            return $.isNumeric(valA) && $.isNumeric(valB) ? 
                valA - valB : valA.localeCompare(valB);
        };
    }
    
    // Search functionality
    $('#tableSearch').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
    
    // Dark mode toggle
    $('#darkModeToggle').click(function() {
        $('body').toggleClass('dark-mode');
        const isDarkMode = $('body').hasClass('dark-mode');
        localStorage.setItem('darkMode', isDarkMode);
        updateDarkModeStyles(isDarkMode);
    });
    
    function updateDarkModeStyles(isDarkMode) {
        if (isDarkMode) {
            $(':root').css({
                '--light-color': '#1a1a1a',
                '--dark-color': '#f8f9fc'
            });
        } else {
            $(':root').css({
                '--light-color': '#f8f9fc',
                '--dark-color': '#5a5c69'
            });
        }
    }
    
    // Check for saved dark mode preference
    const savedDarkMode = localStorage.getItem('darkMode');
    if (savedDarkMode === 'true') {
        $('body').addClass('dark-mode');
        updateDarkModeStyles(true);
    }
    
    // Lazy loading images
    if ('IntersectionObserver' in window) {
        const lazyImages = document.querySelectorAll('img[data-src]');
        
        const imageObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.add('fade-in');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(function(img) {
            imageObserver.observe(img);
        });
    }
});