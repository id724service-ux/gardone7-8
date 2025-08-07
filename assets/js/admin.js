/*!
 * Wheel of Luck Admin JavaScript
 * Version 1.0.0
 * Author: hoseinmos
 */

jQuery(document).ready(function($) {
    'use strict';
    
    var WOLAdmin = {
        // Initialize
        init: function() {
            this.initColorPickers();
            this.bindEvents();
        },
        
        // Initialize color pickers
        initColorPickers: function() {
            if ($.fn.wpColorPicker) {
                $('.wol-color-picker').wpColorPicker({
                    change: function(event, ui) {
                        $(this).val(ui.color.toString());
                    }
                });
            }
        },
        
        // Bind events
        bindEvents: function() {
            var self = this;
            
            // Prize form submission
            $('#wol-prize-form').on('submit', function(e) {
                e.preventDefault();
                self.savePrize();
            });
            
            // Edit prize
            $(document).on('click', '.edit-prize', function() {
                var prizeId = $(this).data('id');
                self.editPrize(prizeId);
            });
            
            // Delete prize
            $(document).on('click', '.delete-prize', function() {
                var prizeId = $(this).data('id');
                self.deletePrize(prizeId);
            });
            
            // Cancel edit
            $('#cancel-edit').on('click', function() {
                self.cancelEdit();
            });
            
            // Delete participant
            $(document).on('click', '.delete-participant', function() {
                var participantId = $(this).data('id');
                self.deleteParticipant(participantId);
            });
            
            // Test SMS
            $('#test-sms').on('click', function() {
                self.testSMS();
            });
            
            // Export participants
            $('#export-participants').on('click', function() {
                self.exportParticipants();
            });
        },
        
        // Save prize
        savePrize: function() {
            var self = this;
            var $form = $('#wol-prize-form');
            var $submitBtn = $form.find('input[type="submit"]');
            
            var data = {
                action: 'wol_save_prize',
                nonce: wol_admin_ajax.nonce,
                id: $('#prize-id').val(),
                title: $('#prize-title').val(),
                probability: $('#prize-probability').val(),
                background_color: $('#prize-color').val(),
                sort_order: $('#prize-order').val(),
                is_active: $('#prize-active').is(':checked') ? 1 : 0
            };
            
            // Validate
            if (!data.title) {
                this.showMessage('لطفاً عنوان جایزه را وارد کنید.', 'error');
                return;
            }
            
            if (!data.probability || data.probability < 1 || data.probability > 100) {
                this.showMessage('درصد احتمال باید بین ۱ تا ۱۰۰ باشد.', 'error');
                return;
            }
            
            // Show loading
            $submitBtn.prop('disabled', true).val('در حال ذخیره...');
            
            $.ajax({
                url: wol_admin_ajax.ajax_url,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        self.showMessage('جایزه با موفقیت ذخیره شد.', 'success');
                        self.resetPrizeForm();
                        location.reload(); // Reload to show updated list
                    } else {
                        self.showMessage(response.data, 'error');
                    }
                },
                error: function() {
                    self.showMessage('خطایی رخ داده است.', 'error');
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).val('ذخیره جایزه');
                }
            });
        },
        
        // Edit prize
        editPrize: function(prizeId) {
            var self = this;
            
            $.ajax({
                url: wol_admin_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wol_get_prize_data',
                    nonce: wol_admin_ajax.nonce,
                    id: prizeId
                },
                success: function(response) {
                    if (response.success) {
                        var prize = response.data;
                        
                        // Fill form
                        $('#prize-id').val(prize.id);
                        $('#prize-title').val(prize.title);
                        $('#prize-probability').val(prize.probability);
                        $('#prize-color').val(prize.background_color).trigger('change');
                        $('#prize-order').val(prize.sort_order);
                        $('#prize-active').prop('checked', prize.is_active == 1);
                        
                        // Show cancel button
                        $('#cancel-edit').show();
                        
                        // Scroll to form
                        $('html, body').animate({
                            scrollTop: $('#wol-prize-form').offset().top - 50
                        }, 300);
                        
                        // Focus on title
                        $('#prize-title').focus();
                    } else {
                        self.showMessage(response.data, 'error');
                    }
                },
                error: function() {
                    self.showMessage('خطایی رخ داده است.', 'error');
                }
            });
        },
        
        // Delete prize
        deletePrize: function(prizeId) {
            var self = this;
            
            if (!confirm(wol_admin_ajax.messages.confirm_delete)) {
                return;
            }
            
            $.ajax({
                url: wol_admin_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wol_delete_prize',
                    nonce: wol_admin_ajax.nonce,
                    id: prizeId
                },
                success: function(response) {
                    if (response.success) {
                        self.showMessage('جایزه حذف شد.', 'success');
                        $('tr[data-id="' + prizeId + '"]').fadeOut(300, function() {
                            $(this).remove();
                        });
                    } else {
                        self.showMessage(response.data, 'error');
                    }
                },
                error: function() {
                    self.showMessage('خطایی رخ داده است.', 'error');
                }
            });
        },
        
        // Cancel edit
        cancelEdit: function() {
            this.resetPrizeForm();
        },
        
        // Reset prize form
        resetPrizeForm: function() {
            $('#wol-prize-form')[0].reset();
            $('#prize-id').val('');
            $('#prize-color').val('#3498db').trigger('change');
            $('#cancel-edit').hide();
        },
        
        // Delete participant
        deleteParticipant: function(participantId) {
            var self = this;
            
            if (!confirm(wol_admin_ajax.messages.confirm_delete)) {
                return;
            }
            
            $.ajax({
                url: wol_admin_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wol_delete_participant',
                    nonce: wol_admin_ajax.nonce,
                    id: participantId
                },
                success: function(response) {
                    if (response.success) {
                        self.showMessage('شرکت‌کننده حذف شد.', 'success');
                        location.reload();
                    } else {
                        self.showMessage(response.data, 'error');
                    }
                },
                error: function() {
                    self.showMessage('خطایی رخ داده است.', 'error');
                }
            });
        },
        
        // Test SMS
        testSMS: function() {
            var self = this;
            var $btn = $('#test-sms');
            
            $btn.prop('disabled', true).text('در حال تست...');
            
            $.ajax({
                url: wol_admin_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wol_test_sms',
                    nonce: wol_admin_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.showMessage(response.data, 'success');
                    } else {
                        self.showMessage(response.data, 'error');
                    }
                },
                error: function() {
                    self.showMessage('خطایی رخ داده است.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('تست ارسال پیامک');
                }
            });
        },
        
        // Export participants
        exportParticipants: function() {
            var $btn = $('#export-participants');
            $btn.prop('disabled', true).text('در حال تهیه فایل...');
            
            // Create download link
            var url = wol_admin_ajax.ajax_url + '?action=wol_export_participants&nonce=' + wol_admin_ajax.nonce;
            
            // Create temporary link and click it
            var link = document.createElement('a');
            link.href = url;
            link.download = 'participants-' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            setTimeout(function() {
                $btn.prop('disabled', false).text('خروجی اکسل');
            }, 2000);
        },
        
        // Show message
        showMessage: function(message, type) {
            type = type || 'info';
            
            // Remove existing messages
            $('.wol-message-item').remove();
            
            // Create message container if not exists
            if (!$('.wol-message-container').length) {
                $('body').append('<div class="wol-message-container"></div>');
            }
            
            // Create message
            var messageClass = type === 'success' ? 'success' : (type === 'error' ? 'error' : 'info');
            var messageHtml = '<div class="wol-message-item ' + messageClass + '">' + message + '</div>';
            
            $('.wol-message-container').prepend(messageHtml);
            
            // Auto-hide after 5 seconds
            setTimeout(function() {
                $('.wol-message-item').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },
        
        // Show loading
        showLoading: function(element, text) {
            text = text || 'در حال بارگذاری...';
            $(element).prop('disabled', true).addClass('loading');
            
            if ($(element).is('input[type="submit"], button')) {
                $(element).data('original-text', $(element).val() || $(element).text());
                if ($(element).is('input')) {
                    $(element).val(text);
                } else {
                    $(element).text(text);
                }
            }
        },
        
        // Hide loading
        hideLoading: function(element) {
            $(element).prop('disabled', false).removeClass('loading');
            
            if ($(element).is('input[type="submit"], button')) {
                var originalText = $(element).data('original-text');
                if (originalText) {
                    if ($(element).is('input')) {
                        $(element).val(originalText);
                    } else {
                        $(element).text(originalText);
                    }
                }
            }
        }
    };
    
    // Initialize
    WOLAdmin.init();
    
    // Make it globally accessible
    window.WOLAdmin = WOLAdmin;
});