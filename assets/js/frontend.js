/*!
 * Wheel of Luck Frontend JavaScript
 * Version 1.0.0
 * Author: hoseinmos
 */

jQuery(document).ready(function($) {
    'use strict';
    
    var WheelOfLuck = {
        // Properties
        wheel: null,
        isSpinning: false,
        isRegistered: false,
        userMobile: '',
        prizes: [],
        
        // Initialize
        init: function() {
            this.bindEvents();
            this.loadPrizes();
        },
        
        // Bind events
        bindEvents: function() {
            var self = this;
            
            // Registration form
            $('#wol-registration-form').on('submit', function(e) {
                e.preventDefault();
                self.handleRegistration();
            });
            
            // Spin button
            $('#wol-spin-btn').on('click', function(e) {
                e.preventDefault();
                self.handleSpin();
            });
            
            // Modal close
            $('#wol-modal-close, #wol-modal-ok').on('click', function() {
                self.closeModal();
            });
            
            // Close modal on background click
            $('#wol-prize-modal').on('click', function(e) {
                if (e.target === this) {
                    self.closeModal();
                }
            });
            
            // Mobile input formatting
            $('#wol-mobile').on('input', function() {
                var value = $(this).val().replace(/[^0-9]/g, '');
                if (value.length > 11) {
                    value = value.substring(0, 11);
                }
                $(this).val(value);
            });
        },
        
        // Load prizes from server
        loadPrizes: function() {
            var self = this;
            
            $.ajax({
                url: wolData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wol_get_prizes',
                    nonce: wolData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.prizes = response.data;
                        self.initializeWheel();
                    } else {
                        self.showMessage(response.data || wolData.messages.error, 'error');
                    }
                },
                error: function() {
                    self.showMessage(wolData.messages.error, 'error');
                }
            });
        },
        
        // Initialize wheel
        initializeWheel: function() {
            if (!this.prizes || this.prizes.length === 0) {
                this.showMessage('هیچ جایزه‌ای تعریف نشده است.', 'error');
                return;
            }
            
            // Calculate angles for each segment
            var totalSegments = this.prizes.length;
            var segmentAngle = 360 / totalSegments;
            
            // Prepare segments for Winwheel
            var segments = [];
            for (var i = 0; i < this.prizes.length; i++) {
                var prize = this.prizes[i];
                segments.push({
                    'fillStyle': prize.fillStyle,
                    'text': prize.text,
                    'textFillStyle': prize.textFillStyle,
                    'textFontSize': prize.textFontSize || 14,
                    'textOrientation': prize.textOrientation || 'horizontal',
                    'textAlignment': prize.textAlignment || 'center'
                });
            }
            
            // Create wheel
            this.wheel = new Winwheel({
                'canvasId': 'wol-wheel-canvas',
                'numSegments': totalSegments,
                'outerRadius': Math.min(wolData.wheelWidth, wolData.wheelHeight) / 2 - 10,
                'centerX': wolData.wheelWidth / 2,
                'centerY': wolData.wheelHeight / 2,
                'textFontFamily': 'Vazirmatn, Arial, sans-serif',
                'textFontSize': 14,
                'textFontWeight': '600',
                'segments': segments,
                'lineWidth': 3,
                'strokeStyle': '#ffffff',
                'fillStyle': wolData.themeColor,
                'textMargin': null,
                'responsive': true
            });
            
            // Draw wheel
            this.wheel.draw();
        },
        
        // Handle registration
        handleRegistration: function() {
            var self = this;
            var $form = $('#wol-registration-form');
            var $submitBtn = $form.find('button[type="submit"]');
            var name = $('#wol-name').val().trim();
            var mobile = $('#wol-mobile').val().trim();
            
            // Validate
            if (!name) {
                this.showMessage(wolData.messages.error_name || 'لطفاً نام خود را وارد کنید.', 'error');
                return;
            }
            
            if (!mobile || !this.validateMobile(mobile)) {
                this.showMessage(wolData.messages.error_mobile || 'شماره موبایل صحیح نمی‌باشد.', 'error');
                return;
            }
            
            // Show loading
            $submitBtn.addClass('loading').prop('disabled', true);
            
            // Send AJAX
            $.ajax({
                url: wolData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wol_register_participant',
                    nonce: wolData.nonce,
                    name: name,
                    mobile: mobile
                },
                success: function(response) {
                    if (response.success) {
                        self.isRegistered = true;
                        self.userMobile = mobile;
                        self.showRegistrationSuccess();
                        self.showMessage(response.data.message, 'success');
                    } else {
                        self.showMessage(response.data, 'error');
                    }
                },
                error: function() {
                    self.showMessage(wolData.messages.error, 'error');
                },
                complete: function() {
                    $submitBtn.removeClass('loading').prop('disabled', false);
                }
            });
        },
        
        // Show registration success and wheel
        showRegistrationSuccess: function() {
            $('#wol-registration-section').fadeOut(300, function() {
                $('#wol-wheel-section').fadeIn(300);
            });
        },
        
        // Handle spin
        handleSpin: function() {
            var self = this;
            
            if (!this.isRegistered) {
                this.showMessage(wolData.messages.register_first, 'error');
                return;
            }
            
            if (this.isSpinning) {
                return;
            }
            
            var $spinBtn = $('#wol-spin-btn');
            $spinBtn.addClass('loading').prop('disabled', true);
            this.isSpinning = true;
            
            // Send spin request
            $.ajax({
                url: wolData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wol_spin_wheel',
                    nonce: wolData.nonce,
                    mobile: this.userMobile
                },
                success: function(response) {
                    if (response.success) {
                        self.spinWheel(response.data);
                    } else {
                        self.showMessage(response.data, 'error');
                        self.resetSpinButton();
                    }
                },
                error: function() {
                    self.showMessage(wolData.messages.error, 'error');
                    self.resetSpinButton();
                }
            });
        },
        
        // Spin the wheel
        spinWheel: function(result) {
            var self = this;
            
            if (!this.wheel) {
                this.showMessage('گردونه آماده نیست.', 'error');
                this.resetSpinButton();
                return;
            }
            
            // Find the winning segment index
            var winningSegmentIndex = -1;
            for (var i = 0; i < this.prizes.length; i++) {
                if (this.prizes[i].title === result.prize.title) {
                    winningSegmentIndex = i + 1; // Winwheel uses 1-based indexing
                    break;
                }
            }
            
            if (winningSegmentIndex === -1) {
                this.showMessage('خطا در تعیین جایزه برنده.', 'error');
                this.resetSpinButton();
                return;
            }
            
            // Calculate stop angle for the winning segment
            var segmentAngle = 360 / this.prizes.length;
            var stopAngle = (winningSegmentIndex - 1) * segmentAngle + (segmentAngle / 2);
            
            // Add random spins (3-8 full rotations)
            var spins = Math.floor(Math.random() * 6) + 3;
            var totalRotation = (360 * spins) + stopAngle;
            
            // Start animation
            this.wheel.animation.type = 'spinToStop';
            this.wheel.animation.duration = 4;
            this.wheel.animation.spins = spins;
            this.wheel.animation.stopAngle = stopAngle;
            this.wheel.animation.callbackFinished = function() {
                self.onSpinComplete(result);
            };
            
            this.wheel.startAnimation();
        },
        
        // On spin complete
        onSpinComplete: function(result) {
            this.isSpinning = false;
            this.resetSpinButton();
            this.showPrizeModal(result);
        },
        
        // Show prize modal
        showPrizeModal: function(result) {
            var self = this;
            
            // Set prize information
            $('#wol-prize-name').text(result.prize.title);
            $('#wol-prize-message').text(result.sms_sent ? wolData.messages.smsSent : '');
            
            // Show modal
            $('#wol-prize-modal').fadeIn(300);
            
            // Start confetti animation
            setTimeout(function() {
                if (typeof Confetti !== 'undefined') {
                    Confetti.burst({
                        target: document.getElementById('wol-confetti-container'),
                        max: 80,
                        size: 3,
                        colors: [
                            [255, 193, 7],   // Gold
                            [220, 53, 69],   // Red
                            [40, 167, 69],   // Green
                            [0, 123, 255],   // Blue
                            [108, 117, 125]  // Gray
                        ]
                    });
                }
            }, 500);
        },
        
        // Close modal
        closeModal: function() {
            $('#wol-prize-modal').fadeOut(300);
        },
        
        // Reset spin button
        resetSpinButton: function() {
            var $spinBtn = $('#wol-spin-btn');
            $spinBtn.removeClass('loading').prop('disabled', false);
            this.isSpinning = false;
        },
        
        // Validate mobile number
        validateMobile: function(mobile) {
            var cleanMobile = mobile.replace(/[^0-9]/g, '');
            return /^09[0-9]{9}$/.test(cleanMobile);
        },
        
        // Show message
        showMessage: function(message, type) {
            type = type || 'info';
            var $messagesContainer = $('#wol-messages');
            
            var messageHtml = '<div class="wol-message wol-message-' + type + '">' + message + '</div>';
            $messagesContainer.html(messageHtml);
            
            // Auto-hide after 5 seconds
            setTimeout(function() {
                $messagesContainer.find('.wol-message').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },
        
        // Clear messages
        clearMessages: function() {
            $('#wol-messages').empty();
        }
    };
    
    // Initialize when DOM is ready
    WheelOfLuck.init();
    
    // Make it globally accessible for debugging
    window.WheelOfLuck = WheelOfLuck;
});